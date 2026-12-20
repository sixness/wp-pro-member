<?php
/**
 * Sign in with Google (Google Identity Services).
 *
 * Flow (backend-verified, works with page caching):
 * 1. The browser asks POST /wppm/v1/google/nonce for a one-time nonce (signed, nothing stored).
 * 2. GIS shows the Google button with that nonce; Google returns a signed ID token (JWT).
 * 3. The browser sends the ID token to POST /wppm/v1/google.
 * 4. We verify the RS256 signature against Google's public certs, plus iss / aud / exp /
 *    email_verified / nonce, mark the nonce as used, then subscribe the guest exactly like the form.
 * The ID token is never stored; only the email and name are kept, as with the form.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Google {

	const CERTS_URL     = 'https://www.googleapis.com/oauth2/v1/certs';
	const CERTS_KEY     = 'wppm_google_certs';
	const NONCE_TTL     = 10800; // 3 hours: how long a page can sit open before the button needs a new nonce.
	const CLOCK_LEEWAY  = 120;   // seconds.

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/* ---------- Settings helpers ---------- */

	public static function client_id() {
		$s = WPMB_Settings::all();
		return trim( (string) $s['google_client_id'] );
	}

	public static function valid_client_id( $id ) {
		return (bool) preg_match( '/^[0-9]+-[a-z0-9_]+\.apps\.googleusercontent\.com$/i', (string) $id );
	}

	/** On only when switched on and a Web Client ID is saved. */
	public static function enabled() {
		$s = WPMB_Settings::all();
		return ! empty( $s['google_enabled'] ) && self::valid_client_id( self::client_id() );
	}

	/** Data for the front-end script. */
	public static function script_data() {
		$s = WPMB_Settings::all();
		return array(
			'clientId' => self::client_id(),
			'rest'     => esc_url_raw( rest_url( 'wppm/v1/google' ) ),
			'nonceUrl' => esc_url_raw( rest_url( 'wppm/v1/google/nonce' ) ),
			'theme'    => $s['google_theme'],
			'shape'    => $s['google_shape'],
			'text'     => $s['google_text'],
			'divider'  => WPMB_Settings::get( 'google_divider' ),
			'consent'  => wp_kses_post( WPMB_Settings::replace( WPMB_Settings::get( 'google_consent' ) ) ),
			'error'    => WPMB_Settings::get( 'google_error' ),
		);
	}

	/* ---------- REST ---------- */

	public static function routes() {
		register_rest_route(
			'wppm/v1',
			'/google/nonce',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_nonce' ),
			)
		);
		register_rest_route(
			'wppm/v1',
			'/google',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_signin' ),
				'args'                => array(
					'credential' => array(
						'type'     => 'string',
						'required' => true,
					),
					'lang'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'form'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'source'     => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	public static function rest_nonce() {
		nocache_headers();
		if ( ! self::enabled() ) {
			return self::error( 'disabled', 403 );
		}
		return self::no_store( array( 'nonce' => self::make_nonce() ) );
	}

	public static function rest_signin( WP_REST_Request $request ) {
		nocache_headers();
		if ( ! self::enabled() ) {
			return self::error( 'disabled', 403 );
		}

		$payload = self::verify_id_token( (string) $request->get_param( 'credential' ) );
		if ( is_wp_error( $payload ) ) {
			return self::error( $payload->get_error_code(), 401 );
		}

		$email = sanitize_email( (string) $payload['email'] );
		if ( ! is_email( $email ) ) {
			return self::error( 'email', 400 );
		}

		$name = isset( $payload['name'] ) ? (string) $payload['name'] : trim( ( $payload['given_name'] ?? '' ) . ' ' . ( $payload['family_name'] ?? '' ) );
		$name = mb_substr( trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $name ) ) ), 0, 60 );

		$lang = sanitize_key( (string) $request->get_param( 'lang' ) );
		if ( ! $lang ) {
			$lang = WPMB_Settings::current_lang();
		}
		$form   = mb_substr( sanitize_text_field( (string) $request->get_param( 'form' ) ), 0, 190 );
		$source = self::own_url( (string) $request->get_param( 'source' ) );

		$response = WPMB_Subscribe::process( $email, $name, $lang, $form, $source, 'google' );

		/**
		 * A guest joined with Sign in with Google.
		 *
		 * @param string $email
		 * @param array  $payload Verified ID token claims (sub, email, name, picture, hd…).
		 */
		do_action( 'wppm_google_signin', $email, $payload );

		return self::no_store( array( 'wppm' => $response ) );
	}

	/** Keep the page URL only when it is on this site. */
	private static function own_url( $url ) {
		$url = esc_url_raw( $url );
		if ( '' === $url ) {
			return '';
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return ( $host && strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ? $url : '';
	}

	private static function no_store( $data ) {
		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	private static function error( $code, $status ) {
		$response = new WP_REST_Response(
			array(
				'code'    => 'wppm_google_' . sanitize_key( $code ),
				'message' => 'Google sign-in failed.',
			),
			$status
		);
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	/* ---------- One-time nonce (signed, stateless until used) ---------- */

	private static function key() {
		return hash( 'sha256', wp_salt( 'nonce' ) . '|wp-pro-member-google' );
	}

	public static function make_nonce() {
		$body = bin2hex( random_bytes( 12 ) ) . '.' . time();
		return $body . '.' . substr( hash_hmac( 'sha256', $body, self::key() ), 0, 32 );
	}

	/** Valid, not expired, and not used before. Marks it as used. */
	private static function use_nonce( $nonce ) {
		$parts = explode( '.', (string) $nonce );
		if ( 3 !== count( $parts ) || ! ctype_xdigit( $parts[0] ) || 24 !== strlen( $parts[0] ) || ! ctype_digit( $parts[1] ) ) {
			return false;
		}
		$expected = substr( hash_hmac( 'sha256', $parts[0] . '.' . $parts[1], self::key() ), 0, 32 );
		if ( ! hash_equals( $expected, $parts[2] ) ) {
			return false;
		}
		$age = time() - (int) $parts[1];
		if ( $age < -self::CLOCK_LEEWAY || $age > self::NONCE_TTL ) {
			return false;
		}
		$used_key = 'wppm_gn_' . $parts[0];
		if ( get_transient( $used_key ) ) {
			return false;
		}
		set_transient( $used_key, 1, self::NONCE_TTL + self::CLOCK_LEEWAY );
		return true;
	}

	/* ---------- ID token verification ---------- */

	/**
	 * @return array|WP_Error Verified claims.
	 */
	public static function verify_id_token( $jwt ) {
		if ( ! function_exists( 'openssl_verify' ) ) {
			return new WP_Error( 'openssl' );
		}
		$parts = explode( '.', trim( $jwt ) );
		if ( 3 !== count( $parts ) || strlen( $jwt ) > 4096 ) {
			return new WP_Error( 'format' );
		}
		$header  = json_decode( self::b64url_decode( $parts[0] ), true );
		$payload = json_decode( self::b64url_decode( $parts[1] ), true );
		$sig     = self::b64url_decode( $parts[2] );
		if ( ! is_array( $header ) || ! is_array( $payload ) || '' === $sig ) {
			return new WP_Error( 'format' );
		}
		if ( ( $header['alg'] ?? '' ) !== 'RS256' || empty( $header['kid'] ) ) {
			return new WP_Error( 'alg' );
		}

		$cert = self::cert( (string) $header['kid'] );
		if ( ! $cert ) {
			return new WP_Error( 'certs' );
		}
		if ( 1 !== openssl_verify( $parts[0] . '.' . $parts[1], $sig, $cert, OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'signature' );
		}

		$now = time();
		if ( ! in_array( $payload['iss'] ?? '', array( 'accounts.google.com', 'https://accounts.google.com' ), true ) ) {
			return new WP_Error( 'iss' );
		}
		$aud = $payload['aud'] ?? '';
		if ( is_array( $aud ) ? ! in_array( self::client_id(), $aud, true ) : ! hash_equals( self::client_id(), (string) $aud ) ) {
			return new WP_Error( 'aud' );
		}
		if ( empty( $payload['exp'] ) || (int) $payload['exp'] < $now - self::CLOCK_LEEWAY ) {
			return new WP_Error( 'expired' );
		}
		if ( ! empty( $payload['iat'] ) && (int) $payload['iat'] > $now + self::CLOCK_LEEWAY ) {
			return new WP_Error( 'iat' );
		}
		$verified = $payload['email_verified'] ?? false;
		if ( empty( $payload['email'] ) || ! ( true === $verified || 'true' === $verified ) ) {
			return new WP_Error( 'email_verified' );
		}
		if ( empty( $payload['nonce'] ) || ! self::use_nonce( (string) $payload['nonce'] ) ) {
			return new WP_Error( 'nonce' );
		}

		/**
		 * Last check before the guest is subscribed, e.g. allow only one Google Workspace
		 * domain: return a WP_Error when $payload['hd'] is not yours.
		 */
		$check = apply_filters( 'wppm_google_verify_claims', true, $payload );
		if ( is_wp_error( $check ) || false === $check ) {
			return new WP_Error( 'rejected' );
		}
		return $payload;
	}

	/** PEM certificate for a key id; refetches Google's certs (at most every 5 min) when the id is new. */
	private static function cert( $kid ) {
		$certs = self::certs( false );
		if ( ! isset( $certs[ $kid ] ) && ! get_transient( self::CERTS_KEY . '_lock' ) ) {
			set_transient( self::CERTS_KEY . '_lock', 1, 5 * MINUTE_IN_SECONDS );
			$certs = self::certs( true );
		}
		return isset( $certs[ $kid ] ) ? (string) $certs[ $kid ] : '';
	}

	private static function certs( $force ) {
		$certs = $force ? false : get_transient( self::CERTS_KEY );
		if ( is_array( $certs ) ) {
			return $certs;
		}
		$res = wp_remote_get( self::CERTS_URL, array( 'timeout' => 8 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return array();
		}
		$certs = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $certs ) || ! $certs ) {
			return array();
		}
		$ttl = 6 * HOUR_IN_SECONDS;
		if ( preg_match( '/max-age=(\d+)/', (string) wp_remote_retrieve_header( $res, 'cache-control' ), $m ) ) {
			$ttl = max( 5 * MINUTE_IN_SECONDS, min( DAY_IN_SECONDS, (int) $m[1] ) );
		}
		set_transient( self::CERTS_KEY, $certs, $ttl );
		return $certs;
	}

	private static function b64url_decode( $data ) {
		$data = strtr( (string) $data, '-_', '+/' );
		$pad  = strlen( $data ) % 4;
		if ( $pad ) {
			$data .= str_repeat( '=', 4 - $pad );
		}
		return (string) base64_decode( $data, true );
	}
}

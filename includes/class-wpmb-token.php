<?php
/**
 * Signed member token kept in the visitor's browser (cookie or sessionStorage).
 * It carries no email address, only a short hash, an expiry and a version.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Token {

	private static function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|wp-pro-member' );
	}

	public static function version() {
		return (int) get_option( 'wppm_token_version', 1 );
	}

	/** Invalidate every member session issued so far. */
	public static function reset_all() {
		update_option( 'wppm_token_version', self::version() + 1, false );
	}

	public static function make( $email, $ttl, $name = '' ) {
		$payload = array(
			'h' => substr( hash( 'sha256', strtolower( $email ) ), 0, 16 ),
			'x' => time() + (int) $ttl,
			'v' => self::version(),
		);
		if ( '' !== $name ) {
			$payload['n'] = mb_substr( $name, 0, 60 );
		}
		$body = self::b64( wp_json_encode( $payload ) );
		return $body . '.' . self::b64( hash_hmac( 'sha256', $body, self::key(), true ) );
	}

	/** @return array|false Payload when valid. */
	public static function verify( $token ) {
		if ( ! is_string( $token ) || false === strpos( $token, '.' ) || strlen( $token ) > 600 ) {
			return false;
		}
		list( $body, $sig ) = explode( '.', $token, 2 );
		$expected = self::b64( hash_hmac( 'sha256', $body, self::key(), true ) );
		if ( ! hash_equals( $expected, $sig ) ) {
			return false;
		}
		$payload = json_decode( self::unb64( $body ), true );
		if ( ! is_array( $payload ) || empty( $payload['x'] ) || (int) $payload['x'] < time() ) {
			return false;
		}
		if ( (int) ( $payload['v'] ?? 0 ) !== self::version() ) {
			return false;
		}
		return $payload;
	}

	private static function b64( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	private static function unb64( $data ) {
		return (string) base64_decode( strtr( $data, '-_', '+/' ) );
	}
}

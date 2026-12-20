<?php
/**
 * Settings storage, defaults, translation (WPML / Polylang) and placeholders.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Settings {

	const OPTION = 'wppm_settings';
	const STRING_CONTEXT = 'WP Pro Member';

	/** Keys whose text can be translated per language. */
	const TRANSLATABLE = array(
		'heading',
		'message',
		'code_label',
		'book_text',
		'book_subtext',
		'code_note',
		'member_button',
		'welcome_text',
		'welcome_fallback',
		'email_name_fallback',
		'copied_text',
		'email_subject',
		'email_heading',
		'email_body',
		'email_footer',
		'google_divider',
		'google_consent',
		'google_error',
	);

	private static $cache = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_polylang_strings' ) );
	}

	public static function defaults() {
		return array(
			// Member offer.
			'discount_code'   => '',
			'booking_url'     => '',
			'booking_target'  => '_self',

			// Thank-you panel.
			'heading'         => 'Thank You for Subscribing',
			'message'         => 'You’re now subscribed to receive news and special offers from {site_name}.',
			'code_label'      => 'Promo code',
			'book_text'       => 'BOOK NOW',
			'book_subtext'    => 'with promo code',
			'code_note'       => 'We’ve also sent this promo code to your email. You can use it until it expires.',
			'copied_text'     => 'Copied!',
			'member_button'   => 'View Member Code',

			// Welcome text (shortcode / Elementor widget).
			'welcome_text'     => 'Welcome, {guest_name}',
			'welcome_fallback' => 'Valued Guest',

			// Promo code autofill.
			'promo_selector'  => 'input[name="accesscode"]',
			'promo_param'     => 'accesscode',

			// Member session.
			'session_mode'    => 'hours', // session | tab | hours.
			'session_hours'   => 168,

			// Email.
			'email_enabled'   => 1,
			'email_subject'   => 'Welcome to {site_name} – your member code inside',
			'email_heading'   => 'Thank you for subscribing',
			'email_name_fallback' => 'Guest',
			'email_body'      => self::default_email_body(),
			'email_footer'    => 'You are receiving this email because {email} subscribed to news from {site_name}.',
			'email_logo'      => '',
			'email_accent'    => '#B39C62',
			'email_bg'        => '#F4F1EA',
			'email_from_name' => '',
			'email_from'      => '',

			// Sign in with Google.
			'google_enabled'   => 0,
			'google_client_id' => '',
			'google_theme'     => 'outline',      // outline | filled_blue | filled_black.
			'google_shape'     => 'pill',         // rectangular | pill.
			'google_text'      => 'signup_with',  // signup_with | continue_with | signin_with.
			'google_divider'   => 'or',
			'google_consent'   => 'By continuing with Google you agree to receive news and special offers from {site_name}.',
			'google_error'     => 'Google sign-in didn’t work. Please try again or use the form.',
		);
	}

	public static function default_email_body() {
		return "<p>Dear {guest_name},</p>\n"
			. "<p>Thank you for joining the {site_name} family. As a member, you will be the first to hear about our news, seasonal offers and exclusive member rates.</p>\n"
			. "<p>Here is your member promo code. Enter it when you book directly on our website to enjoy your member benefit:</p>\n"
			. "{code_box}\n"
			. "{book_button}\n"
			. "<p>We look forward to welcoming you soon.</p>\n"
			. "<p>Warm regards,<br>{site_name}</p>";
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Get one setting, translated to $lang when it is a translatable string.
	 */
	public static function get( $key, $lang = null ) {
		$all   = self::all();
		$value = isset( $all[ $key ] ) ? $all[ $key ] : '';
		if ( in_array( $key, self::TRANSLATABLE, true ) ) {
			$value = self::translate( $key, $value, $lang );
		}
		return $value;
	}

	/** Member offer is active only when both a code and a booking link are set. */
	public static function has_code() {
		$all = self::all();
		return '' !== trim( (string) $all['discount_code'] ) && '' !== trim( (string) $all['booking_url'] );
	}

	public static function booking_url() {
		$all = self::all();
		$url = str_replace( array( '{code}', '[promocode]' ), rawurlencode( trim( $all['discount_code'] ) ), trim( $all['booking_url'] ) );
		return esc_url_raw( $url );
	}

	/** Seconds the server accepts a member token. Browser-side expiry is set separately. */
	public static function token_ttl() {
		$all = self::all();
		if ( 'hours' === $all['session_mode'] ) {
			return max( 1, min( 168, (int) $all['session_hours'] ) ) * HOUR_IN_SECONDS;
		}
		return WEEK_IN_SECONDS;
	}

	/* ---------- Language ---------- */

	public static function current_lang() {
		$lang = apply_filters( 'wpml_current_language', null );
		if ( ! $lang && function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language();
		}
		if ( ! $lang ) {
			$lang = substr( get_locale(), 0, 2 );
		}
		return sanitize_key( $lang );
	}

	public static function translate( $key, $value, $lang = null ) {
		if ( '' === $value || null === $value ) {
			return $value;
		}
		if ( has_filter( 'wpml_translate_single_string' ) ) {
			return apply_filters( 'wpml_translate_single_string', $value, self::STRING_CONTEXT, 'wppm_' . $key, $lang ? $lang : null );
		}
		if ( function_exists( 'pll_translate_string' ) ) {
			return pll_translate_string( $value, $lang ? $lang : pll_current_language() );
		}
		return $value;
	}

	/** Called after save so WPML String Translation lists the strings. */
	public static function register_wpml_strings( $settings ) {
		foreach ( self::TRANSLATABLE as $key ) {
			if ( isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) {
				do_action( 'wpml_register_single_string', self::STRING_CONTEXT, 'wppm_' . $key, $settings[ $key ] );
			}
		}
	}

	public static function register_polylang_strings() {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		$all = self::all();
		foreach ( self::TRANSLATABLE as $key ) {
			if ( ! empty( $all[ $key ] ) ) {
				pll_register_string( 'wppm_' . $key, $all[ $key ], self::STRING_CONTEXT, false !== strpos( $key, 'body' ) );
			}
		}
	}

	/* ---------- Placeholders ---------- */

	public static function replace( $text, $vars = array() ) {
		$all  = self::all();
		$vars = wp_parse_args(
			$vars,
			array(
				'site_name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'site_url'     => home_url( '/' ),
				'code'         => trim( $all['discount_code'] ),
				'booking_link' => self::booking_url(),
				'email'        => '',
				'guest_name'   => '',
			)
		);
		$vars['name'] = $vars['guest_name'];
		// Placeholders pasted from the help text may arrive wrapped in <code>.
		$text = preg_replace( '#<code>\s*(\{[a-z_]+\})\s*</code>#i', '$1', (string) $text );
		foreach ( $vars as $k => $v ) {
			$text = str_replace( '{' . $k . '}', (string) $v, (string) $text );
		}
		return $text;
	}

	/* ---------- Sanitizing ---------- */

	public static function sanitize( $input ) {
		$current = self::all();
		$input   = is_array( $input ) ? wp_unslash( $input ) : array();
		$out     = $current;

		$text_keys = array( 'discount_code', 'heading', 'code_label', 'book_text', 'book_subtext', 'copied_text', 'member_button', 'welcome_text', 'welcome_fallback', 'email_subject', 'email_heading', 'email_name_fallback', 'email_from_name', 'promo_selector', 'google_divider', 'google_error' );
		foreach ( $text_keys as $k ) {
			if ( array_key_exists( $k, $input ) ) {
				$out[ $k ] = sanitize_text_field( $input[ $k ] );
			}
		}
		foreach ( array( 'message', 'code_note', 'email_body', 'email_footer', 'google_consent' ) as $k ) {
			if ( array_key_exists( $k, $input ) ) {
				$out[ $k ] = wp_kses_post( $input[ $k ] );
			}
		}
		if ( array_key_exists( 'booking_url', $input ) ) {
			// Keep the {code} placeholder intact through esc_url_raw.
			$raw                = str_replace( array( '{code}', '[promocode]' ), 'WPPMCODEPLACEHOLDER', trim( $input['booking_url'] ) );
			$out['booking_url'] = str_replace( 'WPPMCODEPLACEHOLDER', '{code}', esc_url_raw( $raw ) );
		}
		if ( array_key_exists( 'promo_param', $input ) ) {
			$out['promo_param'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['promo_param'] );
		}
		if ( array_key_exists( 'booking_target', $input ) ) {
			$out['booking_target'] = '_blank' === $input['booking_target'] ? '_blank' : '_self';
		}
		if ( array_key_exists( 'session_mode', $input ) ) {
			$out['session_mode'] = in_array( $input['session_mode'], array( 'session', 'tab', 'hours' ), true ) ? $input['session_mode'] : 'hours';
		}
		if ( array_key_exists( 'session_hours', $input ) ) {
			$out['session_hours'] = max( 1, min( 168, absint( $input['session_hours'] ) ) );
		}
		if ( isset( $input['_tab'] ) && 'email' === $input['_tab'] ) {
			$out['email_enabled'] = empty( $input['email_enabled'] ) ? 0 : 1;
		}
		if ( ( isset( $input['_tab'] ) && 'google' === $input['_tab'] ) || ( ! empty( $input['_import'] ) && array_key_exists( 'google_enabled', $input ) ) ) {
			$out['google_enabled'] = empty( $input['google_enabled'] ) ? 0 : 1;
		}
		if ( array_key_exists( 'google_client_id', $input ) ) {
			$out['google_client_id'] = preg_replace( '/[^A-Za-z0-9._\-]/', '', trim( (string) $input['google_client_id'] ) );
		}
		$choices = array(
			'google_theme' => array( 'outline', 'filled_blue', 'filled_black' ),
			'google_shape' => array( 'pill', 'rectangular' ),
			'google_text'  => array( 'signup_with', 'continue_with', 'signin_with' ),
		);
		foreach ( $choices as $k => $allowed ) {
			if ( array_key_exists( $k, $input ) ) {
				$out[ $k ] = in_array( $input[ $k ], $allowed, true ) ? $input[ $k ] : $allowed[0];
			}
		}
		if ( array_key_exists( 'email_logo', $input ) ) {
			$out['email_logo'] = esc_url_raw( $input['email_logo'] );
		}
		if ( array_key_exists( 'email_from', $input ) ) {
			$out['email_from'] = sanitize_email( $input['email_from'] );
		}
		foreach ( array( 'email_accent', 'email_bg' ) as $k ) {
			if ( array_key_exists( $k, $input ) ) {
				$color     = sanitize_hex_color( $input[ $k ] );
				$out[ $k ] = $color ? $color : $current[ $k ];
			}
		}

		self::register_wpml_strings( $out );
		self::$cache = null;
		return $out;
	}
}

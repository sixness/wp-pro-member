<?php
/**
 * REST endpoint the browser uses to show the member panel again on later visits.
 * POST /wp-json/wppm/v1/member  { token, lang }
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Rest {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			'wppm/v1',
			'/member',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'member' ),
				'args'                => array(
					'token' => array(
						'type'     => 'string',
						'required' => true,
					),
					'lang'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	public static function member( WP_REST_Request $request ) {
		nocache_headers();
		$lang = sanitize_key( $request->get_param( 'lang' ) );
		if ( $lang && has_action( 'wpml_switch_language' ) ) {
			do_action( 'wpml_switch_language', $lang );
		}

		if ( ! WPMB_Settings::has_code() ) {
			return self::reply( array( 'valid' => false, 'reason' => 'no_offer' ) );
		}
		$payload = WPMB_Token::verify( (string) $request->get_param( 'token' ) );
		if ( ! $payload ) {
			return self::reply( array( 'valid' => false, 'reason' => 'expired' ) );
		}
		return self::reply(
			array(
				'valid' => true,
				'panel' => WPMB_Frontend::panel_data( $lang ? $lang : null, true, isset( $payload['n'] ) ? (string) $payload['n'] : '' ),
			)
		);
	}

	private static function reply( $data ) {
		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}
}

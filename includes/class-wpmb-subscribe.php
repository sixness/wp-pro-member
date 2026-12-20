<?php
/**
 * One place that turns a verified email into a subscriber: used by the Elementor form
 * action and by Sign in with Google.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Subscribe {

	/**
	 * Save the subscriber, make the member token, send the email and build the panel data.
	 *
	 * @param string     $email     Valid email address.
	 * @param string     $name      Guest name (may be empty).
	 * @param string     $lang      Language code.
	 * @param string     $form_name Form name for the Subscribers list.
	 * @param string     $source    Page URL the guest subscribed on.
	 * @param string     $via       'form' or 'google'.
	 * @param mixed|null $record    Elementor form record (form only).
	 * @return array Data the browser needs (same shape for form and Google).
	 */
	public static function process( $email, $name, $lang, $form_name, $source, $via = 'form', $record = null ) {
		if ( has_action( 'wpml_switch_language' ) ) {
			do_action( 'wpml_switch_language', $lang );
		}

		$has_code = WPMB_Settings::has_code();
		$code     = $has_code ? trim( WPMB_Settings::get( 'discount_code' ) ) : '';

		WPMB_DB::upsert( $email, $lang, (string) $form_name, (string) $source, $code, $name, $via );

		$response = array(
			'hasCode' => $has_code,
			'panel'   => WPMB_Frontend::panel_data( $lang, $has_code, $name ),
		);

		if ( $has_code ) {
			$s                   = WPMB_Settings::all();
			$response['token']   = WPMB_Token::make( $email, WPMB_Settings::token_ttl(), $name );
			$response['mode']    = $s['session_mode'];
			$response['hours']   = (int) $s['session_hours'];
			$response['emailed'] = (bool) WPMB_Mailer::send( $email, $lang, false, $name );
		}

		/**
		 * A guest subscribed.
		 *
		 * @param string     $email
		 * @param string     $lang
		 * @param bool       $has_code
		 * @param mixed|null $record Elementor form record, or null for Sign in with Google.
		 * @param string     $via    'form' or 'google'.
		 */
		do_action( 'wppm_subscribed', $email, $lang, $has_code, $record, $via );

		return $response;
	}
}

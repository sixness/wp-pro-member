<?php
/**
 * Member welcome email (HTML, table layout for email clients).
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Mailer {

	/**
	 * Send the member code email. Returns true on success.
	 */
	public static function send( $email, $lang = null, $force = false, $name = '' ) {
		if ( ! WPMB_Settings::has_code() || ! WPMB_Settings::get( 'email_enabled' ) ) {
			return false;
		}
		// Don't resend to the same address within 10 minutes (double clicks, refresh).
		$lock = 'wppm_sent_' . md5( strtolower( $email ) );
		if ( ! $force && get_transient( $lock ) ) {
			return false;
		}

		$vars    = array( 'email' => $email, 'guest_name' => self::guest_name( $name, $lang ) );
		$subject = WPMB_Settings::replace( WPMB_Settings::get( 'email_subject', $lang ), $vars );
		$html    = self::render( $email, $lang, $name );

		$headers   = array( 'Content-Type: text/html; charset=UTF-8' );
		$from      = WPMB_Settings::get( 'email_from' );
		$from_name = WPMB_Settings::get( 'email_from_name' );
		if ( $from ) {
			$headers[] = 'From: ' . ( $from_name ? $from_name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) . ' <' . $from . '>';
		}

		$sent = wp_mail( $email, wp_specialchars_decode( $subject, ENT_QUOTES ), $html, $headers );
		if ( $sent ) {
			set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
		}
		return $sent;
	}

	public static function guest_name( $name, $lang = null ) {
		$name = trim( (string) $name );
		return '' !== $name ? $name : WPMB_Settings::get( 'email_name_fallback', $lang );
	}

	public static function render( $email, $lang = null, $name = '' ) {
		$s        = WPMB_Settings::all();
		$accent   = $s['email_accent'] ? $s['email_accent'] : '#B39C62';
		$bg       = $s['email_bg'] ? $s['email_bg'] : '#F4F1EA';
		$site     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$code     = trim( $s['discount_code'] );
		$book_url = WPMB_Settings::booking_url();
		$vars     = array(
			'email'      => $email,
			'guest_name' => esc_html( self::guest_name( $name, $lang ) ),
		);

		$code_box = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:24px auto 8px;">'
			. '<tr><td align="center" style="font-family:Arial,Helvetica,sans-serif;font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#7a7268;padding-bottom:8px;">' . esc_html( WPMB_Settings::get( 'code_label', $lang ) ) . '</td></tr>'
			. '<tr><td align="center" style="border:2px dashed ' . esc_attr( $accent ) . ';padding:14px 32px;font-family:Georgia,\'Times New Roman\',serif;font-size:34px;letter-spacing:8px;color:#1f2a22;font-weight:bold;">' . esc_html( $code ) . '</td></tr>'
			. '</table>';

		$book_button = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:20px auto 28px;">'
			. '<tr><td align="center" bgcolor="' . esc_attr( $accent ) . '" style="border-radius:40px;">'
			. '<a href="' . esc_url( $book_url ) . '" target="_blank" style="display:inline-block;padding:14px 44px;font-family:Arial,Helvetica,sans-serif;color:#ffffff;text-decoration:none;border-radius:40px;line-height:1.25;">'
			. '<span style="font-size:18px;letter-spacing:1px;font-weight:bold;">' . esc_html( WPMB_Settings::get( 'book_text', $lang ) ) . '</span><br>'
			. '<span style="font-size:13px;">' . esc_html( WPMB_Settings::get( 'book_subtext', $lang ) ) . '</span>'
			. '</a></td></tr></table>';

		$body = wpautop( WPMB_Settings::get( 'email_body', $lang ) );
		$body = WPMB_Settings::replace( $body, $vars );
		// Inline paragraph styling for email clients.
		$body = str_replace( '<p>', '<p style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#3d3a35;">', $body );
		$body = preg_replace( '#<p[^>]*>\s*\{code_box\}\s*</p>#', '{code_box}', $body );
		$body = preg_replace( '#<p[^>]*>\s*\{book_button\}\s*</p>#', '{book_button}', $body );
		$body = str_replace( array( '{code_box}', '{book_button}' ), array( $code_box, $book_button ), $body );

		$heading = WPMB_Settings::replace( WPMB_Settings::get( 'email_heading', $lang ), $vars );
		$footer  = WPMB_Settings::replace( WPMB_Settings::get( 'email_footer', $lang ), $vars );

		if ( ! empty( $s['email_logo'] ) ) {
			$brand = '<img src="' . esc_url( $s['email_logo'] ) . '" alt="' . esc_attr( $site ) . '" style="max-width:200px;max-height:90px;height:auto;border:0;display:inline-block;">';
		} else {
			$brand = '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:26px;color:#ffffff;letter-spacing:1px;">' . esc_html( $site ) . '</span>';
		}

		ob_start();
		?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $lang ? $lang : 'en' ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $heading ); ?></title>
</head>
<body style="margin:0;padding:0;background:<?php echo esc_attr( $bg ); ?>;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?php echo esc_html( WPMB_Settings::get( 'code_label', $lang ) . ': ' . $code ); ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:<?php echo esc_attr( $bg ); ?>;">
	<tr><td align="center" style="padding:32px 12px;">
		<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;">
			<tr><td align="center" style="background:#1d3a2b;padding:32px 24px;"><?php echo $brand; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><td style="height:4px;background:<?php echo esc_attr( $accent ); ?>;font-size:0;line-height:0;">&nbsp;</td></tr>
			<tr><td style="padding:40px 44px 16px;">
				<h1 style="margin:0 0 20px;font-family:Georgia,'Times New Roman',serif;font-weight:normal;font-size:28px;line-height:1.3;color:#1f2a22;text-align:center;"><?php echo esc_html( $heading ); ?></h1>
				<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</td></tr>
			<tr><td style="padding:20px 44px 32px;border-top:1px solid #eee7da;">
				<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6;color:#9a9288;text-align:center;"><?php echo wp_kses_post( $footer ); ?><br><a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:<?php echo esc_attr( $accent ); ?>;text-decoration:none;"><?php echo esc_html( preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) ) ); ?></a></p>
			</td></tr>
		</table>
	</td></tr>
</table>
</body>
</html>
		<?php
		return ob_get_clean();
	}
}

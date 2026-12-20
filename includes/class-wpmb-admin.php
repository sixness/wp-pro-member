<?php
/**
 * Admin screens: settings tabs, email preview/test, subscribers list and CSV export.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Admin {

	const SLUG = 'wp-pro-member';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wpmb_export', array( __CLASS__, 'export_csv' ) );
		add_action( 'admin_post_wpmb_delete', array( __CLASS__, 'delete_row' ) );
		add_action( 'admin_post_wpmb_preview', array( __CLASS__, 'preview_email' ) );
		add_action( 'admin_post_wpmb_test', array( __CLASS__, 'test_email' ) );
		add_action( 'admin_post_wpmb_reset', array( __CLASS__, 'reset_sessions' ) );
		add_action( 'admin_post_wpmb_export_settings', array( __CLASS__, 'export_settings' ) );
		add_action( 'admin_post_wpmb_import_settings', array( __CLASS__, 'import_settings' ) );
	}

	public static function menu() {
		add_menu_page( 'WP Pro Member', 'WP Pro Member', 'manage_options', self::SLUG, array( __CLASS__, 'page' ), 'dashicons-tickets-alt', 58 );
	}

	public static function register() {
		register_setting(
			'wppm_settings_group',
			WPMB_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'WPMB_Settings', 'sanitize' ),
			)
		);
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wpmb-admin', WPMB_URL . 'assets/admin.css', array(), WPMB_VERSION );
	}

	private static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = array(
			'offer'       => __( 'Member Offer', 'wp-pro-member' ),
			'panel'       => __( 'Thank-you & Button', 'wp-pro-member' ),
			'email'       => __( 'Email', 'wp-pro-member' ),
			'google'      => __( 'Sign in with Google', 'wp-pro-member' ),
			'subscribers' => __( 'Subscribers', 'wp-pro-member' ),
			'tools'       => __( 'Import / Export', 'wp-pro-member' ),
		);
		$tab = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'offer'; // phpcs:ignore WordPress.Security.NonceVerification
		$s   = WPMB_Settings::all();
		$n   = WPMB_Settings::OPTION;
		?>
		<div class="wrap wppm-wrap">
			<h1 class="wppm-title"><span class="dashicons dashicons-tickets-alt"></span> WP Pro Member <span class="wppm-ver">v<?php echo esc_html( WPMB_VERSION ); ?></span></h1>
			<?php self::notices(); ?>
			<div class="wppm-status <?php echo WPMB_Settings::has_code() ? 'is-on' : 'is-off'; ?>">
				<?php if ( WPMB_Settings::has_code() ) : ?>
					<strong><?php esc_html_e( 'Member offer is ON', 'wp-pro-member' ); ?></strong> — <?php esc_html_e( 'subscribers see the code + Book Now button, receive the email, and the Subscribe button becomes', 'wp-pro-member' ); ?> “<?php echo esc_html( $s['member_button'] ); ?>”.
				<?php else : ?>
					<strong><?php esc_html_e( 'Member offer is OFF', 'wp-pro-member' ); ?></strong> — <?php esc_html_e( 'subscribers see the thank-you message only. Add a discount code and a booking link to turn it on.', 'wp-pro-member' ); ?>
				<?php endif; ?>
			</div>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'tab' => $key ) ) ); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( 'subscribers' === $tab ) : ?>
				<?php self::subscribers_tab(); ?>
			<?php elseif ( 'tools' === $tab ) : ?>
				<?php self::tools_tab(); ?>
			<?php else : ?>
			<form method="post" action="options.php" class="wppm-form">
				<?php settings_fields( 'wppm_settings_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( $n ); ?>[_tab]" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
				<?php if ( 'offer' === $tab ) : ?>
					<tr>
						<th scope="row"><label for="wppm-code"><?php esc_html_e( 'Discount code', 'wp-pro-member' ); ?></label></th>
						<td><input id="wppm-code" type="text" class="regular-text wppm-code-input" name="<?php echo esc_attr( $n ); ?>[discount_code]" value="<?php echo esc_attr( $s['discount_code'] ); ?>" placeholder="MEMBER">
						<p class="description"><?php esc_html_e( 'Leave empty to show only the thank-you message (no code, no email, button text unchanged).', 'wp-pro-member' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="wppm-url"><?php esc_html_e( 'Booking link', 'wp-pro-member' ); ?></label></th>
						<td><input id="wppm-url" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[booking_url]" value="<?php echo esc_attr( $s['booking_url'] ); ?>" placeholder="https://booking.example.com/?promo={code}">
						<p class="description"><?php echo wp_kses_post( __( 'Used by the <strong>Book Now</strong> button and the email. Put <code>{code}</code> or <code>[promocode]</code> where the booking engine expects the promo code, e.g. <code>&amp;accesscode=[promocode]</code>.', 'wp-pro-member' ) ); ?></p>
						<input type="hidden" name="<?php echo esc_attr( $n ); ?>[booking_target]" value="_self">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[booking_target]" value="_blank" <?php checked( '_blank', $s['booking_target'] ); ?>> <?php esc_html_e( 'Open in a new tab', 'wp-pro-member' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Keep member session', 'wp-pro-member' ); ?></th>
						<td>
							<fieldset class="wppm-session">
								<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[session_mode]" value="session" <?php checked( 'session', $s['session_mode'] ); ?>> <?php esc_html_e( 'One browsing session (until the browser is closed)', 'wp-pro-member' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[session_mode]" value="tab" <?php checked( 'tab', $s['session_mode'] ); ?>> <?php esc_html_e( 'Until the tab is closed', 'wp-pro-member' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[session_mode]" value="hours" <?php checked( 'hours', $s['session_mode'] ); ?>> <?php esc_html_e( 'For', 'wp-pro-member' ); ?>
								<input type="number" min="1" max="168" step="1" class="small-text" name="<?php echo esc_attr( $n ); ?>[session_hours]" value="<?php echo esc_attr( $s['session_hours'] ); ?>"> <?php esc_html_e( 'hours (max 168 = 1 week)', 'wp-pro-member' ); ?></label>
								<p class="description"><?php esc_html_e( 'While the session lasts, the Subscribe button shows the member label and the popup opens straight to the member code.', 'wp-pro-member' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr><th colspan="2"><h2 class="wppm-sub"><?php esc_html_e( 'Use the member code across the site', 'wp-pro-member' ); ?></h2></th></tr>
					<tr>
						<th scope="row"><label for="wppm-promo-sel"><?php esc_html_e( 'Promo Code fields', 'wp-pro-member' ); ?></label></th>
						<td><input id="wppm-promo-sel" type="text" class="large-text code" name="<?php echo esc_attr( $n ); ?>[promo_selector]" value="<?php echo esc_attr( $s['promo_selector'] ); ?>">
						<p class="description"><?php echo wp_kses_post( __( 'For members, these fields are filled with the code (if the guest left them empty). Default <code>input[name="accesscode"]</code> = the Promo Code field of the Travelanium reservation form. Separate several selectors with commas.', 'wp-pro-member' ) ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="wppm-promo-param"><?php esc_html_e( 'Promo parameter for links', 'wp-pro-member' ); ?></label></th>
						<td><input id="wppm-promo-param" type="text" class="regular-text code" name="<?php echo esc_attr( $n ); ?>[promo_param]" value="<?php echo esc_attr( $s['promo_param'] ); ?>">
						<p class="description"><?php echo wp_kses_post( __( 'Add the CSS class <code>wp-pro-member</code> to any Book Now button or link (Elementor: Advanced → CSS Classes). For members its link gets <code>&amp;accesscode=CODE</code> added.', 'wp-pro-member' ) ); ?></p></td>
					</tr>
				<?php elseif ( 'panel' === $tab ) : ?>
					<?php
					self::text_row( 'heading', __( 'Thank-you heading', 'wp-pro-member' ), $s );
					self::textarea_row( 'message', __( 'Thank-you message', 'wp-pro-member' ), $s, __( 'Shown in both cases (with or without a code). Placeholders: {site_name}', 'wp-pro-member' ) );
					?>
					<tr><th colspan="2"><h2 class="wppm-sub"><?php esc_html_e( 'Shown only when a discount code is set', 'wp-pro-member' ); ?></h2></th></tr>
					<?php
					self::text_row( 'code_label', __( 'Code label', 'wp-pro-member' ), $s );
					self::text_row( 'book_text', __( 'Book button – line 1', 'wp-pro-member' ), $s );
					self::text_row( 'book_subtext', __( 'Book button – line 2', 'wp-pro-member' ), $s );
					self::textarea_row( 'code_note', __( 'Note under the button', 'wp-pro-member' ), $s, __( 'Small text below Book Now. Leave empty to hide. Placeholders: {site_name}', 'wp-pro-member' ) );
					self::text_row( 'copied_text', __( '“Copied” message', 'wp-pro-member' ), $s, __( 'Visitors can click the code to copy it.', 'wp-pro-member' ) );
					self::text_row( 'member_button', __( 'Subscribe button becomes', 'wp-pro-member' ), $s, __( 'New text of every button that opens the subscribe popup (and any element with class wppm-trigger).', 'wp-pro-member' ) );
					?>
					<tr><th colspan="2"><h2 class="wppm-sub"><?php esc_html_e( 'Member welcome text', 'wp-pro-member' ); ?></h2></th></tr>
					<?php
					self::text_row( 'welcome_text', __( 'Welcome text', 'wp-pro-member' ), $s, __( '{guest_name} = the Name from the subscribe form.', 'wp-pro-member' ) );
					self::text_row( 'welcome_fallback', __( 'Name when the form has no Name', 'wp-pro-member' ), $s );
					?>
					<tr><td colspan="2"><p class="description"><?php echo wp_kses_post( __( 'Shown to members only. Elementor: add the <strong>Member Welcome</strong> widget (icon, colors and fonts in its Style tab). Anywhere else: <code>[wp_pro_member_welcome]</code> — options: <code>text="Welcome, {guest_name}" fallback="Valued Guest" icon="fas fa-user-circle" link="#"</code>.', 'wp-pro-member' ) ); ?></p></td></tr>
					<?php if ( has_filter( 'wpml_translate_single_string' ) ) : ?>
						<tr><td colspan="2"><p class="description"><?php echo wp_kses_post( __( 'Translate these texts in <strong>WPML → String Translation</strong>, domain “WP Pro Member”.', 'wp-pro-member' ) ); ?></p></td></tr>
					<?php endif; ?>
				<?php elseif ( 'google' === $tab ) : ?>
					<?php self::google_rows( $s ); ?>
				<?php elseif ( 'email' === $tab ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Send member email', 'wp-pro-member' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[email_enabled]" value="1" <?php checked( 1, (int) $s['email_enabled'] ); ?>> <?php esc_html_e( 'Email the discount code and booking link to new subscribers (only when a code is set)', 'wp-pro-member' ); ?></label></td>
					</tr>
					<?php
					self::text_row( 'email_from_name', __( 'From name', 'wp-pro-member' ), $s, __( 'Optional. Leave empty to use your SMTP plugin settings.', 'wp-pro-member' ) );
					self::text_row( 'email_from', __( 'From email', 'wp-pro-member' ), $s );
					self::text_row( 'email_subject', __( 'Subject', 'wp-pro-member' ), $s );
					self::text_row( 'email_heading', __( 'Heading', 'wp-pro-member' ), $s );
					self::text_row( 'email_name_fallback', __( 'Name when the form has no Name', 'wp-pro-member' ), $s, __( 'Used for {guest_name}, e.g. “Dear {guest_name},” → “Dear Guest,”.', 'wp-pro-member' ) );
					?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Body', 'wp-pro-member' ); ?></th>
						<td>
							<?php
							wp_editor(
								$s['email_body'],
								'wppm_email_body',
								array(
									'textarea_name' => $n . '[email_body]',
									'textarea_rows' => 14,
									'media_buttons' => false,
									'teeny'         => true,
								)
							);
							?>
							<p class="description"><?php echo wp_kses_post( __( 'Placeholders: <code>{code_box}</code> styled code, <code>{book_button}</code> Book Now button, <code>{code}</code>, <code>{booking_link}</code>, <code>{site_name}</code>, <code>{email}</code>, <code>{guest_name}</code>. Put <code>{code_box}</code> and <code>{book_button}</code> on their own lines.', 'wp-pro-member' ) ); ?></p>
						</td>
					</tr>
					<?php
					self::textarea_row( 'email_footer', __( 'Footer note', 'wp-pro-member' ), $s );
					self::text_row( 'email_logo', __( 'Logo image URL', 'wp-pro-member' ), $s, __( 'PNG or JPG (many email apps do not show SVG). Empty = site name in text.', 'wp-pro-member' ) );
					?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Colors', 'wp-pro-member' ); ?></th>
						<td>
							<label><?php esc_html_e( 'Accent', 'wp-pro-member' ); ?> <input type="color" name="<?php echo esc_attr( $n ); ?>[email_accent]" value="<?php echo esc_attr( $s['email_accent'] ); ?>"></label>
							&nbsp; <label><?php esc_html_e( 'Background', 'wp-pro-member' ); ?> <input type="color" name="<?php echo esc_attr( $n ); ?>[email_bg]" value="<?php echo esc_attr( $s['email_bg'] ); ?>"></label>
						</td>
					</tr>
				<?php endif; ?>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php if ( 'email' === $tab ) : ?>
				<div class="wppm-box">
					<h2><?php esc_html_e( 'Preview & test', 'wp-pro-member' ); ?></h2>
					<p><a class="button" target="_blank" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmb_preview' ), 'wpmb_preview' ) ); ?>"><?php esc_html_e( 'Preview email (saved settings)', 'wp-pro-member' ); ?></a></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wpmb_test">
						<?php wp_nonce_field( 'wpmb_test' ); ?>
						<input type="email" name="to" class="regular-text" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required>
						<button class="button button-secondary"><?php esc_html_e( 'Send test email', 'wp-pro-member' ); ?></button>
					</form>
				</div>
			<?php elseif ( 'offer' === $tab ) : ?>
				<div class="wppm-box">
					<h2><?php esc_html_e( 'Member sessions', 'wp-pro-member' ); ?></h2>
					<p><?php esc_html_e( 'End every member session now. Visitors will see the Subscribe button again.', 'wp-pro-member' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'End all member sessions?', 'wp-pro-member' ) ); ?>');">
						<input type="hidden" name="action" value="wpmb_reset">
						<?php wp_nonce_field( 'wpmb_reset' ); ?>
						<button class="button"><?php esc_html_e( 'Reset all member sessions', 'wp-pro-member' ); ?></button>
					</form>
				</div>
				<div class="wppm-box">
					<h2><?php esc_html_e( 'How to use', 'wp-pro-member' ); ?></h2>
					<ol>
						<li><?php esc_html_e( 'Edit the popup with your Elementor Form → Actions After Submit → add “WP Pro Member”.', 'wp-pro-member' ); ?></li>
						<li><?php esc_html_e( 'Any button that opens that popup is detected automatically. For other elements add the CSS class wppm-trigger.', 'wp-pro-member' ); ?></li>
						<li><?php esc_html_e( 'Style the panel in the form’s Style tab → “WP Pro Member Panel”.', 'wp-pro-member' ); ?></li>
						<li><?php esc_html_e( 'Optional: let guests join with one click in the “Sign in with Google” tab.', 'wp-pro-member' ); ?></li>
					</ol>
				</div>
			<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Rows of the "Sign in with Google" tab. */
	private static function google_rows( $s ) {
		$n      = WPMB_Settings::OPTION;
		$origin = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . wp_parse_url( home_url(), PHP_URL_HOST ) . ( wp_parse_url( home_url(), PHP_URL_PORT ) ? ':' . wp_parse_url( home_url(), PHP_URL_PORT ) : '' ) );
		$id_ok  = WPMB_Google::valid_client_id( $s['google_client_id'] );
		$select = function ( $key, $options ) use ( $s, $n ) {
			echo '<select name="' . esc_attr( $n . '[' . $key . ']' ) . '">';
			foreach ( $options as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '" ' . selected( $s[ $key ], $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		};
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Sign in with Google', 'wp-pro-member' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[google_enabled]" value="1" <?php checked( 1, (int) $s['google_enabled'] ); ?>> <?php esc_html_e( 'Show a “Sign up with Google” button in WP Pro Member forms', 'wp-pro-member' ); ?></label>
				<p class="description"><?php esc_html_e( 'Guests who use it are subscribed exactly like the form: same thank-you panel, member code, email and member session. Their Google name is used for {guest_name}.', 'wp-pro-member' ); ?></p>
				<?php if ( ! empty( $s['google_enabled'] ) && ! $id_ok ) : ?>
					<p class="wppm-warn"><?php esc_html_e( 'The button stays hidden until a valid Client ID is saved below.', 'wp-pro-member' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="wppm-gcid"><?php esc_html_e( 'Google Client ID', 'wp-pro-member' ); ?></label></th>
			<td><input id="wppm-gcid" type="text" class="large-text code" name="<?php echo esc_attr( $n ); ?>[google_client_id]" value="<?php echo esc_attr( $s['google_client_id'] ); ?>" placeholder="1234567890-abc123.apps.googleusercontent.com">
			<?php if ( '' !== $s['google_client_id'] && ! $id_ok ) : ?>
				<p class="wppm-warn"><?php esc_html_e( 'This does not look like a Web Client ID (it should end with .apps.googleusercontent.com).', 'wp-pro-member' ); ?></p>
			<?php endif; ?>
			<details class="wppm-howto"><summary><?php esc_html_e( 'How to get a Client ID (5 minutes)', 'wp-pro-member' ); ?></summary>
				<ol>
					<li><?php echo wp_kses_post( __( 'Open <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener">Google Cloud Console → Google Auth Platform → Clients</a> (create a project if asked).', 'wp-pro-member' ) ); ?></li>
					<li><?php esc_html_e( 'If asked, fill in Branding (app name = hotel name, support email, logo) and choose Audience “External”, then publish the app.', 'wp-pro-member' ); ?></li>
					<li><?php esc_html_e( 'Create client → Application type “Web application”.', 'wp-pro-member' ); ?></li>
					<li><?php esc_html_e( 'Authorized JavaScript origins: add', 'wp-pro-member' ); ?> <code><?php echo esc_html( $origin ); ?></code> <?php esc_html_e( '(add the www / non-www version too if the site opens on both). No redirect URI is needed.', 'wp-pro-member' ); ?></li>
					<li><?php esc_html_e( 'Copy the Client ID here and save. There is no secret to keep: the ID is public by design.', 'wp-pro-member' ); ?></li>
				</ol>
			</details></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button look', 'wp-pro-member' ); ?></th>
			<td class="wppm-inline">
				<label><?php esc_html_e( 'Theme', 'wp-pro-member' ); ?> <?php $select( 'google_theme', array( 'outline' => __( 'White (outline)', 'wp-pro-member' ), 'filled_blue' => __( 'Blue', 'wp-pro-member' ), 'filled_black' => __( 'Black', 'wp-pro-member' ) ) ); ?></label>
				<label><?php esc_html_e( 'Shape', 'wp-pro-member' ); ?> <?php $select( 'google_shape', array( 'pill' => __( 'Pill', 'wp-pro-member' ), 'rectangular' => __( 'Rectangle', 'wp-pro-member' ) ) ); ?></label>
				<label><?php esc_html_e( 'Text', 'wp-pro-member' ); ?> <?php $select( 'google_text', array( 'signup_with' => __( 'Sign up with Google', 'wp-pro-member' ), 'continue_with' => __( 'Continue with Google', 'wp-pro-member' ), 'signin_with' => __( 'Sign in with Google', 'wp-pro-member' ) ) ); ?></label>
				<p class="description"><?php esc_html_e( 'Google draws the button in the page language, so its text translates itself. Position and spacing are set per form in Elementor (form → Actions After Submit → WP Pro Member).', 'wp-pro-member' ); ?></p>
			</td>
		</tr>
		<?php
		self::text_row( 'google_divider', __( 'Divider text', 'wp-pro-member' ), $s, __( 'Shown between the Google button and the form. Leave empty to hide the divider.', 'wp-pro-member' ) );
		self::textarea_row( 'google_consent', __( 'Consent text', 'wp-pro-member' ), $s, __( 'Small text under the Google button. Guests who use Google skip the form and its checkboxes, so this text is their agreement. Placeholders: {site_name}. Leave empty to hide.', 'wp-pro-member' ) );
		self::text_row( 'google_error', __( 'Error message', 'wp-pro-member' ), $s );
		?>
		<tr><td colspan="2"><p class="description"><?php echo wp_kses_post( __( 'The Google button does not need the form’s checkboxes: the consent text under it is the guest’s agreement. If your site sends a <code>Cross-Origin-Opener-Policy</code> header, it must be <code>same-origin-allow-popups</code>; a Content-Security-Policy must allow <code>https://accounts.google.com/gsi/</code>.', 'wp-pro-member' ) ); ?></p></td></tr>
		<?php
	}

	private static function text_row( $key, $label, $s, $desc = '' ) {
		$n = WPMB_Settings::OPTION;
		printf(
			'<tr><th scope="row"><label for="wppm-%1$s">%2$s</label></th><td><input id="wppm-%1$s" type="text" class="regular-text" name="%3$s[%1$s]" value="%4$s">%5$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $n ),
			esc_attr( $s[ $key ] ),
			$desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : ''
		);
	}

	private static function textarea_row( $key, $label, $s, $desc = '' ) {
		$n = WPMB_Settings::OPTION;
		printf(
			'<tr><th scope="row"><label for="wppm-%1$s">%2$s</label></th><td><textarea id="wppm-%1$s" rows="3" class="large-text" name="%3$s[%1$s]">%4$s</textarea>%5$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $n ),
			esc_textarea( $s[ $key ] ),
			$desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : ''
		);
	}

	private static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification
		$map = array(
			'sent'    => array( 'success', __( 'Test email sent.', 'wp-pro-member' ) ),
			'notsent' => array( 'error', __( 'The test email could not be sent. Check that a discount code and booking link are set and your SMTP plugin works.', 'wp-pro-member' ) ),
			'reset'   => array( 'success', __( 'All member sessions were ended.', 'wp-pro-member' ) ),
			'deleted' => array( 'success', __( 'Subscriber deleted.', 'wp-pro-member' ) ),
			'imported'   => array( 'success', __( 'Settings imported.', 'wp-pro-member' ) ),
			'importfail' => array( 'error', __( 'Import failed: please use a settings file exported from WP Pro Member.', 'wp-pro-member' ) ),
		);
		if ( isset( $_GET['wppm_msg'], $map[ $_GET['wppm_msg'] ] ) ) {
			$m = $map[ sanitize_key( $_GET['wppm_msg'] ) ];
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $m[0] ), esc_html( $m[1] ) );
		}
		// phpcs:enable
	}

	/* ---------- Import / Export ---------- */

	private static function tools_tab() {
		?>
		<div class="wppm-box">
			<h2><?php esc_html_e( 'Export settings', 'wp-pro-member' ); ?></h2>
			<p><?php esc_html_e( 'Download all WP Pro Member settings (discount code, booking link, texts, session, email template and colors) as a JSON file. Subscribers are not included — use Subscribers → Export CSV for those.', 'wp-pro-member' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmb_export_settings' ), 'wpmb_export_settings' ) ); ?>"><?php esc_html_e( 'Download settings (.json)', 'wp-pro-member' ); ?></a></p>
		</div>
		<div class="wppm-box">
			<h2><?php esc_html_e( 'Import settings', 'wp-pro-member' ); ?></h2>
			<p><?php esc_html_e( 'Upload a .json file exported from WP Pro Member on any site, or paste its contents. Settings found in the file replace the current ones; anything missing keeps its current value.', 'wp-pro-member' ); ?></p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Replace the current settings with the imported ones?', 'wp-pro-member' ) ); ?>');">
				<input type="hidden" name="action" value="wpmb_import_settings">
				<?php wp_nonce_field( 'wpmb_import_settings' ); ?>
				<p><input type="file" name="wppm_file" accept=".json,application/json"></p>
				<p><textarea name="wppm_json" rows="6" class="large-text code" placeholder="<?php esc_attr_e( '…or paste the JSON here', 'wp-pro-member' ); ?>"></textarea></p>
				<p><label><input type="checkbox" name="skip_offer" value="1"> <?php esc_html_e( 'Keep this site’s discount code and booking link (import texts, session, email and design only)', 'wp-pro-member' ); ?></label></p>
				<p><button class="button button-primary"><?php esc_html_e( 'Import settings', 'wp-pro-member' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	public static function export_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_export_settings' ) ) {
			wp_die( 'Not allowed' );
		}
		$payload = array(
			'plugin'      => 'wp-pro-member',
			'version'     => WPMB_VERSION,
			'exported_at' => gmdate( 'c' ),
			'site'        => home_url( '/' ),
			'settings'    => array_intersect_key( WPMB_Settings::all(), WPMB_Settings::defaults() ),
		);
		$host = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) . str_replace( '/', '-', (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wp-pro-member-settings-' . $host . '-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function import_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_import_settings' ) ) {
			wp_die( 'Not allowed' );
		}
		$raw = '';
		if ( ! empty( $_FILES['wppm_file']['tmp_name'] ) && is_uploaded_file( $_FILES['wppm_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( (int) $_FILES['wppm_file']['size'] < 512 * KB_IN_BYTES ) {
				$raw = (string) file_get_contents( $_FILES['wppm_file']['tmp_name'] ); // phpcs:ignore
			}
		} elseif ( ! empty( $_POST['wppm_json'] ) ) {
			$raw = wp_unslash( $_POST['wppm_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per key below.
		}
		$data     = json_decode( trim( $raw ), true );
		$settings = ( is_array( $data ) && isset( $data['plugin'], $data['settings'] ) && 'wp-pro-member' === $data['plugin'] && is_array( $data['settings'] ) ) ? $data['settings'] : null;
		if ( ! $settings ) {
			wp_safe_redirect( self::url( array( 'tab' => 'tools', 'wppm_msg' => 'importfail' ) ) );
			exit;
		}
		$settings = array_intersect_key( $settings, WPMB_Settings::defaults() );
		if ( ! empty( $_POST['skip_offer'] ) ) {
			unset( $settings['discount_code'], $settings['booking_url'] );
		}
		if ( array_key_exists( 'email_enabled', $settings ) ) {
			$settings['_tab'] = 'email'; // lets sanitize() read the checkbox value.
		}
		$settings['_import'] = 1;
		// sanitize() merges with the current settings and registers WPML strings; save it once.
		remove_all_filters( 'sanitize_option_' . WPMB_Settings::OPTION );
		update_option( WPMB_Settings::OPTION, WPMB_Settings::sanitize( wp_slash( $settings ) ) );
		WPMB_Settings::flush_cache();
		wp_safe_redirect( self::url( array( 'tab' => 'tools', 'wppm_msg' => 'imported' ) ) );
		exit;
	}

	/* ---------- Subscribers ---------- */

	private static function subscribers_tab() {
		// phpcs:disable WordPress.Security.NonceVerification
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
		// phpcs:enable
		$per            = 50;
		list( $rows, $total ) = WPMB_DB::query( $search, $per, ( $paged - 1 ) * $per );
		$pages          = max( 1, (int) ceil( $total / $per ) );
		?>
		<div class="wppm-subs-head">
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<input type="hidden" name="tab" value="subscribers">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search email', 'wp-pro-member' ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'wp-pro-member' ); ?></button>
			</form>
			<span class="wppm-count"><?php echo esc_html( sprintf( _n( '%d subscriber', '%d subscribers', $total, 'wp-pro-member' ), $total ) ); ?></span>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmb_export' ), 'wpmb_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'wp-pro-member' ); ?></a>
		</div>
		<table class="widefat striped wppm-table">
			<thead><tr>
				<th><?php esc_html_e( 'Email', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Name', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Via', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Language', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Code sent', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Form', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Page', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Subscribed', 'wp-pro-member' ); ?></th>
				<th><?php esc_html_e( 'Times', 'wp-pro-member' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="10"><?php esc_html_e( 'No subscribers yet.', 'wp-pro-member' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $r->email ); ?></strong></td>
					<td><?php echo esc_html( isset( $r->name ) ? $r->name : '' ); ?></td>
					<td><?php echo ( isset( $r->via ) && 'google' === $r->via ) ? '<span class="wppm-via wppm-via--google">Google</span>' : '<span class="wppm-via">' . esc_html__( 'Form', 'wp-pro-member' ) . '</span>'; ?></td>
					<td><?php echo esc_html( strtoupper( $r->lang ) ); ?></td>
					<td><?php echo $r->code_sent ? '<code>' . esc_html( $r->code_sent ) . '</code>' : '—'; ?></td>
					<td><?php echo esc_html( $r->form_name ); ?></td>
					<td><?php echo $r->source_url ? '<a href="' . esc_url( $r->source_url ) . '" target="_blank">' . esc_html( wp_parse_url( $r->source_url, PHP_URL_PATH ) ) . '</a>' : ''; ?></td>
					<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' H:i', $r->created_at ) ); ?></td>
					<td><?php echo (int) $r->submit_count; ?></td>
					<td><a class="wppm-del" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpmb_delete&id=' . (int) $r->id ), 'wpmb_delete_' . (int) $r->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this subscriber?', 'wp-pro-member' ) ); ?>');"><?php esc_html_e( 'Delete', 'wp-pro-member' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				);
				?>
			</div></div>
		<?php endif; ?>
		<?php
	}

	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_export' ) ) {
			wp_die( 'Not allowed' );
		}
		$rows = WPMB_DB::all_rows();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wp-pro-member-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
		fputcsv( $out, array( 'email', 'name', 'via', 'language', 'code_sent', 'form', 'page', 'subscribed_at', 'last_submit_at', 'times' ) );
		foreach ( $rows as $r ) {
			fputcsv( $out, array( $r['email'], isset( $r['name'] ) ? $r['name'] : '', isset( $r['via'] ) ? $r['via'] : 'form', $r['lang'], $r['code_sent'], $r['form_name'], $r['source_url'], $r['created_at'], $r['updated_at'], $r['submit_count'] ) );
		}
		fclose( $out );
		exit;
	}

	public static function delete_row() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_delete_' . $id ) ) {
			wp_die( 'Not allowed' );
		}
		WPMB_DB::delete( $id );
		wp_safe_redirect( self::url( array( 'tab' => 'subscribers', 'wppm_msg' => 'deleted' ) ) );
		exit;
	}

	public static function preview_email() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_preview' ) ) {
			wp_die( 'Not allowed' );
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		echo WPMB_Mailer::render( 'guest@example.com', WPMB_Settings::current_lang() ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function test_email() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_test' ) ) {
			wp_die( 'Not allowed' );
		}
		$to   = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		$sent = is_email( $to ) && WPMB_Mailer::send( $to, null, true );
		wp_safe_redirect( self::url( array( 'tab' => 'email', 'wppm_msg' => $sent ? 'sent' : 'notsent' ) ) );
		exit;
	}

	public static function reset_sessions() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wpmb_reset' ) ) {
			wp_die( 'Not allowed' );
		}
		WPMB_Token::reset_all();
		wp_safe_redirect( self::url( array( 'tab' => 'offer', 'wppm_msg' => 'reset' ) ) );
		exit;
	}
}

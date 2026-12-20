<?php
/**
 * Plugin Name:       WP Pro Member
 * Plugin URI:        https://github.com/sixness/wp-pro-member
 * Update URI:        https://github.com/sixness/wp-pro-member
 * Description:       Elementor Pro Form add-on. Guests subscribe with the form or with Sign in with Google. After a visitor subscribes, the form is replaced by a thank-you panel — optionally with a member discount code and a "Book now" button — the code is emailed to the subscriber, and the Subscribe button turns into "View Member Code" for as long as you choose.
 * Version:           1.2.4
 * Last Updated:      2026-12-21
 * Author:            WP Pro Design
 * Author URI:        https://wpprodesign.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-pro-member
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMB_VERSION', '1.2.4' );
define( 'WPMB_UPDATED', '2026-12-21' );
define( 'WPMB_GITHUB_REPO', 'sixness/wp-pro-member' );
define( 'WPMB_BASENAME', plugin_basename( __FILE__ ) );
define( 'WPMB_FILE', __FILE__ );
define( 'WPMB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPMB_URL', plugin_dir_url( __FILE__ ) );
define( 'WPMB_ACTION', 'wp_pro_member' );

require_once WPMB_DIR . 'includes/class-wpmb-settings.php';
require_once WPMB_DIR . 'includes/class-wpmb-db.php';
require_once WPMB_DIR . 'includes/class-wpmb-token.php';
require_once WPMB_DIR . 'includes/class-wpmb-mailer.php';
require_once WPMB_DIR . 'includes/class-wpmb-subscribe.php';
require_once WPMB_DIR . 'includes/class-wpmb-google.php';
require_once WPMB_DIR . 'includes/class-wpmb-rest.php';
require_once WPMB_DIR . 'includes/class-wpmb-frontend.php';
require_once WPMB_DIR . 'includes/class-wpmb-admin.php';
require_once WPMB_DIR . 'includes/class-wpmb-updater.php';

WPMB_Updater::init();

register_activation_hook( __FILE__, array( 'WPMB_DB', 'install' ) );

add_action(
	'plugins_loaded',
	function () {
		WPMB_DB::maybe_upgrade();
		WPMB_Settings::init();
		WPMB_Rest::init();
		WPMB_Google::init();
		WPMB_Frontend::init();
		if ( is_admin() ) {
			WPMB_Admin::init();
		}
	}
);

/**
 * Register the "WP Pro Member" action in Elementor Pro forms (Elementor Pro 3.5+).
 */
add_action(
	'elementor_pro/forms/actions/register',
	function ( $registrar ) {
		require_once WPMB_DIR . 'includes/class-wpmb-form-action.php';
		$registrar->register( new WPMB_Form_Action() );
	}
);

/**
 * Admin notice when Elementor Pro is missing.
 */
add_action(
	'admin_notices',
	function () {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>WP Pro Member</strong> ' . esc_html__( 'needs Elementor Pro (Form widget) to work.', 'wp-pro-member' ) . '</p></div>';
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-member' ) ) . '">' . esc_html__( 'Settings', 'wp-pro-member' ) . '</a>' );
		return $links;
	}
);

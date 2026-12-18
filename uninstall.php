<?php
/**
 * Remove WP Pro Member data when the plugin is deleted from the Plugins screen.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
delete_option( 'wppm_settings' );
delete_option( 'wppm_db_version' );
delete_option( 'wppm_token_version' );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wppm_subscribers" ); // phpcs:ignore WordPress.DB

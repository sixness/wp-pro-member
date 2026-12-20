<?php
/**
 * Subscribers table.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_DB {

	const DB_VERSION = '3';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wppm_subscribers';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				email varchar(190) NOT NULL,
				name varchar(190) NOT NULL DEFAULT '',
				via varchar(20) NOT NULL DEFAULT 'form',
				lang varchar(20) NOT NULL DEFAULT '',
				form_name varchar(190) NOT NULL DEFAULT '',
				source_url text NULL,
				code_sent varchar(100) NOT NULL DEFAULT '',
				submit_count int(10) unsigned NOT NULL DEFAULT 1,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email),
				KEY created_at (created_at)
			) {$charset};"
		);
		update_option( 'wppm_db_version', self::DB_VERSION, false );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'wppm_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	public static function upsert( $email, $lang, $form_name, $source_url, $code_sent, $name = '', $via = 'form' ) {
		global $wpdb;
		$now   = current_time( 'mysql' );
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (email, name, via, lang, form_name, source_url, code_sent, submit_count, created_at, updated_at)
				VALUES (%s, %s, %s, %s, %s, %s, %s, 1, %s, %s)
				ON DUPLICATE KEY UPDATE name = IF(VALUES(name) = '', name, VALUES(name)), via = VALUES(via), lang = VALUES(lang), form_name = VALUES(form_name), source_url = VALUES(source_url),
				code_sent = IF(VALUES(code_sent) = '', code_sent, VALUES(code_sent)), submit_count = submit_count + 1, updated_at = VALUES(updated_at)",
				strtolower( $email ),
				mb_substr( (string) $name, 0, 190 ),
				'google' === $via ? 'google' : 'form',
				$lang,
				mb_substr( (string) $form_name, 0, 190 ),
				$source_url,
				$code_sent,
				$now,
				$now
			)
		);
	}

	public static function query( $search = '', $limit = 50, $offset = 0 ) {
		global $wpdb;
		$table = self::table();
		$where = '';
		if ( '' !== $search ) {
			$where = $wpdb->prepare( 'WHERE email LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
		}
		// phpcs:disable WordPress.DB.PreparedSQL
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d", $limit, $offset ) );
		// phpcs:enable
		return array( $rows, $total );
	}

	public static function all_rows() {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A ); // phpcs:ignore
	}

	public static function delete( $id ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'id' => absint( $id ) ), array( '%d' ) );
	}
}

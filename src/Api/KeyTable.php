<?php
/**
 * Custom `{$wpdb->prefix}rsh_api_keys` table. Only the SHA-256 hash of a
 * key is ever persisted — the raw secret is shown once, at creation time.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class KeyTable {

	public const DB_VERSION = '1.0.0';

	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'rsh_api_keys';
	}

	public static function maybe_create(): void {
		if ( get_option( 'rsh_api_keys_db_version' ) === self::DB_VERSION ) {
			return;
		}

		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			key_hash CHAR(64) NOT NULL,
			secret_last4 VARCHAR(8) NOT NULL,
			level VARCHAR(10) NOT NULL DEFAULT 'test',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			permissions LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			revoked TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY key_hash (key_hash)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'rsh_api_keys_db_version', self::DB_VERSION );
	}
}

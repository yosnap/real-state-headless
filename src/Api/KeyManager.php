<?php
/**
 * CRUD for API keys. The raw secret is generated, hashed for storage, and
 * returned to the caller exactly once — it can never be recovered afterwards.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class KeyManager {

	public const LEVELS = array( 'test', 'live' );

	/**
	 * @param array<string,bool> $permissions
	 * @return array{id:int,key:string}
	 */
	public function create( string $level, array $permissions, int $user_id = 0 ): array {
		global $wpdb;

		$level = in_array( $level, self::LEVELS, true ) ? $level : 'test';
		$raw   = 'rsh_' . $level . '_' . bin2hex( random_bytes( 20 ) );
		$hash  = hash( 'sha256', $raw );

		$wpdb->insert(
			KeyTable::table_name(),
			array(
				'key_hash'     => $hash,
				'secret_last4' => substr( $raw, -4 ),
				'level'        => $level,
				'user_id'      => $user_id,
				'permissions'  => wp_json_encode( $permissions ),
				'created_at'   => current_time( 'mysql', true ),
				'revoked'      => 0,
			),
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%d' )
		);

		return array(
			'id'  => (int) $wpdb->insert_id,
			'key' => $raw,
		);
	}

	public function revoke( int $id ): bool {
		global $wpdb;

		$updated = $wpdb->update(
			KeyTable::table_name(),
			array( 'revoked' => 1 ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * @return array<int, array<string,mixed>>
	 */
	public function list(): array {
		global $wpdb;

		$table = KeyTable::table_name();
		$rows  = $wpdb->get_results(
			"SELECT id, secret_last4, level, user_id, permissions, created_at, revoked FROM {$table} ORDER BY id DESC",
			ARRAY_A
		);

		return array_map(
			static function ( array $row ): array {
				$row['permissions'] = json_decode( $row['permissions'], true ) ?: array();
				return $row;
			},
			$rows ?: array()
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function find_valid_by_raw( string $raw ): ?array {
		global $wpdb;

		$hash  = hash( 'sha256', $raw );
		$table = KeyTable::table_name();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, level, user_id, permissions, revoked FROM {$table} WHERE key_hash = %s AND revoked = 0",
				$hash
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return null;
		}

		$row['permissions'] = json_decode( $row['permissions'], true ) ?: array();

		return $row;
	}
}

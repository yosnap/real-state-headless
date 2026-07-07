<?php
/**
 * Default-deny filter for sensitive property fields (precise lat/lng).
 * Anonymous requests and keys without the `reveal_precise_location`
 * permission never see them.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class FieldFilter {

	/**
	 * @param array<string,mixed> $meta
	 * @param array<string,mixed>|null $key
	 * @return array<string,mixed>
	 */
	public static function apply( array $meta, ?array $key ): array {
		$permissions = $key['permissions'] ?? array();

		if ( empty( $permissions['reveal_precise_location'] ) ) {
			unset( $meta['rsh_lat'], $meta['rsh_lng'] );
		}

		return $meta;
	}
}

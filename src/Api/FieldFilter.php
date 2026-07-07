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

		/**
		 * Filters the final field set returned by `inmo/v1` after the
		 * built-in default-deny rules above. A callback receiving a
		 * `null` `$key` is looking at an anonymous (keyless) request.
		 *
		 * @param array<string,mixed>      $meta
		 * @param array<string,mixed>|null $key
		 */
		return apply_filters( 'rsh_api_field_permissions', $meta, $key );
	}
}

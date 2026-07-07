<?php
/**
 * Ensures every exportable post has a stable `_external_id` (generating one
 * on first export if missing) and resolves it back to a post ID on import.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

defined( 'ABSPATH' ) || exit;

class ExternalIdResolver {

	public static function ensure( int $post_id ): string {
		$existing = get_post_meta( $post_id, '_external_id', true );

		if ( is_string( $existing ) && '' !== $existing ) {
			return $existing;
		}

		$external_id = wp_generate_uuid4();
		update_post_meta( $post_id, '_external_id', $external_id );

		return $external_id;
	}

	public static function find_by_external_id( string $post_type, string $external_id ): ?int {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_external_id',
				'meta_value'     => $external_id,
			)
		);

		return ! empty( $posts ) ? absint( $posts[0] ) : null;
	}
}

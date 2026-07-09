<?php
/**
 * Collects the plugin's own CPTs + non-secret options into a portable
 * dataset. Attachments (thumbnail, gallery) are exported as URLs, not
 * IDs, so a restore on a different site can re-sideload them. NEVER
 * touches `wp_rsh_api_keys` or any secret.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

defined( 'ABSPATH' ) || exit;

class Exporter {

	private const POST_STATUSES = array( 'publish', 'draft', 'pending', 'private' );

	/**
	 * @param string[] $post_types
	 * @return array<string,mixed>
	 */
	public function collect( array $post_types ): array {
		$posts = array();

		foreach ( $post_types as $post_type ) {
			foreach ( self::post_ids( $post_type ) as $post_id ) {
				$posts[] = $this->export_post( $post_id, $post_type );
			}
		}

		$dataset = array(
			'version'     => '1.0',
			'exported_at' => current_time( 'mysql', true ),
			'posts'       => $posts,
			'options'     => array(
				'rsh_field_definitions' => get_option( 'rsh_field_definitions', array() ),
			),
		);

		/**
		 * Filters the full export dataset before it is written to disk.
		 * NEVER add secrets here — the resulting file is downloadable by
		 * any `manage_options` user and may be shared/restored elsewhere.
		 *
		 * @param array<string,mixed> $dataset
		 */
		return apply_filters( 'rsh_export_data', $dataset );
	}

	/**
	 * @return int[]
	 */
	private static function post_ids( string $post_type ): array {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => self::POST_STATUSES,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		return array_map( 'absint', $posts );
	}

	/**
	 * @return array<string,mixed>
	 */
	private function export_post( int $post_id, string $post_type ): array {
		$post = get_post( $post_id );

		return array(
			'type'          => $post_type,
			'external_id'   => ExternalIdResolver::ensure( $post_id ),
			'title'         => (string) $post->post_title,
			'content'       => (string) $post->post_content,
			'excerpt'       => (string) $post->post_excerpt,
			'status'        => (string) $post->post_status,
			'meta'          => $this->export_meta( $post_id ),
			'thumbnail_url' => get_the_post_thumbnail_url( $post_id, 'full' ) ?: null,
			'taxonomies'    => $this->export_taxonomies( $post_id, $post_type ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function export_meta( int $post_id ): array {
		$raw  = get_post_meta( $post_id );
		$meta = array();

		foreach ( $raw as $key => $values ) {
			if ( 0 !== strpos( $key, 'rsh_' ) ) {
				continue;
			}

			$decoded = array_map( 'maybe_unserialize', $values );
			$meta[ $key ] = count( $decoded ) > 1 ? $decoded : $decoded[0];
		}

		if ( isset( $meta['rsh_galeria'] ) && is_array( $meta['rsh_galeria'] ) ) {
			$meta['rsh_galeria'] = array_values(
				array_filter( array_map( 'wp_get_attachment_url', $meta['rsh_galeria'] ) )
			);
		}

		return $meta;
	}

	/**
	 * @return array<string, array<int, string[]>>
	 */
	private function export_taxonomies( int $post_id, string $post_type ): array {
		$result = array();

		// wp_list_filter()'s 'name' comparison is per-key equality, not "is
		// name IN this array" — it can never match against an array value,
		// so filtering get_object_taxonomies() that way always yields an
		// empty set. Just check the fixed list of taxonomies directly.
		foreach ( array( 'rsh_operation', 'rsh_property_type', 'rsh_location' ) as $taxonomy ) {
			if ( ! is_object_in_taxonomy( $post_type, $taxonomy ) ) {
				continue;
			}

			$terms = wp_get_post_terms( $post_id, $taxonomy );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				$result[ $taxonomy ][] = self::term_name_path( $term );
			}
		}

		return $result;
	}

	/**
	 * @return string[] Names from the root ancestor down to the term itself.
	 */
	private static function term_name_path( \WP_Term $term ): array {
		$path = array( $term->name );

		while ( $term->parent ) {
			$term = get_term( $term->parent, $term->taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				break;
			}
			array_unshift( $path, $term->name );
		}

		return $path;
	}
}

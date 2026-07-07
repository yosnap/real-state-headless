<?php
/**
 * Caches `SearchQuery::find_ids()` results (post IDs only, never full post
 * data) in transients, keyed by a version prefix that gets bumped whenever
 * a property is written/deleted — cheaper than tracking individual keys.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class SearchCache {

	private const VERSION_OPTION = 'rsh_search_cache_version';
	private const TTL            = HOUR_IN_SECONDS;

	public function register(): void {
		add_action( 'save_post_' . Properties::POST_TYPE, array( $this, 'bump_version' ) );
		add_action( 'deleted_post', array( $this, 'bump_version_if_property' ) );
		add_action( 'wp_trash_post', array( $this, 'bump_version_if_property' ) );
		add_action( 'untrash_post', array( $this, 'bump_version_if_property' ) );
		add_action( 'rsh_field_definitions_updated', array( $this, 'bump_version' ) );
	}

	public function bump_version_if_property( int $post_id ): void {
		if ( Properties::POST_TYPE === get_post_type( $post_id ) ) {
			$this->bump_version();
		}
	}

	public function bump_version(): void {
		update_option( self::VERSION_OPTION, self::get_version() + 1 );
	}

	private static function get_version(): int {
		return (int) get_option( self::VERSION_OPTION, 1 );
	}

	/**
	 * @param array<string,mixed> $filters
	 * @return array{ids:int[],total:int}
	 */
	public static function remember( array $filters ): array {
		$cache_key = 'rsh_search_v1_' . self::get_version() . '_' . md5( (string) wp_json_encode( $filters ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) && isset( $cached['ids'], $cached['total'] ) ) {
			return $cached;
		}

		$result = SearchQuery::find_ids( $filters );
		set_transient( $cache_key, $result, self::TTL );

		return $result;
	}
}

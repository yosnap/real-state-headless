<?php
/**
 * Unsplash search client: 24h-cached, domain-whitelisted, and safe to call
 * without an API key (returns an empty result set → placeholder mode).
 * Never sideloads anything itself — only resolves candidate image URLs.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Installer;

defined( 'ABSPATH' ) || exit;

class UnsplashClient {

	private const API_URL      = 'https://api.unsplash.com/search/photos';
	private const CACHE_TTL    = DAY_IN_SECONDS;
	private const OPTION_KEY   = 'rsh_unsplash_api_key';
	private const ALLOWED_HOST = 'images.unsplash.com';

	public static function get_api_key(): string {
		return (string) get_option( self::OPTION_KEY, '' );
	}

	public static function set_api_key( string $key ): void {
		update_option( self::OPTION_KEY, $key );
	}

	/**
	 * @return string[] Up to $count image URLs, empty if no key or on error.
	 */
	public function search_images( string $query, int $count = 4 ): array {
		$api_key = self::get_api_key();

		if ( '' === $api_key ) {
			return array();
		}

		$cache_key = 'rsh_unsplash_' . md5( $query . '_' . $count );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			add_query_arg(
				array(
					'query'       => $query,
					'per_page'    => max( 1, min( 10, $count ) ),
					'orientation' => 'landscape',
				),
				self::API_URL
			),
			array(
				'headers' => array( 'Authorization' => 'Client-ID ' . $api_key ),
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			// Cache the miss too (rate-limit or network error) to avoid hammering the API.
			set_transient( $cache_key, array(), self::CACHE_TTL );
			return array();
		}

		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$results = is_array( $body['results'] ?? null ) ? $body['results'] : array();

		$urls = array();
		foreach ( $results as $result ) {
			$url = $result['urls']['regular'] ?? '';
			if ( '' !== $url && self::ALLOWED_HOST === wp_parse_url( $url, PHP_URL_HOST ) ) {
				$urls[] = $url;
			}
		}

		set_transient( $cache_key, $urls, self::CACHE_TTL );

		return $urls;
	}
}

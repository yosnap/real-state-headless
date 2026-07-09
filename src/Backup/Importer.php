<?php
/**
 * Restores a validated dataset in small batches. Idempotent via
 * `_external_id`: an existing match is updated, otherwise a new post is
 * created. Images are re-sideloaded from their exported URLs (attachment
 * IDs never survive a cross-site restore).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

use RealStateHeadless\Agents\Assignment;

defined( 'ABSPATH' ) || exit;

class Importer {

	private const BATCH_SIZE = 10;

	private const ALLOWED_STATUSES = array( 'publish', 'draft', 'pending', 'private' );

	/**
	 * @param array<string,mixed> $data
	 * @return array{processed:int,total:int,created:int,updated:int,skipped:int,log:string[],done:bool}
	 */
	public function run_batch( array $data, int $offset ): array {
		$posts = $data['posts'] ?? array();
		$total = count( $posts );
		$slice = array_slice( $posts, $offset, self::BATCH_SIZE );

		if ( 0 === $offset && ! empty( $data['options']['rsh_field_definitions'] ) && is_array( $data['options']['rsh_field_definitions'] ) ) {
			update_option( 'rsh_field_definitions', $data['options']['rsh_field_definitions'] );
		}

		$created = 0;
		$updated = 0;
		$skipped = 0;
		$log     = array();

		foreach ( $slice as $entry ) {
			$result = $this->import_post( $entry );
			$log[]  = $result['message'];

			switch ( $result['action'] ) {
				case 'created':
					++$created;
					break;
				case 'updated':
					++$updated;
					break;
				default:
					++$skipped;
			}
		}

		$processed = min( $total, $offset + self::BATCH_SIZE );

		return array(
			'processed' => $processed,
			'total'     => $total,
			'created'   => $created,
			'updated'   => $updated,
			'skipped'   => $skipped,
			'log'       => $log,
			'done'      => $processed >= $total,
		);
	}

	/**
	 * @param array<string,mixed> $entry
	 * @return array{action:string,message:string}
	 */
	private function import_post( array $entry ): array {
		$post_type   = (string) $entry['type'];
		$external_id = (string) $entry['external_id'];
		$title       = sanitize_text_field( (string) $entry['title'] );
		$status      = in_array( $entry['status'] ?? '', self::ALLOWED_STATUSES, true ) ? $entry['status'] : 'draft';

		$post_data = array(
			'post_type'    => $post_type,
			'post_title'   => $title,
			'post_content' => wp_kses_post( (string) ( $entry['content'] ?? '' ) ),
			'post_excerpt' => sanitize_text_field( (string) ( $entry['excerpt'] ?? '' ) ),
			'post_status'  => $status,
		);

		$existing_id = ExternalIdResolver::find_by_external_id( $post_type, $external_id );
		$action      = $existing_id ? 'updated' : 'created';

		if ( $existing_id ) {
			$post_data['ID'] = $existing_id;
		}

		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			return array(
				'action'  => 'skipped',
				'message' => "Omitido \"{$title}\": " . $post_id->get_error_message(),
			);
		}

		if ( ! $existing_id ) {
			update_post_meta( $post_id, '_external_id', $external_id );
		}

		$this->import_meta( $post_id, is_array( $entry['meta'] ?? null ) ? $entry['meta'] : array() );
		$this->import_taxonomies( $post_id, is_array( $entry['taxonomies'] ?? null ) ? $entry['taxonomies'] : array() );

		if ( ! empty( $entry['thumbnail_url'] ) && is_string( $entry['thumbnail_url'] ) ) {
			$thumbnail_id = self::sideload( $entry['thumbnail_url'], $post_id );
			if ( $thumbnail_id ) {
				set_post_thumbnail( $post_id, $thumbnail_id );
			}
		}

		return array(
			'action'  => $action,
			'message' => sprintf( '%s: %s (#%d)', 'created' === $action ? 'Creado' : 'Actualizado', $title, $post_id ),
		);
	}

	/**
	 * @param array<string,mixed> $meta
	 */
	private function import_meta( int $post_id, array $meta ): void {
		foreach ( $meta as $key => $value ) {
			if ( 0 !== strpos( $key, 'rsh_' ) ) {
				continue;
			}

			if ( 'rsh_galeria' === $key ) {
				$this->import_gallery( $post_id, is_array( $value ) ? $value : array() );
				continue;
			}

			if ( Assignment::META_ID_ROW === $key ) {
				delete_post_meta( $post_id, $key );
				foreach ( (array) $value as $agent_id ) {
					add_post_meta( $post_id, $key, absint( $agent_id ), false );
				}
				continue;
			}

			update_post_meta( $post_id, $key, self::sanitize_meta_value( $value ) );
		}
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	private static function sanitize_meta_value( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( self::class, 'sanitize_meta_value' ), $value );
		}

		return is_string( $value ) ? sanitize_text_field( $value ) : $value;
	}

	/**
	 * @param string[] $urls
	 */
	private function import_gallery( int $post_id, array $urls ): void {
		$ids = array();

		foreach ( $urls as $url ) {
			if ( ! is_string( $url ) ) {
				continue;
			}
			$attachment_id = self::sideload( $url, $post_id );
			if ( $attachment_id ) {
				$ids[] = $attachment_id;
			}
		}

		if ( ! empty( $ids ) ) {
			update_post_meta( $post_id, 'rsh_galeria', $ids );
		}
	}

	/**
	 * @param array<string, array<int, string[]>> $taxonomies
	 */
	private function import_taxonomies( int $post_id, array $taxonomies ): void {
		foreach ( $taxonomies as $taxonomy => $term_paths ) {
			if ( ! in_array( $taxonomy, array( 'rsh_operation', 'rsh_property_type', 'rsh_location' ), true ) ) {
				continue;
			}

			$term_ids = array();

			foreach ( $term_paths as $path ) {
				if ( ! is_array( $path ) || empty( $path ) ) {
					continue;
				}

				$parent = 0;
				foreach ( $path as $name ) {
					$parent = self::ensure_term( $taxonomy, sanitize_text_field( (string) $name ), $parent );
				}

				if ( $parent ) {
					$term_ids[] = $parent;
				}
			}

			if ( ! empty( $term_ids ) ) {
				wp_set_object_terms( $post_id, $term_ids, $taxonomy );
			}
		}
	}

	private static function ensure_term( string $taxonomy, string $name, int $parent = 0 ): int {
		$existing = get_term_by( 'name', $name, $taxonomy );

		if ( $existing && (int) $existing->parent === $parent ) {
			return (int) $existing->term_id;
		}

		$result = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );

		if ( is_wp_error( $result ) ) {
			$term_id = $result->get_error_data( 'term_exists' );
			return is_numeric( $term_id ) ? (int) $term_id : 0;
		}

		return (int) $result['term_id'];
	}

	private static function sideload( string $url, int $post_id ): ?int {
		if ( ! self::is_safe_url( $url ) ) {
			return null;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Re-importing your own export references this same site's own
		// media URLs — many local/staging setups (this one included) serve
		// their own domain over a self-signed HTTPS cert, which WP's HTTP
		// API refuses by default even for a same-site request. Relaxing
		// sslverify is safe ONLY for requests that are themselves same-site
		// — the filter re-checks the actual request URL (not just the
		// original $url) on every call, so a same-site URL that redirects
		// to a third-party host mid-download does NOT inherit the bypass.
		$ssl_verify_filter = static function ( $ssl_verify, $request_url ) {
			return self::is_same_site_host( (string) $request_url ) ? false : $ssl_verify;
		};

		if ( self::is_same_site_host( $url ) ) {
			add_filter( 'https_ssl_verify', $ssl_verify_filter, 10, 2 );
		}

		try {
			// media_sideload_image() rejects URLs that carry the image
			// format in the query string instead of the path
			// (Unsplash-style CDN URLs) — it can't detect a file extension
			// and fails with "Invalid image URL". Downloading first and
			// handing media_handle_sideload() an explicit filename
			// sidesteps that extension detection entirely.
			$tmp_file = download_url( $url );
		} finally {
			remove_filter( 'https_ssl_verify', $ssl_verify_filter, 10 );
		}

		if ( is_wp_error( $tmp_file ) ) {
			return null;
		}

		$file_array = array(
			'name'     => 'rsh-' . md5( $url ) . '.jpg',
			'tmp_name' => $tmp_file,
		);

		$attachment_id = media_handle_sideload( $file_array, $post_id );

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp_file );
			return null;
		}

		return (int) $attachment_id;
	}

	/**
	 * A restore's `thumbnail_url`/`rsh_galeria` entries come from an
	 * uploaded file, not a whitelisted third-party API like F5's Unsplash
	 * client — the uploader fully controls these URLs. `wp_http_validate_url()`
	 * alone does not block link-local addresses (e.g. `169.254.169.254`,
	 * cloud instance metadata), so the resolved IP is also checked against
	 * private/reserved ranges before ever calling `media_sideload_image()`.
	 * (Residual risk: a DNS-rebinding attack between this check and the
	 * actual fetch is not covered — accepted here since restoring already
	 * requires `manage_options`, i.e. an existing site administrator.)
	 *
	 * The site's OWN host is always allowed regardless of what it resolves
	 * to (many local/dev/staging setups — including this one — point their
	 * own domain at 127.0.0.1 or another private range). Exporter builds
	 * `thumbnail_url`/`rsh_galeria` from `wp_get_attachment_url()`, i.e.
	 * this exact site, so re-importing your own export — the single most
	 * common restore case — would otherwise always fail the private/
	 * reserved-range check below. That's not an SSRF risk: the content is
	 * something this site already serves to any anonymous visitor.
	 */
	private static function is_safe_url( string $url ): bool {
		if ( ! wp_http_validate_url( $url ) ) {
			return false;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! $host ) {
			return false;
		}

		if ( self::is_same_site_host( $url ) ) {
			return true;
		}

		$ip = filter_var( $host, FILTER_VALIDATE_IP ) ? $host : gethostbyname( $host );

		return false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/**
	 * Host AND port must both match `home_url()` — a same-hostname URL on a
	 * different (e.g. internal-only) port is not "this site" and must
	 * still go through the private/reserved-range IP check.
	 */
	private static function is_same_site_host( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! $host ) {
			return false;
		}

		$home = home_url();

		$host_matches = 0 === strcasecmp( $host, (string) wp_parse_url( $home, PHP_URL_HOST ) );
		$port_matches = wp_parse_url( $url, PHP_URL_PORT ) === wp_parse_url( $home, PHP_URL_PORT );

		return $host_matches && $port_matches;
	}
}

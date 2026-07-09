<?php
/**
 * Processes the demo install in small batches (AJAX-driven, resumable via
 * a transient-persisted state). Every created post/user is idempotent via
 * an `_external_id`-style marker, so re-running never duplicates data.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Installer;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\PostTypes\Reviews;
use RealStateHeadless\Taxonomies\Registrar;
use RealStateHeadless\Agents\Role;
use RealStateHeadless\Agents\Assignment;

defined( 'ABSPATH' ) || exit;

class BatchInstaller {

	public const EXTERNAL_ID_PREFIX = 'rsh_demo_';

	private const STATE_TRANSIENT = 'rsh_installer_state';
	private const STATE_TTL       = HOUR_IN_SECONDS;
	private const BATCH_SIZE      = 5;

	/**
	 * @param array{agents?:int,properties?:int,reviews?:int} $counts Only
	 * used the first time a run starts — a resumed run keeps the counts
	 * it began with, stored in the persisted state.
	 * @return array{progress:int,processed:int,total:int,log:string[],done:bool}
	 */
	public function run_next_batch( array $counts = array() ): array {
		$state = $this->get_or_init_state( $counts );
		$tasks = $this->task_queue( $state['counts'] );
		$slice = array_slice( $tasks, $state['processed'], self::BATCH_SIZE );

		foreach ( $slice as $task ) {
			$state['log'][] = $this->process_task( $task, $state );
			++$state['processed'];
		}

		set_transient( self::STATE_TRANSIENT, $state, self::STATE_TTL );

		return array(
			'progress'  => $state['total'] > 0 ? (int) round( ( $state['processed'] / $state['total'] ) * 100 ) : 100,
			'processed' => $state['processed'],
			'total'     => $state['total'],
			'log'       => array_slice( $state['log'], -20 ),
			'done'      => $state['processed'] >= $state['total'],
		);
	}

	public function reset_state(): void {
		delete_transient( self::STATE_TRANSIENT );
	}

	/**
	 * @param array{agents?:int,properties?:int,reviews?:int} $counts
	 * @return array<string,mixed>
	 */
	private function get_or_init_state( array $counts ): array {
		$state = get_transient( self::STATE_TRANSIENT );

		// The `counts` key was added in v1.0.3 — a transient from an older
		// in-progress run (TTL 1h) won't have it. Treat that as "start over"
		// rather than reuse a shape task_queue() can't safely consume.
		if ( is_array( $state ) && isset( $state['total'], $state['counts'] ) ) {
			return $state;
		}

		$resolved_counts = array(
			'agents'     => self::clamp_count( $counts['agents'] ?? DemoDataFactory::AGENT_COUNT, 20 ),
			'properties' => self::clamp_count( $counts['properties'] ?? DemoDataFactory::PROPERTY_COUNT, 200 ),
			'reviews'    => self::clamp_count( $counts['reviews'] ?? DemoDataFactory::REVIEW_COUNT, 20 ),
		);

		return array(
			'total'        => count( $this->task_queue( $resolved_counts ) ),
			'processed'    => 0,
			'log'          => array(),
			'agent_ids'    => array(),
			'property_ids' => array(),
			'counts'       => $resolved_counts,
		);
	}

	private static function clamp_count( int $value, int $max ): int {
		return max( 1, min( $max, $value ) );
	}

	/**
	 * @param array{agents:int,properties:int,reviews:int} $counts
	 * @return array<int, array{type:string,index:int}>
	 */
	private function task_queue( array $counts ): array {
		$tasks = array();

		foreach ( range( 0, $counts['agents'] - 1 ) as $i ) {
			$tasks[] = array(
				'type'  => 'agent',
				'index' => $i,
			);
		}
		foreach ( range( 0, $counts['properties'] - 1 ) as $i ) {
			$tasks[] = array(
				'type'  => 'property',
				'index' => $i,
			);
		}
		foreach ( range( 0, $counts['reviews'] - 1 ) as $i ) {
			$tasks[] = array(
				'type'  => 'review',
				'index' => $i,
			);
		}

		return $tasks;
	}

	/**
	 * @param array{type:string,index:int} $task
	 * @param array<string,mixed>          $state
	 */
	private function process_task( array $task, array &$state ): string {
		switch ( $task['type'] ) {
			case 'agent':
				return $this->create_agent( $task['index'], $state );
			case 'property':
				return $this->create_property( $task['index'], $state );
			case 'review':
				return $this->create_review( $task['index'], $state );
			default:
				return '';
		}
	}

	/**
	 * @param array<string,mixed> $state
	 */
	private function create_agent( int $index, array &$state ): string {
		$external_id = self::EXTERNAL_ID_PREFIX . 'agent_' . $index;
		$fixture     = DemoDataFactory::agents( $state['counts']['agents'] )[ $index ];

		$existing_user = self::find_user_by_external_id( $external_id );

		if ( $existing_user ) {
			$state['agent_ids'][ $index ] = $existing_user;
			return "Agente ya existe: {$fixture['name']} (usuario #{$existing_user})";
		}

		Role::add_role();

		$username = 'rsh-demo-agent-' . $index;
		$email    = sprintf( 'rsh-demo-agent-%d@%s', $index, wp_parse_url( home_url(), PHP_URL_HOST ) );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 20 ),
				'display_name' => $fixture['name'],
				'role'         => Role::SLUG,
			)
		);

		if ( is_wp_error( $user_id ) ) {
			// A user with this login/email may already exist without the
			// `rsh_external_id` marker (e.g. a previous install run failed
			// mid-way). Adopt it instead of leaving a permanently orphaned
			// slot that DemoCleaner could never find and every re-run would
			// keep failing on.
			$recovered = get_user_by( 'login', $username ) ?: get_user_by( 'email', $email );

			if ( ! $recovered ) {
				return "Error creando agente {$fixture['name']}: " . $user_id->get_error_message();
			}

			$user_id = $recovered->ID;
			$recovered->add_role( Role::SLUG );
		}

		update_user_meta( $user_id, 'rsh_external_id', $external_id );

		$profile_id = self::find_existing_by_external_id( Agents::POST_TYPE, $external_id );

		if ( ! $profile_id ) {
			$profile_id = wp_insert_post(
				array(
					'post_type'    => Agents::POST_TYPE,
					'post_title'   => $fixture['name'],
					'post_content' => $fixture['bio'],
					'post_status'  => 'publish',
				),
				true
			);

			if ( ! is_wp_error( $profile_id ) ) {
				update_post_meta( $profile_id, '_external_id', $external_id );
				$image = self::sideload_one( $fixture['unsplash_query'], $profile_id );
				if ( $image ) {
					set_post_thumbnail( $profile_id, $image );
				}
			}
		}

		$state['agent_ids'][ $index ] = (int) $user_id;

		return "Agente creado: {$fixture['name']} (usuario #{$user_id})";
	}

	/**
	 * @param array<string,mixed> $state
	 */
	private function create_property( int $index, array &$state ): string {
		$external_id = self::EXTERNAL_ID_PREFIX . 'property_' . $index;
		$fixture     = DemoDataFactory::properties( $state['counts']['properties'] )[ $index ];

		$existing = self::find_existing_by_external_id( Properties::POST_TYPE, $external_id );

		if ( $existing ) {
			$state['property_ids'][ $index ] = $existing;
			return "Inmueble ya existe: {$fixture['title']} (#{$existing})";
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => Properties::POST_TYPE,
				'post_title'   => $fixture['title'],
				'post_content' => $fixture['description'],
				'post_excerpt' => $fixture['excerpt'],
				'post_status'  => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return "Error creando inmueble {$fixture['title']}: " . $post_id->get_error_message();
		}

		update_post_meta( $post_id, '_external_id', $external_id );
		update_post_meta( $post_id, 'rsh_precio', $fixture['precio'] );
		update_post_meta( $post_id, 'rsh_m2', $fixture['m2'] );
		update_post_meta( $post_id, 'rsh_habitaciones', $fixture['habitaciones'] );
		update_post_meta( $post_id, 'rsh_banos', $fixture['banos'] );
		update_post_meta( $post_id, 'rsh_certificado_energetico', $fixture['certificado_energetico'] );
		update_post_meta( $post_id, 'rsh_lat', $fixture['lat'] );
		update_post_meta( $post_id, 'rsh_lng', $fixture['lng'] );

		$this->assign_taxonomies( $post_id, $fixture );

		$image_ids = self::sideload_gallery( $fixture['unsplash_query'], $post_id, 4 );
		if ( ! empty( $image_ids ) ) {
			set_post_thumbnail( $post_id, $image_ids[0] );
			update_post_meta( $post_id, 'rsh_galeria', $image_ids );
		}

		if ( ! empty( $state['agent_ids'] ) ) {
			$agent_user_id = array_values( $state['agent_ids'] )[ $index % count( $state['agent_ids'] ) ];
			update_post_meta( $post_id, Assignment::META_IDS, array( $agent_user_id ) );
			delete_post_meta( $post_id, Assignment::META_ID_ROW );
			add_post_meta( $post_id, Assignment::META_ID_ROW, $agent_user_id, false );
		}

		$state['property_ids'][ $index ] = $post_id;

		return "Inmueble creado: {$fixture['title']} (#{$post_id})";
	}

	/**
	 * @param array<string,mixed> $state
	 */
	private function create_review( int $index, array &$state ): string {
		$external_id = self::EXTERNAL_ID_PREFIX . 'review_' . $index;
		$fixture     = DemoDataFactory::reviews( $state['counts']['reviews'] )[ $index ];

		$existing = self::find_existing_by_external_id( Reviews::POST_TYPE, $external_id );

		if ( $existing ) {
			return "Reseña ya existe: {$fixture['author']} (#{$existing})";
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => Reviews::POST_TYPE,
				'post_title'   => $fixture['author'],
				'post_content' => $fixture['message'],
				'post_status'  => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return "Error creando reseña de {$fixture['author']}: " . $post_id->get_error_message();
		}

		update_post_meta( $post_id, '_external_id', $external_id );
		update_post_meta( $post_id, 'rsh_rating', $fixture['rating'] );

		if ( ! empty( $state['property_ids'] ) ) {
			$property_id = array_values( $state['property_ids'] )[ $index % count( $state['property_ids'] ) ];
			update_post_meta( $post_id, 'rsh_property_id', $property_id );
		}

		return "Reseña creada: {$fixture['author']} (#{$post_id})";
	}

	/**
	 * @param array<string,mixed> $fixture
	 */
	private function assign_taxonomies( int $post_id, array $fixture ): void {
		$type_term = self::ensure_term( Registrar::PROPERTY_TYPE, $fixture['type']['label'] );
		wp_set_object_terms( $post_id, array( $type_term ), Registrar::PROPERTY_TYPE );

		$operation_term = self::ensure_term( Registrar::OPERATION, $fixture['operation']['label'] );
		wp_set_object_terms( $post_id, array( $operation_term ), Registrar::OPERATION );

		$location = $fixture['location'];
		$region   = self::ensure_term( Registrar::LOCATION, $location['region'], self::ensure_term( Registrar::LOCATION, $location['country'] ) );
		$city     = self::ensure_term( Registrar::LOCATION, $location['city'], $region );
		$hood     = self::ensure_term( Registrar::LOCATION, $location['neighborhood'], $city );
		wp_set_object_terms( $post_id, array( $hood ), Registrar::LOCATION );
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

	private static function find_existing_by_external_id( string $post_type, string $external_id ): ?int {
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

	private static function find_user_by_external_id( string $external_id ): ?int {
		$users = get_users(
			array(
				'meta_key'   => 'rsh_external_id',
				'meta_value' => $external_id,
				'number'     => 1,
				'fields'     => 'ID',
			)
		);

		return ! empty( $users ) ? absint( $users[0] ) : null;
	}

	private static function ensure_media_includes(): void {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	private static function sideload_one( string $query, int $post_id ): ?int {
		$ids = self::sideload_gallery( $query, $post_id, 1 );
		return $ids[0] ?? null;
	}

	/**
	 * @return int[]
	 */
	private static function sideload_gallery( string $query, int $post_id, int $count ): array {
		$urls = ( new UnsplashClient() )->search_images( $query, $count );

		if ( empty( $urls ) ) {
			return array();
		}

		self::ensure_media_includes();

		$ids = array();

		foreach ( $urls as $url ) {
			$attachment_id = self::sideload_url( $url, $post_id );
			if ( null !== $attachment_id ) {
				$ids[] = $attachment_id;
			}
		}

		return $ids;
	}

	/**
	 * `media_sideload_image()` rejects modern CDN URLs (Unsplash included)
	 * that carry the image format in the query string instead of the URL
	 * path (e.g. `...?fm=jpg`) — it can't detect a file extension and
	 * fails with "Invalid image URL". Downloading first and handing
	 * `media_handle_sideload()` an explicit filename sidesteps that
	 * extension detection entirely.
	 */
	private static function sideload_url( string $url, int $post_id ): ?int {
		$tmp_file = download_url( $url );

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
}

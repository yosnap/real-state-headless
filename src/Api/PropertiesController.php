<?php
/**
 * `GET /properties` (search+filters+pagination) and `GET /properties/{id}`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\Taxonomies\Registrar;
use RealStateHeadless\Fields\PredefinedFields;
use RealStateHeadless\Fields\CustomFieldsBuilder;
use RealStateHeadless\Agents\Assignment;
use RealStateHeadless\Agents\ProfileFields;

defined( 'ABSPATH' ) || exit;

class PropertiesController {

	public function index( \WP_REST_Request $request ): \WP_REST_Response {
		$filters = SearchQuery::sanitize_filters( $request );
		$result  = SearchCache::remember( $filters );
		$key     = Auth::current_key();

		$items = array_map(
			static fn( int $id ) => self::serialize( $id, $key ),
			$result['ids']
		);

		return new \WP_REST_Response(
			array(
				'items'    => $items,
				'total'    => $result['total'],
				'page'     => $filters['page'],
				'per_page' => $filters['per_page'],
			)
		);
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function show( \WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );

		if ( Properties::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return new \WP_Error( 'rsh_not_found', __( 'Inmueble no encontrado.', 'real-state-headless' ), array( 'status' => 404 ) );
		}

		return new \WP_REST_Response( self::serialize( $id, Auth::current_key() ) );
	}

	/**
	 * @param array<string,mixed>|null $key
	 * @return array<string,mixed>
	 */
	public static function serialize( int $post_id, ?array $key ): array {
		return array(
			'id'         => $post_id,
			'title'      => get_the_title( $post_id ),
			'excerpt'    => get_the_excerpt( $post_id ),
			'link'       => get_permalink( $post_id ),
			'thumbnail'  => get_the_post_thumbnail_url( $post_id, 'large' ) ?: null,
			'taxonomies' => array(
				'operation' => wp_get_post_terms( $post_id, Registrar::OPERATION, array( 'fields' => 'slugs' ) ),
				'type'      => wp_get_post_terms( $post_id, Registrar::PROPERTY_TYPE, array( 'fields' => 'slugs' ) ),
				'location'  => wp_get_post_terms( $post_id, Registrar::LOCATION, array( 'fields' => 'slugs' ) ),
			),
			'meta'       => FieldFilter::apply( self::build_meta( $post_id ), $key ),
			'agents'     => self::serialize_agents( $post_id ),
		);
	}

	/**
	 * Resolves the property's "Agentes responsables" (WP_User IDs from
	 * `Assignment::META_IDS`, never exposed directly in REST) into the
	 * full public `rsh_agent` profile linked to each user, if any.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function serialize_agents( int $post_id ): array {
		$user_ids = get_post_meta( $post_id, Assignment::META_IDS, true );
		$user_ids = is_array( $user_ids ) ? array_map( 'absint', $user_ids ) : array();

		$agents = array();

		foreach ( $user_ids as $user_id ) {
			$agent_post_id = ProfileFields::find_post_id_by_user( $user_id );

			if ( null !== $agent_post_id ) {
				$agents[] = AgentsController::serialize( $agent_post_id );
			}
		}

		return $agents;
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function build_meta( int $post_id ): array {
		$meta = array();

		foreach ( array_keys( PredefinedFields::DEFINITIONS ) as $field_key ) {
			$meta_key         = PredefinedFields::meta_key( $field_key );
			$meta[ $meta_key ] = get_post_meta( $post_id, $meta_key, true );
		}

		foreach ( CustomFieldsBuilder::get_definitions() as $definition ) {
			$meta_key         = PredefinedFields::meta_key( $definition['key'] );
			$meta[ $meta_key ] = get_post_meta( $post_id, $meta_key, true );
		}

		/**
		 * Filters a property's raw field set before `Api\FieldFilter`
		 * applies visibility rules — lets integrations inject computed or
		 * third-party field values into the `inmo/v1` response.
		 *
		 * @param array<string,mixed> $meta
		 * @param int                 $post_id
		 */
		return apply_filters( 'rsh_property_fields', $meta, $post_id );
	}
}

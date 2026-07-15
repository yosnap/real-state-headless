<?php
/**
 * `GET /agents` and `GET /agents/{id}`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\Agents\ProfileFields;

defined( 'ABSPATH' ) || exit;

class AgentsController {

	private const MAX_PER_PAGE = 100;

	public function index( \WP_REST_Request $request ): \WP_REST_Response {
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, absint( $request->get_param( 'per_page' ) ?: 10 ) ) );

		$query = new \WP_Query(
			array(
				'post_type'      => Agents::POST_TYPE,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'paged'          => $page,
				'posts_per_page' => $per_page,
			)
		);

		return new \WP_REST_Response(
			array(
				'items'    => array_map( array( self::class, 'serialize' ), array_map( 'absint', $query->posts ) ),
				'total'    => (int) $query->found_posts,
				'page'     => $page,
				'per_page' => $per_page,
			)
		);
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function show( \WP_REST_Request $request ) {
		$id = absint( $request->get_param( 'id' ) );

		if ( Agents::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return new \WP_Error( 'rsh_not_found', __( 'Agente no encontrado.', 'real-state-headless' ), array( 'status' => 404 ) );
		}

		return new \WP_REST_Response( self::serialize( $id ) );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function serialize( int $post_id ): array {
		return array(
			'id'        => $post_id,
			'title'     => get_the_title( $post_id ),
			'bio'       => get_the_excerpt( $post_id ),
			'thumbnail' => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: null,
			'phone'     => get_post_meta( $post_id, ProfileFields::META_PHONE, true ) ?: null,
			'email'     => get_post_meta( $post_id, ProfileFields::META_EMAIL, true ) ?: null,
			'whatsapp'  => get_post_meta( $post_id, ProfileFields::META_WHATSAPP, true ) ?: null,
		);
	}
}

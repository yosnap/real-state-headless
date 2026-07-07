<?php
/**
 * `GET /reviews`. Only moderated (`publish`) reviews are ever returned.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\PostTypes\Reviews;

defined( 'ABSPATH' ) || exit;

class ReviewsController {

	private const MAX_PER_PAGE = 100;

	public function index( \WP_REST_Request $request ): \WP_REST_Response {
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, absint( $request->get_param( 'per_page' ) ?: 10 ) ) );

		$query = new \WP_Query(
			array(
				'post_type'      => Reviews::POST_TYPE,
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
	 * @return array<string,mixed>
	 */
	public static function serialize( int $post_id ): array {
		return array(
			'id'      => $post_id,
			'title'   => get_the_title( $post_id ),
			'content' => get_post_field( 'post_content', $post_id ),
			'rating'  => (int) get_post_meta( $post_id, 'rsh_rating', true ),
			'date'    => get_post_field( 'post_date', $post_id ),
		);
	}
}

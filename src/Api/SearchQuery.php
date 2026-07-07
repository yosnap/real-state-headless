<?php
/**
 * Sanitizes `GET /properties` filters into a `WP_Query` args array. Always
 * caps `per_page` server-side, regardless of what the client requests.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\Taxonomies\Registrar;

defined( 'ABSPATH' ) || exit;

class SearchQuery {

	private const MAX_PER_PAGE = 100;

	/**
	 * @return array<string,mixed>
	 */
	public static function sanitize_filters( \WP_REST_Request $request ): array {
		$per_page = absint( $request->get_param( 'per_page' ) ?: 10 );

		return array(
			'type'        => sanitize_key( (string) $request->get_param( 'type' ) ),
			'operation'   => sanitize_key( (string) $request->get_param( 'operation' ) ),
			'location'    => sanitize_key( (string) $request->get_param( 'location' ) ),
			'min_price'   => self::to_float_or_null( $request->get_param( 'min_price' ) ),
			'max_price'   => self::to_float_or_null( $request->get_param( 'max_price' ) ),
			'min_m2'      => self::to_float_or_null( $request->get_param( 'min_m2' ) ),
			'bedrooms'    => self::to_int_or_null( $request->get_param( 'bedrooms' ) ),
			'bathrooms'   => self::to_int_or_null( $request->get_param( 'bathrooms' ) ),
			'page'        => max( 1, absint( $request->get_param( 'page' ) ?: 1 ) ),
			'per_page'    => min( self::MAX_PER_PAGE, max( 1, $per_page ) ),
		);
	}

	/**
	 * @param array<string,mixed> $filters
	 * @return array{ids:int[],total:int}
	 */
	public static function find_ids( array $filters ): array {
		$args = array(
			'post_type'      => Properties::POST_TYPE,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'paged'          => $filters['page'],
			'posts_per_page' => $filters['per_page'],
			'tax_query'      => array( 'relation' => 'AND' ),
			'meta_query'     => array( 'relation' => 'AND' ),
		);

		if ( '' !== $filters['type'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => Registrar::PROPERTY_TYPE,
				'field'    => 'slug',
				'terms'    => $filters['type'],
			);
		}

		if ( '' !== $filters['operation'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => Registrar::OPERATION,
				'field'    => 'slug',
				'terms'    => $filters['operation'],
			);
		}

		if ( '' !== $filters['location'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => Registrar::LOCATION,
				'field'    => 'slug',
				'terms'    => $filters['location'],
			);
		}

		if ( null !== $filters['min_price'] || null !== $filters['max_price'] ) {
			$args['meta_query'][] = self::range_clause( 'rsh_precio', $filters['min_price'], $filters['max_price'] );
		}

		if ( null !== $filters['min_m2'] ) {
			$args['meta_query'][] = array(
				'key'     => 'rsh_m2',
				'value'   => $filters['min_m2'],
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		}

		if ( null !== $filters['bedrooms'] ) {
			$args['meta_query'][] = array(
				'key'     => 'rsh_habitaciones',
				'value'   => $filters['bedrooms'],
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		}

		if ( null !== $filters['bathrooms'] ) {
			$args['meta_query'][] = array(
				'key'     => 'rsh_banos',
				'value'   => $filters['bathrooms'],
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		}

		$query = new \WP_Query( $args );

		return array(
			'ids'   => array_map( 'absint', $query->posts ),
			'total' => (int) $query->found_posts,
		);
	}

	/**
	 * @param float|null $min
	 * @param float|null $max
	 * @return array<string,mixed>
	 */
	private static function range_clause( string $meta_key, ?float $min, ?float $max ): array {
		if ( null !== $min && null !== $max ) {
			return array(
				'key'     => $meta_key,
				'value'   => array( $min, $max ),
				'type'    => 'NUMERIC',
				'compare' => 'BETWEEN',
			);
		}

		if ( null !== $min ) {
			return array(
				'key'     => $meta_key,
				'value'   => $min,
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		}

		return array(
			'key'     => $meta_key,
			'value'   => $max,
			'type'    => 'NUMERIC',
			'compare' => '<=',
		);
	}

	private static function to_float_or_null( $value ): ?float {
		return ( null === $value || '' === $value ) ? null : (float) $value;
	}

	private static function to_int_or_null( $value ): ?int {
		return ( null === $value || '' === $value ) ? null : absint( $value );
	}
}

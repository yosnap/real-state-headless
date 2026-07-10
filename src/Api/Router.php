<?php
/**
 * Registers every `inmo/v1` REST route. All read-only, all public
 * (`__return_true`) — access-level differences are handled by `Auth`,
 * `RateLimiter` and `FieldFilter`, not by REST permission callbacks.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class Router {

	public const NAMESPACE = 'inmo/v1';

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$properties = new PropertiesController();
		register_rest_route(
			self::NAMESPACE,
			'/properties',
			array(
				'methods'             => 'GET',
				'callback'            => array( $properties, 'index' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/properties/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $properties, 'show' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array( 'validate_callback' => array( self::class, 'validate_numeric_id' ) ),
				),
			)
		);

		$agents = new AgentsController();
		register_rest_route(
			self::NAMESPACE,
			'/agents',
			array(
				'methods'             => 'GET',
				'callback'            => array( $agents, 'index' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/agents/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $agents, 'show' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array( 'validate_callback' => array( self::class, 'validate_numeric_id' ) ),
				),
			)
		);

		$reviews = new ReviewsController();
		register_rest_route(
			self::NAMESPACE,
			'/reviews',
			array(
				'methods'             => 'GET',
				'callback'            => array( $reviews, 'index' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/openapi.json',
			array(
				'methods'             => 'GET',
				'callback'            => array( OpenApiGenerator::class, 'respond' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/docs',
			array(
				'methods'             => 'GET',
				'callback'            => static fn() => new \WP_REST_Response( array() ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * WP calls `validate_callback` as `($value, $request, $param)` — three
	 * args. A raw built-in function name like `'is_numeric'` fatals with
	 * `ArgumentCountError` under PHP 8+ (internal functions enforce their
	 * exact arity, unlike user-defined callables which silently ignore
	 * extra arguments). Wrapping it in a real method fixes that.
	 */
	public static function validate_numeric_id( $value ): bool {
		return is_numeric( $value );
	}
}

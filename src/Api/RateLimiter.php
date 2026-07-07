<?php
/**
 * Per-key hourly quota for `inmo/v1` requests, with `X-RateLimit-*`
 * response headers. Anonymous (keyless) requests get a coarser per-IP
 * per-minute cap instead — not a product quota, just DoS protection,
 * since `Auth`'s IP throttle only fires on invalid-key attempts.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class RateLimiter {

	private const QUOTAS             = array(
		'test' => 100,
		'live' => 1000,
	);
	private const ANONYMOUS_LIMIT    = 60;
	private const ANONYMOUS_WINDOW   = MINUTE_IN_SECONDS;

	/** @var array{limit:int,remaining:int,reset:int}|null */
	private static ?array $last_state = null;

	public function register(): void {
		add_filter( 'rest_pre_dispatch', array( $this, 'check' ), 10, 3 );
		add_filter( 'rest_post_dispatch', array( $this, 'add_headers' ), 10, 3 );
	}

	/**
	 * @param mixed            $result
	 * @param \WP_REST_Server  $server
	 * @param \WP_REST_Request $request
	 * @return mixed
	 */
	public function check( $result, $server, $request ) {
		if ( ! empty( $result ) ) {
			return $result;
		}

		if ( 0 !== strpos( (string) $request->get_route(), '/inmo/v1' ) ) {
			return $result;
		}

		$key = Auth::current_key();

		if ( null === $key ) {
			return $this->consume(
				'rsh_rl_anon_' . md5( self::client_ip() ),
				self::ANONYMOUS_LIMIT,
				self::ANONYMOUS_WINDOW,
				'rsh_rate_limit_exceeded_anonymous'
			);
		}

		$level = in_array( $key['level'] ?? '', array_keys( self::QUOTAS ), true ) ? $key['level'] : 'test';

		return $this->consume(
			'rsh_rl_' . $key['id'],
			self::QUOTAS[ $level ],
			HOUR_IN_SECONDS,
			'rsh_rate_limit_exceeded'
		);
	}

	/**
	 * @return \WP_Error|null
	 */
	private function consume( string $bucket_prefix, int $limit, int $window, string $error_code ): ?\WP_Error {
		$window_start  = (int) floor( time() / $window ) * $window;
		$reset         = $window_start + $window;
		$transient_key = $bucket_prefix . '_' . $window_start;
		$count         = (int) get_transient( $transient_key );

		if ( $count >= $limit ) {
			self::$last_state = array(
				'limit'     => $limit,
				'remaining' => 0,
				'reset'     => $reset,
			);

			return new \WP_Error(
				$error_code,
				__( 'Límite de solicitudes excedido.', 'real-state-headless' ),
				array( 'status' => 429 )
			);
		}

		set_transient( $transient_key, $count + 1, max( 1, $reset - time() ) );

		self::$last_state = array(
			'limit'     => $limit,
			'remaining' => max( 0, $limit - $count - 1 ),
			'reset'     => $reset,
		);

		return null;
	}

	private static function client_ip(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	}

	/**
	 * @param mixed $response
	 * @return mixed
	 */
	public function add_headers( $response ) {
		if ( null !== self::$last_state && is_object( $response ) && method_exists( $response, 'header' ) ) {
			$response->header( 'X-RateLimit-Limit', (string) self::$last_state['limit'] );
			$response->header( 'X-RateLimit-Remaining', (string) self::$last_state['remaining'] );
			$response->header( 'X-RateLimit-Reset', (string) self::$last_state['reset'] );
		}

		return $response;
	}
}

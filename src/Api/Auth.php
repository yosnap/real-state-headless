<?php
/**
 * Resolves the `X-API-Key` header for `inmo/v1` requests only — every other
 * REST request (core, other plugins) passes through untouched. A missing
 * key is treated as anonymous (public, minimal-permission) access; an
 * invalid/revoked key is rejected and counted against an IP throttle.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class Auth {

	private const MAX_FAILURES     = 10;
	private const THROTTLE_WINDOW  = 300; // 5 minutes.

	/** @var array<string,mixed>|null */
	private static ?array $resolved_key = null;

	private static bool $resolved = false;

	public function register(): void {
		add_filter( 'rest_authentication_errors', array( $this, 'authenticate' ) );
	}

	/**
	 * @param mixed $result
	 * @return mixed
	 */
	public function authenticate( $result ) {
		if ( ! empty( $result ) ) {
			return $result;
		}

		if ( ! self::is_inmo_request() ) {
			return $result;
		}

		$raw_key = self::get_header_key();

		if ( '' === $raw_key ) {
			self::$resolved_key = null;
			self::$resolved      = true;
			return $result;
		}

		$ip = self::client_ip();

		if ( self::is_throttled( $ip ) ) {
			return new \WP_Error(
				'rsh_too_many_attempts',
				__( 'Demasiados intentos fallidos. Probá de nuevo más tarde.', 'real-state-headless' ),
				array( 'status' => 429 )
			);
		}

		$row = ( new KeyManager() )->find_valid_by_raw( $raw_key );

		if ( null === $row ) {
			self::register_failure( $ip );
			return new \WP_Error(
				'rsh_invalid_api_key',
				__( 'API key inválida.', 'real-state-headless' ),
				array( 'status' => 401 )
			);
		}

		self::$resolved_key = $row;
		self::$resolved      = true;

		return $result;
	}

	/**
	 * @return array<string,mixed>|null Null when the request is anonymous
	 * or not an `inmo/v1` request.
	 */
	public static function current_key(): ?array {
		return self::$resolved_key;
	}

	public static function is_inmo_request(): bool {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
		return false !== strpos( $uri, 'inmo/v1' );
	}

	private static function get_header_key(): string {
		if ( isset( $_SERVER['HTTP_X_API_KEY'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_API_KEY'] ) );
		}

		return '';
	}

	private static function client_ip(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	}

	private static function is_throttled( string $ip ): bool {
		return (bool) get_transient( 'rsh_auth_block_' . md5( $ip ) );
	}

	private static function register_failure( string $ip ): void {
		$count_key = 'rsh_auth_fail_' . md5( $ip );
		$count     = (int) get_transient( $count_key ) + 1;

		if ( $count >= self::MAX_FAILURES ) {
			set_transient( 'rsh_auth_block_' . md5( $ip ), 1, self::THROTTLE_WINDOW );
			delete_transient( $count_key );
			return;
		}

		set_transient( $count_key, $count, self::THROTTLE_WINDOW );
	}
}

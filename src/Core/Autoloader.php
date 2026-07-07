<?php
/**
 * PSR-4-style autoloader for the RealStateHeadless namespace. No Composer.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Core;

defined( 'ABSPATH' ) || exit;

class Autoloader {

	private const NAMESPACE_PREFIX = 'RealStateHeadless\\';
	private const BASE_DIR         = RSH_PATH . 'src';

	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
		$path     = self::BASE_DIR . DIRECTORY_SEPARATOR . $relative . '.php';

		$real_base = realpath( self::BASE_DIR );
		$real_path = realpath( $path );

		if ( false === $real_path || 0 !== strpos( $real_path, $real_base ) ) {
			return;
		}

		require $real_path;
	}
}

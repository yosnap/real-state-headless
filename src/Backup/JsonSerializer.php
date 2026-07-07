<?php
/**
 * Thin JSON encode/decode boundary — JSON is the only supported format for
 * both export and import (no XML parser, no external-entity attack surface).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

defined( 'ABSPATH' ) || exit;

class JsonSerializer {

	/**
	 * @param array<string,mixed> $data
	 */
	public static function encode( array $data ): string {
		return (string) wp_json_encode( $data, JSON_PRETTY_PRINT );
	}

	/**
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function decode( string $json ) {
		$data = json_decode( $json, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new \WP_Error( 'rsh_invalid_json', __( 'El archivo no es un JSON válido.', 'real-state-headless' ) );
		}

		return $data;
	}
}

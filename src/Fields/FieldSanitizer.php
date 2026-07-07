<?php
/**
 * Single sanitization entry point every meta write (predefined or dynamic)
 * must go through, keyed by field type.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Fields;

defined( 'ABSPATH' ) || exit;

class FieldSanitizer {

	/** Field types the Custom Fields Builder is allowed to create. */
	public const DYNAMIC_TYPES = array( 'text', 'number', 'select', 'checkbox' );

	/**
	 * @param mixed $value
	 * @param array $choices Allowed values for type=select.
	 * @return mixed
	 */
	public static function sanitize( string $type, $value, array $choices = array() ) {
		if ( 'gallery' !== $type && 'checkbox' !== $type && ! is_scalar( $value ) ) {
			$value = '';
		}

		switch ( $type ) {
			case 'number':
				return (float) $value;

			case 'integer':
				return (int) $value;

			case 'checkbox':
				return (bool) $value;

			case 'select':
				$value = sanitize_text_field( (string) $value );
				return in_array( $value, $choices, true ) ? $value : '';

			case 'gallery':
				if ( ! is_array( $value ) ) {
					return array();
				}
				return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );

			case 'text':
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Maps a field type to the `register_post_meta` `type` argument.
	 */
	public static function rest_type( string $type ): string {
		switch ( $type ) {
			case 'number':
				return 'number';
			case 'integer':
				return 'integer';
			case 'checkbox':
				return 'boolean';
			case 'gallery':
				return 'array';
			case 'select':
			case 'text':
			default:
				return 'string';
		}
	}
}

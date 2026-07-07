<?php
/**
 * Predefined meta fields for `rsh_property`, registered on `init` with
 * `show_in_rest` so they surface in `/wp/v2/rsh_property` `meta`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Fields;

use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class PredefinedFields {

	/**
	 * Field key (without the `rsh_` meta prefix) => definition.
	 */
	public const DEFINITIONS = array(
		'precio'                 => array(
			'type'  => 'number',
			'label' => 'Precio',
		),
		'm2'                     => array(
			'type'  => 'number',
			'label' => 'Metros cuadrados',
		),
		'habitaciones'           => array(
			'type'  => 'integer',
			'label' => 'Habitaciones',
		),
		'banos'                  => array(
			'type'  => 'integer',
			'label' => 'Baños',
		),
		'certificado_energetico' => array(
			'type'    => 'select',
			'label'   => 'Certificado energético',
			'choices' => array( 'A', 'B', 'C', 'D', 'E', 'F', 'G' ),
		),
		'lat'                    => array(
			'type'  => 'number',
			'label' => 'Latitud',
		),
		'lng'                    => array(
			'type'  => 'number',
			'label' => 'Longitud',
		),
		'galeria'                => array(
			'type'  => 'gallery',
			'label' => 'Galería',
		),
	);

	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	public function register_meta(): void {
		foreach ( self::DEFINITIONS as $key => $definition ) {
			$this->register_field( $key, $definition );
		}
	}

	/**
	 * Precise coordinates are sensitive: `register_post_meta`'s
	 * `auth_callback` only gates REST *writes*, never reads, so any meta
	 * with `show_in_rest` truthy is visible on the native, unauthenticated
	 * `/wp/v2/rsh_property` endpoint regardless of `Api\FieldFilter`
	 * (which only applies inside the custom `inmo/v1` controllers). These
	 * two keys are kept out of `show_in_rest` entirely; every other
	 * predefined/dynamic field stays REST-visible per F2's contract.
	 */
	private const REST_HIDDEN_KEYS = array( 'lat', 'lng' );

	private function register_field( string $key, array $definition ): void {
		$type    = $definition['type'];
		$choices = $definition['choices'] ?? array();

		register_post_meta(
			Properties::POST_TYPE,
			self::meta_key( $key ),
			array(
				'single'            => true,
				'type'              => FieldSanitizer::rest_type( $type ),
				'show_in_rest'      => self::show_in_rest_schema( $key, $type ),
				'sanitize_callback' => static function ( $value ) use ( $type, $choices ) {
					return FieldSanitizer::sanitize( $type, $value, $choices );
				},
				'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	/**
	 * @return bool|array<string,mixed>
	 */
	private static function show_in_rest_schema( string $key, string $type ) {
		if ( in_array( $key, self::REST_HIDDEN_KEYS, true ) ) {
			return false;
		}

		if ( 'gallery' === $type ) {
			return array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'integer' ),
				),
			);
		}

		return true;
	}

	public static function meta_key( string $key ): string {
		return 'rsh_' . $key;
	}
}

<?php
/**
 * Registers the taxonomies attached to `rsh_property`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Taxonomies;

use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class Registrar {

	public const OPERATION     = 'rsh_operation';
	public const PROPERTY_TYPE = 'rsh_property_type';
	public const LOCATION      = 'rsh_location';

	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomies' ) );
	}

	public function register_taxonomies(): void {
		$this->register_operation();
		$this->register_property_type();
		$this->register_location();
	}

	private function register_operation(): void {
		register_taxonomy(
			self::OPERATION,
			array( Properties::POST_TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Operaciones', 'real-state-headless' ),
					'singular_name' => __( 'Operación', 'real-state-headless' ),
					'menu_name'     => __( 'Operación', 'real-state-headless' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'operacion' ),
			)
		);
	}

	private function register_property_type(): void {
		register_taxonomy(
			self::PROPERTY_TYPE,
			array( Properties::POST_TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Tipos de inmueble', 'real-state-headless' ),
					'singular_name' => __( 'Tipo de inmueble', 'real-state-headless' ),
					'menu_name'     => __( 'Tipo de inmueble', 'real-state-headless' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'tipo-inmueble' ),
			)
		);
	}

	private function register_location(): void {
		register_taxonomy(
			self::LOCATION,
			array( Properties::POST_TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Ubicaciones', 'real-state-headless' ),
					'singular_name' => __( 'Ubicación', 'real-state-headless' ),
					'menu_name'     => __( 'Ubicación', 'real-state-headless' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'ubicacion',
					'hierarchical' => true,
				),
			)
		);
	}
}

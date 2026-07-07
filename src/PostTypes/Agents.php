<?php
/**
 * `rsh_agent` custom post type (Agentes inmobiliarios).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\PostTypes;

defined( 'ABSPATH' ) || exit;

class Agents {

	public const POST_TYPE = 'rsh_agent';

	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Agentes', 'real-state-headless' ),
					'singular_name'      => __( 'Agente', 'real-state-headless' ),
					'add_new_item'       => __( 'Añadir agente', 'real-state-headless' ),
					'edit_item'          => __( 'Editar agente', 'real-state-headless' ),
					'new_item'           => __( 'Nuevo agente', 'real-state-headless' ),
					'view_item'          => __( 'Ver agente', 'real-state-headless' ),
					'search_items'       => __( 'Buscar agentes', 'real-state-headless' ),
					'not_found'          => __( 'No se encontraron agentes', 'real-state-headless' ),
					'not_found_in_trash' => __( 'No hay agentes en la papelera', 'real-state-headless' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => 'real-state-headless',
				'menu_icon'    => 'dashicons-businessperson',
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'agentes' ),
				'supports'     => array( 'title', 'editor', 'thumbnail' ),
			)
		);
	}
}

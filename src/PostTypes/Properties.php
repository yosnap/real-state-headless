<?php
/**
 * `rsh_property` custom post type (Inmuebles).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\PostTypes;

defined( 'ABSPATH' ) || exit;

class Properties {

	public const POST_TYPE = 'rsh_property';

	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_column' ), 10, 2 );
	}

	/**
	 * @param array<string,string> $columns
	 * @return array<string,string>
	 */
	public function admin_columns( array $columns ): array {
		$with_thumbnail = array();

		foreach ( $columns as $key => $label ) {
			$with_thumbnail[ $key ] = $label;

			if ( 'cb' === $key ) {
				$with_thumbnail['rsh_thumbnail'] = __( 'Miniatura', 'real-state-headless' );
			}
		}

		return $with_thumbnail;
	}

	public function render_admin_column( string $column, int $post_id ): void {
		if ( 'rsh_thumbnail' !== $column ) {
			return;
		}

		if ( has_post_thumbnail( $post_id ) ) {
			echo get_the_post_thumbnail( $post_id, array( 60, 60 ) );
		} else {
			echo '&#8212;';
		}
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Inmuebles', 'real-state-headless' ),
					'singular_name'      => __( 'Inmueble', 'real-state-headless' ),
					'add_new_item'       => __( 'Añadir inmueble', 'real-state-headless' ),
					'edit_item'          => __( 'Editar inmueble', 'real-state-headless' ),
					'new_item'           => __( 'Nuevo inmueble', 'real-state-headless' ),
					'view_item'          => __( 'Ver inmueble', 'real-state-headless' ),
					'search_items'       => __( 'Buscar inmuebles', 'real-state-headless' ),
					'not_found'          => __( 'No se encontraron inmuebles', 'real-state-headless' ),
					'not_found_in_trash' => __( 'No hay inmuebles en la papelera', 'real-state-headless' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => 'real-state-headless',
				'menu_icon'    => 'dashicons-admin-home',
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'inmuebles' ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			)
		);
	}
}

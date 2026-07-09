<?php
/**
 * `rsh_review` custom post type (Reseñas). Moderation happens via
 * `post_status` (pending/publish) — no native WP comments involved.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\PostTypes;

defined( 'ABSPATH' ) || exit;

class Reviews {

	public const POST_TYPE = 'rsh_review';

	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_rating_meta' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_column' ), 10, 2 );
	}

	/**
	 * @param array<string,string> $columns
	 * @return array<string,string>
	 */
	public function admin_columns( array $columns ): array {
		$with_rating = array();

		foreach ( $columns as $key => $label ) {
			$with_rating[ $key ] = $label;

			if ( 'title' === $key ) {
				$with_rating['rsh_rating'] = __( 'Calificación', 'real-state-headless' );
			}
		}

		return $with_rating;
	}

	public function render_admin_column( string $column, int $post_id ): void {
		if ( 'rsh_rating' !== $column ) {
			return;
		}

		$rating = max( 0, min( 5, (int) get_post_meta( $post_id, 'rsh_rating', true ) ) );

		printf( '<span aria-label="%s">', esc_attr( sprintf( /* translators: %d: rating out of 5 */ __( '%d de 5 estrellas', 'real-state-headless' ), $rating ) ) );
		for ( $i = 1; $i <= 5; $i++ ) {
			printf(
				'<span class="dashicons %s" style="color:#e1a948;font-size:18px;width:18px;height:18px;"></span>',
				$i <= $rating ? 'dashicons-star-filled' : 'dashicons-star-empty'
			);
		}
		echo '</span>';
	}

	public function register_rating_meta(): void {
		register_post_meta(
			self::POST_TYPE,
			'rsh_rating',
			array(
				'single'            => true,
				'type'              => 'integer',
				'show_in_rest'      => true,
				'sanitize_callback' => static function ( $value ): int {
					return max( 1, min( 5, (int) $value ) );
				},
				'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Reseñas', 'real-state-headless' ),
					'singular_name'      => __( 'Reseña', 'real-state-headless' ),
					'add_new_item'       => __( 'Añadir reseña', 'real-state-headless' ),
					'edit_item'          => __( 'Editar reseña', 'real-state-headless' ),
					'new_item'           => __( 'Nueva reseña', 'real-state-headless' ),
					'view_item'          => __( 'Ver reseña', 'real-state-headless' ),
					'search_items'       => __( 'Buscar reseñas', 'real-state-headless' ),
					'not_found'          => __( 'No se encontraron reseñas', 'real-state-headless' ),
					'not_found_in_trash' => __( 'No hay reseñas en la papelera', 'real-state-headless' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => 'real-state-headless',
				'menu_icon'    => 'dashicons-star-half',
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'resenas' ),
				'supports'     => array( 'title', 'editor' ),
			)
		);
	}
}

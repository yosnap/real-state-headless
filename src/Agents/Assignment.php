<?php
/**
 * "Agentes responsables" meta box on `rsh_property`: assigns one or more
 * users with the agent role to a property. Stores `rsh_agent_ids` (single
 * array meta, REST-visible) plus repeated `rsh_agent_id` rows (one per
 * agent) so `Agents\Panel` can scope queries with a plain `meta_query`
 * instead of matching inside a serialized array.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Agents;

use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class Assignment {

	public const META_IDS   = 'rsh_agent_ids';
	public const META_ID_ROW = 'rsh_agent_id';

	private const NONCE_ACTION = 'rsh_save_property_agents';
	private const NONCE_NAME   = 'rsh_property_agents_nonce';

	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ) );
	}

	public function register_meta(): void {
		// `show_in_rest` stays false: `rsh_property` is a public REST post type,
		// and `auth_callback` only gates writes, not reads — exposing this would
		// let anonymous visitors enumerate agent WP_User IDs via the meta field.
		register_post_meta(
			Properties::POST_TYPE,
			self::META_IDS,
			array(
				'single'            => true,
				'type'              => 'array',
				'show_in_rest'      => false,
				'sanitize_callback' => static function ( $value ) {
					if ( ! is_array( $value ) ) {
						return array();
					}
					return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
				},
				'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	public function add_meta_box(): void {
		add_meta_box(
			'rsh-property-agents',
			__( 'Agentes responsables', 'real-state-headless' ),
			array( $this, 'render' ),
			Properties::POST_TYPE,
			'side',
			'default'
		);
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$assigned = get_post_meta( $post->ID, self::META_IDS, true );
		$assigned = is_array( $assigned ) ? array_map( 'absint', $assigned ) : array();

		$agents = get_users( array( 'role' => Role::SLUG, 'orderby' => 'display_name' ) );

		if ( empty( $agents ) ) {
			echo '<p>' . esc_html__( 'No hay usuarios con el rol Agente Inmobiliario todavía.', 'real-state-headless' ) . '</p>';
			return;
		}

		echo '<select name="rsh_agent_ids[]" multiple="multiple" style="width:100%;height:120px;">';
		foreach ( $agents as $agent ) {
			printf(
				'<option value="%1$d"%2$s>%3$s</option>',
				(int) $agent->ID,
				selected( in_array( (int) $agent->ID, $assigned, true ), true, false ),
				esc_html( $agent->display_name )
			);
		}
		echo '</select>';
	}

	public function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( Properties::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		if (
			! isset( $_POST[ self::NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$submitted = isset( $_POST['rsh_agent_ids'] ) && is_array( $_POST['rsh_agent_ids'] )
			? array_values( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['rsh_agent_ids'] ) ) ) ) )
			: array();

		update_post_meta( $post_id, self::META_IDS, $submitted );

		delete_post_meta( $post_id, self::META_ID_ROW );
		foreach ( $submitted as $agent_id ) {
			add_post_meta( $post_id, self::META_ID_ROW, $agent_id, false );
		}
	}
}

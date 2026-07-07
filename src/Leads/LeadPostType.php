<?php
/**
 * `rsh_lead` custom post type. Private: personal data, never exposed via REST.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Leads;

defined( 'ABSPATH' ) || exit;

class LeadPostType {

	public const POST_TYPE = 'rsh_lead';

	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Leads', 'real-state-headless' ),
					'singular_name'      => __( 'Lead', 'real-state-headless' ),
					'view_item'          => __( 'Ver lead', 'real-state-headless' ),
					'search_items'       => __( 'Buscar leads', 'real-state-headless' ),
					'not_found'          => __( 'No se encontraron leads', 'real-state-headless' ),
					'not_found_in_trash' => __( 'No hay leads en la papelera', 'real-state-headless' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'show_in_menu' => 'real-state-headless',
				'menu_icon'    => 'dashicons-email-alt',
				'has_archive'  => false,
				'supports'     => array( 'title' ),
				// Leads carry personal data (name, email, phone, message). Restrict
				// every capability to administrators only — not the default 'post'
				// type behaviour, which would also let Editors read/edit them.
				'capabilities' => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'create_posts'       => 'do_not_allow',
				),
				'map_meta_cap' => true,
			)
		);
	}
}

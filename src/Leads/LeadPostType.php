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

	/**
	 * A fully custom `capability_type` (singular, plural) — NOT a hand
	 * written `capabilities` array reusing `'manage_options'` as the
	 * value. Two prior attempts at restricting this CPT to admins broke
	 * things site-wide: mapping the meta-cap keys (`edit_post`,
	 * `read_post`, `delete_post`) to the *existing* primitive
	 * `'manage_options'` corrupted that primitive everywhere —
	 * `_post_type_meta_capabilities()` builds a reverse lookup
	 * (`$post_type_meta_caps[$value] = $core_key`), so any later
	 * `map_meta_cap('manage_options', ...)` with no object ID got
	 * rerouted into an object check that always fails (broke
	 * Fields Builder/API Keys/Installer/Backup from v0.3.0 to v1.0.1,
	 * undetected because reviews were static and no smoke test called
	 * `current_user_can('manage_options')`). Reusing one *custom* string
	 * for both the meta-cap keys AND the list-level keys (`edit_posts`
	 * etc.) reproduces the identical self-collision, just scoped to
	 * that one string. `capability_type` + `map_meta_cap` is what WP
	 * core's own 'page'/'post' types use — it generates distinct
	 * singular (meta) and plural (primitive) capability names with no
	 * collision risk, which a hand-rolled `capabilities` array has to
	 * get exactly right by hand every time.
	 */
	public const CAPABILITY_TYPE = array( 'rsh_lead', 'rsh_leads' );

	/**
	 * The plural, list-level capabilities granted to administrators (see
	 * `Activator::activate()` / `Plugin::maybe_grant_lead_capability()`).
	 * The singular meta-caps (edit_rsh_lead/read_rsh_lead/delete_rsh_lead)
	 * don't need a direct grant — `map_meta_cap()` resolves them against
	 * these primitives automatically.
	 */
	public const PRIMITIVE_CAPS = array(
		'edit_rsh_leads',
		'edit_others_rsh_leads',
		'publish_rsh_leads',
		'read_private_rsh_leads',
		'delete_rsh_leads',
		'delete_private_rsh_leads',
		'delete_published_rsh_leads',
		'delete_others_rsh_leads',
		'edit_private_rsh_leads',
		'edit_published_rsh_leads',
	);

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
				// Leads carry personal data (name, email, phone, message). A
				// fully custom capability_type means only administrators (who
				// get PRIMITIVE_CAPS explicitly granted) can read/edit/delete
				// them — not the default 'post' type behaviour, which would
				// also let Editors in.
				'capability_type' => self::CAPABILITY_TYPE,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
}

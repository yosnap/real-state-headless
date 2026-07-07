<?php
/**
 * Uninstall cleanup. Only runs the destructive branch below if the admin
 * explicitly opted in via the "Desinstalación" checkbox on the plugin's
 * status page (`rsh_delete_on_uninstall` option). WP_User accounts are
 * NEVER deleted, even when opted in — only plugin-owned data.
 *
 * @package RealStateHeadless
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'rsh_version' );
delete_option( 'rsh_flush_rewrites' );

if ( '1' !== get_option( 'rsh_delete_on_uninstall' ) ) {
	delete_option( 'rsh_delete_on_uninstall' );
	return;
}

if ( ! defined( 'RSH_PATH' ) ) {
	define( 'RSH_PATH', plugin_dir_path( __FILE__ ) );
}

require_once RSH_PATH . 'src/Core/Autoloader.php';
RealStateHeadless\Core\Autoloader::register();

// Taxonomies aren't registered in this standalone request; get_terms()
// requires them to be, so register just the taxonomy structure (reusing
// the real plugin class, not a duplicated slug list) before querying.
( new RealStateHeadless\Taxonomies\Registrar() )->register_taxonomies();

$post_types = array(
	RealStateHeadless\PostTypes\Properties::POST_TYPE,
	RealStateHeadless\PostTypes\Agents::POST_TYPE,
	RealStateHeadless\PostTypes\Reviews::POST_TYPE,
	RealStateHeadless\Leads\LeadPostType::POST_TYPE,
);

foreach ( $post_types as $post_type ) {
	$post_ids = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $post_ids as $post_id ) {
		$attachment_ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'post_parent'    => $post_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $attachment_ids as $attachment_id ) {
			wp_delete_attachment( $attachment_id, true );
		}

		wp_delete_post( $post_id, true );
	}
}

foreach (
	array(
		RealStateHeadless\Taxonomies\Registrar::OPERATION,
		RealStateHeadless\Taxonomies\Registrar::PROPERTY_TYPE,
		RealStateHeadless\Taxonomies\Registrar::LOCATION,
	) as $taxonomy
) {
	$term_ids = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);

	if ( ! is_wp_error( $term_ids ) ) {
		foreach ( $term_ids as $term_id ) {
			wp_delete_term( $term_id, $taxonomy );
		}
	}
}

foreach (
	array(
		'rsh_field_definitions',
		'rsh_unsplash_api_key',
		'rsh_search_cache_version',
		'rsh_api_keys_db_version',
		'rsh_delete_on_uninstall',
	) as $option
) {
	delete_option( $option );
}

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . RealStateHeadless\Api\KeyTable::table_name() ); // phpcs:ignore -- table name has no user input.

wp_clear_scheduled_hook( 'rsh_backup_cleanup_orphans' );

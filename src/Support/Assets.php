<?php
/**
 * Enqueues admin-facing assets, versioned with RSH_VERSION for cache-busting.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Support;

defined( 'ABSPATH' ) || exit;

class Assets {

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function enqueue_admin_assets( string $hook ): void {
		if ( 'toplevel_page_real-state-headless' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'rsh-admin',
			RSH_URL . 'assets/admin/css/admin.css',
			array(),
			RSH_VERSION
		);
	}
}

<?php
/**
 * Top-level admin menu and status/welcome page.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Admin;

defined( 'ABSPATH' ) || exit;

class AdminMenu {

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	public function add_menu(): void {
		add_menu_page(
			__( 'Real State', 'real-state-headless' ),
			__( 'Real State', 'real-state-headless' ),
			'manage_options',
			'real-state-headless',
			array( $this, 'render_status_page' ),
			'dashicons-admin-multisite',
			26
		);
	}

	public function render_status_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$modules = array(
			__( 'Fundación del plugin', 'real-state-headless' )               => true,
			__( 'Arquitectura de datos + Fields Builder', 'real-state-headless' ) => false,
			__( 'Agentes, Leads y comunicación', 'real-state-headless' )       => false,
			__( 'API Headless', 'real-state-headless' )                       => false,
			__( 'Instalador de datos demo', 'real-state-headless' )           => false,
			__( 'Backup / Restore', 'real-state-headless' )                   => false,
		);
		?>
		<div class="wrap rsh-status-page">
			<h1><?php esc_html_e( 'Real State Headless', 'real-state-headless' ); ?></h1>
			<p>
				<?php
				printf(
					/* translators: %s: plugin version */
					esc_html__( 'Versión instalada: %s', 'real-state-headless' ),
					esc_html( RSH_VERSION )
				);
				?>
			</p>
			<h2><?php esc_html_e( 'Módulos', 'real-state-headless' ); ?></h2>
			<ul class="rsh-status-modules">
				<?php foreach ( $modules as $label => $done ) : ?>
					<li>
						<span class="dashicons <?php echo esc_attr( $done ? 'dashicons-yes-alt' : 'dashicons-marker' ); ?>"></span>
						<?php echo esc_html( $label ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}

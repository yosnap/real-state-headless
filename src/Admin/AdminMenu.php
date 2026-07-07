<?php
/**
 * Top-level admin menu and status/welcome page.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Admin;

defined( 'ABSPATH' ) || exit;

class AdminMenu {

	private const UNINSTALL_NONCE_ACTION = 'rsh_save_uninstall_pref';
	private const UNINSTALL_NONCE_NAME   = 'rsh_uninstall_pref_nonce';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'maybe_save_uninstall_preference' ) );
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
			__( 'Arquitectura de datos + Fields Builder', 'real-state-headless' ) => true,
			__( 'Agentes, Leads y comunicación', 'real-state-headless' )       => true,
			__( 'API Headless', 'real-state-headless' )                       => true,
			__( 'Instalador de datos demo', 'real-state-headless' )           => true,
			__( 'Backup / Restore', 'real-state-headless' )                   => true,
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

			<h2><?php esc_html_e( 'Desinstalación', 'real-state-headless' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( self::UNINSTALL_NONCE_ACTION, self::UNINSTALL_NONCE_NAME ); ?>
				<label>
					<input type="checkbox" name="rsh_delete_on_uninstall" value="1" <?php checked( get_option( 'rsh_delete_on_uninstall' ), '1' ); ?> />
					<?php esc_html_e( 'Borrar todos los datos del plugin (inmuebles, agentes, reseñas, leads, opciones, API keys) al desinstalarlo. Las cuentas de usuario NUNCA se borran.', 'real-state-headless' ); ?>
				</label>
				<p><button type="submit" name="rsh_save_uninstall_pref" class="button"><?php esc_html_e( 'Guardar', 'real-state-headless' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	public function maybe_save_uninstall_preference(): void {
		if ( ! isset( $_POST['rsh_save_uninstall_pref'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if (
			! isset( $_POST[ self::UNINSTALL_NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::UNINSTALL_NONCE_NAME ] ) ), self::UNINSTALL_NONCE_ACTION )
		) {
			return;
		}

		update_option( 'rsh_delete_on_uninstall', ! empty( $_POST['rsh_delete_on_uninstall'] ) ? '1' : '0' );
	}
}

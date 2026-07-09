<?php
/**
 * "Instalador Demo" admin page: Unsplash key setting, install button with
 * a live progress bar/log, and a demo-data cleanup button.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Installer;

defined( 'ABSPATH' ) || exit;

class InstallerPage {

	private const NONCE_ACTION = 'rsh_installer';
	private const PAGE_SLUG    = 'rsh-installer';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_submenu' ) );
		add_action( 'wp_ajax_rsh_install_batch', array( $this, 'ajax_install_batch' ) );
		add_action( 'wp_ajax_rsh_clean_demo', array( $this, 'ajax_clean_demo' ) );
		add_action( 'wp_ajax_rsh_save_unsplash_key', array( $this, 'ajax_save_unsplash_key' ) );
	}

	public function add_submenu(): void {
		add_submenu_page(
			'real-state-headless',
			__( 'Instalador Demo', 'real-state-headless' ),
			__( 'Instalador Demo', 'real-state-headless' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_style( 'rsh-installer', RSH_URL . 'assets/admin/css/installer.css', array(), RSH_VERSION );
		wp_enqueue_script_module( 'rsh-installer', RSH_URL . 'assets/admin/js/installer.js', array(), RSH_VERSION );

		$config = array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( self::NONCE_ACTION ),
			'hasUnsplash'  => '' !== UnsplashClient::get_api_key(),
			'i18n'         => array(
				'confirmClean' => __( '¿Eliminar todos los datos demo? Esta acción no se puede deshacer.', 'real-state-headless' ),
				'installing'   => __( 'Instalando…', 'real-state-headless' ),
				'done'         => __( 'Instalación completa.', 'real-state-headless' ),
				'error'        => __( 'Ocurrió un error durante la instalación.', 'real-state-headless' ),
			),
		);
		?>
		<div class="wrap rsh-installer-page">
			<h1><?php esc_html_e( 'Instalador Demo', 'real-state-headless' ); ?></h1>

			<h2><?php esc_html_e( 'Unsplash (opcional)', 'real-state-headless' ); ?></h2>
			<p><?php esc_html_e( 'Sin API key, el instalador crea los datos sin imágenes (modo placeholder).', 'real-state-headless' ); ?></p>
			<?php if ( $config['hasUnsplash'] ) : ?>
				<p class="rsh-unsplash-saved"><?php esc_html_e( 'Ya hay una API key guardada. Dejá el campo vacío para mantenerla, o pegá una nueva para reemplazarla.', 'real-state-headless' ); ?></p>
			<?php endif; ?>
			<form id="rsh-unsplash-form">
				<input type="password" id="rsh-unsplash-key" placeholder="<?php echo esc_attr( $config['hasUnsplash'] ? __( '•••••••••••• (guardada)', 'real-state-headless' ) : __( 'Access Key de Unsplash', 'real-state-headless' ) ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Guardar', 'real-state-headless' ); ?></button>
				<span class="rsh-unsplash-status"></span>
			</form>

			<h2><?php esc_html_e( 'Datos demo', 'real-state-headless' ); ?></h2>
			<table class="form-table rsh-installer-counts">
				<tr>
					<th><label for="rsh-count-properties"><?php esc_html_e( 'Inmuebles', 'real-state-headless' ); ?></label></th>
					<td><input type="number" id="rsh-count-properties" min="1" max="200" value="<?php echo esc_attr( (string) DemoDataFactory::PROPERTY_COUNT ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="rsh-count-agents"><?php esc_html_e( 'Agentes', 'real-state-headless' ); ?></label></th>
					<td><input type="number" id="rsh-count-agents" min="1" max="20" value="<?php echo esc_attr( (string) DemoDataFactory::AGENT_COUNT ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="rsh-count-reviews"><?php esc_html_e( 'Reseñas', 'real-state-headless' ); ?></label></th>
					<td><input type="number" id="rsh-count-reviews" min="1" max="200" value="<?php echo esc_attr( (string) DemoDataFactory::REVIEW_COUNT ); ?>" /></td>
				</tr>
			</table>
			<p>
				<button type="button" id="rsh-install-btn" class="button button-primary"><?php esc_html_e( 'Instalar datos demo', 'real-state-headless' ); ?></button>
				<button type="button" id="rsh-clean-btn" class="button button-secondary"><?php esc_html_e( 'Limpiar datos demo', 'real-state-headless' ); ?></button>
			</p>

			<div id="rsh-installer-progress-wrap" hidden>
				<div id="rsh-installer-progress-bar"><span></span></div>
				<pre id="rsh-installer-log"></pre>
			</div>
		</div>
		<script type="application/json" id="rsh-installer-config">
			<?php echo wp_json_encode( $config ); ?>
		</script>
		<?php
	}

	public function ajax_install_batch(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$counts = array(
			'properties' => isset( $_POST['properties'] ) ? absint( $_POST['properties'] ) : DemoDataFactory::PROPERTY_COUNT,
			'agents'     => isset( $_POST['agents'] ) ? absint( $_POST['agents'] ) : DemoDataFactory::AGENT_COUNT,
			'reviews'    => isset( $_POST['reviews'] ) ? absint( $_POST['reviews'] ) : DemoDataFactory::REVIEW_COUNT,
		);

		wp_send_json_success( ( new BatchInstaller() )->run_next_batch( $counts ) );
	}

	public function ajax_clean_demo(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		wp_send_json_success( ( new DemoCleaner() )->clean() );
	}

	public function ajax_save_unsplash_key(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';

		// An empty submission means "keep the existing key" (the UI tells the
		// user to leave the field blank to do that) — never overwrite a saved
		// key with a blank one.
		if ( '' !== $key ) {
			UnsplashClient::set_api_key( $key );
		}

		wp_send_json_success( array( 'hasUnsplash' => '' !== UnsplashClient::get_api_key() ) );
	}
}

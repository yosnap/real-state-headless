<?php
/**
 * Admin UI to generate/revoke API keys. The raw secret is only ever sent to
 * the browser in the AJAX response right after creation — never persisted
 * in plaintext, never re-displayed afterwards.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Admin;

use RealStateHeadless\Api\KeyManager;
use RealStateHeadless\Api\RateLimiter;

defined( 'ABSPATH' ) || exit;

class ApiKeysPage {

	private const NONCE_ACTION = 'rsh_api_keys';
	private const PAGE_SLUG    = 'rsh-api-keys';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_submenu' ) );
		add_action( 'wp_ajax_rsh_create_api_key', array( $this, 'ajax_create' ) );
		add_action( 'wp_ajax_rsh_revoke_api_key', array( $this, 'ajax_revoke' ) );
		add_action( 'wp_ajax_rsh_delete_api_key', array( $this, 'ajax_delete' ) );
	}

	public function add_submenu(): void {
		add_submenu_page(
			'real-state-headless',
			__( 'API Keys', 'real-state-headless' ),
			__( 'API Keys', 'real-state-headless' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script_module(
			'rsh-api-keys',
			RSH_URL . 'assets/admin/js/api-keys.js',
			array(),
			RSH_VERSION
		);

		$config = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			'levels'  => KeyManager::LEVELS,
			'keys'    => ( new KeyManager() )->list(),
			'i18n'    => array(
				'confirmRevoke' => __( '¿Revocar esta key? Dejará de funcionar de inmediato.', 'real-state-headless' ),
				'confirmDelete' => __( '¿Eliminar definitivamente esta key revocada? No se puede deshacer.', 'real-state-headless' ),
				'copySecret'    => __( 'Copiá esta key ahora — no se puede volver a mostrar.', 'real-state-headless' ),
				'copied'        => __( '¡Copiada!', 'real-state-headless' ),
				'copy'          => __( 'Copiar', 'real-state-headless' ),
				'dismiss'       => __( 'Ocultar', 'real-state-headless' ),
				'genericError'  => __( 'Ocurrió un error.', 'real-state-headless' ),
			),
		);
		?>
		<div class="wrap rsh-api-keys-page">
			<h1><?php esc_html_e( 'API Keys', 'real-state-headless' ); ?></h1>

			<p>
				<?php
				printf(
					/* translators: 1: <code>inmo/v1</code>, 2: test quota/hour, 3: live quota/hour, 4: anonymous requests/minute */
					esc_html__( 'Todos los endpoints de %1$s son de lectura y funcionan con o sin API key. Una key solo cambia dos cosas: la cuota de uso (test: %2$d/h, live: %3$d/h — sin key, %4$d req/min por IP) y, si se lo activás abajo, si revela la ubicación precisa (lat/lng) de los inmuebles en la respuesta de /properties.', 'real-state-headless' ),
					'<code>inmo/v1</code>',
					RateLimiter::QUOTAS['test'],
					RateLimiter::QUOTAS['live'],
					RateLimiter::ANONYMOUS_LIMIT
				);
				?>
				<a href="<?php echo esc_url( rest_url( 'inmo/v1/docs' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ver documentación de endpoints', 'real-state-headless' ); ?></a>
			</p>

			<div id="rsh-api-keys-root"></div>
		</div>
		<script type="application/json" id="rsh-api-keys-config">
			<?php echo wp_json_encode( $config ); ?>
		</script>
		<?php
	}

	public function ajax_create(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$level = isset( $_POST['level'] ) ? sanitize_key( wp_unslash( $_POST['level'] ) ) : 'test';

		if ( ! in_array( $level, KeyManager::LEVELS, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Nivel inválido.', 'real-state-headless' ) ) );
		}

		$permissions = array(
			'reveal_precise_location' => ! empty( $_POST['reveal_precise_location'] ),
		);

		$result = ( new KeyManager() )->create( $level, $permissions, get_current_user_id() );

		wp_send_json_success(
			array(
				'key'  => $result['key'],
				'keys' => ( new KeyManager() )->list(),
			)
		);
	}

	public function ajax_revoke(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( $id <= 0 || ! ( new KeyManager() )->revoke( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo revocar la key.', 'real-state-headless' ) ) );
		}

		wp_send_json_success( array( 'keys' => ( new KeyManager() )->list() ) );
	}

	public function ajax_delete(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$id      = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$manager = new KeyManager();
		$key     = $id > 0 ? $manager->find( $id ) : null;

		// Hard delete is only ever allowed on an already-revoked key — a
		// working key must go through revoke() first, so it can never
		// vanish without an explicit deactivation step.
		if ( ! $key || ! $key['revoked'] || ! $manager->delete( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Solo se pueden eliminar keys ya revocadas.', 'real-state-headless' ) ) );
		}

		wp_send_json_success( array( 'keys' => $manager->list() ) );
	}
}

<?php
/**
 * "Backup" admin page: scoped export (download via authenticated stream,
 * never a public URL) and batched, schema-validated restore.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\PostTypes\Reviews;
use RealStateHeadless\Leads\LeadPostType;

defined( 'ABSPATH' ) || exit;

class BackupPage {

	private const NONCE_ACTION      = 'rsh_backup';
	private const PAGE_SLUG         = 'rsh-backup';
	private const RESTORE_TTL       = 600; // 10 minutes.
	private const MAX_UPLOAD_BYTES  = 10 * MB_IN_BYTES;
	private const CLEANUP_HOOK      = 'rsh_backup_cleanup_orphans';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_submenu' ) );
		add_action( 'wp_ajax_rsh_backup_export', array( $this, 'ajax_export' ) );
		add_action( 'wp_ajax_rsh_backup_download', array( $this, 'ajax_download' ) );
		add_action( 'wp_ajax_rsh_backup_restore_start', array( $this, 'ajax_restore_start' ) );
		add_action( 'wp_ajax_rsh_backup_restore_batch', array( $this, 'ajax_restore_batch' ) );

		add_action( self::CLEANUP_HOOK, array( SecureDownload::class, 'purge_expired' ) );
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CLEANUP_HOOK );
		}
	}

	public function add_submenu(): void {
		add_submenu_page(
			'real-state-headless',
			__( 'Backup', 'real-state-headless' ),
			__( 'Backup', 'real-state-headless' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script_module( 'rsh-backup', RSH_URL . 'assets/admin/js/backup.js', array(), RSH_VERSION );

		$config = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			'i18n'    => array(
				'exporting' => __( 'Generando backup…', 'real-state-headless' ),
				'restoring' => __( 'Restaurando…', 'real-state-headless' ),
				'error'     => __( 'Ocurrió un error.', 'real-state-headless' ),
				'done'      => __( 'Completado.', 'real-state-headless' ),
			),
		);

		$post_types = array(
			Properties::POST_TYPE   => __( 'Inmuebles', 'real-state-headless' ),
			Agents::POST_TYPE       => __( 'Agentes', 'real-state-headless' ),
			Reviews::POST_TYPE      => __( 'Reseñas', 'real-state-headless' ),
			LeadPostType::POST_TYPE => __( 'Leads', 'real-state-headless' ),
		);
		?>
		<div class="wrap rsh-backup-page">
			<h1><?php esc_html_e( 'Backup', 'real-state-headless' ); ?></h1>

			<h2><?php esc_html_e( 'Exportar', 'real-state-headless' ); ?></h2>
			<form id="rsh-export-form">
				<?php foreach ( $post_types as $slug => $label ) : ?>
					<label>
						<input type="checkbox" name="types[]" value="<?php echo esc_attr( $slug ); ?>" checked />
						<?php echo esc_html( $label ); ?>
					</label><br />
				<?php endforeach; ?>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Exportar', 'real-state-headless' ); ?></button></p>
				<p class="rsh-export-status"></p>
			</form>

			<h2><?php esc_html_e( 'Restaurar', 'real-state-headless' ); ?></h2>
			<form id="rsh-restore-form">
				<input type="file" id="rsh-restore-file" accept="application/json" />
				<p><button type="submit" class="button button-secondary"><?php esc_html_e( 'Restaurar', 'real-state-headless' ); ?></button></p>
				<div id="rsh-restore-progress-wrap" hidden>
					<div id="rsh-restore-progress-bar"><span></span></div>
					<pre id="rsh-restore-log"></pre>
				</div>
			</form>
		</div>
		<script type="application/json" id="rsh-backup-config">
			<?php echo wp_json_encode( $config ); ?>
		</script>
		<?php
	}

	public function ajax_export(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$allowed = array( Properties::POST_TYPE, Agents::POST_TYPE, Reviews::POST_TYPE, LeadPostType::POST_TYPE );
		$types   = isset( $_POST['types'] ) && is_array( $_POST['types'] )
			? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['types'] ) ), $allowed ) )
			: array();

		if ( empty( $types ) ) {
			wp_send_json_error( array( 'message' => __( 'Elegí al menos un tipo de contenido.', 'real-state-headless' ) ) );
		}

		$dataset = ( new Exporter() )->collect( $types );
		$token   = SecureDownload::store( JsonSerializer::encode( $dataset ) );

		wp_send_json_success(
			array(
				'downloadUrl' => add_query_arg(
					array(
						'action' => 'rsh_backup_download',
						'token'  => $token,
						'nonce'  => wp_create_nonce( self::NONCE_ACTION ),
					),
					admin_url( 'admin-ajax.php' )
				),
			)
		);
	}

	public function ajax_download(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}

		$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';

		if ( '' === $token || ! SecureDownload::stream_and_delete( $token ) ) {
			wp_die( esc_html__( 'Backup no encontrado o ya descargado.', 'real-state-headless' ) );
		}

		exit;
	}

	public function ajax_restore_start(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		if ( empty( $_FILES['backup_file'] ) || UPLOAD_ERR_OK !== ( $_FILES['backup_file']['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			wp_send_json_error( array( 'message' => __( 'No se recibió un archivo válido.', 'real-state-headless' ) ) );
		}

		if ( ( $_FILES['backup_file']['size'] ?? 0 ) > self::MAX_UPLOAD_BYTES ) {
			wp_send_json_error( array( 'message' => __( 'El archivo excede el tamaño máximo permitido (10MB).', 'real-state-headless' ) ) );
		}

		$tmp_name = $_FILES['backup_file']['tmp_name'];
		$contents = is_uploaded_file( $tmp_name ) ? file_get_contents( $tmp_name ) : false;

		if ( false === $contents ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo leer el archivo subido.', 'real-state-headless' ) ) );
		}

		$data = JsonSerializer::decode( $contents );

		if ( is_wp_error( $data ) ) {
			wp_send_json_error( array( 'message' => $data->get_error_message() ) );
		}

		$valid = SchemaValidator::validate( $data );

		if ( is_wp_error( $valid ) ) {
			wp_send_json_error( array( 'message' => $valid->get_error_message() ) );
		}

		$token = wp_generate_uuid4();
		set_transient( 'rsh_restore_' . $token, $data, self::RESTORE_TTL );

		wp_send_json_success(
			array(
				'token' => $token,
				'total' => count( $data['posts'] ),
			)
		);
	}

	public function ajax_restore_batch(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$token  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;

		$data = get_transient( 'rsh_restore_' . $token );

		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => __( 'La sesión de restauración expiró. Volvé a subir el archivo.', 'real-state-headless' ) ) );
		}

		$result = ( new Importer() )->run_batch( $data, $offset );

		if ( $result['done'] ) {
			delete_transient( 'rsh_restore_' . $token );
		}

		wp_send_json_success( $result );
	}
}

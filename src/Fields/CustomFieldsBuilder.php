<?php
/**
 * Admin UI + AJAX CRUD for user-defined `rsh_property` fields, persisted in
 * the `rsh_field_definitions` option and auto-registered as post meta on
 * every `init`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Fields;

use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class CustomFieldsBuilder {

	private const OPTION_KEY   = 'rsh_field_definitions';
	private const NONCE_ACTION = 'rsh_fields_builder';
	private const PAGE_SLUG    = 'rsh-fields-builder';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_submenu' ) );
		add_action( 'init', array( $this, 'register_dynamic_meta' ) );
		add_action( 'wp_ajax_rsh_save_field_def', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_rsh_delete_field_def', array( $this, 'ajax_delete' ) );
	}

	public function add_submenu(): void {
		add_submenu_page(
			'real-state-headless',
			__( 'Campos personalizados', 'real-state-headless' ),
			__( 'Campos personalizados', 'real-state-headless' ),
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
			'rsh-fields-builder',
			RSH_URL . 'assets/admin/js/fields-builder.js',
			array(),
			RSH_VERSION
		);

		$config = array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( self::NONCE_ACTION ),
			'definitions'  => self::get_definitions(),
			'reservedKeys' => array_keys( PredefinedFields::DEFINITIONS ),
			'types'        => FieldSanitizer::DYNAMIC_TYPES,
			'i18n'         => array(
				'confirmDelete' => __( '¿Eliminar este campo? Los valores guardados no se borran.', 'real-state-headless' ),
				'saveError'     => __( 'No se pudo guardar el campo.', 'real-state-headless' ),
			),
		);
		?>
		<div class="wrap rsh-fields-builder-page">
			<h1><?php esc_html_e( 'Campos personalizados del inmueble', 'real-state-headless' ); ?></h1>
			<div id="rsh-fields-builder-root"></div>
		</div>
		<script type="application/json" id="rsh-fields-builder-config">
			<?php echo wp_json_encode( $config ); ?>
		</script>
		<?php
	}

	public function ajax_save(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$key   = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';

		$choices = array();
		if ( isset( $_POST['choices'] ) && is_array( $_POST['choices'] ) ) {
			foreach ( wp_unslash( $_POST['choices'] ) as $choice ) {
				$choice = sanitize_text_field( $choice );
				if ( '' !== $choice ) {
					$choices[] = $choice;
				}
			}
		}

		if ( '' === $key || strlen( $key ) > 32 ) {
			wp_send_json_error( array( 'message' => __( 'Nombre de campo inválido.', 'real-state-headless' ) ) );
		}

		if ( in_array( $key, array_keys( PredefinedFields::DEFINITIONS ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Ese nombre ya lo usa un campo predefinido.', 'real-state-headless' ) ) );
		}

		if ( '' === $label ) {
			wp_send_json_error( array( 'message' => __( 'La etiqueta es obligatoria.', 'real-state-headless' ) ) );
		}

		if ( ! in_array( $type, FieldSanitizer::DYNAMIC_TYPES, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Tipo de campo inválido.', 'real-state-headless' ) ) );
		}

		if ( 'select' === $type && empty( $choices ) ) {
			wp_send_json_error( array( 'message' => __( 'Un campo de selección necesita al menos una opción.', 'real-state-headless' ) ) );
		}

		$definitions           = self::get_definitions();
		$definitions[ $key ]   = array(
			'key'     => $key,
			'label'   => $label,
			'type'    => $type,
			'choices' => 'select' === $type ? $choices : array(),
		);

		update_option( self::OPTION_KEY, array_values( $definitions ) );
		do_action( 'rsh_field_definitions_updated' );

		wp_send_json_success( array( 'definitions' => self::get_definitions() ) );
	}

	public function ajax_delete(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'real-state-headless' ) ), 403 );
		}

		$key         = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$definitions = self::get_definitions();

		unset( $definitions[ $key ] );

		update_option( self::OPTION_KEY, array_values( $definitions ) );
		do_action( 'rsh_field_definitions_updated' );

		wp_send_json_success( array( 'definitions' => self::get_definitions() ) );
	}

	/**
	 * @return array<string, array{key:string,label:string,type:string,choices:array}>
	 */
	public static function get_definitions(): array {
		$stored = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		$definitions = array();

		foreach ( $stored as $definition ) {
			if ( ! is_array( $definition ) || empty( $definition['key'] ) || empty( $definition['type'] ) ) {
				continue;
			}

			if ( ! in_array( $definition['type'], FieldSanitizer::DYNAMIC_TYPES, true ) ) {
				continue;
			}

			$key                 = sanitize_key( $definition['key'] );
			$definitions[ $key ] = array(
				'key'     => $key,
				'label'   => (string) ( $definition['label'] ?? $key ),
				'type'    => $definition['type'],
				'choices' => isset( $definition['choices'] ) && is_array( $definition['choices'] ) ? $definition['choices'] : array(),
			);
		}

		return $definitions;
	}

	public function register_dynamic_meta(): void {
		foreach ( self::get_definitions() as $definition ) {
			$type    = $definition['type'];
			$choices = $definition['choices'];

			register_post_meta(
				Properties::POST_TYPE,
				PredefinedFields::meta_key( $definition['key'] ),
				array(
					'single'            => true,
					'type'              => FieldSanitizer::rest_type( $type ),
					'show_in_rest'      => true,
					'sanitize_callback' => static function ( $value ) use ( $type, $choices ) {
						return FieldSanitizer::sanitize( $type, $value, $choices );
					},
					'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}

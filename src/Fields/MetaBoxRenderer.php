<?php
/**
 * Renders and saves the Inmueble (predefined + dynamic fields + gallery)
 * and Reseña (rating) meta boxes.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Fields;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Reviews;

defined( 'ABSPATH' ) || exit;

class MetaBoxRenderer {

	private const PROPERTY_NONCE_ACTION = 'rsh_save_property_meta';
	private const PROPERTY_NONCE_NAME   = 'rsh_property_nonce';
	private const REVIEW_NONCE_ACTION   = 'rsh_save_review_meta';
	private const REVIEW_NONCE_NAME     = 'rsh_review_nonce';

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_gallery_picker' ) );
	}

	public function add_meta_boxes(): void {
		add_meta_box(
			'rsh-property-fields',
			__( 'Datos del inmueble', 'real-state-headless' ),
			array( $this, 'render_property_meta_box' ),
			Properties::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'rsh-review-rating',
			__( 'Valoración', 'real-state-headless' ),
			array( $this, 'render_review_meta_box' ),
			Reviews::POST_TYPE,
			'side',
			'default'
		);
	}

	public function enqueue_gallery_picker( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || Properties::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script_module(
			'rsh-gallery-picker',
			RSH_URL . 'assets/admin/js/gallery-picker.js',
			array(),
			RSH_VERSION
		);
	}

	public function render_property_meta_box( \WP_Post $post ): void {
		wp_nonce_field( self::PROPERTY_NONCE_ACTION, self::PROPERTY_NONCE_NAME );

		echo '<table class="form-table rsh-meta-table">';

		foreach ( PredefinedFields::DEFINITIONS as $key => $definition ) {
			$meta_key = PredefinedFields::meta_key( $key );
			$value    = get_post_meta( $post->ID, $meta_key, true );

			if ( 'gallery' === $definition['type'] ) {
				$this->render_gallery_row( $key, is_array( $value ) ? $value : array() );
				continue;
			}

			$this->render_field_row( $key, $definition, $value );
		}

		foreach ( CustomFieldsBuilder::get_definitions() as $definition ) {
			$key      = $definition['key'];
			$meta_key = PredefinedFields::meta_key( $key );
			$value    = get_post_meta( $post->ID, $meta_key, true );

			$this->render_field_row( $key, $definition, $value );
		}

		echo '</table>';
	}

	private function render_field_row( string $key, array $definition, $value ): void {
		$field_id = 'rsh-field-' . $key;
		$name     = 'rsh_meta[' . $key . ']';

		echo '<tr><th><label for="' . esc_attr( $field_id ) . '">' . esc_html( $definition['label'] ) . '</label></th><td>';

		switch ( $definition['type'] ) {
			case 'select':
				echo '<select id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $name ) . '">';
				echo '<option value="">' . esc_html__( '— Seleccionar —', 'real-state-headless' ) . '</option>';
				foreach ( $definition['choices'] as $choice ) {
					printf(
						'<option value="%1$s"%2$s>%1$s</option>',
						esc_attr( $choice ),
						selected( $value, $choice, false )
					);
				}
				echo '</select>';
				break;

			case 'checkbox':
				printf(
					'<input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s />',
					esc_attr( $field_id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false )
				);
				break;

			case 'number':
			case 'integer':
				printf(
					'<input type="number" step="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" />',
					'integer' === $definition['type'] ? '1' : 'any',
					esc_attr( $field_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'text':
			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					esc_attr( $field_id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
		}

		echo '</td></tr>';
	}

	private function render_gallery_row( string $key, array $attachment_ids ): void {
		$name = 'rsh_meta[' . $key . ']';

		echo '<tr><th>' . esc_html__( 'Galería', 'real-state-headless' ) . '</th><td>';
		printf(
			'<input type="hidden" class="rsh-gallery-ids" name="%s" value="%s" />',
			esc_attr( $name ),
			esc_attr( implode( ',', $attachment_ids ) )
		);
		echo '<div class="rsh-gallery-preview">';
		foreach ( $attachment_ids as $attachment_id ) {
			echo wp_get_attachment_image( $attachment_id, 'thumbnail' );
		}
		echo '</div>';
		echo '<p><button type="button" class="button rsh-gallery-select">' . esc_html__( 'Seleccionar imágenes', 'real-state-headless' ) . '</button></p>';
		echo '</td></tr>';
	}

	public function render_review_meta_box( \WP_Post $post ): void {
		wp_nonce_field( self::REVIEW_NONCE_ACTION, self::REVIEW_NONCE_NAME );

		$rating = (int) get_post_meta( $post->ID, 'rsh_rating', true );
		?>
		<label for="rsh-review-rating">
			<?php esc_html_e( 'Puntuación (1-5)', 'real-state-headless' ); ?>
		</label>
		<select id="rsh-review-rating" name="rsh_rating">
			<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
				<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( $rating, $i ); ?>><?php echo esc_html( (string) $i ); ?></option>
			<?php endfor; ?>
		</select>
		<?php
	}

	public function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$post_type = get_post_type( $post_id );

		if ( Properties::POST_TYPE === $post_type ) {
			$this->save_property( $post_id );
		} elseif ( Reviews::POST_TYPE === $post_type ) {
			$this->save_review( $post_id );
		}
	}

	private function save_property( int $post_id ): void {
		if (
			! isset( $_POST[ self::PROPERTY_NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::PROPERTY_NONCE_NAME ] ) ), self::PROPERTY_NONCE_ACTION )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$submitted = isset( $_POST['rsh_meta'] ) && is_array( $_POST['rsh_meta'] ) ? wp_unslash( $_POST['rsh_meta'] ) : array();

		$definitions = PredefinedFields::DEFINITIONS;
		foreach ( CustomFieldsBuilder::get_definitions() as $definition ) {
			$definitions[ $definition['key'] ] = $definition;
		}

		foreach ( $definitions as $key => $definition ) {
			$meta_key = PredefinedFields::meta_key( $key );
			$type     = $definition['type'];
			$choices  = $definition['choices'] ?? array();

			if ( 'gallery' === $type ) {
				$raw   = isset( $submitted[ $key ] ) ? (string) $submitted[ $key ] : '';
				$value = '' === $raw ? array() : explode( ',', $raw );
			} elseif ( 'checkbox' === $type ) {
				$value = isset( $submitted[ $key ] );
			} else {
				$value = $submitted[ $key ] ?? '';
			}

			update_post_meta( $post_id, $meta_key, FieldSanitizer::sanitize( $type, $value, $choices ) );
		}
	}

	private function save_review( int $post_id ): void {
		if (
			! isset( $_POST[ self::REVIEW_NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::REVIEW_NONCE_NAME ] ) ), self::REVIEW_NONCE_ACTION )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		if ( ! isset( $_POST['rsh_rating'] ) ) {
			return;
		}

		$rating = (int) wp_unslash( $_POST['rsh_rating'] );
		$rating = max( 1, min( 5, $rating ) );

		update_post_meta( $post_id, 'rsh_rating', $rating );
	}
}

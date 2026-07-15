<?php
/**
 * Contact fields (phone/email/whatsapp) on the public `rsh_agent` profile,
 * plus the link back to the WP_User that `Assignment` assigns to a
 * property. That link (`rsh_agent_user_id`) is what lets `PropertiesController`
 * resolve a property's "Agentes responsables" (WP_User IDs, never exposed
 * in REST) into full public agent profiles.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Agents;

use RealStateHeadless\PostTypes\Agents;

defined( 'ABSPATH' ) || exit;

class ProfileFields {

	public const META_USER_ID = 'rsh_agent_user_id';
	public const META_PHONE    = 'rsh_agent_phone';
	public const META_EMAIL    = 'rsh_agent_email';
	public const META_WHATSAPP = 'rsh_agent_whatsapp';

	private const NONCE_ACTION = 'rsh_save_agent_profile';
	private const NONCE_NAME   = 'rsh_agent_profile_nonce';

	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ) );
	}

	public function register_meta(): void {
		register_post_meta(
			Agents::POST_TYPE,
			self::META_USER_ID,
			array(
				'single'            => true,
				'type'              => 'integer',
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);

		foreach ( array( self::META_PHONE, self::META_WHATSAPP ) as $meta_key ) {
			register_post_meta(
				Agents::POST_TYPE,
				$meta_key,
				array(
					'single'            => true,
					'type'              => 'string',
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}

		register_post_meta(
			Agents::POST_TYPE,
			self::META_EMAIL,
			array(
				'single'            => true,
				'type'              => 'string',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_email',
				'auth_callback'     => static function ( bool $allowed, string $meta_key, int $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	public function add_meta_box(): void {
		add_meta_box(
			'rsh-agent-profile-fields',
			__( 'Contacto y usuario vinculado', 'real-state-headless' ),
			array( $this, 'render' ),
			Agents::POST_TYPE,
			'side',
			'default'
		);
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$user_id  = absint( get_post_meta( $post->ID, self::META_USER_ID, true ) );
		$phone    = get_post_meta( $post->ID, self::META_PHONE, true );
		$email    = get_post_meta( $post->ID, self::META_EMAIL, true );
		$whatsapp = get_post_meta( $post->ID, self::META_WHATSAPP, true );

		$users = get_users( array( 'role' => Role::SLUG, 'orderby' => 'display_name' ) );

		echo '<p><label>' . esc_html__( 'Usuario vinculado', 'real-state-headless' ) . '</label><br>';
		echo '<select name="rsh_agent_user_id" style="width:100%;">';
		echo '<option value="0">' . esc_html__( '— Ninguno —', 'real-state-headless' ) . '</option>';
		foreach ( $users as $user ) {
			printf(
				'<option value="%1$d"%2$s>%3$s</option>',
				(int) $user->ID,
				selected( $user_id, (int) $user->ID, false ),
				esc_html( $user->display_name )
			);
		}
		echo '</select></p>';

		echo '<p><label>' . esc_html__( 'Teléfono', 'real-state-headless' ) . '</label><br>';
		printf( '<input type="text" name="rsh_agent_phone" value="%s" style="width:100%%;"></p>', esc_attr( $phone ) );

		echo '<p><label>' . esc_html__( 'Email', 'real-state-headless' ) . '</label><br>';
		printf( '<input type="email" name="rsh_agent_email" value="%s" style="width:100%%;"></p>', esc_attr( $email ) );

		echo '<p><label>' . esc_html__( 'WhatsApp', 'real-state-headless' ) . '</label><br>';
		printf( '<input type="text" name="rsh_agent_whatsapp" value="%s" style="width:100%%;"></p>', esc_attr( $whatsapp ) );
	}

	public function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( Agents::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		if (
			! isset( $_POST[ self::NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$user_id = absint( $_POST['rsh_agent_user_id'] ?? 0 );

		// A WP_User maps to at most one public profile: unlink it from any
		// other `rsh_agent` post before claiming it here, so `find_post_id_by_user()`
		// can never resolve to a stale/duplicate profile.
		if ( $user_id > 0 ) {
			$previous_post_id = self::find_post_id_by_user( $user_id );
			if ( null !== $previous_post_id && $previous_post_id !== $post_id ) {
				update_post_meta( $previous_post_id, self::META_USER_ID, 0 );
			}
		}

		update_post_meta( $post_id, self::META_USER_ID, $user_id );
		update_post_meta( $post_id, self::META_PHONE, sanitize_text_field( wp_unslash( $_POST['rsh_agent_phone'] ?? '' ) ) );
		update_post_meta( $post_id, self::META_EMAIL, sanitize_email( wp_unslash( $_POST['rsh_agent_email'] ?? '' ) ) );
		update_post_meta( $post_id, self::META_WHATSAPP, sanitize_text_field( wp_unslash( $_POST['rsh_agent_whatsapp'] ?? '' ) ) );
	}

	/**
	 * Reverse lookup: given a WP_User ID (as stored in a property's
	 * `Assignment::META_IDS`), find the public `rsh_agent` profile linked
	 * to that user, if any.
	 */
	public static function find_post_id_by_user( int $user_id ): ?int {
		if ( $user_id <= 0 ) {
			return null;
		}

		$query = new \WP_Query(
			array(
				'post_type'      => Agents::POST_TYPE,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => self::META_USER_ID,
						'value' => $user_id,
					),
				),
			)
		);

		return $query->posts[0] ?? null;
	}
}

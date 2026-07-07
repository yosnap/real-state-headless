<?php
/**
 * Handles `[rsh_lead_form]` submissions via admin-ajax (priv + nopriv):
 * nonce check, honeypot check, strict sanitization, `rsh_lead` insertion,
 * and delegating the notification email to `Mailer`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Leads;

use RealStateHeadless\Agents\Assignment;
use RealStateHeadless\PostTypes\Properties;

defined( 'ABSPATH' ) || exit;

class LeadHandler {

	public function register(): void {
		add_action( 'wp_ajax_rsh_submit_lead', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_rsh_submit_lead', array( $this, 'handle' ) );
	}

	public function handle(): void {
		check_ajax_referer( 'rsh_submit_lead', 'rsh_lead_nonce' );

		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Solicitud inválida.', 'real-state-headless' ) ), 400 );
		}

		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		$property_id = isset( $_POST['property_id'] ) ? absint( $_POST['property_id'] ) : 0;

		if ( '' === $name || '' === $message || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Completá nombre, email y mensaje.', 'real-state-headless' ) ), 400 );
		}

		if ( $property_id > 0 && Properties::POST_TYPE !== get_post_type( $property_id ) ) {
			$property_id = 0;
		}

		$agent_ids = $property_id > 0 ? get_post_meta( $property_id, Assignment::META_IDS, true ) : array();
		$agent_ids = is_array( $agent_ids ) ? array_map( 'absint', $agent_ids ) : array();

		/**
		 * Fires right before a lead is inserted. A callback can, for
		 * example, reject obvious spam by calling `wp_send_json_error()`
		 * and `exit` itself (this action does not stop the default flow).
		 *
		 * @param array{name:string,email:string,phone:string,message:string,property_id:int} $lead
		 */
		do_action( 'rsh_before_lead_saved', compact( 'name', 'email', 'phone', 'message', 'property_id' ) );

		$lead_id = wp_insert_post(
			array(
				'post_type'   => LeadPostType::POST_TYPE,
				'post_title'  => '' !== $name ? $name : $email,
				'post_status' => 'publish',
			),
			true
		);

		if ( is_wp_error( $lead_id ) ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo registrar la consulta.', 'real-state-headless' ) ), 500 );
		}

		update_post_meta( $lead_id, 'rsh_name', $name );
		update_post_meta( $lead_id, 'rsh_email', $email );
		update_post_meta( $lead_id, 'rsh_phone', $phone );
		update_post_meta( $lead_id, 'rsh_message', $message );
		update_post_meta( $lead_id, 'rsh_property_id', $property_id );
		update_post_meta( $lead_id, 'rsh_agent_ids', $agent_ids );
		update_post_meta( $lead_id, 'rsh_source', 'website' );

		foreach ( $agent_ids as $agent_id ) {
			add_post_meta( $lead_id, Assignment::META_ID_ROW, $agent_id, false );
		}

		$sent = ( new Mailer() )->notify( $lead_id, $agent_ids );
		update_post_meta( $lead_id, 'rsh_mail_sent', $sent ? '1' : '0' );

		/**
		 * Fires after a lead has been saved and its notification email
		 * attempted (regardless of delivery success — check `rsh_mail_sent`
		 * post meta for that).
		 *
		 * @param int   $lead_id
		 * @param int[] $agent_ids
		 */
		do_action( 'rsh_after_lead_saved', $lead_id, $agent_ids );

		wp_send_json_success( array( 'message' => __( '¡Gracias! Te contactaremos pronto.', 'real-state-headless' ) ) );
	}
}

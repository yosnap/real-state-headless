<?php
/**
 * Sends the lead notification email to assigned agents (or the site admin
 * as a fallback) via `wp_mail()`. No user input is placed in headers.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Leads;

defined( 'ABSPATH' ) || exit;

class Mailer {

	/**
	 * @param int[] $agent_ids
	 */
	public function notify( int $lead_id, array $agent_ids ): bool {
		$recipients = array();

		foreach ( $agent_ids as $agent_id ) {
			$user = get_userdata( $agent_id );
			if ( $user && is_email( $user->user_email ) ) {
				$recipients[] = $user->user_email;
			}
		}

		$recipients[] = get_option( 'admin_email' );
		$recipients   = array_values( array_unique( array_filter( $recipients, 'is_email' ) ) );

		if ( empty( $recipients ) ) {
			return false;
		}

		$name    = (string) get_post_meta( $lead_id, 'rsh_name', true );
		$email   = (string) get_post_meta( $lead_id, 'rsh_email', true );
		$phone   = (string) get_post_meta( $lead_id, 'rsh_phone', true );
		$message = (string) get_post_meta( $lead_id, 'rsh_message', true );

		$subject = sprintf(
			/* translators: %s: lead name */
			__( 'Nuevo lead: %s', 'real-state-headless' ),
			'' !== $name ? $name : $email
		);

		$body = implode(
			"\n",
			array_filter(
				array(
					sprintf( __( 'Nombre: %s', 'real-state-headless' ), $name ),
					sprintf( __( 'Email: %s', 'real-state-headless' ), $email ),
					'' !== $phone ? sprintf( __( 'Teléfono: %s', 'real-state-headless' ), $phone ) : '',
					'',
					sprintf( __( 'Mensaje: %s', 'real-state-headless' ), $message ),
				)
			)
		);

		return wp_mail( $recipients, $subject, $body );
	}
}

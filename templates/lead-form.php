<?php
/**
 * Lead form markup. Included by `Leads\LeadForm`.
 *
 * Expects in scope: int $property_id.
 *
 * @package RealStateHeadless
 */

defined( 'ABSPATH' ) || exit;
?>
<form class="rsh-lead-form" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
	<?php wp_nonce_field( 'rsh_submit_lead', 'rsh_lead_nonce' ); ?>
	<input type="hidden" name="property_id" value="<?php echo esc_attr( (string) $property_id ); ?>" />

	<p class="rsh-lead-field-hidden" aria-hidden="true">
		<label for="rsh-lead-website"><?php esc_html_e( 'Sitio web', 'real-state-headless' ); ?></label>
		<input type="text" id="rsh-lead-website" name="website" tabindex="-1" autocomplete="off" />
	</p>

	<p>
		<label for="rsh-lead-name"><?php esc_html_e( 'Nombre', 'real-state-headless' ); ?></label>
		<input type="text" id="rsh-lead-name" name="name" required />
	</p>

	<p>
		<label for="rsh-lead-email"><?php esc_html_e( 'Email', 'real-state-headless' ); ?></label>
		<input type="email" id="rsh-lead-email" name="email" required />
	</p>

	<p>
		<label for="rsh-lead-phone"><?php esc_html_e( 'Teléfono', 'real-state-headless' ); ?></label>
		<input type="tel" id="rsh-lead-phone" name="phone" />
	</p>

	<p>
		<label for="rsh-lead-message"><?php esc_html_e( 'Mensaje', 'real-state-headless' ); ?></label>
		<textarea id="rsh-lead-message" name="message" rows="4" required></textarea>
	</p>

	<p>
		<button type="submit"><?php esc_html_e( 'Enviar consulta', 'real-state-headless' ); ?></button>
	</p>

	<p class="rsh-lead-status" role="status" aria-live="polite"></p>
</form>
<style>
	.rsh-lead-field-hidden { position: absolute !important; left: -9999px !important; }
</style>

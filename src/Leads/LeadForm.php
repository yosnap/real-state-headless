<?php
/**
 * `[rsh_lead_form property_id=""]` shortcode. Loads its JS module only
 * when the shortcode actually renders (conditional asset loading).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Leads;

defined( 'ABSPATH' ) || exit;

class LeadForm {

	public function register(): void {
		add_shortcode( 'rsh_lead_form', array( $this, 'render' ) );
	}

	public function render( $atts ): string {
		$atts = shortcode_atts( array( 'property_id' => 0 ), $atts, 'rsh_lead_form' );

		wp_enqueue_script_module(
			'rsh-lead-form',
			RSH_URL . 'assets/admin/js/lead-form.js',
			array(),
			RSH_VERSION
		);

		ob_start();
		$property_id = absint( $atts['property_id'] );
		include RSH_PATH . 'templates/lead-form.php';

		return (string) ob_get_clean();
	}
}

<?php
/**
 * `[rsh_agent_panel]` shortcode: read-only frontend panel scoped to the
 * logged-in agent's own properties and leads. Never exposes wp-admin.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Agents;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\Leads\LeadPostType;

defined( 'ABSPATH' ) || exit;

class Panel {

	public function register(): void {
		add_shortcode( 'rsh_agent_panel', array( $this, 'render' ) );
	}

	public function render(): string {
		if ( ! is_user_logged_in() || ! in_array( Role::SLUG, wp_get_current_user()->roles, true ) ) {
			ob_start();
			?>
			<p class="rsh-agent-panel-denied"><?php esc_html_e( 'Acceso restringido a agentes.', 'real-state-headless' ); ?></p>
			<?php
			return (string) ob_get_clean();
		}

		$user_id = get_current_user_id();

		$properties = new \WP_Query(
			array(
				'post_type'      => Properties::POST_TYPE,
				'posts_per_page' => 50,
				'meta_query'     => array(
					array(
						'key'   => Assignment::META_ID_ROW,
						'value' => $user_id,
					),
				),
			)
		);

		$leads = new \WP_Query(
			array(
				'post_type'      => LeadPostType::POST_TYPE,
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array(
					array(
						'key'   => Assignment::META_ID_ROW,
						'value' => $user_id,
					),
				),
			)
		);

		ob_start();
		include RSH_PATH . 'templates/agent-panel.php';

		wp_reset_postdata();

		return (string) ob_get_clean();
	}
}

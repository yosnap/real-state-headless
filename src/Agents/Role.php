<?php
/**
 * `rsh_agent_role` — minimal-capability role for real estate agents.
 * Added on activation only; never removed on deactivation (data preserved).
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Agents;

defined( 'ABSPATH' ) || exit;

class Role {

	public const SLUG = 'rsh_agent_role';

	public static function add_role(): void {
		if ( null !== get_role( self::SLUG ) ) {
			return;
		}

		add_role(
			self::SLUG,
			__( 'Agente Inmobiliario', 'real-state-headless' ),
			array(
				'read' => true,
			)
		);
	}
}

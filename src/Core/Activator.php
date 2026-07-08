<?php
/**
 * Runs on plugin activation. Registers baseline options and schedules a
 * rewrite-rules flush that fires once post types/taxonomies from later
 * phases have registered on `init`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Core;

use RealStateHeadless\Agents\Role;
use RealStateHeadless\Api\KeyTable;
use RealStateHeadless\Leads\LeadPostType;

defined( 'ABSPATH' ) || exit;

class Activator {

	public static function activate(): void {
		add_option( 'rsh_version', RSH_VERSION );
		update_option( 'rsh_flush_rewrites', '1' );
		Role::add_role();
		KeyTable::maybe_create();

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( LeadPostType::PRIMITIVE_CAPS as $cap ) {
				if ( ! $admin->has_cap( $cap ) ) {
					$admin->add_cap( $cap );
				}
			}
		}
	}
}

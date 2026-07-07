<?php
/**
 * Runs on plugin deactivation. Flushes rewrite rules only; never deletes data.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Core;

defined( 'ABSPATH' ) || exit;

class Deactivator {

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}

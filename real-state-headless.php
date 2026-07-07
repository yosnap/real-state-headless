<?php
/**
 * Plugin Name:       Real State Headless
 * Plugin URI:        https://sn4p.dev
 * Description:       CMS headless inmobiliario en WP puro (sin ACF ni terceros): CPTs, campos dinámicos, API REST con keys/OpenAPI, leads, instalador demo y backup.
 * Version:           0.5.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            sn4p.dev
 * Author URI:        https://sn4p.dev
 * License:           Free para uso no comercial
 * Text Domain:       real-state-headless
 * Domain Path:       /languages
 *
 * @package RealStateHeadless
 */

defined( 'ABSPATH' ) || exit;

define( 'RSH_VERSION', '0.5.0' );
define( 'RSH_FILE', __FILE__ );
define( 'RSH_PATH', plugin_dir_path( __FILE__ ) );
define( 'RSH_URL', plugin_dir_url( __FILE__ ) );
define( 'RSH_TEXT_DOMAIN', 'real-state-headless' );

require_once RSH_PATH . 'src/Core/Autoloader.php';

RealStateHeadless\Core\Autoloader::register();

register_activation_hook( __FILE__, array( 'RealStateHeadless\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'RealStateHeadless\\Core\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		RealStateHeadless\Core\Plugin::instance()->boot();
	}
);

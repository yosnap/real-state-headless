<?php
/**
 * Plugin orchestrator singleton. Wires submodules on plugins_loaded.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Core;

use RealStateHeadless\Admin\AdminMenu;
use RealStateHeadless\Support\Assets;
use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\PostTypes\Reviews;
use RealStateHeadless\Taxonomies\Registrar;
use RealStateHeadless\Fields\PredefinedFields;
use RealStateHeadless\Fields\MetaBoxRenderer;
use RealStateHeadless\Fields\CustomFieldsBuilder;
use RealStateHeadless\Agents\Assignment;
use RealStateHeadless\Agents\Panel;
use RealStateHeadless\Agents\ProfileFields;
use RealStateHeadless\Leads\LeadPostType;
use RealStateHeadless\Leads\LeadForm;
use RealStateHeadless\Leads\LeadHandler;
use RealStateHeadless\Admin\ApiKeysPage;
use RealStateHeadless\Api\Auth;
use RealStateHeadless\Api\RateLimiter;
use RealStateHeadless\Api\Router;
use RealStateHeadless\Api\SearchCache;
use RealStateHeadless\Api\SwaggerUi;
use RealStateHeadless\Installer\InstallerPage;
use RealStateHeadless\Backup\BackupPage;

defined( 'ABSPATH' ) || exit;

class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {}

	public function boot(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrites' ), 20 );
		add_action( 'init', array( $this, 'maybe_sync_version' ) );
		add_action( 'init', array( $this, 'maybe_grant_lead_capability' ) );

		( new AdminMenu() )->register();
		( new Assets() )->register();

		( new Properties() )->register();
		( new Agents() )->register();
		( new Reviews() )->register();
		( new Registrar() )->register();

		( new PredefinedFields() )->register();
		( new MetaBoxRenderer() )->register();
		( new CustomFieldsBuilder() )->register();

		( new Assignment() )->register();
		( new Panel() )->register();
		( new ProfileFields() )->register();

		( new LeadPostType() )->register();
		( new LeadForm() )->register();
		( new LeadHandler() )->register();

		( new ApiKeysPage() )->register();
		( new Auth() )->register();
		( new RateLimiter() )->register();
		( new Router() )->register();
		( new SearchCache() )->register();
		( new SwaggerUi() )->register();

		( new InstallerPage() )->register();
		( new BackupPage() )->register();
	}

	/**
	 * Loaded on `init` (not `plugins_loaded`) to avoid the WP 6.7+
	 * `_doing_it_wrong()` notice for translations triggered too early.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( RSH_TEXT_DOMAIN, false, dirname( plugin_basename( RSH_FILE ) ) . '/languages' );
	}

	/**
	 * Idempotent flush triggered by Activator. Runs after CPTs/taxonomies
	 * (added in later phases) have registered on `init` at the default priority.
	 */
	public function maybe_flush_rewrites(): void {
		if ( ! get_option( 'rsh_flush_rewrites' ) ) {
			return;
		}

		flush_rewrite_rules();
		delete_option( 'rsh_flush_rewrites' );
	}

	/**
	 * `Activator::activate()` uses `add_option()`, which is a no-op on
	 * every activation after the first — the `rsh_version` option was
	 * getting permanently stuck at whatever version was live during the
	 * plugin's very first activation. Syncing it here instead keeps it
	 * accurate across plugin updates without requiring a reactivation.
	 */
	public function maybe_sync_version(): void {
		if ( get_option( 'rsh_version' ) !== RSH_VERSION ) {
			update_option( 'rsh_version', RSH_VERSION );
		}
	}

	/**
	 * Self-heals sites that activated before `LeadPostType::MANAGE_CAP`
	 * existed (`Activator::activate()` only grants it on a fresh
	 * activation, which already-active installs never re-run).
	 */
	public function maybe_grant_lead_capability(): void {
		$admin = get_role( 'administrator' );
		if ( ! $admin ) {
			return;
		}
		foreach ( LeadPostType::PRIMITIVE_CAPS as $cap ) {
			if ( ! $admin->has_cap( $cap ) ) {
				$admin->add_cap( $cap );
			}
		}
	}
}

<?php
/**
 * Plugin Name:       WP Smart Workspace
 * Plugin URI:        https://github.com/yourusername/wp-smart-workspace
 * Description:       Enterprise workspace layer for WordPress: projects, tasks, documents, teams — REST API, React admin, activity logs, and multisite-aware foundations.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Your Organization
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-smart-workspace
 * Domain Path:       /languages
 * Network:            true
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace;

use WPSmartWorkspace\Core\Activator;
use WPSmartWorkspace\Core\Bootstrap;
use WPSmartWorkspace\Core\Deactivator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSMART_WORKSPACE_VERSION', '0.1.0' );
define( 'WPSMART_WORKSPACE_PLUGIN_FILE', __FILE__ );
define( 'WPSMART_WORKSPACE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSMART_WORKSPACE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPSMART_WORKSPACE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

$wpsmart_autoload = WPSMART_WORKSPACE_PLUGIN_DIR . 'vendor/autoload.php';

if ( is_readable( $wpsmart_autoload ) ) {
	require_once $wpsmart_autoload;
} else {
	require_once WPSMART_WORKSPACE_PLUGIN_DIR . 'includes/psr4-autoload.php';

	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			echo '<div class="notice notice-warning"><p>';
			echo esc_html__( 'WP Smart Workspace is running without Composer autoload. Run `composer install` in the plugin directory for PHPUnit/tooling alignment.', 'wp-smart-workspace' );
			echo '</p></div>';
		}
	);
}

require_once WPSMART_WORKSPACE_PLUGIN_DIR . 'includes/helpers.php';

register_activation_hook( WPSMART_WORKSPACE_PLUGIN_FILE, array( Activator::class, 'activate' ) );
register_deactivation_hook( WPSMART_WORKSPACE_PLUGIN_FILE, array( Deactivator::class, 'deactivate' ) );

/**
 * Bootstrap when WordPress is ready.
 */
add_action(
	'plugins_loaded',
	static function (): void {
		( new Bootstrap() )->run();
	},
	5
);

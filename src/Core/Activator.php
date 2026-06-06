<?php
/**
 * Activation & schema provisioning.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Core;

use WPSmartWorkspace\Database\Schema;

/**
 * Handles single-site and network-wide activation.
 */
final class Activator {

	/**
	 * @param bool $network_wide Whether the plugin was network-activated.
	 * @return void
	 */
	public static function activate( bool $network_wide ): void {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}
		} else {
			self::activate_site();
		}

		if ( $network_wide && is_multisite() ) {
			update_network_option( get_current_network_id(), 'wpsmart_workspace_network_version', WPSMART_WORKSPACE_VERSION );
		}
	}

	/**
	 * Per-site activation routine.
	 *
	 * @return void
	 */
	private static function activate_site(): void {
		Schema::create_activity_table();

		if ( false === get_option( 'wpsmart_workspace_settings', false ) ) {
			add_option(
				'wpsmart_workspace_settings',
				array(
					'notifications_email' => true,
					'dashboard_cache_ttl' => 120,
				)
			);
		}

		flush_rewrite_rules( false );

		if ( ! wp_next_scheduled( 'wpsmart_workspace_daily_notifications' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wpsmart_workspace_daily_notifications' );
		}
	}
}

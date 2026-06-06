<?php
/**
 * Deactivation cleanup — cron hooks only (data retained).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Core;

/**
 * Clears scheduled events tied to this plugin.
 */
final class Deactivator {

	/**
	 * @return void
	 */
	public static function deactivate(): void {
		$timestamp = wp_next_scheduled( 'wpsmart_workspace_daily_notifications' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'wpsmart_workspace_daily_notifications' );
		}

		flush_rewrite_rules( false );
	}
}

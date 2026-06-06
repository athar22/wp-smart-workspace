<?php
/**
 * Uninstall handler — remove options and custom table when the plugin is deleted.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$option_key = 'wpsmart_workspace_settings';

if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		delete_option( $option_key );
		wpsmart_workspace_drop_activity_table();
		restore_current_blog();
	}
} else {
	delete_option( $option_key );
	wpsmart_workspace_drop_activity_table();
}

/**
 * @return void
 */
function wpsmart_workspace_drop_activity_table(): void {
	global $wpdb;
	$table = $wpdb->prefix . 'wpsmart_activity_logs';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is controlled.
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

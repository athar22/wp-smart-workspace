<?php
/**
 * Database schema helpers.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Database;

/**
 * Creates custom tables using dbDelta.
 */
final class Schema {

	/**
	 * Activity logs table name helper.
	 *
	 * @global \wpdb $wpdb WordPress database abstraction object.
	 * @return string
	 */
	public static function activity_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'wpsmart_activity_logs';
	}

	/**
	 * Create activity logs table for the current blog prefix.
	 *
	 * @return void
	 */
	public static function create_activity_table(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = self::activity_table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			blog_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			action VARCHAR(64) NOT NULL,
			object_type VARCHAR(32) NOT NULL,
			object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			secondary_object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			payload LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY blog_action (blog_id, action),
			KEY object_lookup (object_type, object_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql );
	}
}

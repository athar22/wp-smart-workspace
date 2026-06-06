<?php
/**
 * Persistence layer for activity logs (custom table).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Database;

/**
 * CRUD-style access with prepared statements only.
 */
final class ActivityLogRepository {

	/**
	 * Insert a log row.
	 *
	 * @param array<string,mixed> $row Row data.
	 * @return int Insert ID.
	 */
	public function insert( array $row ): int {
		global $wpdb;

		$table = Schema::activity_table();

		$payload = null;
		if ( isset( $row['payload'] ) ) {
			$encoded = wp_json_encode( $row['payload'] );
			$payload = false === $encoded ? null : $encoded;
		}

		$data = array(
			'blog_id'               => isset( $row['blog_id'] ) ? (int) $row['blog_id'] : get_current_blog_id(),
			'user_id'               => isset( $row['user_id'] ) ? (int) $row['user_id'] : get_current_user_id(),
			'action'                => sanitize_key( (string) ( $row['action'] ?? 'unknown' ) ),
			'object_type'           => sanitize_key( (string) ( $row['object_type'] ?? 'unknown' ) ),
			'object_id'             => isset( $row['object_id'] ) ? (int) $row['object_id'] : 0,
			'secondary_object_id'   => isset( $row['secondary_object_id'] ) ? (int) $row['secondary_object_id'] : 0,
			'payload'               => $payload,
			'created_at'            => isset( $row['created_at'] ) ? (string) $row['created_at'] : current_time( 'mysql' ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			$data,
			array( '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Paginated fetch for REST lists.
	 *
	 * @param int                  $page Page (1-based).
	 * @param int                  $per_page Items per page.
	 * @param array<string, mixed> $filters Optional filters (action, object_type).
	 * @return array<int, array<string,mixed>>
	 */
	public function query_page( int $page, int $per_page, array $filters = array() ): array {
		global $wpdb;

		$table = Schema::activity_table();
		$page  = max( 1, $page );
		$per   = min( 100, max( 1, $per_page ) );
		$offset = ( $page - 1 ) * $per;

		$where  = array( 'blog_id = %d' );
		$params = array( get_current_blog_id() );

		if ( ! empty( $filters['action'] ) ) {
			$where[]  = 'action = %s';
			$params[] = sanitize_key( (string) $filters['action'] );
		}

		if ( ! empty( $filters['object_type'] ) ) {
			$where[]  = 'object_type = %s';
			$params[] = sanitize_key( (string) $filters['object_type'] );
		}

		$sql_where = implode( ' AND ', $where );

		$sql = "SELECT * FROM {$table} WHERE {$sql_where} ORDER BY id DESC LIMIT %d OFFSET %d";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				$sql,
				array_merge( $params, array( $per, $offset ) )
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Total rows for pagination headers.
	 *
	 * @param array<string, mixed> $filters Filters.
	 * @return int
	 */
	public function count_all( array $filters = array() ): int {
		global $wpdb;

		$table = Schema::activity_table();

		$where  = array( 'blog_id = %d' );
		$params = array( get_current_blog_id() );

		if ( ! empty( $filters['action'] ) ) {
			$where[]  = 'action = %s';
			$params[] = sanitize_key( (string) $filters['action'] );
		}

		if ( ! empty( $filters['object_type'] ) ) {
			$where[]  = 'object_type = %s';
			$params[] = sanitize_key( (string) $filters['object_type'] );
		}

		$sql_where = implode( ' AND ', $where );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE {$sql_where}",
			$params
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $sql );
	}
}

<?php
/**
 * Aggregates dashboard counters with transient caching.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Cache;

/**
 * Computes counts used by the React dashboard shell.
 */
final class DashboardStats {

	private const TRANSIENT_PREFIX = 'wpsmart_dash_stats_';

	/**
	 * Return aggregated metrics (cached).
	 *
	 * @param int $ttl Cache TTL seconds.
	 * @return array<string,int|array<string,int>>
	 */
	public static function get_stats( int $ttl ): array {
		$key  = self::TRANSIENT_PREFIX . get_current_blog_id();
		$data = get_transient( $key );

		if ( false !== $data && is_array( $data ) ) {
			return $data;
		}

		$data = self::compute_stats();
		set_transient( $key, $data, $ttl );

		return $data;
	}

	/**
	 * Invalidate cached metrics for the current site.
	 *
	 * @return void
	 */
	public static function bust(): void {
		delete_transient( self::TRANSIENT_PREFIX . get_current_blog_id() );
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function compute_stats(): array {
		$project_count = self::count_type( 'wpsmart_project' );
		$task_count    = self::count_type( 'wpsmart_task' );
		$status_counts = self::count_task_statuses();

		return array(
			'projects'     => $project_count,
			'tasks'        => $task_count,
			'task_status'  => $status_counts,
			'generated_at' => time(),
		);
	}

	/**
	 * @param string $post_type Post type.
	 * @return int
	 */
	private static function count_type( string $post_type ): int {
		$q = new \WP_Query(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => false,
			)
		);

		$count = (int) $q->found_posts;
		wp_reset_postdata();

		return $count;
	}

	/**
	 * @return array<string,int>
	 */
	private static function count_task_statuses(): array {
		global $wpdb;

		$statuses = array( 'todo', 'in_progress', 'review', 'done' );
		$out      = array();

		foreach ( $statuses as $status ) {
			$out[ $status ] = 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value as status, COUNT(*) as total
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND p.post_type = %s
				AND p.post_status IN ('publish','future','draft','pending')
				GROUP BY pm.meta_value",
				'_wpsmart_task_status',
				'wpsmart_task'
			),
			ARRAY_A
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( isset( $row['status'], $row['total'] ) ) {
					$key = sanitize_key( (string) $row['status'] );
					if ( isset( $out[ $key ] ) ) {
						$out[ $key ] = (int) $row['total'];
					}
				}
			}
		}

		return $out;
	}
}

<?php
/**
 * Dashboard statistics endpoint (cached).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Rest\Controllers;

use WPSmartWorkspace\Cache\DashboardStats;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/wp-smart/v1/dashboard/stats`
 */
final class DashboardController {

	/**
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'wp-smart/v1',
			'/dashboard/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'can_read' ),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_read( $request ): bool {
		unset( $request );

		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_stats( $request ) {
		unset( $request );

		$settings = get_option(
			'wpsmart_workspace_settings',
			array(
				'dashboard_cache_ttl' => 120,
			)
		);

		$ttl = isset( $settings['dashboard_cache_ttl'] ) ? (int) $settings['dashboard_cache_ttl'] : 120;
		$ttl = max( 30, min( DAY_IN_SECONDS, $ttl ) );

		return new WP_REST_Response(
			DashboardStats::get_stats( $ttl )
		);
	}
}

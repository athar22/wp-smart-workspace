<?php
/**
 * Registers first-party REST routes.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Rest;

use WPSmartWorkspace\Contracts\Registerable;
use WPSmartWorkspace\Database\ActivityLogRepository;
use WPSmartWorkspace\Rest\Controllers\ActivityController;
use WPSmartWorkspace\Rest\Controllers\DashboardController;
use WPSmartWorkspace\Rest\Controllers\ProjectsController;
use WPSmartWorkspace\Rest\Controllers\TasksController;

/**
 * Hooks `rest_api_init`.
 */
final class RestRegistrar implements Registerable {

	private ActivityLogRepository $activity_logs;

	public function __construct( ActivityLogRepository $activity_logs ) {
		$this->activity_logs = $activity_logs;
	}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'boot_routes' ) );
	}

	/**
	 * @return void
	 */
	public function boot_routes(): void {
		( new TasksController() )->register_routes();
		( new ProjectsController() )->register_routes();
		( new ActivityController( $this->activity_logs ) )->register_routes();
		( new DashboardController() )->register_routes();
	}
}

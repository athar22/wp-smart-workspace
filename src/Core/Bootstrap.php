<?php
/**
 * Loads modular services when WordPress is bootstrapped.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Core;

use WPSmartWorkspace\Cache\DashboardStats;
use WPSmartWorkspace\Admin\AdminMenu;
use WPSmartWorkspace\Admin\ScriptRegistrar;
use WPSmartWorkspace\Admin\DocumentMetaBox;
use WPSmartWorkspace\Admin\ProjectMetaBox;
use WPSmartWorkspace\Admin\SettingsPage;
use WPSmartWorkspace\Admin\TaskMetaBox;
use WPSmartWorkspace\Blocks\BlocksRegistrar;
use WPSmartWorkspace\Cron\CronRegistrar;
use WPSmartWorkspace\Database\ActivityLogRepository;
use WPSmartWorkspace\Multisite\MultisiteService;
use WPSmartWorkspace\Meta\DocumentMeta;
use WPSmartWorkspace\Meta\ProjectMeta;
use WPSmartWorkspace\Meta\TaskMeta;
use WPSmartWorkspace\Notifications\NotificationService;
use WPSmartWorkspace\PostTypes\PostTypeRegistrar;
use WPSmartWorkspace\Rest\RestRegistrar;
use WPSmartWorkspace\Services\ActivityLogger;

/**
 * Central orchestration — keeps wp-smart-workspace.php thin.
 */
final class Bootstrap {

	/**
	 * @return void
	 */
	public function run(): void {
		load_plugin_textdomain(
			'wp-smart-workspace',
			false,
			dirname( WPSMART_WORKSPACE_PLUGIN_BASENAME ) . '/languages'
		);

		$activity_logs = new ActivityLogRepository();
		$activity      = new ActivityLogger( $activity_logs );

		( new MultisiteService() )->register();

		( new PostTypeRegistrar() )->register();
		( new ProjectMeta() )->register();
		( new DocumentMeta() )->register();
		( new TaskMeta() )->register();
		( new ProjectMetaBox() )->register();
		( new DocumentMetaBox() )->register();
		( new TaskMetaBox() )->register();

		$activity->register();

		( new RestRegistrar( $activity_logs ) )->register();

		( new AdminMenu() )->register();
		( new SettingsPage() )->register();
		( new ScriptRegistrar() )->register();

		( new BlocksRegistrar() )->register();

		( new CronRegistrar() )->register();
		( new NotificationService() )->register();

		add_action(
			'save_post_wpsmart_task',
			static function (): void {
				DashboardStats::bust();
			}
		);
		add_action(
			'save_post_wpsmart_project',
			static function (): void {
				DashboardStats::bust();
			}
		);
		add_action(
			'save_post_wpsmart_document',
			static function (): void {
				DashboardStats::bust();
			}
		);
	}
}

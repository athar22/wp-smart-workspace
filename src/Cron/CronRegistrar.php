<?php
/**
 * Schedules workspace maintenance hooks.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Cron;

use WPSmartWorkspace\Contracts\Registerable;
use WPSmartWorkspace\Notifications\NotificationService;

/**
 * Registers cron handlers declared during activation.
 */
final class CronRegistrar implements Registerable {

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'wpsmart_workspace_daily_notifications', array( NotificationService::class, 'handle_daily_digest' ) );
	}
}

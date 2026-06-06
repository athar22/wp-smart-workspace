<?php
/**
 * Email + admin notice notifications (assignment, status, due dates).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Notifications;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Hooks task lifecycle events + cron digests.
 */
final class NotificationService implements Registerable {

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'updated_post_meta', array( $this, 'notify_assignment' ), 10, 4 );
		add_action( 'updated_post_meta', array( $this, 'notify_status_change' ), 15, 4 );
		add_action( 'admin_notices', array( $this, 'render_admin_notices' ) );
	}

	/**
	 * Daily cron entrypoint — due date reminders.
	 *
	 * @return void
	 */
	public static function handle_daily_digest(): void {
		$settings = get_option( 'wpsmart_workspace_settings', array() );
		if ( empty( $settings['notifications_email'] ) ) {
			return;
		}

		$tasks = get_posts(
			array(
				'post_type'      => 'wpsmart_task',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'posts_per_page' => 50,
				'meta_query'     => array(
					array(
						'key'     => '_wpsmart_task_due_date',
						'compare' => '!=',
						'value'   => '',
					),
				),
			)
		);

		$today = gmdate( 'Y-m-d' );

		foreach ( $tasks as $task ) {
			if ( ! $task instanceof \WP_Post ) {
				continue;
			}

			$due = (string) get_post_meta( $task->ID, '_wpsmart_task_due_date', true );
			if ( '' === $due ) {
				continue;
			}

			if ( $due !== $today ) {
				continue;
			}

			$user_id = (int) get_post_meta( $task->ID, '_wpsmart_task_assigned_user', true );
			if ( $user_id < 1 ) {
				continue;
			}

			$user = get_userdata( $user_id );
			if ( ! $user instanceof \WP_User ) {
				continue;
			}

			self::queue_notice(
				$user_id,
				sprintf(
					/* translators: %s: task title */
					__( 'Task due today: %s', 'wp-smart-workspace' ),
					get_the_title( $task )
				)
			);

			self::send_mail(
				$user->user_email,
				__( 'Workspace task due today', 'wp-smart-workspace' ),
				wp_strip_all_tags( get_the_title( $task ) )
			);
		}
	}

	/**
	 * When assignment meta updates, optionally email the assignee.
	 *
	 * @param int    $meta_id    Meta ID.
	 * @param int    $object_id  Post ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Meta value.
	 * @return void
	 */
	public function notify_assignment( int $meta_id, int $object_id, string $meta_key, $meta_value ): void {
		unset( $meta_id );

		if ( '_wpsmart_task_assigned_user' !== $meta_key ) {
			return;
		}

		if ( 'wpsmart_task' !== get_post_type( $object_id ) ) {
			return;
		}

		$settings = get_option( 'wpsmart_workspace_settings', array() );
		if ( empty( $settings['notifications_email'] ) ) {
			return;
		}

		$user_id = (int) $meta_value;
		if ( $user_id < 1 ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User ) {
			return;
		}

		self::send_mail(
			$user->user_email,
			__( 'You were assigned a workspace task', 'wp-smart-workspace' ),
			sprintf(
				/* translators: %s: task URL */
				__( 'Open the task: %s', 'wp-smart-workspace' ),
				admin_url( 'post.php?post=' . $object_id . '&action=edit' )
			)
		);

		self::queue_notice(
			$user_id,
			__( 'You have a new workspace task assignment.', 'wp-smart-workspace' )
		);
	}

	/**
	 * Surface status changes for administrators via admin notice queue.
	 *
	 * @param int    $meta_id    Meta ID.
	 * @param int    $object_id  Post ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Meta value.
	 * @return void
	 */
	public function notify_status_change( int $meta_id, int $object_id, string $meta_key, $meta_value ): void {
		unset( $meta_id, $meta_value );

		if ( '_wpsmart_task_status' !== $meta_key ) {
			return;
		}

		if ( 'wpsmart_task' !== get_post_type( $object_id ) ) {
			return;
		}

		$settings = get_option( 'wpsmart_workspace_settings', array() );
		if ( empty( $settings['notifications_admin_notice'] ) ) {
			return;
		}

		set_transient(
			'wpsmart_notice_status_' . get_current_user_id(),
			sprintf(
				/* translators: %s: task title */
				__( 'Task status updated for %s', 'wp-smart-workspace' ),
				get_the_title( $object_id )
			),
			MINUTE_IN_SECONDS * 5
		);
	}

	/**
	 * @return void
	 */
	public function render_admin_notices(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$key  = 'wpsmart_notice_status_' . get_current_user_id();
		$note = get_transient( $key );
		if ( ! is_string( $note ) || '' === $note ) {
			return;
		}

		delete_transient( $key );

		printf(
			'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
			esc_html( $note )
		);
	}

	/**
	 * @param int    $user_id User ID.
	 * @param string $message Message.
	 * @return void
	 */
	private static function queue_notice( int $user_id, string $message ): void {
		$key = 'wpsmart_user_notice_' . $user_id;
		set_transient( $key, $message, HOUR_IN_SECONDS );
	}

	/**
	 * @param string $email   Recipient.
	 * @param string $subject Subject line.
	 * @param string $body    Body text.
	 * @return void
	 */
	private static function send_mail( string $email, string $subject, string $body ): void {
		if ( '' === $email ) {
			return;
		}

		wp_mail( $email, $subject, $body );
	}
}

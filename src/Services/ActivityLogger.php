<?php
/**
 * Bridges WordPress hooks into the activity log table.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Services;

use WPSmartWorkspace\Contracts\Registerable;
use WPSmartWorkspace\Database\ActivityLogRepository;

/**
 * Records auditable events for tasks and projects.
 */
final class ActivityLogger implements Registerable {

	private ActivityLogRepository $repository;

	public function __construct( ActivityLogRepository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'save_post_wpsmart_task', array( $this, 'log_task_save' ), 10, 3 );
		add_action( 'save_post_wpsmart_project', array( $this, 'log_project_save' ), 10, 3 );

		/**
		 * Meta transitions — `update_post_metadata` exposes the previous value (WP 5.5+).
		 *
		 * @param mixed    $check       Short-circuit value.
		 * @param int      $object_id   Post ID.
		 * @param string   $meta_key    Meta key.
		 * @param mixed    $meta_value  New value.
		 * @param mixed    $prev_value  Previous value.
		 */
		add_filter( 'update_post_metadata', array( $this, 'track_meta_changes' ), 10, 5 );
	}

	/**
	 * @param mixed    $check       Short-circuit value.
	 * @param int      $object_id   Post ID.
	 * @param string   $meta_key    Meta key.
	 * @param mixed    $meta_value  New value.
	 * @param mixed    $prev_value  Previous value.
	 * @return mixed
	 */
	public function track_meta_changes( $check, int $object_id, string $meta_key, $meta_value, $prev_value ) {
		if ( 'wpsmart_task' !== get_post_type( $object_id ) ) {
			return $check;
		}

		if ( '_wpsmart_task_status' === $meta_key && (string) $prev_value !== (string) $meta_value ) {
			$this->repository->insert(
				array(
					'action'      => 'task_status_changed',
					'object_type' => 'wpsmart_task',
					'object_id'   => $object_id,
					'payload'     => array(
						'from' => (string) $prev_value,
						'to'   => (string) $meta_value,
					),
				)
			);
		}

		if ( '_wpsmart_task_assigned_user' === $meta_key && (int) $prev_value !== (int) $meta_value ) {
			$this->repository->insert(
				array(
					'action'              => 'task_assigned',
					'object_type'         => 'wpsmart_task',
					'object_id'           => $object_id,
					'secondary_object_id' => (int) $meta_value,
					'payload'             => array(
						'from_user' => (int) $prev_value,
						'to_user'   => (int) $meta_value,
					),
				)
			);
		}

		return $check;
	}

	/**
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an existing post being updated.
	 * @return void
	 */
	public function log_task_save( int $post_id, \WP_Post $post, bool $update ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$action = $update ? 'task_updated' : 'task_created';

		$this->repository->insert(
			array(
				'action'      => $action,
				'object_type' => 'wpsmart_task',
				'object_id'   => $post_id,
				'payload'     => array(
					'title' => $post->post_title,
				),
			)
		);
	}

	/**
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether update.
	 * @return void
	 */
	public function log_project_save( int $post_id, \WP_Post $post, bool $update ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( $update ) {
			return;
		}

		$this->repository->insert(
			array(
				'action'      => 'project_created',
				'object_type' => 'wpsmart_project',
				'object_id'   => $post_id,
				'payload'     => array(
					'title' => $post->post_title,
				),
			)
		);
	}
}

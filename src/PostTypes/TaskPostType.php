<?php
/**
 * Workspace Task CPT.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

/**
 * Operational tasks with meta-driven workflow fields.
 */
final class TaskPostType extends AbstractPostType {

	/**
	 * @return string
	 */
	protected function slug(): string {
		return 'wpsmart_task';
	}

	/**
	 * @return array<string,string>
	 */
	protected function labels(): array {
		return array(
			'name'          => __( 'Workspace Tasks', 'wp-smart-workspace' ),
			'singular_name' => __( 'Workspace Task', 'wp-smart-workspace' ),
			'add_new_item'  => __( 'Add New Task', 'wp-smart-workspace' ),
			'edit_item'     => __( 'Edit Task', 'wp-smart-workspace' ),
			'menu_name'     => __( 'WS Tasks', 'wp-smart-workspace' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function args(): array {
		return array(
			'menu_icon' => 'dashicons-yes-alt',
		);
	}
}

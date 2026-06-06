<?php
/**
 * Workspace Project CPT.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

/**
 * Projects anchor tasks and documents.
 */
final class ProjectPostType extends AbstractPostType {

	/**
	 * @return string
	 */
	protected function slug(): string {
		return 'wpsmart_project';
	}

	/**
	 * @return array<string,string>
	 */
	protected function labels(): array {
		return array(
			'name'          => __( 'Workspace Projects', 'wp-smart-workspace' ),
			'singular_name' => __( 'Workspace Project', 'wp-smart-workspace' ),
			'add_new_item'  => __( 'Add New Project', 'wp-smart-workspace' ),
			'edit_item'     => __( 'Edit Project', 'wp-smart-workspace' ),
			'menu_name'     => __( 'WS Projects', 'wp-smart-workspace' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function args(): array {
		return array(
			'menu_icon' => 'dashicons-portfolio',
		);
	}
}

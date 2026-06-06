<?php
/**
 * Workspace Team CPT (membership cards / profiles).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

/**
 * Represents teams or roster entries displayed via blocks.
 */
final class TeamPostType extends AbstractPostType {

	/**
	 * @return string
	 */
	protected function slug(): string {
		return 'wpsmart_team';
	}

	/**
	 * @return array<string,string>
	 */
	protected function labels(): array {
		return array(
			'name'          => __( 'Workspace Teams', 'wp-smart-workspace' ),
			'singular_name' => __( 'Workspace Team', 'wp-smart-workspace' ),
			'add_new_item'  => __( 'Add New Team', 'wp-smart-workspace' ),
			'edit_item'     => __( 'Edit Team', 'wp-smart-workspace' ),
			'menu_name'     => __( 'WS Teams', 'wp-smart-workspace' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function args(): array {
		return array(
			'menu_icon' => 'dashicons-groups',
		);
	}
}

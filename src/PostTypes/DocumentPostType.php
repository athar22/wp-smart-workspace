<?php
/**
 * Workspace Document CPT.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

/**
 * Long-form references / specs linked to projects.
 */
final class DocumentPostType extends AbstractPostType {

	/**
	 * @return string
	 */
	protected function slug(): string {
		return 'wpsmart_document';
	}

	/**
	 * @return array<string,string>
	 */
	protected function labels(): array {
		return array(
			'name'          => __( 'Workspace Documents', 'wp-smart-workspace' ),
			'singular_name' => __( 'Workspace Document', 'wp-smart-workspace' ),
			'add_new_item'  => __( 'Add New Document', 'wp-smart-workspace' ),
			'edit_item'     => __( 'Edit Document', 'wp-smart-workspace' ),
			'menu_name'     => __( 'WS Documents', 'wp-smart-workspace' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function args(): array {
		return array(
			'menu_icon' => 'dashicons-media-document',
		);
	}
}

<?php
/**
 * Registers structured meta for Workspace Projects.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Meta;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Project fields exposed via REST (`show_in_rest`).
 */
final class ProjectMeta implements Registerable {

	private const PROJECT_TYPE = 'wpsmart_project';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 11 );
	}

	/**
	 * @return void
	 */
	public function register_meta(): void {
		$auth = static function (): bool {
			return current_user_can( 'edit_posts' );
		};

		register_post_meta(
			self::PROJECT_TYPE,
			'_wpsmart_project_team',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => 0,
				'auth_callback'     => $auth,
				'sanitize_callback' => static function ( $value ): int {
					return max( 0, (int) $value );
				},
			)
		);
	}
}

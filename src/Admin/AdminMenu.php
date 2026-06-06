<?php
/**
 * Registers the primary admin navigation shell (React dashboard host page).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Admin;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Adds the top-level Smart Workspace menu item.
 */
final class AdminMenu implements Registerable {

	public const PARENT_SLUG = 'wpsmart-workspace';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'Smart Workspace', 'wp-smart-workspace' ),
			__( 'Smart Workspace', 'wp-smart-workspace' ),
			'edit_posts',
			self::PARENT_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-networking',
			56
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Dashboard', 'wp-smart-workspace' ),
			__( 'Dashboard', 'wp-smart-workspace' ),
			'edit_posts',
			self::PARENT_SLUG,
			array( $this, 'render_dashboard' )
		);
	}

	/**
	 * @return void
	 */
	public function render_dashboard(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-smart-workspace' ) );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Smart Workspace Dashboard', 'wp-smart-workspace' ) . '</h1>';
		echo '<div id="wpsmart-admin-dashboard" class="wpsmart-dashboard-root"></div>';
		echo '<noscript>' . esc_html__( 'JavaScript is required to render the workspace dashboard.', 'wp-smart-workspace' ) . '</noscript>';
		echo '</div>';
	}
}

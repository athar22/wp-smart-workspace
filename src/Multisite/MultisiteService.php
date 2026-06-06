<?php
/**
 * Multisite helpers — per-site settings with optional network defaults (phase 1 stubs).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Multisite;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Future: network option overrides & blog switching guards.
 */
final class MultisiteService implements Registerable {

	/**
	 * @return void
	 */
	public function register(): void {
		if ( ! is_multisite() ) {
			return;
		}

		add_action( 'wp_initialize_site', array( $this, 'provision_new_site' ), 20, 2 );
	}

	/**
	 * Seed sane defaults when a new site spins up on the network.
	 *
	 * @param \WP_Site $site Site object.
	 * @param array    $args  Args.
	 * @param int      $network_id Network ID (WP 5.1+).
	 * @return void
	 */
	public function provision_new_site( \WP_Site $site, array $args, int $network_id = 0 ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		unset( $args, $network_id );

		switch_to_blog( (int) $site->blog_id );

		if ( false === get_option( 'wpsmart_workspace_settings', false ) ) {
			add_option(
				'wpsmart_workspace_settings',
				array(
					'notifications_email'   => true,
					'dashboard_cache_ttl'   => 120,
				)
			);
		}

		restore_current_blog();
	}
}

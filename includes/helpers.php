<?php
/**
 * Global helpers (non-namespaced for theme accessibility).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve merged plugin settings.
 *
 * @return array<string,mixed>
 */
function wpsmart_workspace_get_settings(): array {
	$defaults = array(
		'notifications_email'        => true,
		'notifications_admin_notice' => true,
		'dashboard_cache_ttl'      => 120,
		'api_rate_limit'           => 0,
		'permissions_strict'         => false,
	);

	$stored = get_option( 'wpsmart_workspace_settings', array() );

	return array_merge( $defaults, is_array( $stored ) ? $stored : array() );
}

<?php
/**
 * PHPUnit bootstrap — prefers Composer, falls back to the bundled PSR-4 loader.
 */

declare(strict_types=1);

define( 'WPSMART_WORKSPACE_PLUGIN_DIR', dirname( __DIR__ ) . '/' );

$vendor = WPSMART_WORKSPACE_PLUGIN_DIR . 'vendor/autoload.php';

if ( is_readable( $vendor ) ) {
	require_once $vendor;
} else {
	require_once WPSMART_WORKSPACE_PLUGIN_DIR . 'includes/psr4-autoload.php';
}

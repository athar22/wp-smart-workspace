<?php
/**
 * Simple lifecycle contract used across modules.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Contracts;

/**
 * Small hook registration surface area.
 */
interface Registerable {

	/**
	 * Wire WordPress hooks.
	 *
	 * @return void
	 */
	public function register(): void;
}

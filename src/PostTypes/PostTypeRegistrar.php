<?php
/**
 * Registers all first-party CPTs.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Aggregates CPT modules.
 */
final class PostTypeRegistrar implements Registerable {

	/**
	 * @return void
	 */
	public function register(): void {
		foreach ( $this->types() as $type ) {
			$type->register();
		}
	}

	/**
	 * @return iterable<Registerable>
	 */
	private function types(): iterable {
		yield new ProjectPostType();
		yield new TaskPostType();
		yield new DocumentPostType();
		yield new TeamPostType();
	}
}

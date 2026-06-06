<?php
/**
 * Lightweight sanity check without bootstrapping WordPress.
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Tests;

use PHPUnit\Framework\TestCase;

final class SanityTest extends TestCase {

	public function test_namespace_autoload(): void {
		$this->assertTrue( class_exists( \WPSmartWorkspace\Core\Bootstrap::class ) );
	}
}

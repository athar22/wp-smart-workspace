<?php
/**
 * Shared CPT registration helpers.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\PostTypes;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Base implementation — subclasses supply slug + labels.
 */
abstract class AbstractPostType implements Registerable {

	/**
	 * CPT slug (machine name).
	 *
	 * @return string
	 */
	abstract protected function slug(): string;

	/**
	 * Human-readable labels array for register_post_type().
	 *
	 * @return array<string,string>
	 */
	abstract protected function labels(): array;

	/**
	 * Extra arguments merged onto defaults.
	 *
	 * @return array<string,mixed>
	 */
	protected function args(): array {
		return array();
	}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
	}

	/**
	 * @return void
	 */
	public function register_post_type(): void {
		$defaults = array(
			'labels'              => $this->labels(),
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 55,
			'menu_icon'           => 'dashicons-schedule',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
			'has_archive'         => true,
			'show_in_rest'        => true,
			'rest_base'           => str_replace( '_', '-', $this->slug() ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'hierarchical'        => false,
			'rewrite'             => array( 'slug' => str_replace( '_', '-', $this->slug() ) ),
		);

		register_post_type(
			$this->slug(),
			array_merge( $defaults, $this->args() )
		);
	}
}

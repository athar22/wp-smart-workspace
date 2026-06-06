<?php
/**
 * Registers structured meta for Workspace Documents.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Meta;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Document file + project link exposed via REST (`show_in_rest`).
 */
final class DocumentMeta implements Registerable {

	private const DOCUMENT_TYPE = 'wpsmart_document';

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
			self::DOCUMENT_TYPE,
			'_wpsmart_document_attachment_id',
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

		register_post_meta(
			self::DOCUMENT_TYPE,
			'_wpsmart_document_related_project',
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

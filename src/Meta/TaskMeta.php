<?php
/**
 * Registers structured meta for Workspace Tasks.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Meta;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Task workflow fields exposed via REST (`show_in_rest`).
 */
final class TaskMeta implements Registerable {

	private const TASK_TYPE = 'wpsmart_task';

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
			self::TASK_TYPE,
			'_wpsmart_task_status',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'todo', 'in_progress', 'review', 'done' ),
					),
				),
				'default'           => 'todo',
				'auth_callback'     => $auth,
				'sanitize_callback' => array( $this, 'sanitize_status' ),
			)
		);

		register_post_meta(
			self::TASK_TYPE,
			'_wpsmart_task_priority',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'low', 'medium', 'high', 'urgent' ),
					),
				),
				'default'           => 'medium',
				'auth_callback'     => $auth,
				'sanitize_callback' => array( $this, 'sanitize_priority' ),
			)
		);

		register_post_meta(
			self::TASK_TYPE,
			'_wpsmart_task_assigned_user',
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
			self::TASK_TYPE,
			'_wpsmart_task_due_date',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'auth_callback'     => $auth,
				'sanitize_callback' => array( $this, 'sanitize_date' ),
			)
		);

		register_post_meta(
			self::TASK_TYPE,
			'_wpsmart_task_related_project',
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
			self::TASK_TYPE,
			'_wpsmart_task_related_documents',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
				'default'           => array(),
				'auth_callback'     => $auth,
				'sanitize_callback' => array( $this, 'sanitize_document_ids' ),
			)
		);
	}

	/**
	 * @param mixed $value Raw meta.
	 * @return string
	 */
	public function sanitize_status( $value ): string {
		$value = sanitize_key( (string) $value );
		$allowed = array( 'todo', 'in_progress', 'review', 'done' );

		return in_array( $value, $allowed, true ) ? $value : 'todo';
	}

	/**
	 * @param mixed $value Raw meta.
	 * @return string
	 */
	public function sanitize_priority( $value ): string {
		$value = sanitize_key( (string) $value );
		$allowed = array( 'low', 'medium', 'high', 'urgent' );

		return in_array( $value, $allowed, true ) ? $value : 'medium';
	}

	/**
	 * @param mixed $value Raw meta.
	 * @return string Date Y-m-d or empty.
	 */
	public function sanitize_date( $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value );

		return $dt instanceof \DateTimeImmutable ? $dt->format( 'Y-m-d' ) : '';
	}

	/**
	 * @param mixed $value Raw meta (array or serialized).
	 * @return array<int,int> Unique workspace document post IDs.
	 */
	public function sanitize_document_ids( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();
		foreach ( $value as $id ) {
			$n = (int) $id;
			if ( $n > 0 ) {
				$out[ $n ] = $n;
			}
		}

		return array_values( $out );
	}
}

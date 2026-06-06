<?php
/**
 * REST read-only access to the activity log table.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Rest\Controllers;

use WPSmartWorkspace\Database\ActivityLogRepository;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/wp-smart/v1/activity` collection.
 */
final class ActivityController {

	private ActivityLogRepository $repository;

	public function __construct( ActivityLogRepository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'wp-smart/v1',
			'/activity',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => 100,
					),
					'action'   => array(
						'type' => 'string',
					),
					'object_type' => array(
						'type' => 'string',
					),
				),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_read( $request ): bool {
		unset( $request );

		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );

		$filters = array();
		$action  = $request->get_param( 'action' );
		if ( $action ) {
			$filters['action'] = (string) $action;
		}

		$object_type = $request->get_param( 'object_type' );
		if ( $object_type ) {
			$filters['object_type'] = (string) $object_type;
		}

		$rows  = $this->repository->query_page( $page, $per_page, $filters );
		$total = $this->repository->count_all( $filters );

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = $this->map_row( $row );
		}

		$response = new WP_REST_Response( $items );
		$response->header( 'X-WP-Total', (int) $total );
		$response->header(
			'X-WP-TotalPages',
			(int) ceil( $total / $per_page )
		);

		return $response;
	}

	/**
	 * @param array<string,mixed> $row Record.
	 * @return array<string,mixed>
	 */
	private function map_row( array $row ): array {
		$payload = array();
		if ( ! empty( $row['payload'] ) ) {
			$decoded = json_decode( (string) $row['payload'], true );
			$payload = is_array( $decoded ) ? $decoded : array();
		}

		return array(
			'id'                  => (int) $row['id'],
			'user_id'             => (int) $row['user_id'],
			'action'              => (string) $row['action'],
			'object_type'         => (string) $row['object_type'],
			'object_id'           => (int) $row['object_id'],
			'secondary_object_id' => (int) $row['secondary_object_id'],
			'payload'             => $payload,
			'created_at'          => (string) $row['created_at'],
		);
	}
}

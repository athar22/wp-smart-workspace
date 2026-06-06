<?php
/**
 * REST CRUD for Workspace Tasks (wraps CPT `wpsmart_task`).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Rest\Controllers;

use WP_Error;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Registers `/wp-smart/v1/tasks` routes.
 */
final class TasksController {

	private const TYPE = 'wpsmart_task';

	/**
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'wp-smart/v1',
			'/tasks',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'can_read' ),
					'args'                => $this->collection_args(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'can_create' ),
					'args'                => $this->create_args(),
				),
			)
		);

		register_rest_route(
			'wp-smart/v1',
			'/tasks/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'can_read_single' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'can_edit_single' ),
					'args'                => $this->create_args(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'can_edit_single' ),
				),
			)
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function collection_args(): array {
		return array(
			'page'     => array(
				'description' => __( 'Current page.', 'wp-smart-workspace' ),
				'type'        => 'integer',
				'default'     => 1,
				'minimum'     => 1,
			),
			'per_page' => array(
				'description' => __( 'Results per page (max 100).', 'wp-smart-workspace' ),
				'type'        => 'integer',
				'default'     => 20,
				'minimum'     => 1,
				'maximum'     => 100,
			),
			'status'   => array(
				'description' => __( 'Task workflow status.', 'wp-smart-workspace' ),
				'type'        => 'string',
				'enum'        => array( 'todo', 'in_progress', 'review', 'done' ),
			),
			'priority' => array(
				'description' => __( 'Priority bucket.', 'wp-smart-workspace' ),
				'type'        => 'string',
				'enum'        => array( 'low', 'medium', 'high', 'urgent' ),
			),
			'assigned' => array(
				'description' => __( 'Assigned user ID.', 'wp-smart-workspace' ),
				'type'        => 'integer',
				'minimum'     => 0,
			),
			'search'   => array(
				'description' => __( 'Search string applied to titles.', 'wp-smart-workspace' ),
				'type'        => 'string',
			),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function create_args(): array {
		return array(
			'title'           => array(
				'type'     => 'string',
				'required' => false,
			),
			'content'         => array(
				'type' => 'string',
			),
			'status'          => array(
				'type' => 'string',
				'enum' => array( 'todo', 'in_progress', 'review', 'done' ),
			),
			'priority'        => array(
				'type' => 'string',
				'enum' => array( 'low', 'medium', 'high', 'urgent' ),
			),
			'assigned_user'   => array(
				'type' => 'integer',
			),
			'due_date'        => array(
				'type' => 'string',
			),
			'related_project' => array(
				'type' => 'integer',
			),
			'related_documents' => array(
				'description' => __( 'Workspace document post IDs linked to this task.', 'wp-smart-workspace' ),
				'type'        => 'array',
				'items'       => array(
					'type' => 'integer',
				),
			),
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_read( $request ) {
		unset( $request );

		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_create( $request ) {
		unset( $request );

		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_read_single( $request ) {
		$id = (int) $request['id'];

		return $this->task_permission( $id, 'read' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_edit_single( $request ) {
		$id = (int) $request['id'];

		return $this->task_permission( $id, 'edit' );
	}

	/**
	 * @param int    $task_id Task ID.
	 * @param string $mode    read|edit.
	 * @return bool|WP_Error
	 */
	private function task_permission( int $task_id, string $mode ) {
		if ( $task_id < 1 ) {
			return new WP_Error( 'wpsmart_invalid_id', __( 'Invalid task ID.', 'wp-smart-workspace' ), array( 'status' => 400 ) );
		}

		$post = get_post( $task_id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Task not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$cap = ( 'edit' === $mode ) ? 'edit_post' : 'read_post';

		if ( ! current_user_can( $cap, $task_id ) ) {
			return new WP_Error( 'wpsmart_rest_forbidden', __( 'Insufficient capabilities.', 'wp-smart-workspace' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_items( $request ) {
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );

		$meta_query = array( 'relation' => 'AND' );

		$status = $request->get_param( 'status' );
		if ( $status ) {
			$meta_query[] = array(
				'key'   => '_wpsmart_task_status',
				'value' => sanitize_key( (string) $status ),
			);
		}

		$priority = $request->get_param( 'priority' );
		if ( $priority ) {
			$meta_query[] = array(
				'key'   => '_wpsmart_task_priority',
				'value' => sanitize_key( (string) $priority ),
			);
		}

		$assigned = $request->get_param( 'assigned' );
		if ( null !== $assigned && '' !== $assigned ) {
			$meta_query[] = array(
				'key'   => '_wpsmart_task_assigned_user',
				'value' => (int) $assigned,
			);
		}

		$search = $request->get_param( 'search' );
		$args   = array(
			'post_type'      => self::TYPE,
			'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
			'paged'          => $page,
			'posts_per_page' => $per_page,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => false,
		);

		if ( count( $meta_query ) > 1 ) {
			$args['meta_query'] = $meta_query;
		}

		if ( $search ) {
			$args['s'] = sanitize_text_field( (string) $search );
		}

		$query = new WP_Query( $args );

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = $this->serialize_task( $post );
			}
		}

		$response = new WP_REST_Response( $items );
		$response->header( 'X-WP-Total', (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );

		wp_reset_postdata();

		return $response;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( $request ) {
		$id = (int) $request['id'];

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Task not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $this->serialize_task( $post ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_item( $request ) {
		$params = $this->sanitize_payload( $request, true, false );

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::TYPE,
				'post_title'   => $params['title'],
				'post_content' => $params['content'],
				'post_status'  => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$this->persist_meta( (int) $post_id, $params, false );

		$post = get_post( (int) $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return new WP_Error( 'wpsmart_rest_create_failed', __( 'Unable to load created task.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $this->serialize_task( $post ), 201 );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( $request ) {
		$id = (int) $request['id'];

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Task not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$params = $this->sanitize_payload( $request, false, true );

		$update = array( 'ID' => $id );

		if ( null !== $params['title'] ) {
			$update['post_title'] = $params['title'];
		}

		if ( null !== $params['content'] ) {
			$update['post_content'] = $params['content'];
		}

		if ( count( $update ) > 1 ) {
			$result = wp_update_post( $update, true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		$this->persist_meta( $id, $params, true );

		$fresh = get_post( $id );
		if ( ! $fresh instanceof \WP_Post ) {
			return new WP_Error( 'wpsmart_rest_update_failed', __( 'Unable to load updated task.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $this->serialize_task( $fresh ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( $request ) {
		$id = (int) $request['id'];

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Task not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$result = wp_trash_post( $id );
		if ( false === $result ) {
			return new WP_Error( 'wpsmart_rest_delete_failed', __( 'Unable to delete task.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response(
			array(
				'deleted' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @param bool            $require_title Whether title defaults when missing (create).
	 * @param bool            $is_update     Whether this is PATCH/PUT (skip absent fields).
	 * @return array<string,mixed>
	 */
	private function sanitize_payload( WP_REST_Request $request, bool $require_title = true, bool $is_update = false ): array {
		$title   = $request->get_param( 'title' );
		$content = $request->get_param( 'content' );

		$status = ( $is_update && ! $request->has_param( 'status' ) )
			? null
			: $this->sanitize_enum_param( $request->get_param( 'status' ), array( 'todo', 'in_progress', 'review', 'done' ), 'todo' );

		$priority = ( $is_update && ! $request->has_param( 'priority' ) )
			? null
			: $this->sanitize_enum_param( $request->get_param( 'priority' ), array( 'low', 'medium', 'high', 'urgent' ), 'medium' );

		$assigned_user = ( $is_update && ! $request->has_param( 'assigned_user' ) )
			? null
			: (int) $request->get_param( 'assigned_user' );

		$due_date = ( $is_update && ! $request->has_param( 'due_date' ) )
			? null
			: sanitize_text_field( (string) $request->get_param( 'due_date' ) );

		$related_project = ( $is_update && ! $request->has_param( 'related_project' ) )
			? null
			: max( 0, (int) $request->get_param( 'related_project' ) );

		$related_documents = ( $is_update && ! $request->has_param( 'related_documents' ) )
			? null
			: $this->sanitize_document_id_list( $request->get_param( 'related_documents' ) );

		return array(
			'title'             => null !== $title ? sanitize_text_field( (string) $title ) : ( $require_title ? __( 'Untitled task', 'wp-smart-workspace' ) : null ),
			'content'           => null !== $content ? wp_kses_post( (string) $content ) : ( $require_title ? '' : null ),
			'status'            => $status,
			'priority'          => $priority,
			'assigned_user'     => $assigned_user,
			'due_date'          => $due_date,
			'related_project'   => $related_project,
			'related_documents' => $related_documents,
		);
	}

	/**
	 * @param mixed               $value   Raw value.
	 * @param array<int,string>   $allowed Allowed values.
	 * @param string              $default Default.
	 * @return string
	 */
	private function sanitize_enum_param( $value, array $allowed, string $default ): string {
		$value = sanitize_key( (string) $value );

		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/**
	 * @param int                  $post_id Post ID.
	 * @param array<string,mixed> $params  Meta payload.
	 * @param bool                 $is_update Skip keys that are null (partial REST update).
	 * @return void
	 */
	private function persist_meta( int $post_id, array $params, bool $is_update ): void {
		if ( ! $is_update || null !== $params['status'] ) {
			update_post_meta( $post_id, '_wpsmart_task_status', $params['status'] ?? 'todo' );
		}
		if ( ! $is_update || null !== $params['priority'] ) {
			update_post_meta( $post_id, '_wpsmart_task_priority', $params['priority'] ?? 'medium' );
		}
		if ( ! $is_update || null !== $params['assigned_user'] ) {
			update_post_meta( $post_id, '_wpsmart_task_assigned_user', (int) ( $params['assigned_user'] ?? 0 ) );
		}
		if ( ! $is_update || null !== $params['due_date'] ) {
			update_post_meta( $post_id, '_wpsmart_task_due_date', $params['due_date'] ?? '' );
		}
		if ( ! $is_update || null !== $params['related_project'] ) {
			update_post_meta( $post_id, '_wpsmart_task_related_project', (int) ( $params['related_project'] ?? 0 ) );
		}
		if ( ! $is_update || null !== $params['related_documents'] ) {
			update_post_meta( $post_id, '_wpsmart_task_related_documents', $params['related_documents'] ?? array() );
		}
	}

	/**
	 * @param mixed $raw Request body fragment.
	 * @return array<int,int>
	 */
	private function sanitize_document_id_list( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$out = array();
		foreach ( $raw as $id ) {
			$n = max( 0, (int) $id );
			if ( $n < 1 ) {
				continue;
			}

			$p = get_post( $n );
			if ( $p instanceof \WP_Post && 'wpsmart_document' === $p->post_type ) {
				$out[ $n ] = $n;
			}
		}

		return array_values( $out );
	}

	/**
	 * @param \WP_Post $post Post object.
	 * @return array<string,mixed>
	 */
	private function serialize_task( \WP_Post $post ): array {
		$docs = get_post_meta( $post->ID, '_wpsmart_task_related_documents', true );
		if ( ! is_array( $docs ) ) {
			$docs = array();
		}

		return array(
			'id'                => $post->ID,
			'title'             => get_the_title( $post ),
			'content'           => $post->post_content,
			'status'            => get_post_meta( $post->ID, '_wpsmart_task_status', true ),
			'priority'          => get_post_meta( $post->ID, '_wpsmart_task_priority', true ),
			'assigned_user'     => (int) get_post_meta( $post->ID, '_wpsmart_task_assigned_user', true ),
			'due_date'          => get_post_meta( $post->ID, '_wpsmart_task_due_date', true ),
			'related_project'   => (int) get_post_meta( $post->ID, '_wpsmart_task_related_project', true ),
			'related_documents' => array_map( 'intval', $docs ),
			'modified'          => $post->post_modified_gmt,
		);
	}
}

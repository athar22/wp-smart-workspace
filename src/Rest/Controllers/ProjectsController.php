<?php
/**
 * REST endpoints for Workspace Projects (`wpsmart_project`).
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
 * Projects collection + create + single read/update/delete (subset).
 */
final class ProjectsController {

	private const TYPE = 'wpsmart_project';

	/**
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'wp-smart/v1',
			'/projects',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'can_access' ),
					'args'                => $this->pagination_args(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'can_access' ),
				),
			)
		);

		register_rest_route(
			'wp-smart/v1',
			'/projects/(?P<id>\d+)',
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
	private function pagination_args(): array {
		return array(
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
			'search'   => array(
				'type' => 'string',
			),
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_access( $request ): bool {
		unset( $request );

		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_read_single( $request ) {
		return $this->project_permission( (int) $request['id'], 'read' );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_edit_single( $request ) {
		return $this->project_permission( (int) $request['id'], 'edit' );
	}

	/**
	 * @param int    $project_id Project ID.
	 * @param string $mode       read|edit.
	 * @return bool|WP_Error
	 */
	private function project_permission( int $project_id, string $mode ) {
		if ( $project_id < 1 ) {
			return new WP_Error( 'wpsmart_invalid_id', __( 'Invalid project ID.', 'wp-smart-workspace' ), array( 'status' => 400 ) );
		}

		$post = get_post( $project_id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Project not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$cap = ( 'edit' === $mode ) ? 'edit_post' : 'read_post';

		if ( ! current_user_can( $cap, $project_id ) ) {
			return new WP_Error( 'wpsmart_rest_forbidden', __( 'Insufficient capabilities.', 'wp-smart-workspace' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );

		$args = array(
			'post_type'      => self::TYPE,
			'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
			'paged'          => $page,
			'posts_per_page' => $per_page,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);

		$search = $request->get_param( 'search' );
		if ( $search ) {
			$args['s'] = sanitize_text_field( (string) $search );
		}

		$query = new WP_Query( $args );

		$data = array();
		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$data[] = $this->serialize_project( $post );
			}
		}

		$response = new WP_REST_Response( $data );
		$response->header( 'X-WP-Total', (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );

		wp_reset_postdata();

		return $response;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_item( $request ) {
		$title   = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$content = wp_kses_post( (string) $request->get_param( 'content' ) );

		if ( '' === $title ) {
			$title = __( 'Untitled project', 'wp-smart-workspace' );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::TYPE,
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		if ( $request->has_param( 'team' ) ) {
			update_post_meta( (int) $post_id, '_wpsmart_project_team', $this->sanitize_team_param( $request ) );
		}

		$post = get_post( (int) $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return new WP_Error( 'wpsmart_rest_create_failed', __( 'Unable to load project.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $this->serialize_project( $post ), 201 );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Project not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $this->serialize_project( $post ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( $request ) {
		$id = (int) $request['id'];

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Project not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$update = array( 'ID' => $id );

		if ( null !== $request->get_param( 'title' ) ) {
			$update['post_title'] = sanitize_text_field( (string) $request->get_param( 'title' ) );
		}

		if ( null !== $request->get_param( 'content' ) ) {
			$update['post_content'] = wp_kses_post( (string) $request->get_param( 'content' ) );
		}

		if ( count( $update ) > 1 ) {
			$result = wp_update_post( $update, true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		if ( $request->has_param( 'team' ) ) {
			update_post_meta( $id, '_wpsmart_project_team', $this->sanitize_team_param( $request ) );
		}

		$fresh = get_post( $id );
		if ( ! $fresh instanceof \WP_Post ) {
			return new WP_Error( 'wpsmart_rest_update_failed', __( 'Unable to load project.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $this->serialize_project( $fresh ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( $request ) {
		$id = (int) $request['id'];

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) {
			return new WP_Error( 'wpsmart_rest_not_found', __( 'Project not found.', 'wp-smart-workspace' ), array( 'status' => 404 ) );
		}

		$result = wp_trash_post( $id );
		if ( false === $result ) {
			return new WP_Error( 'wpsmart_rest_delete_failed', __( 'Unable to delete project.', 'wp-smart-workspace' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response(
			array(
				'deleted' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * @param \WP_Post $post Post object.
	 * @return array<string,mixed>
	 */
	private function serialize_project( \WP_Post $post ): array {
		return array(
			'id'       => $post->ID,
			'title'    => get_the_title( $post ),
			'content'  => $post->post_content,
			'modified' => $post->post_modified_gmt,
			'team'     => (int) get_post_meta( $post->ID, '_wpsmart_project_team', true ),
		);
	}

	/**
	 * @param WP_REST_Request $request Request (expects `team` param).
	 * @return int Valid `wpsmart_team` post ID or 0.
	 */
	private function sanitize_team_param( WP_REST_Request $request ): int {
		$raw = $request->get_param( 'team' );
		if ( null === $raw || '' === $raw ) {
			return 0;
		}

		$team_id = max( 0, (int) $raw );
		if ( $team_id < 1 ) {
			return 0;
		}

		$p = get_post( $team_id );

		return ( $p instanceof \WP_Post && 'wpsmart_team' === $p->post_type ) ? $team_id : 0;
	}
}

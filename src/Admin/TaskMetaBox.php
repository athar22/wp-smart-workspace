<?php
/**
 * Admin UI for task workflow fields (block + classic editors).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Admin;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Renders and saves task meta in the post editor screen.
 */
final class TaskMetaBox implements Registerable {

	private const NONCE_ACTION = 'wpsmart_save_task_meta';
	private const NONCE_FIELD  = 'wpsmart_task_meta_nonce';
	private const TASK_TYPE    = 'wpsmart_task';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post_' . self::TASK_TYPE, array( $this, 'save' ), 10, 3 );
	}

	/**
	 * @return void
	 */
	public function add_box(): void {
		add_meta_box(
			'wpsmart_task_details',
			__( 'Task details (workspace)', 'wp-smart-workspace' ),
			array( $this, 'render' ),
			self::TASK_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$status   = get_post_meta( $post->ID, '_wpsmart_task_status', true );
		$priority = get_post_meta( $post->ID, '_wpsmart_task_priority', true );
		$assignee = (int) get_post_meta( $post->ID, '_wpsmart_task_assigned_user', true );
		$due      = (string) get_post_meta( $post->ID, '_wpsmart_task_due_date', true );
		$project         = (int) get_post_meta( $post->ID, '_wpsmart_task_related_project', true );
		$related_docs    = get_post_meta( $post->ID, '_wpsmart_task_related_documents', true );
		$related_doc_ids = is_array( $related_docs ) ? array_map( 'intval', $related_docs ) : array();

		if ( '' === (string) $status ) {
			$status = 'todo';
		}
		if ( '' === (string) $priority ) {
			$priority = 'medium';
		}

		echo '<div class="wpsmart-task-meta">';

		$this->field_select(
			__( 'Status', 'wp-smart-workspace' ),
			'wpsmart_task_status',
			$status,
			array(
				'todo'         => __( 'To do', 'wp-smart-workspace' ),
				'in_progress'  => __( 'In progress', 'wp-smart-workspace' ),
				'review'       => __( 'Review', 'wp-smart-workspace' ),
				'done'         => __( 'Done', 'wp-smart-workspace' ),
			)
		);

		$this->field_select(
			__( 'Priority', 'wp-smart-workspace' ),
			'wpsmart_task_priority',
			$priority,
			array(
				'low'    => __( 'Low', 'wp-smart-workspace' ),
				'medium' => __( 'Medium', 'wp-smart-workspace' ),
				'high'   => __( 'High', 'wp-smart-workspace' ),
				'urgent' => __( 'Urgent', 'wp-smart-workspace' ),
			)
		);

		echo '<p><label for="wpsmart_task_assigned_user"><strong>' . esc_html__( 'Assigned to', 'wp-smart-workspace' ) . '</strong></label><br />';
		wp_dropdown_users(
			array(
				'name'              => 'wpsmart_task_assigned_user',
				'id'                => 'wpsmart_task_assigned_user',
				'selected'          => $assignee,
				'show_option_none'  => __( '— Unassigned —', 'wp-smart-workspace' ),
				'option_none_value' => '0',
				'capability'        => 'read',
			)
		);
		echo '</p>';

		printf(
			'<p><label for="wpsmart_task_due_date"><strong>%s</strong></label><br /><input type="date" class="widefat" id="wpsmart_task_due_date" name="wpsmart_task_due_date" value="%s" /></p>',
			esc_html__( 'Due date', 'wp-smart-workspace' ),
			esc_attr( $due )
		);

		$projects = get_posts(
			array(
				'post_type'      => 'wpsmart_project',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		echo '<p><label for="wpsmart_task_related_project"><strong>' . esc_html__( 'Related project', 'wp-smart-workspace' ) . '</strong></label><br />';
		echo '<select class="widefat" id="wpsmart_task_related_project" name="wpsmart_task_related_project">';

		printf(
			'<option value="0" %s>%s</option>',
			selected( 0, $project, false ),
			esc_html__( '— None —', 'wp-smart-workspace' )
		);

		foreach ( $projects as $proj ) {
			if ( ! $proj instanceof \WP_Post ) {
				continue;
			}

			printf(
				'<option value="%d" %s>%s</option>',
				(int) $proj->ID,
				selected( $project, (int) $proj->ID, false ),
				esc_html( get_the_title( $proj ) )
			);
		}

		echo '</select></p>';

		$documents = get_posts(
			array(
				'post_type'      => 'wpsmart_document',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		echo '<p><label for="wpsmart_task_related_documents"><strong>' . esc_html__( 'Related documents', 'wp-smart-workspace' ) . '</strong></label><br />';
		echo '<select class="widefat" id="wpsmart_task_related_documents" name="wpsmart_task_related_documents[]" multiple size="8" style="height:auto;">';

		foreach ( $documents as $doc ) {
			if ( ! $doc instanceof \WP_Post ) {
				continue;
			}

			$did = (int) $doc->ID;
			printf(
				'<option value="%d" %s>%s</option>',
				$did,
				selected( in_array( $did, $related_doc_ids, true ), true, false ),
				esc_html( get_the_title( $doc ) )
			);
		}

		echo '</select></p>';
		echo '<p class="description">' . esc_html__( 'Hold Ctrl (Windows) or Cmd (Mac) to select multiple workspace documents.', 'wp-smart-workspace' ) . '</p>';

		echo '<p class="description">' . esc_html__( 'These fields power the REST API and workspace dashboard.', 'wp-smart-workspace' ) . '</p>';
		echo '</div>';
	}

	/**
	 * @param string               $label   Field label.
	 * @param string               $name    Input name (without underscore prefix for POST keys — saved separately).
	 * @param string               $current Current value.
	 * @param array<string,string> $options Options map value => label.
	 * @return void
	 */
	private function field_select( string $label, string $name, string $current, array $options ): void {
		$id = sanitize_html_class( $name );

		echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $label ) . '</strong></label><br />';
		echo '<select class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';

		foreach ( $options as $value => $text ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $text )
			);
		}

		echo '</select></p>';
	}

	/**
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an existing post being updated.
	 * @return void
	 */
	public function save( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $post, $update );

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( self::TASK_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$status = isset( $_POST['wpsmart_task_status'] ) ? sanitize_key( wp_unslash( (string) $_POST['wpsmart_task_status'] ) ) : 'todo';
		$priority = isset( $_POST['wpsmart_task_priority'] ) ? sanitize_key( wp_unslash( (string) $_POST['wpsmart_task_priority'] ) ) : 'medium';
		$assignee = isset( $_POST['wpsmart_task_assigned_user'] ) ? max( 0, (int) $_POST['wpsmart_task_assigned_user'] ) : 0;
		$due      = isset( $_POST['wpsmart_task_due_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['wpsmart_task_due_date'] ) ) : '';
		$project  = isset( $_POST['wpsmart_task_related_project'] ) ? max( 0, (int) $_POST['wpsmart_task_related_project'] ) : 0;

		$doc_raw = isset( $_POST['wpsmart_task_related_documents'] ) ? wp_unslash( $_POST['wpsmart_task_related_documents'] ) : array();
		if ( ! is_array( $doc_raw ) ) {
			$doc_raw = array();
		}
		$related_documents = array();
		foreach ( $doc_raw as $did ) {
			$n = max( 0, (int) $did );
			if ( $n < 1 ) {
				continue;
			}
			$p = get_post( $n );
			if ( $p instanceof \WP_Post && 'wpsmart_document' === $p->post_type ) {
				$related_documents[ $n ] = $n;
			}
		}
		$related_documents = array_values( $related_documents );

		update_post_meta( $post_id, '_wpsmart_task_status', $this->sanitize_status_value( $status ) );
		update_post_meta( $post_id, '_wpsmart_task_priority', $this->sanitize_priority_value( $priority ) );
		update_post_meta( $post_id, '_wpsmart_task_assigned_user', $assignee );
		update_post_meta( $post_id, '_wpsmart_task_due_date', $this->sanitize_date_value( $due ) );
		update_post_meta( $post_id, '_wpsmart_task_related_project', $project );
		update_post_meta( $post_id, '_wpsmart_task_related_documents', $related_documents );
	}

	/**
	 * @param string $value Raw status.
	 * @return string
	 */
	private function sanitize_status_value( string $value ): string {
		$allowed = array( 'todo', 'in_progress', 'review', 'done' );

		return in_array( $value, $allowed, true ) ? $value : 'todo';
	}

	/**
	 * @param string $value Raw priority.
	 * @return string
	 */
	private function sanitize_priority_value( string $value ): string {
		$allowed = array( 'low', 'medium', 'high', 'urgent' );

		return in_array( $value, $allowed, true ) ? $value : 'medium';
	}

	/**
	 * @param string $value Raw date.
	 * @return string
	 */
	private function sanitize_date_value( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value );

		return $dt instanceof \DateTimeImmutable ? $dt->format( 'Y-m-d' ) : '';
	}
}

<?php
/**
 * Admin UI for workspace document file + project link.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Admin;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Renders document attachment + related project on document edit screen.
 */
final class DocumentMetaBox implements Registerable {

	private const NONCE_ACTION = 'wpsmart_save_document_meta';
	private const NONCE_FIELD  = 'wpsmart_document_meta_nonce';
	private const DOCUMENT_TYPE = 'wpsmart_document';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post_' . self::DOCUMENT_TYPE, array( $this, 'save' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * @param string $hook_suffix Current admin screen ID.
	 * @return void
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::DOCUMENT_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script(
			'wpsmart-document-meta',
			WPSMART_WORKSPACE_PLUGIN_URL . 'assets/js/document-meta.js',
			array( 'jquery' ),
			WPSMART_WORKSPACE_VERSION,
			true
		);
	}

	/**
	 * @return void
	 */
	public function add_box(): void {
		add_meta_box(
			'wpsmart_document_workspace',
			__( 'Document file & project (workspace)', 'wp-smart-workspace' ),
			array( $this, 'render' ),
			self::DOCUMENT_TYPE,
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

		$attachment_id = (int) get_post_meta( $post->ID, '_wpsmart_document_attachment_id', true );
		$project_id      = (int) get_post_meta( $post->ID, '_wpsmart_document_related_project', true );

		$attachment = $attachment_id > 0 ? get_post( $attachment_id ) : null;
		$is_attachment = $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type;

		$url  = $is_attachment ? wp_get_attachment_url( $attachment_id ) : '';
		$name = $is_attachment ? basename( (string) $url ) : '';

		echo '<div class="wpsmart-document-meta">';

		echo '<p><strong>' . esc_html__( 'Uploaded file', 'wp-smart-workspace' ) . '</strong></p>';
		echo '<input type="hidden" id="wpsmart_document_attachment_id" name="wpsmart_document_attachment_id" value="' . esc_attr( (string) $attachment_id ) . '" />';
		echo '<p><button type="button" class="button" id="wpsmart_document_pick_file">' . esc_html__( 'Select or upload file', 'wp-smart-workspace' ) . '</button> ';
		echo '<button type="button" class="button" id="wpsmart_document_clear_file">' . esc_html__( 'Remove', 'wp-smart-workspace' ) . '</button></p>';
		echo '<p id="wpsmart_document_file_summary" class="description">';
		if ( $is_attachment && $url ) {
			echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $name ) . '</a>';
		} else {
			echo esc_html__( 'No file selected.', 'wp-smart-workspace' );
		}
		echo '</p>';

		$projects = get_posts(
			array(
				'post_type'      => 'wpsmart_project',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		echo '<p><label for="wpsmart_document_related_project"><strong>' . esc_html__( 'Related project', 'wp-smart-workspace' ) . '</strong></label><br />';
		echo '<select class="widefat" id="wpsmart_document_related_project" name="wpsmart_document_related_project">';

		printf(
			'<option value="0" %s>%s</option>',
			selected( 0, $project_id, false ),
			esc_html__( '— None —', 'wp-smart-workspace' )
		);

		foreach ( $projects as $proj ) {
			if ( ! $proj instanceof \WP_Post ) {
				continue;
			}

			printf(
				'<option value="%d" %s>%s</option>',
				(int) $proj->ID,
				selected( $project_id, (int) $proj->ID, false ),
				esc_html( get_the_title( $proj ) )
			);
		}

		echo '</select></p>';

		echo '<p class="description">' . esc_html__( 'Assign this document to a workspace project. Link it to tasks from each task’s workspace meta box.', 'wp-smart-workspace' ) . '</p>';
		echo '</div>';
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

		if ( self::DOCUMENT_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$attachment_id = isset( $_POST['wpsmart_document_attachment_id'] ) ? max( 0, (int) $_POST['wpsmart_document_attachment_id'] ) : 0;
		if ( $attachment_id > 0 ) {
			$att = get_post( $attachment_id );
			if ( ! $att instanceof \WP_Post || 'attachment' !== $att->post_type ) {
				$attachment_id = 0;
			}
		}

		$project_id = isset( $_POST['wpsmart_document_related_project'] ) ? max( 0, (int) $_POST['wpsmart_document_related_project'] ) : 0;
		if ( $project_id > 0 ) {
			$proj = get_post( $project_id );
			if ( ! $proj instanceof \WP_Post || 'wpsmart_project' !== $proj->post_type ) {
				$project_id = 0;
			}
		}

		update_post_meta( $post_id, '_wpsmart_document_attachment_id', $attachment_id );
		update_post_meta( $post_id, '_wpsmart_document_related_project', $project_id );
	}
}

<?php
/**
 * Admin UI for workspace project fields (team assignment).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Admin;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Renders team selector on project edit screen.
 */
final class ProjectMetaBox implements Registerable {

	private const NONCE_ACTION = 'wpsmart_save_project_meta';
	private const NONCE_FIELD  = 'wpsmart_project_meta_nonce';
	private const PROJECT_TYPE = 'wpsmart_project';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post_' . self::PROJECT_TYPE, array( $this, 'save' ), 10, 3 );
	}

	/**
	 * @return void
	 */
	public function add_box(): void {
		add_meta_box(
			'wpsmart_project_details',
			__( 'Project details (workspace)', 'wp-smart-workspace' ),
			array( $this, 'render' ),
			self::PROJECT_TYPE,
			'side',
			'default'
		);
	}

	/**
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$team_id = (int) get_post_meta( $post->ID, '_wpsmart_project_team', true );

		$teams = get_posts(
			array(
				'post_type'      => 'wpsmart_team',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		echo '<p><label for="wpsmart_project_team"><strong>' . esc_html__( 'Workspace team', 'wp-smart-workspace' ) . '</strong></label><br />';
		echo '<select class="widefat" id="wpsmart_project_team" name="wpsmart_project_team">';

		printf(
			'<option value="0" %s>%s</option>',
			selected( 0, $team_id, false ),
			esc_html__( '— None —', 'wp-smart-workspace' )
		);

		foreach ( $teams as $team ) {
			if ( ! $team instanceof \WP_Post ) {
				continue;
			}

			printf(
				'<option value="%d" %s>%s</option>',
				(int) $team->ID,
				selected( $team_id, (int) $team->ID, false ),
				esc_html( get_the_title( $team ) )
			);
		}

		echo '</select></p>';

		echo '<p class="description">' . esc_html__( 'Links this project to a WS Team record for dashboards and reporting.', 'wp-smart-workspace' ) . '</p>';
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

		if ( self::PROJECT_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$raw_team = isset( $_POST['wpsmart_project_team'] ) ? (int) $_POST['wpsmart_project_team'] : 0;
		$team_id  = max( 0, $raw_team );

		if ( $team_id > 0 ) {
			$team_post = get_post( $team_id );
			if ( ! $team_post instanceof \WP_Post || 'wpsmart_team' !== $team_post->post_type ) {
				$team_id = 0;
			}
		}

		update_post_meta( $post_id, '_wpsmart_project_team', $team_id );
	}
}

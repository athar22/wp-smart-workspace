<?php
/**
 * Registers Gutenberg blocks (dynamic, PHP-driven render callbacks).
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Blocks;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Ship placeholder blocks now; swap for compiled scripts in a later phase.
 */
final class BlocksRegistrar implements Registerable {

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * @return void
	 */
	public function register_blocks(): void {
		register_block_type(
			'wpsmart/task-board',
			array(
				'attributes'      => array(
					'limit' => array(
						'type'    => 'integer',
						'default' => 10,
					),
				),
				'render_callback' => array( $this, 'render_task_board' ),
			)
		);

		register_block_type(
			'wpsmart/project-list',
			array(
				'attributes'      => array(
					'limit' => array(
						'type'    => 'integer',
						'default' => 5,
					),
				),
				'render_callback' => array( $this, 'render_project_list' ),
			)
		);

		register_block_type(
			'wpsmart/team-members',
			array(
				'attributes'      => array(
					'limit' => array(
						'type'    => 'integer',
						'default' => 8,
					),
				),
				'render_callback' => array( $this, 'render_team_members' ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_task_board( array $attributes ): string {
		$limit = isset( $attributes['limit'] ) ? max( 1, min( 50, (int) $attributes['limit'] ) ) : 10;

		$query = new \WP_Query(
			array(
				'post_type'      => 'wpsmart_task',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'posts_per_page' => $limit,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		ob_start();
		echo '<div class="wpsmart-block wpsmart-task-board"><ul>';
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$status = get_post_meta( $post->ID, '_wpsmart_task_status', true );
			printf(
				'<li><strong>%s</strong> — <span>%s</span></li>',
				esc_html( get_the_title( $post ) ),
				esc_html( (string) $status )
			);
		}
		echo '</ul></div>';
		wp_reset_postdata();

		return (string) ob_get_clean();
	}

	/**
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_project_list( array $attributes ): string {
		$limit = isset( $attributes['limit'] ) ? max( 1, min( 50, (int) $attributes['limit'] ) ) : 5;

		$query = new \WP_Query(
			array(
				'post_type'      => 'wpsmart_project',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'posts_per_page' => $limit,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		ob_start();
		echo '<div class="wpsmart-block wpsmart-project-list"><ul>';
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			printf(
				'<li><a href="%s">%s</a></li>',
				esc_url( get_permalink( $post ) ),
				esc_html( get_the_title( $post ) )
			);
		}
		echo '</ul></div>';
		wp_reset_postdata();

		return (string) ob_get_clean();
	}

	/**
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_team_members( array $attributes ): string {
		$limit = isset( $attributes['limit'] ) ? max( 1, min( 50, (int) $attributes['limit'] ) ) : 8;

		$query = new \WP_Query(
			array(
				'post_type'      => 'wpsmart_team',
				'post_status'    => array( 'publish' ),
				'posts_per_page' => $limit,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		ob_start();
		echo '<div class="wpsmart-block wpsmart-team-members"><div class="wpsmart-team-grid">';
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			echo '<article class="wpsmart-team-card">';
			if ( has_post_thumbnail( $post ) ) {
				echo get_the_post_thumbnail( $post, 'thumbnail', array( 'class' => 'wpsmart-team-card__photo' ) );
			}
			printf(
				'<h3 class="wpsmart-team-card__title">%s</h3>',
				esc_html( get_the_title( $post ) )
			);
			echo '<div class="wpsmart-team-card__bio">';
			echo wp_kses_post( wp_trim_words( $post->post_content, 40 ) );
			echo '</div></article>';
		}
		echo '</div></div>';
		wp_reset_postdata();

		return (string) ob_get_clean();
	}
}

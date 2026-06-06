<?php
/**
 * Tabbed settings UI registered under the Smart Workspace menu.
 *
 * @package WPSmartWorkspace
 */

declare(strict_types=1);

namespace WPSmartWorkspace\Admin;

use WPSmartWorkspace\Contracts\Registerable;

/**
 * Persists options under `wpsmart_workspace_settings`.
 */
final class SettingsPage implements Registerable {

	private const OPTION = 'wpsmart_workspace_settings';

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * @return void
	 */
	public function register_submenu(): void {
		add_submenu_page(
			AdminMenu::PARENT_SLUG,
			__( 'Workspace Settings', 'wp-smart-workspace' ),
			__( 'Settings', 'wp-smart-workspace' ),
			'manage_options',
			'wpsmart-workspace-settings',
			array( $this, 'render' )
		);
	}

	/**
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'wpsmart_workspace_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);

		add_settings_section(
			'wpsmart_general',
			__( 'General', 'wp-smart-workspace' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Baseline operational toggles.', 'wp-smart-workspace' ) . '</p>';
			},
			'wpsmart-settings-general'
		);

		add_settings_field(
			'dashboard_cache_ttl',
			__( 'Dashboard cache TTL (seconds)', 'wp-smart-workspace' ),
			array( $this, 'field_number' ),
			'wpsmart-settings-general',
			'wpsmart_general',
			array(
				'key' => 'dashboard_cache_ttl',
				'min' => 30,
				'max' => DAY_IN_SECONDS,
			)
		);

		add_settings_section(
			'wpsmart_notifications',
			__( 'Notifications', 'wp-smart-workspace' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Control outbound notifications.', 'wp-smart-workspace' ) . '</p>';
			},
			'wpsmart-settings-notifications'
		);

		add_settings_field(
			'notifications_email',
			__( 'Enable email notifications', 'wp-smart-workspace' ),
			array( $this, 'field_checkbox' ),
			'wpsmart-settings-notifications',
			'wpsmart_notifications',
			array( 'key' => 'notifications_email' )
		);

		add_settings_section(
			'wpsmart_permissions',
			__( 'Permissions', 'wp-smart-workspace' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Fine-grained capability mapping ships in a future iteration.', 'wp-smart-workspace' ) . '</p>';
			},
			'wpsmart-settings-permissions'
		);

		add_settings_field(
			'permissions_strict',
			__( 'Strict mode (planned)', 'wp-smart-workspace' ),
			array( $this, 'field_checkbox' ),
			'wpsmart-settings-permissions',
			'wpsmart_permissions',
			array(
				'key'   => 'permissions_strict',
				'label' => __( 'Placeholder toggle — reserved for custom caps rollout.', 'wp-smart-workspace' ),
			)
		);

		add_settings_section(
			'wpsmart_api',
			__( 'API', 'wp-smart-workspace' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Future rate limiting + external tokens.', 'wp-smart-workspace' ) . '</p>';
			},
			'wpsmart-settings-api'
		);

		add_settings_field(
			'api_rate_limit',
			__( 'Rate limit (requests / minute)', 'wp-smart-workspace' ),
			array( $this, 'field_number' ),
			'wpsmart-settings-api',
			'wpsmart_api',
			array(
				'key' => 'api_rate_limit',
				'min' => 0,
				'max' => 10000,
			)
		);

		add_settings_section(
			'wpsmart_advanced',
			__( 'Advanced', 'wp-smart-workspace' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Operational safeguards.', 'wp-smart-workspace' ) . '</p>';
			},
			'wpsmart-settings-advanced'
		);

		add_settings_field(
			'notifications_admin_notice',
			__( 'Surface admin notices for workspace alerts', 'wp-smart-workspace' ),
			array( $this, 'field_checkbox' ),
			'wpsmart-settings-advanced',
			'wpsmart_advanced',
			array( 'key' => 'notifications_admin_notice' )
		);
	}

	/**
	 * @param mixed $input Raw settings.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ): array {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$current = get_option( self::OPTION, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}

		$defaults = array(
			'notifications_email'        => true,
			'notifications_admin_notice' => true,
			'dashboard_cache_ttl'        => 120,
			'api_rate_limit'             => 0,
			'permissions_strict'         => false,
		);

		$merged = array_merge( $defaults, $current, $input );

		$merged['notifications_email']        = ! empty( $merged['notifications_email'] );
		$merged['notifications_admin_notice'] = ! empty( $merged['notifications_admin_notice'] );
		$merged['permissions_strict']         = ! empty( $merged['permissions_strict'] );

		$merged['dashboard_cache_ttl'] = max( 30, min( DAY_IN_SECONDS, (int) $merged['dashboard_cache_ttl'] ) );
		$merged['api_rate_limit']      = max( 0, min( 10000, (int) $merged['api_rate_limit'] ) );

		return $merged;
	}

	/**
	 * @param array<string,mixed> $args Arguments.
	 * @return void
	 */
	public function field_checkbox( array $args ): void {
		$options = get_option( self::OPTION, array() );
		$key     = (string) $args['key'];
		$checked = ! empty( $options[ $key ] );

		printf(
			'<label><input type="checkbox" name="%s[%s]" value="1" %s /> %s</label>',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( $checked, true, false ),
			isset( $args['label'] ) ? esc_html( (string) $args['label'] ) : ''
		);
	}

	/**
	 * @param array<string,mixed> $args Arguments.
	 * @return void
	 */
	public function field_number( array $args ): void {
		$options = get_option( self::OPTION, array() );
		$key     = (string) $args['key'];
		$value   = isset( $options[ $key ] ) ? (int) $options[ $key ] : 0;

		printf(
			'<input type="number" class="small-text" min="%d" max="%d" name="%s[%s]" value="%d" />',
			(int) $args['min'],
			(int) $args['max'],
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			esc_attr( (string) $value )
		);
	}

	/**
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$tabs = array(
			'general'       => __( 'General', 'wp-smart-workspace' ),
			'permissions'   => __( 'Permissions', 'wp-smart-workspace' ),
			'notifications' => __( 'Notifications', 'wp-smart-workspace' ),
			'api'           => __( 'API', 'wp-smart-workspace' ),
			'advanced'      => __( 'Advanced', 'wp-smart-workspace' ),
		);

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Workspace Settings', 'wp-smart-workspace' ) . '</h1>';

		echo '<h2 class="nav-tab-wrapper">';
		foreach ( $tabs as $tab => $label ) {
			$url   = add_query_arg(
				array(
					'page' => 'wpsmart-workspace-settings',
					'tab'  => $tab,
				),
				admin_url( 'admin.php' )
			);
			$class = $active_tab === $tab ? 'nav-tab nav-tab-active' : 'nav-tab';
			printf(
				'<a href="%s" class="%s">%s</a>',
				esc_url( $url ),
				esc_attr( $class ),
				esc_html( $label )
			);
		}
		echo '</h2>';

		echo '<form action="options.php" method="post">';
		settings_fields( 'wpsmart_workspace_settings_group' );

		if ( 'general' === $active_tab ) {
			do_settings_sections( 'wpsmart-settings-general' );
		} elseif ( 'permissions' === $active_tab ) {
			do_settings_sections( 'wpsmart-settings-permissions' );
		} elseif ( 'notifications' === $active_tab ) {
			do_settings_sections( 'wpsmart-settings-notifications' );
		} elseif ( 'api' === $active_tab ) {
			do_settings_sections( 'wpsmart-settings-api' );
		} else {
			do_settings_sections( 'wpsmart-settings-advanced' );
		}

		submit_button();
		echo '</form>';
		echo '</div>';
	}
}

<?php
/**
 * Admin settings screen.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides the settings page where prices, sizes and extra services are managed.
 */
class PPO_Admin {

	const PAGE  = 'ppo-settings';
	const NONCE = 'ppo_save_settings';

	/**
	 * Registers the admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_ppo_save_settings', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_ppo_download', array( 'PPO_Uploads', 'serve' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PPO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the settings page to the admin menu.
	 */
	public static function menu() {
		add_menu_page(
			__( 'سفارش چاپ فایل', 'pdf-print-order' ),
			__( 'سفارش چاپ فایل', 'pdf-print-order' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' ),
			'dashicons-printer',
			57
		);
	}

	/**
	 * Adds a settings shortcut on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$links[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'تنظیمات', 'pdf-print-order' )
		);

		return $links;
	}

	/**
	 * Persists the submitted settings.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی لازم را ندارید.', 'pdf-print-order' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );

		$raw = isset( $_POST['ppo'] ) ? wp_unslash( (array) $_POST['ppo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( PPO_Settings::OPTION, PPO_Settings::sanitize( $raw ) );

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Renders the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = PPO_Settings::all();
		$types    = PPO_Settings::extra_types();

		include PPO_PATH . 'templates/admin-settings.php';
	}
}

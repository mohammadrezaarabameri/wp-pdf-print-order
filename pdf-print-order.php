<?php
/**
 * Plugin Name: PDF Print Order (سفارش چاپ فایل)
 * Description: فرم سفارش چاپ فایل PDF/Word با تشخیص خودکار تعداد صفحات، انتخاب بازه صفحات، یک‌رو/دورو، چند صفحه در هر برگه، سایز کاغذ، خدمات تکمیلی و ارسال؛ همراه با ادغام کامل ووکامرس.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Devin
 * Text Domain: pdf-print-order
 * License: GPL-2.0-or-later
 * WC requires at least: 6.0
 */

defined( 'ABSPATH' ) || exit;

define( 'PPO_VERSION', '1.0.0' );
define( 'PPO_FILE', __FILE__ );
define( 'PPO_PATH', plugin_dir_path( __FILE__ ) );
define( 'PPO_URL', plugin_dir_url( __FILE__ ) );

require_once PPO_PATH . 'includes/class-ppo-settings.php';
require_once PPO_PATH . 'includes/class-ppo-page-counter.php';
require_once PPO_PATH . 'includes/class-ppo-pricing.php';
require_once PPO_PATH . 'includes/class-ppo-uploads.php';
require_once PPO_PATH . 'includes/class-ppo-ajax.php';
require_once PPO_PATH . 'includes/class-ppo-shortcode.php';
require_once PPO_PATH . 'includes/class-ppo-admin.php';
require_once PPO_PATH . 'includes/class-ppo-woo.php';

/**
 * Boots every plugin component once WordPress is loaded.
 */
function ppo_init() {
	load_plugin_textdomain( 'pdf-print-order', false, dirname( plugin_basename( PPO_FILE ) ) . '/languages' );

	PPO_Shortcode::init();
	PPO_Ajax::init();
	PPO_Admin::init();

	if ( class_exists( 'WooCommerce' ) ) {
		PPO_Woo::init();
	}
}
add_action( 'plugins_loaded', 'ppo_init' );

/**
 * Creates the protected upload directory and seeds default settings.
 */
function ppo_activate() {
	PPO_Uploads::ensure_dir();

	if ( false === get_option( PPO_Settings::OPTION ) ) {
		add_option( PPO_Settings::OPTION, PPO_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'ppo_activate' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PPO_FILE, true );
		}
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'افزونه سفارش چاپ فایل برای افزودن سفارش به سبد خرید به ووکامرس نیاز دارد.', 'pdf-print-order' ) . '</p></div>';
	}
);

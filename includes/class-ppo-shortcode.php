<?php
/**
 * Front-end order form.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the [pdf_print_order] shortcode and the live price summary.
 */
class PPO_Shortcode {

	/**
	 * Registers the shortcode and its assets.
	 */
	public static function init() {
		add_shortcode( 'pdf_print_order', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Registers (without enqueueing) the form assets.
	 */
	public static function register_assets() {
		wp_register_style( 'ppo-form', PPO_URL . 'assets/css/ppo-form.css', array(), PPO_VERSION );
		wp_register_script( 'ppo-form', PPO_URL . 'assets/js/ppo-form.js', array(), PPO_VERSION, true );
	}

	/**
	 * Formats an amount using WooCommerce when available.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function price( $amount ) {
		if ( function_exists( 'wc_price' ) ) {
			return wc_price( $amount );
		}

		return esc_html( number_format_i18n( (float) $amount ) );
	}

	/**
	 * Renders the order form.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title' => __( 'سفارش چاپ فایل', 'pdf-print-order' ),
			),
			$atts,
			'pdf_print_order'
		);

		$settings = PPO_Settings::all();

		wp_enqueue_style( 'ppo-form' );
		wp_enqueue_script( 'ppo-form' );
		wp_localize_script(
			'ppo-form',
			'PPO_DATA',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( PPO_Ajax::NONCE ),
				'maxUploadMb' => (int) $settings['max_upload_mb'],
				'i18n'        => array(
					'uploading'   => __( 'در حال بارگذاری فایل…', 'pdf-print-order' ),
					'calculating' => __( 'در حال محاسبه…', 'pdf-print-order' ),
					'needFile'    => __( 'ابتدا فایل خود را بارگذاری کنید.', 'pdf-print-order' ),
					'needPages'   => __( 'تعداد صفحات فایل را وارد کنید.', 'pdf-print-order' ),
					'adding'      => __( 'در حال افزودن به سبد خرید…', 'pdf-print-order' ),
					'error'       => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'pdf-print-order' ),
					'tooLarge'    => __( 'حجم فایل بیشتر از حد مجاز است.', 'pdf-print-order' ),
				),
			)
		);

		ob_start();
		include PPO_PATH . 'templates/order-form.php';

		return ob_get_clean();
	}

	/**
	 * Renders the price breakdown box.
	 *
	 * @param array $config Normalised configuration.
	 * @param array $quote  Calculated quote.
	 * @return string
	 */
	public static function render_summary( array $config, array $quote ) {
		ob_start();
		include PPO_PATH . 'templates/summary.php';

		return ob_get_clean();
	}
}

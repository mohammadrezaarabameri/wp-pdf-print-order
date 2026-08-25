<?php
/**
 * AJAX endpoints for upload, live quote and add to cart.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles all front-end AJAX requests of the order form.
 */
class PPO_Ajax {

	const NONCE = 'ppo_frontend';

	/**
	 * Registers the AJAX actions for logged in and anonymous visitors.
	 */
	public static function init() {
		foreach ( array( 'upload', 'quote', 'add_to_cart' ) as $action ) {
			add_action( 'wp_ajax_ppo_' . $action, array( __CLASS__, $action ) );
			add_action( 'wp_ajax_nopriv_ppo_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Verifies the request nonce, dying with a JSON error when invalid.
	 */
	private static function verify() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_send_json_error( array( 'message' => __( 'نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.', 'pdf-print-order' ) ), 403 );
		}
	}

	/**
	 * Stores the uploaded document and returns the detected page count.
	 */
	public static function upload() {
		self::verify();

		$file = isset( $_FILES['file'] ) ? $_FILES['file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = PPO_Uploads::handle( $file );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( array( 'message' => $data->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'token'     => $data['token'],
				'name'      => $data['name'],
				'pages'     => (int) $data['pages'],
				'extension' => $data['extension'],
				'size'      => size_format( $data['size'] ),
				'message'   => $data['pages'] > 0
					? sprintf(
						/* translators: %s: number of detected pages. */
						__( 'تعداد صفحات فایل: %s صفحه', 'pdf-print-order' ),
						number_format_i18n( $data['pages'] )
					)
					: __( 'تعداد صفحات به‌صورت خودکار تشخیص داده نشد؛ لطفاً آن را دستی وارد کنید.', 'pdf-print-order' ),
			)
		);
	}

	/**
	 * Returns the authoritative price breakdown of the current configuration.
	 */
	public static function quote() {
		self::verify();

		$result = self::build_quote( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'quote' => $result['quote'],
				'html'  => PPO_Shortcode::render_summary( $result['config'], $result['quote'] ),
			)
		);
	}

	/**
	 * Adds the configured print job to the WooCommerce cart.
	 */
	public static function add_to_cart() {
		self::verify();

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'ووکامرس فعال نیست.', 'pdf-print-order' ) ), 400 );
		}

		$result = self::build_quote( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$file = PPO_Uploads::get( isset( $_POST['token'] ) ? wp_unslash( (string) $_POST['token'] ) : '' );
		if ( ! $file ) {
			wp_send_json_error( array( 'message' => __( 'فایل بارگذاری‌شده پیدا نشد. لطفاً فایل را دوباره بارگذاری کنید.', 'pdf-print-order' ) ), 400 );
		}

		if ( ! $result['quote']['meets_minimum'] ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: formatted minimum order amount. */
						__( 'حداقل مبلغ سفارش %s است.', 'pdf-print-order' ),
						wp_strip_all_tags( wc_price( $result['quote']['min_order_total'] ) )
					),
				),
				400
			);
		}

		$added = PPO_Woo::add_to_cart( $result['config'], $result['quote'], $file );
		if ( is_wp_error( $added ) ) {
			wp_send_json_error( array( 'message' => $added->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'cart_url' => wc_get_cart_url(),
				'message'  => __( 'سفارش چاپ به سبد خرید اضافه شد.', 'pdf-print-order' ),
			)
		);
	}

	/**
	 * Normalises input and calculates its quote.
	 *
	 * @param array $raw Raw request payload.
	 * @return array|WP_Error
	 */
	private static function build_quote( $raw ) {
		$config = PPO_Pricing::normalize( (array) $raw );
		if ( is_wp_error( $config ) ) {
			return $config;
		}

		return array(
			'config' => $config,
			'quote'  => PPO_Pricing::calculate( $config ),
		);
	}
}

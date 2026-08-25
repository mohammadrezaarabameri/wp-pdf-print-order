<?php
/**
 * WooCommerce integration: cart, pricing, fees and order meta.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pushes print jobs through the WooCommerce cart and order pipeline.
 */
class PPO_Woo {

	const ITEM_KEY  = 'ppo';
	const ORDER_KEY = '_ppo_job';

	/**
	 * Registers the WooCommerce hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'unique_cart_item' ), 10, 1 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'restore_cart_item' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_filter( 'woocommerce_is_sold_individually', array( __CLASS__, 'sold_individually' ), 10, 2 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'shipping_fee' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item' ), 10, 4 );
		add_action( 'woocommerce_after_order_itemmeta', array( __CLASS__, 'admin_item_file' ), 10, 2 );
	}

	/**
	 * Returns the product used for print jobs, creating it on first use.
	 *
	 * @return int|WP_Error Product ID.
	 */
	public static function ensure_product() {
		$settings   = PPO_Settings::all();
		$product_id = (int) $settings['product_id'];

		if ( $product_id && wc_get_product( $product_id ) ) {
			return $product_id;
		}

		$product = new WC_Product_Simple();
		$product->set_name( __( 'سفارش چاپ فایل', 'pdf-print-order' ) );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_regular_price( '0' );
		$product->set_price( '0' );
		$product->set_sold_individually( true );
		$product->set_virtual( false );
		$product->set_status( 'publish' );
		$product_id = $product->save();

		if ( ! $product_id ) {
			return new WP_Error( 'ppo_product', __( 'محصول پایه سفارش چاپ ساخته نشد.', 'pdf-print-order' ) );
		}

		$settings['product_id'] = $product_id;
		update_option( PPO_Settings::OPTION, $settings );

		return $product_id;
	}

	/**
	 * Adds a configured print job to the cart.
	 *
	 * @param array $config Normalised configuration.
	 * @param array $quote  Calculated quote.
	 * @param array $file   Stored file data.
	 * @return string|WP_Error Cart item key.
	 */
	public static function add_to_cart( array $config, array $quote, array $file ) {
		$product_id = self::ensure_product();
		if ( is_wp_error( $product_id ) ) {
			return $product_id;
		}

		$item_key = WC()->cart->add_to_cart(
			$product_id,
			1,
			0,
			array(),
			array(
				self::ITEM_KEY => array(
					'config' => $config,
					'quote'  => $quote,
					'file'   => array(
						'name' => $file['name'],
						'path' => $file['path'],
						'size' => $file['size'],
					),
				),
			)
		);

		if ( ! $item_key ) {
			return new WP_Error( 'ppo_cart', __( 'افزودن به سبد خرید انجام نشد.', 'pdf-print-order' ) );
		}

		return $item_key;
	}

	/**
	 * Makes every print job a distinct cart line.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @return array
	 */
	public static function unique_cart_item( $cart_item_data ) {
		if ( isset( $cart_item_data[ self::ITEM_KEY ] ) ) {
			$cart_item_data[ self::ITEM_KEY ]['hash'] = wp_generate_password( 12, false, false );
		}

		return $cart_item_data;
	}

	/**
	 * Restores the job data of a cart item loaded from the session.
	 *
	 * @param array $cart_item    Cart item.
	 * @param array $session_item Session data.
	 * @return array
	 */
	public static function restore_cart_item( $cart_item, $session_item ) {
		if ( isset( $session_item[ self::ITEM_KEY ] ) ) {
			$cart_item[ self::ITEM_KEY ] = $session_item[ self::ITEM_KEY ];
		}

		return $cart_item;
	}

	/**
	 * Applies the calculated print price to every print job in the cart.
	 *
	 * @param WC_Cart $cart Cart instance.
	 */
	public static function apply_prices( $cart ) {
		if ( ! $cart instanceof WC_Cart ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item[ self::ITEM_KEY ]['config'] ) ) {
				continue;
			}

			$quote = PPO_Pricing::calculate( $cart_item[ self::ITEM_KEY ]['config'] );
			$cart_item['data']->set_price( (string) $quote['items_total'] );
		}
	}

	/**
	 * Shows the print configuration under the cart line item.
	 *
	 * @param array $item_data Existing rows.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public static function item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item[ self::ITEM_KEY ]['config'] ) ) {
			return $item_data;
		}

		$job   = $cart_item[ self::ITEM_KEY ];
		$quote = PPO_Pricing::calculate( $job['config'] );

		$item_data[] = array(
			'key'   => __( 'فایل', 'pdf-print-order' ),
			'value' => $job['file']['name'],
		);

		foreach ( PPO_Pricing::summary( $job['config'], $quote ) as $label => $value ) {
			$item_data[] = array(
				'key'   => $label,
				'value' => is_scalar( $value ) ? (string) $value : '',
			);
		}

		return $item_data;
	}

	/**
	 * Forces print jobs to a quantity of one, as copies are part of the configuration.
	 *
	 * @param bool       $sold_individually Current value.
	 * @param WC_Product $product           Product.
	 * @return bool
	 */
	public static function sold_individually( $sold_individually, $product ) {
		if ( $product && (int) $product->get_id() === (int) PPO_Settings::get( 'product_id' ) ) {
			return true;
		}

		return $sold_individually;
	}

	/**
	 * Adds the flat shipping fee unless the free shipping threshold is reached.
	 *
	 * @param WC_Cart $cart Cart instance.
	 */
	public static function shipping_fee( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		$settings    = PPO_Settings::all();
		$fee         = (float) $settings['shipping_fee'];
		$threshold   = (int) $settings['free_shipping_min'];
		$total_sides = 0;
		$has_job     = false;

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item[ self::ITEM_KEY ]['config'] ) ) {
				continue;
			}
			$has_job      = true;
			$total_sides += (int) PPO_Pricing::calculate( $cart_item[ self::ITEM_KEY ]['config'] )['total_sides'];
		}

		if ( ! $has_job || $fee <= 0 ) {
			return;
		}

		if ( $threshold > 0 && $total_sides >= $threshold ) {
			return;
		}

		$cart->add_fee( __( 'هزینه ارسال', 'pdf-print-order' ), $fee, false );
	}

	/**
	 * Copies the job data and readable summary onto the order line item.
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item values.
	 * @param WC_Order              $order         Order.
	 */
	public static function order_line_item( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values[ self::ITEM_KEY ]['config'] ) ) {
			return;
		}

		$job   = $values[ self::ITEM_KEY ];
		$quote = PPO_Pricing::calculate( $job['config'] );

		$item->add_meta_data( self::ORDER_KEY, $job, true );
		$item->add_meta_data( __( 'فایل', 'pdf-print-order' ), $job['file']['name'], true );

		foreach ( PPO_Pricing::summary( $job['config'], $quote ) as $label => $value ) {
			if ( is_scalar( $value ) ) {
				$item->add_meta_data( $label, (string) $value, true );
			}
		}
	}

	/**
	 * Renders the file download link for shop managers on the order screen.
	 *
	 * @param int    $item_id Order item ID.
	 * @param object $item    Order item.
	 */
	public static function admin_item_file( $item_id, $item ) {
		if ( ! is_object( $item ) || ! method_exists( $item, 'get_meta' ) ) {
			return;
		}

		$job = $item->get_meta( self::ORDER_KEY );
		if ( empty( $job['file']['path'] ) || ! file_exists( $job['file']['path'] ) ) {
			return;
		}

		printf(
			'<p><a class="button" href="%1$s">%2$s</a></p>',
			esc_url( PPO_Uploads::download_url( $job['file']['path'] ) ),
			esc_html__( 'دانلود فایل مشتری', 'pdf-print-order' )
		);
	}
}

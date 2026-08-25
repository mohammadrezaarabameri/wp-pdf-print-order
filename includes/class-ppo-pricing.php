<?php
/**
 * Authoritative price calculation.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns a print configuration into a full price breakdown.
 */
class PPO_Pricing {

	/**
	 * Normalises raw form input into a validated configuration.
	 *
	 * @param array $raw Raw request data.
	 * @return array|WP_Error
	 */
	public static function normalize( array $raw ) {
		$settings = PPO_Settings::all();

		$pages_total = isset( $raw['pages_total'] ) ? absint( $raw['pages_total'] ) : 0;
		if ( $pages_total < 1 ) {
			return new WP_Error( 'ppo_pages', __( 'تعداد صفحات فایل مشخص نیست.', 'pdf-print-order' ) );
		}

		$from = isset( $raw['page_from'] ) ? absint( $raw['page_from'] ) : 1;
		$to   = isset( $raw['page_to'] ) ? absint( $raw['page_to'] ) : $pages_total;
		$from = max( 1, min( $from, $pages_total ) );
		$to   = max( $from, min( $to, $pages_total ) );

		$size = PPO_Settings::find( 'sizes', isset( $raw['size'] ) ? $raw['size'] : '' );
		if ( ! $size ) {
			return new WP_Error( 'ppo_size', __( 'سایز کاغذ انتخاب‌شده معتبر نیست.', 'pdf-print-order' ) );
		}

		$color = PPO_Settings::find( 'colors', isset( $raw['color'] ) ? $raw['color'] : '' );
		if ( ! $color ) {
			return new WP_Error( 'ppo_color', __( 'نوع چاپ انتخاب‌شده معتبر نیست.', 'pdf-print-order' ) );
		}

		$duplex          = ! empty( $raw['duplex'] ) && 'duplex' === $raw['duplex'];
		$pages_per_side  = ( ! empty( $settings['allow_two_up'] ) && isset( $raw['pages_per_side'] ) && 2 === (int) $raw['pages_per_side'] ) ? 2 : 1;
		$copies          = max( 1, min( (int) $settings['max_copies'], isset( $raw['copies'] ) ? absint( $raw['copies'] ) : 1 ) );

		$extras     = array();
		$raw_extras = isset( $raw['extras'] ) ? (array) $raw['extras'] : array();
		foreach ( $raw_extras as $extra_key ) {
			$extra = PPO_Settings::find( 'extras', is_string( $extra_key ) ? $extra_key : '' );
			if ( $extra ) {
				$extras[] = $extra['key'];
			}
		}

		return array(
			'pages_total'    => $pages_total,
			'page_from'      => $from,
			'page_to'        => $to,
			'size'           => $size['key'],
			'color'          => $color['key'],
			'duplex'         => $duplex ? 'duplex' : 'single',
			'pages_per_side' => $pages_per_side,
			'copies'         => $copies,
			'extras'         => array_values( array_unique( $extras ) ),
			'note'           => isset( $raw['note'] ) ? sanitize_textarea_field( wp_unslash( (string) $raw['note'] ) ) : '',
		);
	}

	/**
	 * Calculates the price breakdown of a normalised configuration.
	 *
	 * @param array $config Normalised configuration.
	 * @return array
	 */
	public static function calculate( array $config ) {
		$settings = PPO_Settings::all();
		$size     = PPO_Settings::find( 'sizes', $config['size'] );
		$color    = PPO_Settings::find( 'colors', $config['color'] );

		$selected_pages = (int) $config['page_to'] - (int) $config['page_from'] + 1;
		$sides_per_copy = (int) ceil( $selected_pages / (int) $config['pages_per_side'] );
		$sheets_per_copy = 'duplex' === $config['duplex'] ? (int) ceil( $sides_per_copy / 2 ) : $sides_per_copy;

		$side_price = (float) $size['price'] * (float) $color['multiplier'];
		if ( 'duplex' === $config['duplex'] && $settings['duplex_discount'] > 0 ) {
			$side_price *= ( 1 - ( (float) $settings['duplex_discount'] / 100 ) );
		}

		$copies      = (int) $config['copies'];
		$total_sides = $sides_per_copy * $copies;
		$total_sheets = $sheets_per_copy * $copies;
		$print_cost  = round( $side_price * $total_sides, 2 );

		$extras_lines = array();
		$extras_cost  = 0.0;
		foreach ( $config['extras'] as $extra_key ) {
			$extra = PPO_Settings::find( 'extras', $extra_key );
			if ( ! $extra ) {
				continue;
			}

			switch ( $extra['type'] ) {
				case 'per_order':
					$amount = (float) $extra['price'];
					break;
				case 'per_side':
					$amount = (float) $extra['price'] * $total_sides;
					break;
				case 'per_sheet':
					$amount = (float) $extra['price'] * $total_sheets;
					break;
				case 'percent':
					$amount = $print_cost * ( (float) $extra['price'] / 100 );
					break;
				case 'per_copy':
				default:
					$amount = (float) $extra['price'] * $copies;
					break;
			}

			$amount         = round( $amount, 2 );
			$extras_cost   += $amount;
			$extras_lines[] = array(
				'key'    => $extra['key'],
				'label'  => $extra['label'],
				'type'   => $extra['type'],
				'amount' => $amount,
			);
		}

		$free_shipping_min = (int) $settings['free_shipping_min'];
		$free_shipping     = $free_shipping_min > 0 && $total_sides >= $free_shipping_min;
		$shipping          = $free_shipping ? 0.0 : (float) $settings['shipping_fee'];

		$items_total = round( $print_cost + $extras_cost, 2 );

		return array(
			'selected_pages'    => $selected_pages,
			'sides_per_copy'    => $sides_per_copy,
			'sheets_per_copy'   => $sheets_per_copy,
			'total_sides'       => $total_sides,
			'total_sheets'      => $total_sheets,
			'side_price'        => round( $side_price, 2 ),
			'print_cost'        => $print_cost,
			'extras'            => $extras_lines,
			'extras_cost'       => round( $extras_cost, 2 ),
			'items_total'       => $items_total,
			'shipping'          => $shipping,
			'free_shipping'     => $free_shipping,
			'free_shipping_min' => $free_shipping_min,
			'total'             => round( $items_total + $shipping, 2 ),
			'meets_minimum'     => $items_total >= (float) $settings['min_order_total'],
			'min_order_total'   => (float) $settings['min_order_total'],
			'size_label'        => $size['label'],
			'color_label'       => $color['label'],
		);
	}

	/**
	 * Human readable summary lines describing a configuration, used in cart and order meta.
	 *
	 * @param array $config Normalised configuration.
	 * @param array $quote  Result of calculate().
	 * @return array Label => value pairs.
	 */
	public static function summary( array $config, array $quote ) {
		$summary = array(
			__( 'بازه صفحات', 'pdf-print-order' )     => sprintf( '%1$d تا %2$d (%3$d صفحه)', $config['page_from'], $config['page_to'], $quote['selected_pages'] ),
			__( 'سایز کاغذ', 'pdf-print-order' )      => $quote['size_label'],
			__( 'نوع چاپ', 'pdf-print-order' )        => $quote['color_label'],
			__( 'رو/پشت', 'pdf-print-order' )         => 'duplex' === $config['duplex'] ? __( 'دورو', 'pdf-print-order' ) : __( 'یک‌رو', 'pdf-print-order' ),
			__( 'صفحه در هر روی برگه', 'pdf-print-order' ) => (int) $config['pages_per_side'],
			__( 'تعداد نسخه', 'pdf-print-order' )     => (int) $config['copies'],
			__( 'تعداد روی چاپی', 'pdf-print-order' ) => (int) $quote['total_sides'],
			__( 'تعداد برگ کاغذ', 'pdf-print-order' ) => (int) $quote['total_sheets'],
		);

		if ( ! empty( $quote['extras'] ) ) {
			$summary[ __( 'خدمات تکمیلی', 'pdf-print-order' ) ] = implode( '، ', wp_list_pluck( $quote['extras'], 'label' ) );
		}

		if ( ! empty( $config['note'] ) ) {
			$summary[ __( 'توضیحات', 'pdf-print-order' ) ] = $config['note'];
		}

		return $summary;
	}
}

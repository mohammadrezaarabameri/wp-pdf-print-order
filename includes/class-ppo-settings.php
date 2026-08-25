<?php
/**
 * Settings storage, defaults and sanitisation.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and writes the plugin settings.
 */
class PPO_Settings {

	const OPTION = 'ppo_settings';

	/**
	 * Default settings used on activation and as a fallback for missing keys.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'product_id'             => 0,
			'max_upload_mb'          => 20,
			'max_copies'             => 50,
			'allow_two_up'           => 1,
			'duplex_discount'        => 0,
			'shipping_fee'           => 40000,
			'free_shipping_min'      => 100,
			'min_order_total'        => 0,
			'note_enabled'           => 1,
			'sizes'                  => array(
				array(
					'key'   => 'a4',
					'label' => 'A4',
					'price' => 500,
				),
				array(
					'key'   => 'a5',
					'label' => 'A5',
					'price' => 300,
				),
				array(
					'key'   => 'a3',
					'label' => 'A3',
					'price' => 1200,
				),
			),
			'colors'                 => array(
				array(
					'key'        => 'bw',
					'label'      => 'سیاه و سفید',
					'multiplier' => 1,
				),
				array(
					'key'        => 'color',
					'label'      => 'رنگی',
					'multiplier' => 5,
				),
			),
			'extras'                 => array(
				array(
					'key'   => 'staple',
					'label' => 'منگنه',
					'type'  => 'per_copy',
					'price' => 2000,
				),
				array(
					'key'   => 'spiral',
					'label' => 'سیمی کردن',
					'type'  => 'per_copy',
					'price' => 25000,
				),
				array(
					'key'   => 'hard_cover',
					'label' => 'جلد سخت',
					'type'  => 'per_copy',
					'price' => 60000,
				),
				array(
					'key'   => 'lamination',
					'label' => 'لمینت جلد',
					'type'  => 'per_copy',
					'price' => 15000,
				),
				array(
					'key'   => 'rush',
					'label' => 'چاپ فوری (خارج نوبت)',
					'type'  => 'percent',
					'price' => 20,
				),
			),
		);
	}

	/**
	 * Returns the stored settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = array_merge( self::defaults(), $stored );

		foreach ( array( 'sizes', 'colors', 'extras' ) as $repeatable ) {
			if ( empty( $settings[ $repeatable ] ) || ! is_array( $settings[ $repeatable ] ) ) {
				$settings[ $repeatable ] = self::defaults()[ $repeatable ];
			}
		}

		return $settings;
	}

	/**
	 * Returns a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$settings = self::all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Finds a row of a repeatable setting by its key.
	 *
	 * @param string $group Group name: sizes, colors or extras.
	 * @param string $key   Row key.
	 * @return array|null
	 */
	public static function find( $group, $key ) {
		foreach ( self::get( $group, array() ) as $row ) {
			if ( isset( $row['key'] ) && (string) $row['key'] === (string) $key ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Extra service price types.
	 *
	 * @return array
	 */
	public static function extra_types() {
		return array(
			'per_copy'  => __( 'ثابت برای هر نسخه', 'pdf-print-order' ),
			'per_order' => __( 'ثابت برای کل سفارش', 'pdf-print-order' ),
			'per_side'  => __( 'به ازای هر روی چاپ‌شده', 'pdf-print-order' ),
			'per_sheet' => __( 'به ازای هر برگ کاغذ', 'pdf-print-order' ),
			'percent'   => __( 'درصدی از هزینه چاپ', 'pdf-print-order' ),
		);
	}

	/**
	 * Sanitises a settings payload coming from the admin form.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$defaults = self::defaults();
		$clean    = array();

		$clean['product_id']        = isset( $raw['product_id'] ) ? absint( $raw['product_id'] ) : 0;
		$clean['max_upload_mb']     = max( 1, isset( $raw['max_upload_mb'] ) ? absint( $raw['max_upload_mb'] ) : $defaults['max_upload_mb'] );
		$clean['max_copies']        = max( 1, isset( $raw['max_copies'] ) ? absint( $raw['max_copies'] ) : $defaults['max_copies'] );
		$clean['allow_two_up']      = empty( $raw['allow_two_up'] ) ? 0 : 1;
		$clean['note_enabled']      = empty( $raw['note_enabled'] ) ? 0 : 1;
		$clean['duplex_discount']   = min( 90, max( 0, isset( $raw['duplex_discount'] ) ? (float) $raw['duplex_discount'] : 0 ) );
		$clean['shipping_fee']      = max( 0, isset( $raw['shipping_fee'] ) ? (float) $raw['shipping_fee'] : 0 );
		$clean['free_shipping_min'] = max( 0, isset( $raw['free_shipping_min'] ) ? absint( $raw['free_shipping_min'] ) : 0 );
		$clean['min_order_total']   = max( 0, isset( $raw['min_order_total'] ) ? (float) $raw['min_order_total'] : 0 );

		$clean['sizes']  = self::sanitize_rows( isset( $raw['sizes'] ) ? $raw['sizes'] : array(), 'price' );
		$clean['colors'] = self::sanitize_rows( isset( $raw['colors'] ) ? $raw['colors'] : array(), 'multiplier' );
		$clean['extras'] = self::sanitize_rows( isset( $raw['extras'] ) ? $raw['extras'] : array(), 'price', true );

		if ( empty( $clean['sizes'] ) ) {
			$clean['sizes'] = $defaults['sizes'];
		}
		if ( empty( $clean['colors'] ) ) {
			$clean['colors'] = $defaults['colors'];
		}

		return $clean;
	}

	/**
	 * Sanitises the rows of a repeatable setting.
	 *
	 * @param mixed  $rows       Raw rows.
	 * @param string $value_key  Numeric column name.
	 * @param bool   $with_type  Whether rows carry a price type.
	 * @return array
	 */
	private static function sanitize_rows( $rows, $value_key, $with_type = false ) {
		if ( ! is_array( $rows ) ) {
			return array();
		}

		$types = self::extra_types();
		$clean = array();
		$used  = array();

		foreach ( $rows as $row ) {
			$label = isset( $row['label'] ) ? sanitize_text_field( wp_unslash( $row['label'] ) ) : '';
			if ( '' === $label ) {
				continue;
			}

			$key = isset( $row['key'] ) ? sanitize_key( $row['key'] ) : '';
			if ( '' === $key ) {
				$key = substr( md5( $label ), 0, 10 );
			}
			while ( in_array( $key, $used, true ) ) {
				$key .= '_2';
			}
			$used[] = $key;

			$item = array(
				'key'        => $key,
				'label'      => $label,
				$value_key   => max( 0, isset( $row[ $value_key ] ) ? (float) $row[ $value_key ] : 0 ),
			);

			if ( $with_type ) {
				$type         = isset( $row['type'] ) ? sanitize_key( $row['type'] ) : 'per_copy';
				$item['type'] = isset( $types[ $type ] ) ? $type : 'per_copy';
			}

			$clean[] = $item;
		}

		return $clean;
	}
}

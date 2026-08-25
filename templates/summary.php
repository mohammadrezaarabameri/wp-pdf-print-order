<?php
/**
 * Price breakdown template.
 *
 * @package pdf-print-order
 *
 * @var array $config Normalised configuration.
 * @var array $quote  Calculated quote.
 */

defined( 'ABSPATH' ) || exit;
?>
<table class="ppo-summary-table">
	<tbody>
		<tr>
			<th><?php esc_html_e( 'صفحات انتخاب‌شده', 'pdf-print-order' ); ?></th>
			<td><?php echo esc_html( number_format_i18n( $quote['selected_pages'] ) ); ?></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'تعداد روی چاپی', 'pdf-print-order' ); ?></th>
			<td><?php echo esc_html( number_format_i18n( $quote['total_sides'] ) ); ?></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'تعداد برگ کاغذ', 'pdf-print-order' ); ?></th>
			<td><?php echo esc_html( number_format_i18n( $quote['total_sheets'] ) ); ?></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'هزینه چاپ', 'pdf-print-order' ); ?></th>
			<td><?php echo wp_kses_post( PPO_Shortcode::price( $quote['print_cost'] ) ); ?></td>
		</tr>
		<?php foreach ( $quote['extras'] as $extra ) : ?>
			<tr>
				<th><?php echo esc_html( $extra['label'] ); ?></th>
				<td><?php echo wp_kses_post( PPO_Shortcode::price( $extra['amount'] ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th><?php esc_html_e( 'هزینه ارسال', 'pdf-print-order' ); ?></th>
			<td>
				<?php if ( $quote['free_shipping'] ) : ?>
					<span class="ppo-free"><?php esc_html_e( 'رایگان', 'pdf-print-order' ); ?></span>
				<?php else : ?>
					<?php echo wp_kses_post( PPO_Shortcode::price( $quote['shipping'] ) ); ?>
				<?php endif; ?>
			</td>
		</tr>
		<tr class="ppo-total">
			<th><?php esc_html_e( 'مبلغ نهایی', 'pdf-print-order' ); ?></th>
			<td><?php echo wp_kses_post( PPO_Shortcode::price( $quote['total'] ) ); ?></td>
		</tr>
	</tbody>
</table>

<?php if ( ! $quote['free_shipping'] && $quote['free_shipping_min'] > 0 ) : ?>
	<p class="ppo-upsell">
		<?php
		printf(
			/* translators: %s: remaining printed sides for free shipping. */
			esc_html__( 'با %s روی چاپی بیشتر، ارسال شما رایگان می‌شود.', 'pdf-print-order' ),
			esc_html( number_format_i18n( max( 0, $quote['free_shipping_min'] - $quote['total_sides'] ) ) )
		);
		?>
	</p>
<?php endif; ?>

<?php if ( ! $quote['meets_minimum'] ) : ?>
	<p class="ppo-warning">
		<?php
		printf(
			/* translators: %s: minimum order amount. */
			esc_html__( 'حداقل مبلغ سفارش %s است.', 'pdf-print-order' ),
			wp_kses_post( PPO_Shortcode::price( $quote['min_order_total'] ) )
		);
		?>
	</p>
<?php endif; ?>

<?php
/**
 * Front-end order form template.
 *
 * @package pdf-print-order
 *
 * @var array $atts     Shortcode attributes.
 * @var array $settings Plugin settings.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ppo-wrap" dir="rtl">
	<?php if ( ! empty( $atts['title'] ) ) : ?>
		<h3 class="ppo-title"><?php echo esc_html( $atts['title'] ); ?></h3>
	<?php endif; ?>

	<form class="ppo-form" novalidate>
		<div class="ppo-grid">
			<div class="ppo-col">
				<div class="ppo-field ppo-dropzone" id="ppo-dropzone">
					<input type="file" id="ppo-file" accept=".pdf,.doc,.docx" hidden>
					<p class="ppo-dropzone-text">
						<strong><?php esc_html_e( 'فایل PDF یا Word خود را اینجا رها کنید', 'pdf-print-order' ); ?></strong>
						<span><?php esc_html_e( 'یا برای انتخاب فایل کلیک کنید', 'pdf-print-order' ); ?></span>
						<small>
							<?php
							printf(
								/* translators: %s: maximum upload size in megabytes. */
								esc_html__( 'حداکثر حجم مجاز: %s مگابایت — pdf، doc، docx', 'pdf-print-order' ),
								esc_html( number_format_i18n( (int) $settings['max_upload_mb'] ) )
							);
							?>
						</small>
					</p>
					<div class="ppo-file-info" id="ppo-file-info" hidden></div>
					<progress class="ppo-progress" id="ppo-progress" value="0" max="100" hidden></progress>
				</div>

				<div class="ppo-field">
					<label for="ppo-pages-total"><?php esc_html_e( 'تعداد کل صفحات فایل', 'pdf-print-order' ); ?></label>
					<input type="number" id="ppo-pages-total" min="1" step="1" inputmode="numeric">
					<small class="ppo-hint"><?php esc_html_e( 'برای PDF و DOCX به‌صورت خودکار تشخیص داده می‌شود؛ در صورت نیاز می‌توانید اصلاح کنید.', 'pdf-print-order' ); ?></small>
				</div>

				<div class="ppo-field ppo-inline">
					<div>
						<label for="ppo-page-from"><?php esc_html_e( 'از صفحه', 'pdf-print-order' ); ?></label>
						<input type="number" id="ppo-page-from" min="1" step="1" value="1">
					</div>
					<div>
						<label for="ppo-page-to"><?php esc_html_e( 'تا صفحه', 'pdf-print-order' ); ?></label>
						<input type="number" id="ppo-page-to" min="1" step="1">
					</div>
				</div>

				<div class="ppo-field">
					<span class="ppo-label"><?php esc_html_e( 'یک‌رو یا دورو', 'pdf-print-order' ); ?></span>
					<label class="ppo-radio"><input type="radio" name="ppo_duplex" value="single" checked> <?php esc_html_e( 'یک‌رو', 'pdf-print-order' ); ?></label>
					<label class="ppo-radio"><input type="radio" name="ppo_duplex" value="duplex"> <?php esc_html_e( 'دورو', 'pdf-print-order' ); ?></label>
				</div>

				<?php if ( ! empty( $settings['allow_two_up'] ) ) : ?>
					<div class="ppo-field">
						<span class="ppo-label"><?php esc_html_e( 'تعداد صفحه در هر روی برگه', 'pdf-print-order' ); ?></span>
						<label class="ppo-radio"><input type="radio" name="ppo_pages_per_side" value="1" checked> <?php esc_html_e( 'یک صفحه', 'pdf-print-order' ); ?></label>
						<label class="ppo-radio"><input type="radio" name="ppo_pages_per_side" value="2"> <?php esc_html_e( 'دو صفحه (2 در 1)', 'pdf-print-order' ); ?></label>
					</div>
				<?php endif; ?>

				<div class="ppo-field ppo-inline">
					<div>
						<label for="ppo-size"><?php esc_html_e( 'سایز کاغذ', 'pdf-print-order' ); ?></label>
						<select id="ppo-size">
							<?php foreach ( $settings['sizes'] as $size ) : ?>
								<option value="<?php echo esc_attr( $size['key'] ); ?>"><?php echo esc_html( $size['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="ppo-color"><?php esc_html_e( 'نوع چاپ', 'pdf-print-order' ); ?></label>
						<select id="ppo-color">
							<?php foreach ( $settings['colors'] as $color ) : ?>
								<option value="<?php echo esc_attr( $color['key'] ); ?>"><?php echo esc_html( $color['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="ppo-copies"><?php esc_html_e( 'تعداد نسخه', 'pdf-print-order' ); ?></label>
						<input type="number" id="ppo-copies" min="1" max="<?php echo esc_attr( (int) $settings['max_copies'] ); ?>" step="1" value="1">
					</div>
				</div>

				<?php if ( ! empty( $settings['extras'] ) ) : ?>
					<div class="ppo-field">
						<span class="ppo-label"><?php esc_html_e( 'خدمات تکمیلی (اختیاری)', 'pdf-print-order' ); ?></span>
						<div class="ppo-extras">
							<?php foreach ( $settings['extras'] as $extra ) : ?>
								<label class="ppo-extra">
									<input type="checkbox" class="ppo-extra-input" value="<?php echo esc_attr( $extra['key'] ); ?>">
									<span class="ppo-extra-label"><?php echo esc_html( $extra['label'] ); ?></span>
									<span class="ppo-extra-price">
										<?php
										if ( 'percent' === $extra['type'] ) {
											printf( '+%s%%', esc_html( number_format_i18n( (float) $extra['price'] ) ) );
										} else {
											echo wp_kses_post( PPO_Shortcode::price( $extra['price'] ) );
											$types = PPO_Settings::extra_types();
											echo ' <em>' . esc_html( $types[ $extra['type'] ] ) . '</em>';
										}
										?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $settings['note_enabled'] ) ) : ?>
					<div class="ppo-field">
						<label for="ppo-note"><?php esc_html_e( 'توضیحات سفارش', 'pdf-print-order' ); ?></label>
						<textarea id="ppo-note" rows="3" maxlength="500"></textarea>
					</div>
				<?php endif; ?>
			</div>

			<div class="ppo-col ppo-col-summary">
				<div class="ppo-summary" id="ppo-summary" aria-live="polite">
					<p class="ppo-empty"><?php esc_html_e( 'برای مشاهده هزینه، فایل خود را بارگذاری کنید.', 'pdf-print-order' ); ?></p>
				</div>

				<?php if ( (int) $settings['free_shipping_min'] > 0 ) : ?>
					<p class="ppo-shipping-hint">
						<?php
						printf(
							/* translators: 1: page threshold, 2: shipping fee. */
							esc_html__( 'ارسال برای سفارش‌های بیش از %1$s روی چاپی رایگان است؛ در غیر این صورت %2$s.', 'pdf-print-order' ),
							esc_html( number_format_i18n( (int) $settings['free_shipping_min'] ) ),
							wp_kses_post( PPO_Shortcode::price( $settings['shipping_fee'] ) )
						);
						?>
					</p>
				<?php endif; ?>

				<div class="ppo-message" id="ppo-message" role="alert" hidden></div>

				<button type="submit" class="ppo-submit button" id="ppo-submit" disabled>
					<?php esc_html_e( 'افزودن به سبد خرید', 'pdf-print-order' ); ?>
				</button>
			</div>
		</div>

		<input type="hidden" id="ppo-token" value="">
	</form>
</div>

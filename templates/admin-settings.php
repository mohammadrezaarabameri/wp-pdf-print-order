<?php
/**
 * Admin settings template.
 *
 * @package pdf-print-order
 *
 * @var array $settings Current settings.
 * @var array $types    Extra service price types.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ppo-admin">
	<h1><?php esc_html_e( 'تنظیمات سفارش چاپ فایل', 'pdf-print-order' ); ?></h1>

	<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'تنظیمات ذخیره شد.', 'pdf-print-order' ); ?></p></div>
	<?php endif; ?>

	<p>
		<?php esc_html_e( 'برای نمایش فرم سفارش، کدکوتاه زیر را در هر برگه یا نوشته قرار دهید:', 'pdf-print-order' ); ?>
		<code>[pdf_print_order]</code>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ppo_save_settings">
		<?php wp_nonce_field( PPO_Admin::NONCE ); ?>

		<h2><?php esc_html_e( 'تنظیمات عمومی', 'pdf-print-order' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ppo-product-id"><?php esc_html_e( 'شناسه محصول پایه ووکامرس', 'pdf-print-order' ); ?></label></th>
				<td>
					<input type="number" id="ppo-product-id" name="ppo[product_id]" min="0" value="<?php echo esc_attr( $settings['product_id'] ); ?>" class="small-text">
					<p class="description"><?php esc_html_e( 'خالی یا صفر بگذارید تا در اولین سفارش، محصول مخفی «سفارش چاپ فایل» به‌صورت خودکار ساخته شود.', 'pdf-print-order' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-max-upload"><?php esc_html_e( 'حداکثر حجم فایل (مگابایت)', 'pdf-print-order' ); ?></label></th>
				<td><input type="number" id="ppo-max-upload" name="ppo[max_upload_mb]" min="1" value="<?php echo esc_attr( $settings['max_upload_mb'] ); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-max-copies"><?php esc_html_e( 'حداکثر تعداد نسخه', 'pdf-print-order' ); ?></label></th>
				<td><input type="number" id="ppo-max-copies" name="ppo[max_copies]" min="1" value="<?php echo esc_attr( $settings['max_copies'] ); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'گزینه دو صفحه در هر روی برگه', 'pdf-print-order' ); ?></th>
				<td>
					<label><input type="checkbox" name="ppo[allow_two_up]" value="1" <?php checked( $settings['allow_two_up'] ); ?>> <?php esc_html_e( 'فعال باشد', 'pdf-print-order' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'فیلد توضیحات سفارش', 'pdf-print-order' ); ?></th>
				<td>
					<label><input type="checkbox" name="ppo[note_enabled]" value="1" <?php checked( $settings['note_enabled'] ); ?>> <?php esc_html_e( 'نمایش داده شود', 'pdf-print-order' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-duplex-discount"><?php esc_html_e( 'تخفیف چاپ دورو (درصد از قیمت هر رو)', 'pdf-print-order' ); ?></label></th>
				<td><input type="number" id="ppo-duplex-discount" name="ppo[duplex_discount]" min="0" max="90" step="0.1" value="<?php echo esc_attr( $settings['duplex_discount'] ); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-shipping-fee"><?php esc_html_e( 'هزینه ارسال', 'pdf-print-order' ); ?></label></th>
				<td><input type="number" id="ppo-shipping-fee" name="ppo[shipping_fee]" min="0" step="0.01" value="<?php echo esc_attr( $settings['shipping_fee'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-free-shipping"><?php esc_html_e( 'ارسال رایگان از این تعداد روی چاپی به بالا', 'pdf-print-order' ); ?></label></th>
				<td>
					<input type="number" id="ppo-free-shipping" name="ppo[free_shipping_min]" min="0" value="<?php echo esc_attr( $settings['free_shipping_min'] ); ?>" class="small-text">
					<p class="description"><?php esc_html_e( 'صفر یعنی ارسال رایگان غیرفعال است.', 'pdf-print-order' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ppo-min-total"><?php esc_html_e( 'حداقل مبلغ سفارش', 'pdf-print-order' ); ?></label></th>
				<td><input type="number" id="ppo-min-total" name="ppo[min_order_total]" min="0" step="0.01" value="<?php echo esc_attr( $settings['min_order_total'] ); ?>"></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'سایز کاغذ و قیمت هر روی چاپ', 'pdf-print-order' ); ?></h2>
		<table class="widefat ppo-repeatable" data-group="sizes">
			<thead>
				<tr>
					<th><?php esc_html_e( 'عنوان', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'کلید', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'قیمت هر رو', 'pdf-print-order' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $settings['sizes'] as $index => $size ) : ?>
					<tr>
						<td><input type="text" name="ppo[sizes][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $size['label'] ); ?>"></td>
						<td><input type="text" name="ppo[sizes][<?php echo esc_attr( $index ); ?>][key]" value="<?php echo esc_attr( $size['key'] ); ?>"></td>
						<td><input type="number" step="0.01" min="0" name="ppo[sizes][<?php echo esc_attr( $index ); ?>][price]" value="<?php echo esc_attr( $size['price'] ); ?>"></td>
						<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button ppo-add" data-group="sizes"><?php esc_html_e( 'افزودن سایز', 'pdf-print-order' ); ?></button></p>

		<h2><?php esc_html_e( 'نوع چاپ و ضریب قیمت', 'pdf-print-order' ); ?></h2>
		<table class="widefat ppo-repeatable" data-group="colors">
			<thead>
				<tr>
					<th><?php esc_html_e( 'عنوان', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'کلید', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'ضریب', 'pdf-print-order' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $settings['colors'] as $index => $color ) : ?>
					<tr>
						<td><input type="text" name="ppo[colors][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $color['label'] ); ?>"></td>
						<td><input type="text" name="ppo[colors][<?php echo esc_attr( $index ); ?>][key]" value="<?php echo esc_attr( $color['key'] ); ?>"></td>
						<td><input type="number" step="0.01" min="0" name="ppo[colors][<?php echo esc_attr( $index ); ?>][multiplier]" value="<?php echo esc_attr( $color['multiplier'] ); ?>"></td>
						<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button ppo-add" data-group="colors"><?php esc_html_e( 'افزودن نوع چاپ', 'pdf-print-order' ); ?></button></p>

		<h2><?php esc_html_e( 'خدمات تکمیلی', 'pdf-print-order' ); ?></h2>
		<table class="widefat ppo-repeatable" data-group="extras">
			<thead>
				<tr>
					<th><?php esc_html_e( 'عنوان', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'کلید', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'نوع محاسبه', 'pdf-print-order' ); ?></th>
					<th><?php esc_html_e( 'مبلغ / درصد', 'pdf-print-order' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $settings['extras'] as $index => $extra ) : ?>
					<tr>
						<td><input type="text" name="ppo[extras][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $extra['label'] ); ?>"></td>
						<td><input type="text" name="ppo[extras][<?php echo esc_attr( $index ); ?>][key]" value="<?php echo esc_attr( $extra['key'] ); ?>"></td>
						<td>
							<select name="ppo[extras][<?php echo esc_attr( $index ); ?>][type]">
								<?php foreach ( $types as $type_key => $type_label ) : ?>
									<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $extra['type'], $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td><input type="number" step="0.01" min="0" name="ppo[extras][<?php echo esc_attr( $index ); ?>][price]" value="<?php echo esc_attr( $extra['price'] ); ?>"></td>
						<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button ppo-add" data-group="extras"><?php esc_html_e( 'افزودن خدمت', 'pdf-print-order' ); ?></button></p>

		<?php submit_button( __( 'ذخیره تنظیمات', 'pdf-print-order' ) ); ?>
	</form>

	<template id="ppo-row-sizes">
		<tr>
			<td><input type="text" name="ppo[sizes][__i__][label]" value=""></td>
			<td><input type="text" name="ppo[sizes][__i__][key]" value=""></td>
			<td><input type="number" step="0.01" min="0" name="ppo[sizes][__i__][price]" value="0"></td>
			<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
		</tr>
	</template>

	<template id="ppo-row-colors">
		<tr>
			<td><input type="text" name="ppo[colors][__i__][label]" value=""></td>
			<td><input type="text" name="ppo[colors][__i__][key]" value=""></td>
			<td><input type="number" step="0.01" min="0" name="ppo[colors][__i__][multiplier]" value="1"></td>
			<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
		</tr>
	</template>

	<template id="ppo-row-extras">
		<tr>
			<td><input type="text" name="ppo[extras][__i__][label]" value=""></td>
			<td><input type="text" name="ppo[extras][__i__][key]" value=""></td>
			<td>
				<select name="ppo[extras][__i__][type]">
					<?php foreach ( $types as $type_key => $type_label ) : ?>
						<option value="<?php echo esc_attr( $type_key ); ?>"><?php echo esc_html( $type_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td><input type="number" step="0.01" min="0" name="ppo[extras][__i__][price]" value="0"></td>
			<td><button type="button" class="button-link-delete ppo-remove"><?php esc_html_e( 'حذف', 'pdf-print-order' ); ?></button></td>
		</tr>
	</template>
</div>

<script>
( function () {
	var wrap = document.querySelector( '.ppo-admin' );
	if ( ! wrap ) {
		return;
	}

	wrap.addEventListener( 'click', function ( event ) {
		var addButton = event.target.closest( '.ppo-add' );
		if ( addButton ) {
			var group = addButton.getAttribute( 'data-group' );
			var table = wrap.querySelector( '.ppo-repeatable[data-group="' + group + '"] tbody' );
			var tpl = document.getElementById( 'ppo-row-' + group );
			table.insertAdjacentHTML( 'beforeend', tpl.innerHTML.replace( /__i__/g, 'new' + Date.now() ) );
			return;
		}

		if ( event.target.closest( '.ppo-remove' ) ) {
			event.target.closest( 'tr' ).remove();
		}
	} );
}() );
</script>

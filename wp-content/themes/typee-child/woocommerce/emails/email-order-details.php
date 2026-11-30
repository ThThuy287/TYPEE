<?php
/**
 * Order details table shown in emails – TYPEE Kinetic Precision (No product images)
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_before_order_table', $order, $sent_to_admin, $plain_text, $email );

$display_order_number = (bool) apply_filters( 'woocommerce_email_display_order_number', true, $order, $email );
if ( $display_order_number ) :
	$order_num = $order->get_order_number();
	$date_iso  = $order->get_date_created() ? $order->get_date_created()->format( 'c' ) : '';
	$date_disp = $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '';
	?>
	<h2 class="ty-order-heading">
		Chi tiết đơn hàng
		<?php if ( $sent_to_admin ) : ?>
			<a class="ty-order-badge" href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order_num ); ?></a>
		<?php else : ?>
			<span class="ty-order-badge">#<?php echo esc_html( $order_num ); ?></span>
		<?php endif; ?>
		<?php if ( $date_disp ) : ?>
			<span class="ty-order-date">(<time datetime="<?php echo esc_attr( $date_iso ); ?>"><?php echo esc_html( $date_disp ); ?></time>)</span>
		<?php endif; ?>
	</h2>
<?php endif; ?>

<div style="margin-bottom: 24px;">
	<table class="td font-family ty-order-table" cellspacing="0" cellpadding="10" style="width: 100%;" border="0">
		<thead>
			<tr>
				<th class="td text-align-left" scope="col"><?php esc_html_e( 'Product', 'woocommerce' ); ?></th>
				<th class="td text-align-center" scope="col" style="width: 64px;"><?php esc_html_e( 'Quantity', 'woocommerce' ); ?></th>
				<th class="td text-align-right" scope="col" style="width: 120px;"><?php esc_html_e( 'Price', 'woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			// Luôn tắt hình ảnh sản phẩm theo yêu cầu thiết kế email TYPEE.
			echo wc_get_email_order_items( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$order,
				array(
					'show_sku'      => $sent_to_admin,
					'show_image'    => false,
					'image_size'    => array( 0, 0 ),
					'plain_text'    => $plain_text,
					'sent_to_admin' => $sent_to_admin,
				)
			);
			?>
		</tbody>
	</table>

	<table class="td font-family ty-totals-table" cellspacing="0" cellpadding="10" style="width: 100%;" border="0">
		<?php
		$item_totals       = $order->get_order_item_totals();
		$item_totals_count = count( $item_totals );

		if ( $item_totals ) {
			$i = 0;
			foreach ( $item_totals as $total ) {
				++$i;
				$last_class = ( $i === $item_totals_count ) ? ' order-totals-last' : '';
				?>
				<tr class="order-totals order-totals-<?php echo esc_attr( $total['type'] ?? 'unknown' ); ?><?php echo esc_attr( $last_class ); ?>">
					<th class="td text-align-left" scope="row" colspan="2">
						<?php echo wp_kses_post( $total['label'] ); ?>
					</th>
					<td class="td text-align-right"><?php echo wp_kses_post( $total['value'] ); ?></td>
				</tr>
				<?php
			}
		}
		?>
	</table>

	<?php if ( $order->get_customer_note() ) : ?>
		<div class="ty-note-box">
			<strong>Ghi chú khách hàng:</strong><br />
			<?php echo wp_kses( nl2br( wc_wptexturize_order_note( $order->get_customer_note() ) ), array( 'br' => array() ) ); ?>
		</div>
	<?php endif; ?>
</div>

<?php do_action( 'woocommerce_email_after_order_table', $order, $sent_to_admin, $plain_text, $email ); ?>

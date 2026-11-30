<?php
/**
 * Email Order Items – TYPEE Kinetic Precision (Strictly no product images)
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

foreach ( $items as $item_id => $item ) :
	$product       = $item->get_product();
	$sku           = '';
	$purchase_note = '';

	if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
		continue;
	}

	if ( is_object( $product ) ) {
		$sku           = $product->get_sku();
		$purchase_note = $product->get_purchase_note();
	}

	$order_item_class = apply_filters( 'woocommerce_order_item_class', 'order_item', $item, $order );
	?>
	<tr class="<?php echo esc_attr( $order_item_class ); ?>">
		<td class="td font-family text-align-left" style="vertical-align: top; word-wrap: break-word;">
			<div class="ty-item-name">
				<?php
				echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false ) );
				if ( $show_sku && $sku ) {
					echo ' <span class="ty-item-sku">(#' . esc_html( $sku ) . ')</span>';
				}
				?>
			</div>
			<?php
			do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, $plain_text );

			$item_meta = wc_display_item_meta(
				$item,
				array(
					'before'       => '',
					'after'        => '',
					'separator'    => '<br>',
					'echo'         => false,
					'label_before' => '<span>',
					'label_after'  => ':</span> ',
				)
			);

			if ( $item_meta ) {
				echo '<div class="ty-item-meta">';
				echo wp_kses(
					$item_meta,
					array(
						'br'   => array(),
						'span' => array(),
						'a'    => array(
							'href'   => true,
							'target' => true,
							'rel'    => true,
							'title'  => true,
						),
					)
				);
				echo '</div>';
			}

			do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, $plain_text );
			?>
		</td>
		<td class="td font-family text-align-center" style="vertical-align: middle;">
			<?php
			$qty          = $item->get_quantity();
			$refunded_qty = $order->get_qty_refunded_for_item( $item_id );

			if ( $refunded_qty ) {
				$qty_display = '<del>' . esc_html( $qty ) . '</del> <ins>' . esc_html( $qty - ( $refunded_qty * -1 ) ) . '</ins>';
			} else {
				$qty_display = esc_html( $qty );
			}

			$quantity = apply_filters( 'woocommerce_email_order_item_quantity', $qty_display, $item );
			if ( '' !== $quantity ) {
				echo wp_kses_post( '&times;' . $quantity );
			}
			?>
		</td>
		<td class="td font-family text-align-right" style="vertical-align: middle; font-weight: 600;">
			<?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?>
		</td>
	</tr>
	<?php if ( $show_purchase_note && $purchase_note ) : ?>
		<tr>
			<td colspan="3" class="font-family text-align-left" style="vertical-align: middle;">
				<?php echo wp_kses_post( wpautop( do_shortcode( $purchase_note ) ) ); ?>
			</td>
		</tr>
	<?php endif; ?>
<?php endforeach; ?>

<?php
/**
 * Email Addresses – TYPEE Kinetic Precision
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 10.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$address       = $order->get_formatted_billing_address();
$shipping      = $order->get_formatted_shipping_address();
$show_shipping = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() && $shipping;
?>
<table id="addresses" cellspacing="0" cellpadding="0" style="width: 100%; vertical-align: top; margin-top: 8px; margin-bottom: 8px; padding: 0;" border="0" role="presentation">
	<tr>
		<td class="font-family text-align-left" style="border:0; padding:0 <?php echo $show_shipping ? '8px 0 0' : '0'; ?>;" valign="top" width="<?php echo $show_shipping ? '50%' : '100%'; ?>">
			<div class="ty-address-card">
				<b class="address-title"><?php esc_html_e( 'Billing address', 'woocommerce' ); ?></b>
				<address class="address">
					<?php echo wp_kses_post( $address ? $address : esc_html__( 'N/A', 'woocommerce' ) ); ?>
					<?php if ( $order->get_billing_phone() ) : ?>
						<br /><?php echo wc_make_phone_clickable( $order->get_billing_phone() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php if ( $order->get_billing_email() ) : ?>
						<br /><?php echo esc_html( $order->get_billing_email() ); ?>
					<?php endif; ?>
					<?php do_action( 'woocommerce_email_customer_address_section', 'billing', $order, $sent_to_admin, false ); ?>
				</address>
			</div>
		</td>
		<?php if ( $show_shipping ) : ?>
			<td class="font-family text-align-left" style="border:0; padding:0 0 0 8px;" valign="top" width="50%">
				<div class="ty-address-card">
					<b class="address-title"><?php esc_html_e( 'Shipping address', 'woocommerce' ); ?></b>
					<address class="address">
						<?php echo wp_kses_post( $shipping ); ?>
						<?php if ( $order->get_shipping_phone() ) : ?>
							<br /><?php echo wc_make_phone_clickable( $order->get_shipping_phone() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
						<?php do_action( 'woocommerce_email_customer_address_section', 'shipping', $order, $sent_to_admin, false ); ?>
					</address>
				</div>
			</td>
		<?php endif; ?>
	</tr>
</table>

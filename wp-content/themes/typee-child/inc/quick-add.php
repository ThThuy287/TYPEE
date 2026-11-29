<?php
/**
 * Khung chọn phiên bản nhanh cho thẻ sản phẩm có biến thể.
 *
 * Thẻ nào cũng hiện "Thêm vào giỏ". Sản phẩm đơn thêm thẳng vào giỏ; sản phẩm có biến thể
 * mở khung này để chọn phiên bản rồi gọi lại endpoint `typee_single_add_to_cart` (inc/single-product.php).
 * Chỉ đọc dữ liệu WooCommerce, không ghi gì vào DB.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML bên trong khung chọn nhanh.
 *
 * @param WC_Product_Variable $product Sản phẩm có biến thể.
 * @return string
 */
function typee_quick_options_html( $product ) {
	$attributes = $product->get_variation_attributes();
	$defaults   = $product->get_default_attributes();

	$variations = array();
	foreach ( $product->get_available_variations() as $v ) {
		$variations[] = array(
			'id'      => (int) $v['variation_id'],
			'attrs'   => $v['attributes'],
			'price'   => typee_money( (float) $v['display_price'] ),
			'regular' => ( (float) $v['display_regular_price'] > (float) $v['display_price'] ) ? typee_money( (float) $v['display_regular_price'] ) : '',
			'inStock' => ! empty( $v['is_in_stock'] ) && ! empty( $v['is_purchasable'] ),
			'image'   => ! empty( $v['image']['thumb_src'] ) ? $v['image']['thumb_src'] : '',
		);
	}

	$min = (float) $product->get_variation_price( 'min', true );
	$max = (float) $product->get_variation_price( 'max', true );
	$from_text = ( $max > $min ? 'Từ ' : '' ) . typee_money( $min );

	ob_start();
	?>
	<div class="ty-quick__inner" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-variations="<?php echo esc_attr( wp_json_encode( $variations ) ); ?>" data-from="<?php echo esc_attr( $from_text ); ?>" data-image="<?php echo esc_url( wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ); ?>">
		<div class="ty-quick__top">
			<span class="ty-quick__thumb"><?php echo typee_product_image( $product, 'woocommerce_thumbnail', array( 'class' => 'ty-quick__img', 'loading' => 'eager', 'data-quick-img' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<div class="ty-quick__head">
				<h3 class="ty-quick__name" id="ty-quick-title"><?php echo esc_html( $product->get_name() ); ?></h3>
				<?php if ( $product->get_sku() ) : ?>
					<span class="ty-quick__sku ty-mono">SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
				<?php endif; ?>
				<div class="ty-quick__price" data-quick-price><?php echo esc_html( $from_text ); ?></div>
			</div>
		</div>

		<?php
		foreach ( $attributes as $name => $options ) :
			$field   = 'attribute_' . sanitize_title( $name );
			$label   = wc_attribute_label( $name, $product );
			$choices = array();
			if ( taxonomy_exists( $name ) ) {
				foreach ( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $options, true ) ) {
						$choices[ $term->slug ] = $term->name;
					}
				}
			} else {
				foreach ( $options as $opt ) {
					$choices[ $opt ] = $opt;
				}
			}
			if ( ! $choices ) {
				continue;
			}
			$selected = isset( $defaults[ sanitize_title( $name ) ] ) ? (string) $defaults[ sanitize_title( $name ) ] : '';
			if ( 1 === count( $choices ) ) {
				$selected = (string) key( $choices );
			}
			?>
			<div class="ty-quick__group" data-quick-attr="<?php echo esc_attr( $field ); ?>">
				<span class="ty-quick__label"><?php echo esc_html( $label ); ?></span>
				<div class="ty-quick__opts" role="group" aria-label="<?php echo esc_attr( $label ); ?>">
					<?php foreach ( $choices as $val => $text ) : ?>
						<button type="button" class="ty-quick__opt<?php echo (string) $val === $selected ? ' is-selected' : ''; ?>" data-value="<?php echo esc_attr( $val ); ?>" aria-pressed="<?php echo (string) $val === $selected ? 'true' : 'false'; ?>"><?php echo esc_html( $text ); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>

		<p class="ty-quick__msg" data-quick-msg role="alert" hidden></p>

		<div class="ty-quick__foot">
			<a class="ty-btn ty-btn--soft" href="<?php echo esc_url( $product->get_permalink() ); ?>">Xem chi tiết</a>
			<button type="button" class="ty-btn ty-btn--primary" data-quick-submit disabled>
				<?php typee_the_icon( 'add_shopping_cart', 16 ); ?>
				<span>Thêm vào giỏ</span>
			</button>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * AJAX: trả về HTML khung chọn nhanh của một sản phẩm có biến thể.
 */
function typee_ajax_quick_options() {
	check_ajax_referer( 'typee_single_cart_nonce', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$product    = $product_id && function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

	if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_type( 'variable' ) ) {
		wp_send_json_error(
			array(
				'message' => 'Không mở được tùy chọn sản phẩm.',
				'url'     => $product ? $product->get_permalink() : '',
			),
			404
		);
	}

	wp_send_json_success( array( 'html' => typee_quick_options_html( $product ) ) );
}
add_action( 'wp_ajax_typee_quick_options', 'typee_ajax_quick_options' );
add_action( 'wp_ajax_nopriv_typee_quick_options', 'typee_ajax_quick_options' );

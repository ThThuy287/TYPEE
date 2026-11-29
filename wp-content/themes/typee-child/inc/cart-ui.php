<?php
/**
 * Giao diện trang Giỏ hàng (block WooCommerce `woocommerce/cart`).
 *
 * Chỉ bọc thêm markup (thanh tiến trình giống trang Thanh toán + tiêu đề) và nạp CSS;
 * toàn bộ dữ liệu, mã giảm giá và rule Advanced Dynamic Pricing vẫn do WooCommerce xử lý như cũ.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thanh breadcrumb + 3 bước (bước 1 đang chọn) – cùng kiểu với trang Thanh toán.
 *
 * @return string
 */
function typee_cart_ribbon_html() {
	ob_start();
	?>
	<section class="ty-co-ribbon ty-cart-ribbon" aria-label="Tiến trình đặt hàng">
		<div class="ty-container ty-co-ribbon__inner">
			<div class="ty-co-ribbon__left">
				<a class="ty-co-ribbon__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="TYPEE – Trang chủ">
					<img src="<?php echo esc_url( TYPEE_CHILD_URI . '/assets/images/logo-wordmark.png' ); ?>" alt="TYPEE" width="88" height="20" loading="eager" decoding="async" />
				</a>
				<span class="ty-co-ribbon__div" aria-hidden="true"></span>
				<nav class="ty-co-bc" aria-label="Breadcrumb">
					<ol>
						<li>
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
								<?php typee_the_icon( 'home_pin', 14 ); ?>
								<span>Trang chủ</span>
							</a>
						</li>
						<li class="ty-co-bc__sep" aria-hidden="true">/</li>
						<li aria-current="page">Giỏ hàng</li>
					</ol>
				</nav>
			</div>
			<ol class="ty-co-steps" aria-label="Các bước thanh toán">
				<li class="ty-co-step is-active">
					<span class="ty-co-step__dot">1</span>
					<span class="ty-co-step__label">1. Giỏ hàng</span>
				</li>
				<li class="ty-co-step__line" aria-hidden="true"></li>
				<li class="ty-co-step">
					<span class="ty-co-step__dot">2</span>
					<span class="ty-co-step__label">2. Thông tin &amp; Thanh toán</span>
				</li>
				<li class="ty-co-step__line" aria-hidden="true"></li>
				<li class="ty-co-step">
					<span class="ty-co-step__dot">3</span>
					<span class="ty-co-step__label">3. Hoàn tất</span>
				</li>
			</ol>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Bọc block giỏ hàng trong khung của theme (ribbon + tiêu đề + container 1280px).
 */
add_filter(
	'render_block',
	function ( $content, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) || 'woocommerce/cart' !== $block['blockName'] ) {
			return $content;
		}
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return $content;
		}
		return '<div class="ty-co-page ty-cart-page">'
			. typee_cart_ribbon_html()
			. '<div class="ty-container ty-cart-shell">'
			. '<header class="ty-cart-head">'
			. '<h1 class="ty-cart-title">Giỏ hàng của bạn</h1>'
			. '<p class="ty-cart-sub">Kiểm tra sản phẩm, nhập mã giảm giá rồi tiến hành thanh toán.</p>'
			. '</header>'
			. $content
			. '</div></div>';
	},
	10,
	2
);

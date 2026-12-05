<?php
/**
 * Đăng ký nhận tin – Figma 1:637.
 * Email được lưu qua AJAX `typee_newsletter_subscribe` (inc/contact.php); có thể thay bằng form khác qua filter `typee_newsletter_form`.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$custom_form = apply_filters( 'typee_newsletter_form', '' );
?>
<section class="ty-news" data-node="1:637">
	<div class="ty-container">
		<div class="ty-news__box">
			<div class="ty-news__copy">
				<span class="ty-news__pill"><?php typee_the_icon( 'mail', 14 ); ?> CỘNG ĐỒNG BÀN PHÍM CƠ TYPEE</span>
				<h3 class="ty-news__title">Nhận mã TYPEENEW10 giảm 10% (tối đa 100K) cho đơn đầu tiên</h3>
				<p class="ty-news__desc">Đăng ký để nhận thông báo sớm các mẫu Kit nhôm CNC giới hạn vừa cập bến, switch hot về kho và lịch Workshop offline tại Hà Nội &amp; TP.HCM.</p>
			</div>
			<div class="ty-news__form-wrap">
				<?php if ( $custom_form ) : ?>
					<?php echo do_shortcode( $custom_form ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php else : ?>
					<form class="ty-news__form" data-typee-newsletter novalidate>
						<label class="ty-sr" for="ty-news-email">Email</label>
						<input id="ty-news-email" type="email" name="email" placeholder="Nhập email của bạn..." required />
						<button type="submit" class="ty-btn ty-btn--primary">Đăng Ký</button>
					</form>
					<p class="ty-news__msg" role="status" hidden></p>
				<?php endif; ?>
				<div class="ty-news__notes">
					<span><?php typee_the_icon( 'check_circle', 14 ); ?> Không spam</span>
					<span><?php typee_the_icon( 'check_circle', 14 ); ?> Hủy bất cứ lúc nào</span>
				</div>
			</div>
		</div>
	</div>
</section>

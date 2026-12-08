<?php
/**
 * Custom Builder teaser – Figma 1:463 (nội dung giới thiệu tĩnh, dẫn tới công cụ Builder).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$steps = array(
        array( 'mobile', '1. Chọn Khung Kit', 'Đa dạng layout 60%, 65%, 75%, TKL, Alice đến Fullsize nhôm CNC.' ),
        array( 'bubble_chart', '2. Chọn Switch', 'Linear, Tactile, Silent — tự động lọc chân 3-pin / 5-pin tương thích mạch.' ),
        array( 'keyboard', '3. Phối Keycap', 'Tùy chọn profile Cherry, OEM, SA, MOA — kiểm tra chuẩn kích thước nút.' ),
);
?>
<section class="ty-teaser" data-node="1:463">
        <span class="ty-teaser__glow" aria-hidden="true"></span>
        <div class="ty-container">
                <div class="ty-section-head">
                        <div class="ty-section-head__main">
                                <span class="ty-teaser__pill"><?php typee_the_icon( 'tune', 12 ); ?> CUSTOM KEYBOARD BUILDER</span>
                                <h2 class="ty-h2 ty-teaser__title">TỰ TAY BUILD BÀN PHÍM CƠ CỦA RIÊNG BẠN</h2>
                                <p class="ty-teaser__desc">Chọn khung Kit, cắm thử Switch và phối bộ Keycap ưng ý ngay trên trình duyệt. Hệ thống tự động kiểm tra độ tương thích chân switch 3-pin / 5-pin và layout chuẩn xác 100%.</p>
                        </div>
                        <?php if ( typee_url( 'builder' ) ) : ?>
                                <a class="ty-btn ty-btn--primary" href="<?php echo esc_url( typee_url( 'builder' ) ); ?>">Trải nghiệm Build phím <?php typee_the_icon( 'open_in_new', 14 ); ?></a>
                        <?php endif; ?>
                </div>
		<ol class="ty-steps">
			<?php foreach ( $steps as $i => $s ) : ?>
				<li class="ty-steps__item<?php echo 2 === $i ? ' is-final' : ''; ?>">
					<div class="ty-steps__top">
						<span class="ty-steps__num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<?php typee_the_icon( $s[0], 18 ); ?>
					</div>
					<div class="ty-steps__text">
						<h4 class="ty-steps__title"><?php echo esc_html( $s[1] ); ?></h4>
						<p class="ty-steps__desc"><?php echo esc_html( $s[2] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

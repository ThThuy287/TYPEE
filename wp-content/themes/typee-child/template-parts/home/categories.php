<?php
/**
 * Bento danh mục – Figma 1:173. Chỉ hiển thị danh mục có thật trong DB.
 * Ảnh: ảnh danh mục (nếu có) hoặc ảnh sản phẩm đầu tiên của danh mục.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

// Nội dung tiếp thị mặc định theo Figma; mô tả danh mục trong WP Admin (nếu có) sẽ được ưu tiên.
$defaults = apply_filters(
        'typee_home_category_copy',
        array(
                'pre-built' => array( 'badge' => 'PRE-BUILT', 'title' => 'Bàn Phím Cơ Lắp Sẵn', 'desc' => 'Mở hộp cắm là dùng. Cân chỉnh stab sẵn, lót tiêu âm Poron cho cảm giác gõ đầm chắc ngay từ lần chạm đầu tiên.', 'cta' => 'Khám phá %d+ mẫu', 'accent' => true ),
                'kit'       => array( 'badge' => 'NHÔM CNC GASKET', 'title' => 'Kit Bàn Phím (Barebone)', 'desc' => 'Khung nhôm CNC nguyên khối, tự do phối Switch và Keycap theo chất âm clack hoặc thock yêu thích.', 'cta' => 'Xem các mẫu Kit', 'accent' => false ),
                'switch'    => array( 'badge' => 'PRE-LUBED', 'title' => 'Switch Cơ Học', 'desc' => 'Đầy đủ Linear êm mượt, Tactile nảy rõ và Silent yên tĩnh cho văn phòng.', 'cta' => '', 'accent' => true ),
                'keycap'    => array( 'badge' => 'PBT CAO CẤP', 'title' => 'Keycap Set & Artisan', 'desc' => 'Nhựa PBT dày 1.6mm in Dye-sub / Double-shot sắc nét, bền màu không bóng dầu.', 'cta' => '', 'accent' => false ),
        )
);

$cards = array();
foreach ( $defaults as $slug => $copy ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term || ! $term->count ) {
		continue;
	}
	$img_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( ! $img_id ) {
		$first = typee_cached_ids(
			'catfirst_' . $slug,
			function () use ( $slug ) {
				return wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'category' => array( $slug ), 'return' => 'ids' ) );
			}
		);
		$img_id = $first ? (int) get_post_thumbnail_id( $first[0] ) : 0;
	}
	$cards[] = array(
		'term'  => $term,
		'copy'  => $copy,
		'img'   => $img_id,
		'price' => typee_category_min_price( $slug ),
		'desc'  => $term->description ? wp_strip_all_tags( $term->description ) : $copy['desc'],
	);
}
if ( ! $cards ) {
	return;
}
$total_cats = count(
	get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'fields'     => 'ids',
		)
	)
);
?>
<section class="ty-cats" data-node="1:173">
	<div class="ty-container">
		<div class="ty-section-head">
			<div class="ty-section-head__main">
				<span class="ty-eyebrow"><?php typee_the_icon( 'category', 14 ); ?> BỘ SƯU TẬP LINH KIỆN CƠ HỌC</span>
				<h2 class="ty-h2">DANH MỤC TUYỂN CHỌN</h2>
				<p class="ty-section-head__desc">Đầy đủ module từ bàn phím build sẵn, Kit nhôm cao cấp đến phụ kiện modding.</p>
			</div>
			<?php if ( typee_url( 'shop' ) ) : ?>
				<a class="ty-more" href="<?php echo esc_url( typee_url( 'shop' ) ); ?>"><?php echo esc_html( sprintf( 'Xem tất cả %d danh mục', $total_cats ) ); ?> <?php typee_the_icon( 'arrow_forward', 12 ); ?></a>
			<?php endif; ?>
		</div>

		<div class="ty-bento ty-bento--<?php echo (int) count( $cards ); ?>">
			<?php foreach ( $cards as $i => $card ) : ?>
				<?php
				$big  = $i < 2;
				$link = get_term_link( $card['term'] );
				?>
				<a class="ty-bento__card <?php echo $big ? 'is-big' : 'is-small'; ?>" href="<?php echo esc_url( is_wp_error( $link ) ? '#' : $link ); ?>">
					<?php
					if ( $card['img'] ) {
						echo wp_get_attachment_image( $card['img'], 'large', false, array( 'class' => 'ty-bento__img', 'loading' => 'lazy', 'alt' => '' ) );
					}
					?>
					<span class="ty-bento__shade" aria-hidden="true"></span>
					<div class="ty-bento__top">
						<span class="ty-bento__badge<?php echo $card['copy']['accent'] ? ' is-accent' : ''; ?>"><?php echo esc_html( $card['copy']['badge'] ); ?></span>
						<?php if ( $card['price'] > 0 ) : ?>
							<span class="ty-bento__price"><?php echo esc_html( 'Từ ' . typee_money( $card['price'] ) ); ?></span>
						<?php endif; ?>
					</div>
					<div class="ty-bento__bottom">
						<h3 class="ty-bento__title"><?php echo esc_html( $card['copy']['title'] ); ?></h3>
						<p class="ty-bento__desc"><?php echo esc_html( $card['desc'] ); ?></p>
						<?php if ( $big ) : ?>
							<span class="ty-bento__cta">
								<?php
								$cta = $card['copy']['cta'] ? $card['copy']['cta'] : 'Xem danh mục';
								echo esc_html( false !== strpos( $cta, '%d' ) ? sprintf( $cta, $card['term']->count ) : $cta );
								?>
								<?php typee_the_icon( 'arrow_forward', 14 ); ?>
							</span>
						<?php endif; ?>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

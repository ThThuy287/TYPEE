<?php
/**
 * Nội dung Trang Chi Tiết Sản Phẩm – bám theo Figma 32:2 (file sFrv4oiIgRBRbGIaBbUgTw).
 *
 * Bố cục: breadcrumb & huy hiệu → lưới 12 cột (thư viện ảnh 7 cột | thông tin & mua hàng 5 cột)
 * → tabs nội dung (Thông số EAV · Cấu trúc bóc tách · Đánh giá · Bảo hành)
 * → bundle "Thường được mua cùng" → sản phẩm liên quan.
 * Mọi dữ liệu lấy từ WooCommerce / postmeta; không có số liệu cứng ngoài chính sách cửa hàng.
 *
 * @package typee-child
 * @version 4.0.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product || ! is_a( $product, WC_Product::class ) ) {
	$product = wc_get_product( get_the_ID() );
}
if ( ! $product ) {
	return;
}

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

/* ---------- Dữ liệu sản phẩm ---------- */
$prod_id     = $product->get_id();
$is_variable = $product->is_type( 'variable' );
$gallery     = typee_single_gallery_items( $product );
$specs_rows  = typee_single_specs_rows( $product );
$stock       = typee_stock_label( $product );
$is_out      = 'out' === $stock['state'];
$discount    = typee_discount_percent( $product );
$sku         = $product->get_sku();
$rating_avg  = (float) $product->get_average_rating();
$sold_count  = (int) $product->get_total_sales();
$max_qty     = $product->get_max_purchase_quantity();
$max_attr    = ( $max_qty > 0 ) ? $max_qty : '';
$brand       = typee_single_brand( $product );
$stage_tags  = array_values( array_filter( (array) apply_filters( 'typee_pdp_stage_tags', array(), $product ) ) );
$url_360     = trim( (string) get_post_meta( $prod_id, '_typee_360_url', true ) );
$has_modding = typee_single_modding_enabled( $product );
$modding_fee = typee_single_modding_price( $product );
$modding_ref = typee_single_modding_list( $product );

$cat_terms   = wp_get_post_terms( $prod_id, 'product_cat' );
$primary_cat = ( ! is_wp_error( $cat_terms ) && ! empty( $cat_terms ) ) ? $cat_terms[0] : null;

/* ---------- Giá ---------- */
$price_now     = (float) $product->get_price();
$price_regular = 0;
$price_max     = 0;
if ( $is_variable ) {
	$price_now = (float) $product->get_variation_price( 'min', true );
	$price_max = (float) $product->get_variation_price( 'max', true );
	if ( $product->is_on_sale() ) {
		$price_regular = (float) $product->get_variation_regular_price( 'min', true );
	}
} elseif ( $product->is_on_sale() ) {
	$price_regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
	$price_now     = (float) wc_get_price_to_display( $product );
} else {
	$price_now = (float) wc_get_price_to_display( $product );
}
$savings = ( $price_regular > $price_now ) ? ( $price_regular - $price_now ) : 0;

/* ---------- Biến thể (chuẩn WooCommerce variations_form) ---------- */
$available_variations = array();
$variation_attributes = array();
$default_attributes   = array();
if ( $is_variable ) {
	$available_variations = $product->get_available_variations();
	$variation_attributes = $product->get_variation_attributes();
	$default_attributes   = $product->get_default_attributes();
}

/* ---------- Đánh giá: thống kê, bộ lọc, sắp xếp, phân trang (tham số URL) ---------- */
$stats = typee_single_review_stats( $product );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Bộ lọc đọc công khai, chỉ ảnh hưởng hiển thị.
$rf = isset( $_GET['pdp_rf'] ) ? sanitize_text_field( wp_unslash( $_GET['pdp_rf'] ) ) : 'all';
$rs = isset( $_GET['pdp_rs'] ) ? sanitize_key( wp_unslash( $_GET['pdp_rs'] ) ) : 'newest';
$rp = isset( $_GET['pdp_rp'] ) ? absint( $_GET['pdp_rp'] ) : 1;
$open_reviews = isset( $_GET['pdp_rf'] ) || isset( $_GET['pdp_rs'] ) || isset( $_GET['pdp_rp'] );
// phpcs:enable WordPress.Security.NonceVerification.Recommended
if ( ! in_array( $rf, array( 'all', 'images', '1', '2', '3', '4', '5' ), true ) ) {
	$rf = 'all';
}
if ( ! in_array( $rs, array( 'newest', 'highest', 'images' ), true ) ) {
	$rs = 'newest';
}
$rv_per_page = 5;
$rv          = typee_single_reviews_list( $product, $rf, $rs, max( 1, $rp ), $rv_per_page );

$rv_base_url = get_permalink( $prod_id );
$rv_url      = function ( $args ) use ( $rv_base_url ) {
	return add_query_arg( $args, $rv_base_url ) . '#tab-reviews';
};

$lab_scores = array_filter(
	array(
		'Độ đầm âm Thock'          => get_post_meta( $prod_id, '_typee_lab_thock', true ),
		'Độ hoàn thiện CNC'        => get_post_meta( $prod_id, '_typee_lab_cnc', true ),
		'Dễ mod & tháo Ball-Catch' => get_post_meta( $prod_id, '_typee_lab_mod', true ),
	)
);

/* ---------- Bundle "Thường được mua cùng" (chỉ với sản phẩm Simple) ---------- */
$bundle_rows = array();
$bundle_ids  = array();
if ( ! $is_variable ) {
	$bundle_items = typee_single_bundle_items( $product );
	if ( ! empty( $bundle_items ) ) {
		$bundle_rows[] = array(
			'product'    => $product,
			'price'      => $price_now,
			'regular'    => $price_regular > $price_now ? $price_regular : $price_now,
			'is_current' => true,
		);
		if ( ! $is_out ) {
			$bundle_ids[] = $prod_id;
		}
		foreach ( $bundle_items as $bp ) {
			$bp_price = (float) wc_get_price_to_display( $bp );
			$bp_reg   = $bp->is_on_sale() ? (float) wc_get_price_to_display( $bp, array( 'price' => $bp->get_regular_price() ) ) : $bp_price;
			$bundle_rows[] = array(
				'product'    => $bp,
				'price'      => $bp_price,
				'regular'    => $bp_reg,
				'is_current' => false,
			);
			$bundle_ids[] = $bp->get_id();
		}
	}
}
$bundle_total = array_sum( array_column( $bundle_rows, 'price' ) );
$bundle_list  = array_sum( array_column( $bundle_rows, 'regular' ) );
$bundle_save  = max( 0, $bundle_list - $bundle_total );

/* ---------- Sản phẩm liên quan ---------- */
$related_ids = wc_get_related_products( $prod_id, 4 );
$related     = $related_ids ? typee_products_by_ids( $related_ids ) : array();

do_action( 'woocommerce_before_single_product' );
?>
<div id="product-<?php echo esc_attr( $prod_id ); ?>" <?php wc_product_class( 'ty-pdp', $product ); ?> data-pdp-root data-node="32:2"<?php echo $open_reviews ? ' data-open-reviews' : ''; ?>>

	<!-- 1. BREADCRUMB & HUY HIỆU (Figma 32:5) -->
	<section class="ty-pdp-bar">
		<div class="ty-container">
			<nav class="ty-pdp-bc" aria-label="Breadcrumb">
				<ol>
					<li>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
							<?php typee_the_icon( 'home_pin', 14 ); ?>
							<span>Trang chủ</span>
						</a>
					</li>
					<li class="ty-pdp-bc__sep" aria-hidden="true">/</li>
					<li><a href="<?php echo esc_url( typee_url( 'catalog' ) ); ?>">Cửa hàng</a></li>
					<?php if ( $primary_cat ) : ?>
						<li class="ty-pdp-bc__sep" aria-hidden="true">/</li>
						<li><a href="<?php echo esc_url( get_term_link( $primary_cat ) ); ?>"><?php echo esc_html( $primary_cat->name ); ?></a></li>
					<?php endif; ?>
					<li class="ty-pdp-bc__sep" aria-hidden="true">/</li>
					<li aria-current="page"><?php echo esc_html( wp_trim_words( $product->get_name(), 8, '…' ) ); ?></li>
				</ol>
			</nav>

			<div class="ty-pdp-bar__chips">
				<?php if ( $discount > 0 && ! $is_out ) : ?>
					<span class="ty-pdp-chip ty-pdp-chip--hot" data-pdp-discount-chip><?php typee_the_icon( 'local_fire_department', 13 ); ?> HOT DEAL -<?php echo (int) $discount; ?>%</span>
				<?php endif; ?>
				<?php if ( $product->is_featured() || $sold_count >= 10 ) : ?>
					<span class="ty-pdp-chip ty-pdp-chip--best"><?php typee_the_icon( 'verified', 13 ); ?> BEST SELLER</span>
				<?php endif; ?>
				<?php if ( ! $is_out ) : ?>
					<span class="ty-pdp-chip ty-pdp-chip--stock"><?php typee_the_icon( 'location_on', 13 ); ?> Sẵn hàng tại HCM &amp; Đồng Nai (Hỏa tốc 2h)</span>
				<?php else : ?>
					<span class="ty-pdp-chip ty-pdp-chip--out"><?php typee_the_icon( 'warning', 13 ); ?> Tạm hết hàng</span>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<!-- 2. LƯỚI CHÍNH: GALLERY (7 CỘT) + THÔNG TIN MUA HÀNG (5 CỘT) (Figma 32:34) -->
	<section class="ty-pdp-main">
		<div class="ty-container">
			<?php wc_print_notices(); ?>

			<div class="ty-pdp-grid">

				<!-- CỘT TRÁI: THƯ VIỆN ẢNH -->
				<div class="ty-pdp-media">
					<div class="ty-pdp-stage" data-pdp-stage>
						<img
							class="ty-pdp-stage__img"
							src="<?php echo esc_url( $gallery[0]['large'] ); ?>"
							data-full="<?php echo esc_url( $gallery[0]['full'] ); ?>"
							data-default-src="<?php echo esc_url( $gallery[0]['large'] ); ?>"
							data-default-full="<?php echo esc_url( $gallery[0]['full'] ); ?>"
							alt="<?php echo esc_attr( $gallery[0]['alt'] ); ?>"
							loading="eager"
							fetchpriority="high"
							data-pdp-main-img
						/>

						<?php if ( ! empty( $stage_tags ) ) : ?>
							<div class="ty-pdp-stage__tags">
								<?php foreach ( array_slice( $stage_tags, 0, 2 ) as $ti => $tag ) : ?>
									<span class="ty-pdp-stage__tag<?php echo 1 === $ti ? ' is-accent' : ''; ?>"><?php echo esc_html( $tag ); ?></span>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<div class="ty-pdp-stage__actions">
							<button type="button" class="ty-pdp-stage__ibtn" data-pdp-share aria-label="Chia sẻ sản phẩm">
								<?php typee_the_icon( 'share', 16 ); ?>
							</button>
							<button type="button" class="ty-pdp-stage__ibtn" data-typee-wishlist="<?php echo esc_attr( $prod_id ); ?>" aria-pressed="false" aria-label="Yêu thích">
								<?php typee_the_icon( 'favorite', 16 ); ?>
							</button>
						</div>

						<?php if ( count( $gallery ) > 1 ) : ?>
							<button type="button" class="ty-pdp-stage__nav ty-pdp-stage__nav--prev" data-pdp-prev aria-label="Ảnh trước">
								<?php typee_the_icon( 'chevron_left', 22 ); ?>
							</button>
							<button type="button" class="ty-pdp-stage__nav ty-pdp-stage__nav--next" data-pdp-next aria-label="Ảnh kế tiếp">
								<?php typee_the_icon( 'chevron_right', 22 ); ?>
							</button>
						<?php endif; ?>

						<?php if ( '' !== $url_360 ) : ?>
							<div class="ty-pdp-stage__bottom">
								<a class="ty-pdp-stage__pill" href="<?php echo esc_url( $url_360 ); ?>" target="_blank" rel="noopener">
									<?php typee_the_icon( 'deployed_code', 13 ); ?>
									<span>Ảnh 3D 360°</span>
								</a>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( count( $gallery ) > 1 ) : ?>
						<div class="ty-pdp-thumbs" role="list" aria-label="Thư viện ảnh sản phẩm">
							<?php foreach ( array_slice( $gallery, 0, 5 ) as $idx => $img ) : ?>
								<button
									type="button"
									class="ty-pdp-thumb<?php echo 0 === $idx ? ' is-active' : ''; ?>"
									data-pdp-thumb
									data-index="<?php echo (int) $idx; ?>"
									data-large="<?php echo esc_url( $img['large'] ); ?>"
									data-full="<?php echo esc_url( $img['full'] ); ?>"
									aria-label="<?php echo esc_attr( sprintf( 'Xem ảnh %d', $idx + 1 ) ); ?>"
									aria-current="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
								>
									<img src="<?php echo esc_url( $img['thumb'] ); ?>" alt="<?php echo esc_attr( $img['alt'] ); ?>" loading="lazy" decoding="async" />
									<?php if ( '' !== $img['alt'] && $img['alt'] !== $product->get_name() ) : ?>
										<span class="ty-pdp-thumb__cap"><?php echo esc_html( $img['alt'] ); ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<!-- Cam kết dịch vụ (chính sách cửa hàng, Figma 32:83) -->
					<ul class="ty-pdp-assure">
						<li>
							<?php typee_the_icon( 'shield', 18, 'ty-pdp-assure__ic' ); ?>
							<div>
								<strong>Bảo hành 12 Tháng</strong>
								<span>Toàn diện PCB, Pin &amp; Vỏ</span>
							</div>
						</li>
						<li>
							<?php typee_the_icon( 'inventory_2', 18, 'ty-pdp-assure__ic' ); ?>
							<div>
								<strong>Kiểm hàng tận tay</strong>
								<span>Đồng kiểm trước khi trả tiền</span>
							</div>
						</li>
						<li>
							<?php typee_the_icon( 'sync_alt', 18, 'ty-pdp-assure__ic' ); ?>
							<div>
								<strong>1 Đổi 1 Trong 7 Ngày</strong>
								<span>Lỗi NSX đổi mới lập tức</span>
							</div>
						</li>
					</ul>
				</div>

				<!-- CỘT PHẢI: THÔNG TIN & CẤU HÌNH MUA HÀNG (Figma 32:108) -->
				<div class="ty-pdp-info">

					<!-- Header info (32:109) -->
					<header class="ty-pdp-head">
						<div class="ty-pdp-head__row">
							<p class="ty-pdp-brand">Thương hiệu: <strong><?php echo esc_html( mb_strtoupper( $brand, 'UTF-8' ) ); ?></strong></p>
							<?php if ( $sku ) : ?>
								<p class="ty-pdp-sku">SKU: <strong data-pdp-sku data-default-sku="<?php echo esc_attr( $sku ); ?>"><?php echo esc_html( $sku ); ?></strong></p>
							<?php endif; ?>
						</div>

						<h1 class="ty-pdp-title"><?php echo esc_html( $product->get_name() ); ?></h1>

						<?php if ( $product->get_short_description() ) : ?>
							<div class="ty-pdp-excerpt">
								<?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?>
							</div>
						<?php endif; ?>

						<div class="ty-pdp-metarow">
							<a class="ty-pdp-rating" href="#tab-reviews" data-pdp-goto-reviews>
								<span class="ty-pdp-stars" aria-hidden="true">
									<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
										<?php typee_the_icon( 'star', 14, $i <= round( $rating_avg ) ? 'is-on' : 'is-off' ); ?>
									<?php endfor; ?>
								</span>
								<strong><?php echo esc_html( ( $stats['total'] > 0 && $stats['avg'] ) ? number_format_i18n( $stats['avg'], 1 ) : 'Mới' ); ?></strong>
							</a>
							<span class="ty-pdp-metarow__dot" aria-hidden="true">•</span>
							<a class="ty-pdp-metarow__link" href="#tab-reviews" data-pdp-goto-reviews><?php echo esc_html( $stats['total'] > 0 ? number_format_i18n( $stats['total'] ) . ' đánh giá thực tế' : 'Chưa có đánh giá' ); ?></a>
							<?php if ( $sold_count > 0 ) : ?>
								<span class="ty-pdp-metarow__dot" aria-hidden="true">•</span>
								<span class="ty-pdp-metarow__sold"><?php echo esc_html( number_format_i18n( $sold_count ) ); ?>+ đã bàn giao</span>
							<?php endif; ?>
						</div>
					</header>

					<!-- Khối giá & tồn kho (32:142) -->
					<div class="ty-pdp-price" data-pdp-pricebox>
						<div class="ty-pdp-price__row" data-pdp-price-html>
							<?php if ( $price_now > 0 ) : ?>
								<span class="ty-pdp-price__now">
									<?php
									if ( $is_variable && $price_max > $price_now ) {
										echo esc_html( typee_money( $price_now ) . ' – ' . typee_money( $price_max ) );
									} else {
										echo esc_html( typee_money( $price_now ) );
									}
									?>
								</span>
								<?php if ( $price_regular > $price_now ) : ?>
									<del class="ty-pdp-price__was"><?php echo esc_html( typee_money( $price_regular ) ); ?></del>
								<?php endif; ?>
							<?php else : ?>
								<span class="ty-pdp-price__now">Liên hệ</span>
							<?php endif; ?>
						</div>
						<?php if ( $discount > 0 && $price_regular > $price_now ) : ?>
							<span class="ty-pdp-price__save" data-pdp-savings>
								<?php
								echo esc_html(
									sprintf(
										'Tiết kiệm %1$s (-%2$d%%)',
										typee_money( $savings ),
										(int) $discount
									)
								);
								?>
							</span>
						<?php endif; ?>

						<div class="ty-pdp-stockline is-<?php echo esc_attr( $stock['state'] ); ?>" data-pdp-stock>
							<?php typee_the_icon( 'location_on', 14, 'ty-pdp-stockline__ic' ); ?>
							<span data-pdp-stock-text data-default-stock="<?php echo esc_attr( $stock['text'] ); ?>"><?php echo esc_html( $stock['text'] ); ?></span>
							<?php if ( ! $is_out ) : ?>
								<span class="ty-pdp-stockline__note">· sẵn sàng giao hỏa tốc trong 2 giờ</span>
							<?php endif; ?>
						</div>
					</div>

					<!-- PURCHASE FORM (Simple & Variable) -->
					<form
						class="cart ty-pdp-form<?php echo $is_variable ? ' variations_form' : ''; ?>"
						action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>"
						method="post"
						enctype="multipart/form-data"
						data-product_id="<?php echo absint( $prod_id ); ?>"
						<?php if ( $is_variable ) : ?>data-product_variations="<?php echo wc_esc_json( wp_json_encode( $available_variations ) ); ?>"<?php endif; ?>
						data-pdp-form="<?php echo $is_variable ? 'variable' : 'simple'; ?>"
					>
						<?php if ( $is_variable ) : ?>
							<?php do_action( 'woocommerce_before_variations_form' ); ?>

							<?php if ( empty( $available_variations ) && false !== $available_variations ) : ?>
								<p class="ty-pdp-alert is-error">Sản phẩm này hiện tạm hết hàng ở tất cả các phiên bản.</p>
							<?php endif; ?>

							<!-- Biến thể: swatch màu + chip (đồng bộ với select ẩn của WooCommerce) -->
							<div class="ty-pdp-variants variations">
								<?php $vg_idx = 0; ?>
								<?php foreach ( $variation_attributes as $attribute_name => $options ) : ?>
									<?php
									++$vg_idx;
									$attr_id    = sanitize_title( $attribute_name );
									$attr_label = wc_attribute_label( $attribute_name, $product );
									$selected   = isset( $_REQUEST[ 'attribute_' . $attr_id ] ) ? wc_clean( wp_unslash( $_REQUEST[ 'attribute_' . $attr_id ] ) ) : ( isset( $default_attributes[ $attr_id ] ) ? $default_attributes[ $attr_id ] : '' ); // phpcs:ignore WordPress.Security.NonceVerification
									$sel_label  = '';
									?>
									<div class="ty-pdp-vgroup" data-vgroup="<?php echo esc_attr( 'attribute_' . $attr_id ); ?>">
										<div class="ty-pdp-vgroup__head">
											<span class="ty-pdp-vgroup__label"><?php echo esc_html( $vg_idx . '. ' . $attr_label . ':' ); ?></span>
											<span class="ty-pdp-vgroup__selected" data-vgroup-selected>Chưa chọn</span>
										</div>

										<div class="ty-pdp-vopts" role="group" aria-label="<?php echo esc_attr( $attr_label ); ?>">
											<?php
											foreach ( $options as $opt ) :
												$opt_label = $opt;
												if ( taxonomy_exists( $attribute_name ) ) {
													$t = get_term_by( 'slug', $opt, $attribute_name );
													if ( $t && ! is_wp_error( $t ) ) {
														$opt_label = $t->name;
													}
												}
												$hex    = typee_guess_swatch_color( $opt_label );
												$is_sel = '' !== (string) $selected && ( sanitize_title( $selected ) === sanitize_title( $opt ) || (string) $selected === (string) $opt );
												?>
												<button
													type="button"
													class="ty-pdp-vopt<?php echo $hex ? ' has-swatch' : ''; ?><?php echo $is_sel ? ' is-active' : ''; ?>"
													data-vopt-attr="<?php echo esc_attr( 'attribute_' . $attr_id ); ?>"
													data-vopt-val="<?php echo esc_attr( $opt ); ?>"
													data-vopt-label="<?php echo esc_attr( $opt_label ); ?>"
													aria-pressed="<?php echo $is_sel ? 'true' : 'false'; ?>"
												>
													<?php if ( $hex ) : ?>
														<span class="ty-pdp-vopt__sw" style="background:<?php echo esc_attr( $hex ); ?>" aria-hidden="true"></span>
													<?php endif; ?>
													<span class="ty-pdp-vopt__txt"><?php echo esc_html( $opt_label ); ?></span>
												</button>
											<?php endforeach; ?>
										</div>

										<div class="ty-pdp-vselect-wrap">
											<?php
											wc_dropdown_variation_attribute_options(
												array(
													'options'   => $options,
													'attribute' => $attribute_name,
													'product'   => $product,
													'selected'  => $selected,
												)
											);
											?>
										</div>
									</div>
								<?php endforeach; ?>

								<a class="reset_variations ty-pdp-reset-var" href="#" style="display:none">Xóa lựa chọn</a>
							</div>

							<div class="single_variation_wrap">
								<div class="woocommerce-variation single_variation ty-pdp-var-summary"></div>
								<div class="woocommerce-variation-add-to-cart variations_button">
						<?php endif; ?>

						
<?php if ( $is_out && ! $is_variable ) : ?>
							<p class="ty-pdp-alert is-error">Sản phẩm này hiện tạm hết hàng. Vui lòng quay lại sau hoặc liên hệ Hotline <?php echo esc_html( typee_copy( 'hotline' ) ); ?>.</p>
						<?php endif; ?>

						<div class="ty-pdp-alert" data-pdp-alert role="alert" hidden></div>

						<?php if ( $has_modding ) : ?>
							<!-- Dịch vụ Modding (32:253) -->
							<label class="ty-pdp-modding">
								<input type="checkbox" name="typee_modding" value="1" data-pdp-modding-input />
								<span class="ty-pdp-modding__box" aria-hidden="true"></span>
								<span class="ty-pdp-modding__body">
									<span class="ty-pdp-modding__title"><?php typee_the_icon( 'construction', 13 ); ?> Dịch Vụ Modding Chuyên Nghiệp Tại Studio</span>
									<span class="ty-pdp-modding__desc">Cân chỉnh wire thanh stab chống lọc cọc (Holee Mod) + lube lại mỡ Krytox 205g0 &amp; XHT-BDZ bởi kỹ thuật viên TYPEE.</span>
									<span class="ty-pdp-modding__price">
										<strong><?php echo $modding_fee > 0 ? esc_html( typee_money( $modding_fee ) ) : 'MIỄN PHÍ'; ?></strong>
										<?php if ( $modding_ref > $modding_fee ) : ?>
											<del><?php echo esc_html( 'Giá gốc: ' . typee_money( $modding_ref ) ); ?></del>
											<span class="ty-pdp-modding__tag">ƯU ĐÃI COMBO</span>
										<?php endif; ?>
									</span>
								</span>
							</label>
						<?php endif; ?>

						<!-- Số lượng & CTA (32:270) -->
						<div class="ty-pdp-cta">
							<div class="ty-pdp-cta__row">
								<div class="ty-pdp-qty" data-pdp-qty>
									<button type="button" class="ty-pdp-qty__btn" data-qty-dec aria-label="Giảm số lượng">
										<?php typee_the_icon( 'remove', 14 ); ?>
									</button>
									<input
										type="number"
										class="ty-pdp-qty__input qty"
										name="quantity"
										value="1"
										min="1"
										<?php echo $max_attr ? 'max="' . esc_attr( $max_attr ) . '"' : ''; ?>
										step="1"
										inputmode="numeric"
										aria-label="Số lượng"
										data-qty-input
									/>
									<button type="button" class="ty-pdp-qty__btn" data-qty-inc aria-label="Tăng số lượng">
										<?php typee_the_icon( 'add', 14 ); ?>
									</button>
								</div>

								<button
									type="submit"
									class="single_add_to_cart_button ty-pdp-add"
									data-pdp-add
									<?php echo ( $is_out && ! $is_variable ) ? 'disabled' : ''; ?>
								>
									<?php typee_the_icon( 'add_shopping_cart', 18 ); ?>
									<span data-pdp-add-text><?php echo ( $is_out && ! $is_variable ) ? 'TẠM HẾT HÀNG' : 'THÊM VÀO GIỎ HÀNG'; ?></span>
								</button>
							</div>

							<button type="button" class="ty-pdp-buynow" data-pdp-buynow <?php echo ( $is_out && ! $is_variable ) ? 'disabled' : ''; ?>>
								<?php typee_the_icon( 'bolt', 16 ); ?>
								<span>MUA NGAY - GIAO HỎA TỐC 2H</span>
							</button>

							<div class="ty-pdp-cta__alt">
								<a class="ty-pdp-alt" href="<?php echo esc_url( typee_url( 'builder' ) ); ?>">
									<?php typee_the_icon( 'tune', 14 ); ?>
									<span>Custom Builder</span>
								</a>
								<button type="button" class="ty-pdp-alt" data-typee-compare="<?php echo esc_attr( $prod_id ); ?>" aria-pressed="false">
									<?php typee_the_icon( 'compare_arrows', 14 ); ?>
									<span>So sánh kit khác</span>
								</button>
							</div>
						</div>

						<input type="hidden" name="add-to-cart" value="<?php echo absint( $prod_id ); ?>" />
						<input type="hidden" name="product_id" value="<?php echo absint( $prod_id ); ?>" />
						<?php if ( $is_variable ) : ?>
							<input type="hidden" name="variation_id" class="variation_id" value="0" />
								</div>
							</div>
							<?php do_action( 'woocommerce_after_variations_form' ); ?>
						<?php endif; ?>
					</form>
				</div>
			</div>
		</div>
	</section>

	<!-- 3. TABS NỘI DUNG (Figma 32:298) -->
	<section class="ty-pdp-tabs-sec" id="pdp-details">
		<div class="ty-container">
			<div class="ty-pdp-tablist" role="tablist" aria-label="Chi tiết sản phẩm">
				<button type="button" class="ty-pdp-tab" role="tab" id="tab-btn-specs" aria-controls="tab-specs" aria-selected="true" tabindex="0">Thông Số Kỹ Thuật EAV</button>
				<button type="button" class="ty-pdp-tab" role="tab" id="tab-btn-desc" aria-controls="tab-desc" aria-selected="false" tabindex="-1">Cấu Trúc Bóc Tách (Exploded View)</button>
				<button type="button" class="ty-pdp-tab" role="tab" id="tab-btn-reviews" aria-controls="tab-reviews" aria-selected="false" tabindex="-1">
					<span>Đánh Giá Từ Khách Hàng</span>
					<span class="ty-pdp-tab__count"><?php echo (int) $stats['total']; ?></span>
				</button>
				<button type="button" class="ty-pdp-tab" role="tab" id="tab-btn-warranty" aria-controls="tab-warranty" aria-selected="false" tabindex="-1">Bảo Hành &amp; Hỗ Trợ Kỹ Thuật</button>
			</div>

			<!-- TAB 1: THÔNG SỐ KỸ THUẬT -->
			<div class="ty-pdp-panel ty-tabpanel" role="tabpanel" id="tab-specs" aria-labelledby="tab-btn-specs">
				<div class="ty-pdp-panel__head">
					<h2>Bảng Chi Tiết Cấu Hình Kỹ Thuật</h2>
					<p>Thông số được đồng bộ trực tiếp từ dữ liệu sản phẩm TYPEE.</p>
				</div>
				<?php if ( ! empty( $specs_rows ) ) : ?>
					<div class="ty-pdp-specs-wrap">
						<table class="ty-pdp-specs">
							<tbody>
								<?php foreach ( $specs_rows as $row ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
										<td><?php echo esc_html( $row['value'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else : ?>
					<p class="ty-pdp-empty">Thông số kỹ thuật chi tiết của sản phẩm này đang được kỹ thuật viên TYPEE cập nhật.</p>
				<?php endif; ?>
			</div>

			<!-- TAB 2: CẤU TRÚC BÓC TÁCH (MÔ TẢ CHI TIẾT) -->
			<div class="ty-pdp-panel ty-tabpanel" role="tabpanel" id="tab-desc" aria-labelledby="tab-btn-desc" hidden>
				<div class="ty-pdp-panel__head">
					<h2>Cấu Trúc Bóc Tách &amp; Mô Tả Chi Tiết</h2>
					<p>Thiết kế, trải nghiệm gõ và phụ kiện đi kèm.</p>
				</div>
				<div class="ty-pdp-prose">
					<?php
					$pdp_content = apply_filters( 'the_content', $product->get_description() );
					if ( trim( wp_strip_all_tags( (string) $pdp_content ) ) !== '' ) {
						echo $pdp_content; // phpcs:ignore WordPress.Security.EscapeOutput
					} elseif ( $product->get_short_description() ) {
						echo wp_kses_post( wpautop( $product->get_short_description() ) );
					} else {
						echo '<p class="ty-pdp-empty">Chưa có mô tả chi tiết cho sản phẩm này.</p>';
					}
					?>
				</div>
			</div>

			<!-- TAB 3: ĐÁNH GIÁ (Figma 32:312) -->
			<div class="ty-pdp-panel ty-pdp-panel--reviews ty-tabpanel" role="tabpanel" id="tab-reviews" aria-labelledby="tab-btn-reviews" hidden>

				<!-- Tổng quan điểm -->
				<div class="ty-pdp-rsum">
					<div class="ty-pdp-rsum__score">
						<div class="ty-pdp-rsum__big">
							<strong><?php echo esc_html( $stats['avg'] ? number_format_i18n( $stats['avg'], 1 ) : '0.0' ); ?></strong>
							<span>/ 5.0</span>
						</div>
						<span class="ty-pdp-stars is-lg" aria-hidden="true">
							<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
								<?php typee_the_icon( 'star', 18, $i <= round( $stats['avg'] ) ? 'is-on' : 'is-off' ); ?>
							<?php endfor; ?>
						</span>
						<p class="ty-pdp-rsum__note">
							<?php
							echo esc_html(
								$stats['rated'] > 0
									? sprintf( 'Dựa trên %s lượt đánh giá thực tế', number_format_i18n( $stats['rated'] ) )
									: 'Chưa có lượt đánh giá nào'
							);
							?>
						</p>
						<?php if ( $stats['recommend'] > 0 ) : ?>
							<span class="ty-pdp-rsum__rec"><?php echo esc_html( sprintf( '%d%% khách hàng khuyên dùng sản phẩm này', $stats['recommend'] ) ); ?></span>
						<?php endif; ?>
						<?php if ( comments_open( $prod_id ) ) : ?>
							<button type="button" class="ty-pdp-rsum__write" data-pdp-write aria-controls="ty-pdp-review-form" aria-expanded="false">
								<?php typee_the_icon( 'edit', 15 ); ?>
								<span>Viết đánh giá</span>
							</button>
						<?php endif; ?>
					</div>

					<div class="ty-pdp-rsum__bars" aria-label="Phân bố số sao">
						<?php foreach ( array( 5, 4, 3, 2, 1 ) as $star ) : ?>
							<?php
							$cnt = (int) $stats['dist'][ $star ];
							$pct = $stats['rated'] > 0 ? round( $cnt / $stats['rated'] * 100 ) : 0;
							?>
							<div class="ty-pdp-rbar">
								<span class="ty-pdp-rbar__star"><?php echo (int) $star; ?> <?php typee_the_icon( 'star', 12, 'is-on' ); ?></span>
								<span class="ty-pdp-rbar__track"><span class="ty-pdp-rbar__fill" style="width:<?php echo (int) $pct; ?>%"></span></span>
								<span class="ty-pdp-rbar__num"><strong><?php echo esc_html( number_format_i18n( $cnt ) ); ?></strong> <span>(<?php echo (int) $pct; ?>%)</span></span>
							</div>
						<?php endforeach; ?>
					</div>

					<?php if ( ! empty( $lab_scores ) ) : ?>
						<div class="ty-pdp-lab">
							<h3><?php typee_the_icon( 'science', 14 ); ?> Chỉ số hài lòng Studio Lab</h3>
							<?php foreach ( $lab_scores as $lab_label => $lab_value ) : ?>
								<div class="ty-pdp-lab__row">
									<span><?php echo esc_html( $lab_label ); ?></span>
									<strong><?php echo esc_html( $lab_value ); ?> / 10</strong>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( comments_open( $prod_id ) ) : ?>
					<div class="ty-pdp-rform" id="ty-pdp-review-form" hidden>
						<?php
						$pdp_rating_field = '';
						if ( wc_review_ratings_enabled() ) {
							$pdp_rating_field  = '<div class="comment-form-rating"><label for="rating">Đánh giá của bạn <span class="required">*</span></label><select name="rating" id="rating" required>';
							$pdp_rating_field .= '<option value="">Chọn số sao…</option><option value="5">5 – Tuyệt vời</option><option value="4">4 – Rất tốt</option><option value="3">3 – Ổn</option><option value="2">2 – Chưa tốt</option><option value="1">1 – Tệ</option></select></div>';
						}
						comment_form(
							array(
								'title_reply'          => 'Chia sẻ trải nghiệm của bạn',
								'title_reply_before'   => '<h3 id="reply-title" class="ty-pdp-rform__title">',
								'title_reply_after'    => '</h3>',
								'comment_notes_before' => '',
								'comment_notes_after'  => '',
								'label_submit'         => 'Gửi đánh giá',
								'logged_in_as'         => '',
								'comment_field'        => $pdp_rating_field . '<p class="comment-form-comment"><label for="comment">Nội dung đánh giá <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="5" maxlength="65525" required></textarea></p>',
							),
							$prod_id
						);
						?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $stats['gallery'] ) ) : ?>
					<!-- Thư viện ảnh thực tế từ cộng đồng (Figma 32:412) -->
					<div class="ty-pdp-community">
						<div class="ty-pdp-community__head">
							<span class="ty-pdp-community__title"><?php typee_the_icon( 'photo_camera', 16 ); ?> Thư viện ảnh &amp; video thực tế từ cộng đồng (<?php echo (int) $stats['image_total']; ?> góc chụp)</span>
							<a href="<?php echo esc_url( $rv_url( array( 'pdp_rf' => 'images', 'pdp_rs' => 'newest', 'pdp_rp' => 1 ) ) ); ?>">Xem tất cả ảnh (<?php echo (int) $stats['image_total']; ?>) →</a>
						</div>
						<div class="ty-pdp-community__grid">
							<?php foreach ( $stats['gallery'] as $aid ) : ?>
								<?php
								$c_thumb = wp_get_attachment_image_url( $aid, 'medium' );
								$c_full  = wp_get_attachment_image_url( $aid, 'full' );
								if ( ! $c_thumb ) {
									continue;
								}
								?>
								<a class="ty-pdp-community__item" href="<?php echo esc_url( $c_full ? $c_full : $c_thumb ); ?>" target="_blank" rel="noopener">
									<img src="<?php echo esc_url( $c_thumb ); ?>" alt="Ảnh thực tế từ khách hàng" loading="lazy" decoding="async" />
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<!-- Bộ lọc & sắp xếp (Figma 32:449) -->
				<div class="ty-pdp-rfilter">
					<div class="ty-pdp-rfilter__chips" role="group" aria-label="Lọc đánh giá">
						<?php
						$pdp_filters = array(
							'images' => array( 'label' => 'Có hình ảnh & video', 'n' => $stats['with_images'] ),
							'all'    => array( 'label' => 'Tất cả đánh giá', 'n' => $stats['total'] ),
							'5'      => array( 'label' => '5 sao', 'n' => $stats['dist'][5] ),
							'4'      => array( 'label' => '4 sao', 'n' => $stats['dist'][4] ),
							'3'      => array( 'label' => '3 sao', 'n' => $stats['dist'][3] ),
						);
						foreach ( $pdp_filters as $fkey => $fdata ) :
							$is_on = ( $rf === (string) $fkey );
							?>
							<a class="ty-pdp-fchip<?php echo $is_on ? ' is-on' : ''; ?>" href="<?php echo esc_url( $rv_url( array( 'pdp_rf' => $fkey, 'pdp_rs' => $rs, 'pdp_rp' => 1 ) ) ); ?>" <?php echo $is_on ? 'aria-current="true"' : ''; ?>>
								<?php echo esc_html( $fdata['label'] . ' (' . number_format_i18n( $fdata['n'] ) . ')' ); ?>
							</a>
						<?php endforeach; ?>
					</div>
					<label class="ty-pdp-rsort">
						<span>Sắp xếp:</span>
						<select data-pdp-rsort data-base="<?php echo esc_url( add_query_arg( array( 'pdp_rf' => $rf ), $rv_base_url ) ); ?>">
							<option value="newest" <?php selected( $rs, 'newest' ); ?>>Mới nhất</option>
							<option value="images" <?php selected( $rs, 'images' ); ?>>Có hình ảnh trước</option>
							<option value="highest" <?php selected( $rs, 'highest' ); ?>>Đánh giá cao nhất</option>
						</select>
					</label>
				</div>

				<!-- Danh sách đánh giá (Figma 32:472) -->
				<?php if ( empty( $rv['items'] ) ) : ?>
					<p class="ty-pdp-empty">Chưa có đánh giá nào phù hợp với bộ lọc này.</p>
				<?php else : ?>
					<div class="ty-pdp-rlist">
						<?php foreach ( $rv['items'] as $row ) : ?>
							<?php
							$c       = $row['comment'];
							$av_cls  = array( 'is-a', 'is-b', 'is-c' )[ (int) $c->comment_ID % 3 ];
							$variant = (string) get_comment_meta( $c->comment_ID, 'typee_variant', true );
							$helpful = (int) get_comment_meta( $c->comment_ID, 'typee_helpful', true );
							?>
							<article class="ty-pdp-rcard" id="comment-<?php echo (int) $c->comment_ID; ?>">
								<header class="ty-pdp-rcard__head">
									<div class="ty-pdp-rcard__who">
										<span class="ty-pdp-avatar <?php echo esc_attr( $av_cls ); ?>" aria-hidden="true"><?php echo esc_html( typee_single_initials( $c->comment_author ) ); ?></span>
										<div>
											<div class="ty-pdp-rcard__name">
												<strong><?php echo esc_html( $c->comment_author ); ?></strong>
												<?php if ( 1 === (int) get_comment_meta( $c->comment_ID, 'verified', true ) ) : ?>
													<span class="ty-pdp-verified"><?php typee_the_icon( 'check_circle', 12 ); ?> Đã mua tại TYPEE Studio</span>
												<?php endif; ?>
											</div>
											<div class="ty-pdp-rcard__sub">
												<?php if ( '' !== $variant ) : ?>
													<span>Phân loại: <strong><?php echo esc_html( $variant ); ?></strong></span>
													<span aria-hidden="true">•</span>
												<?php endif; ?>
												<span><?php echo esc_html( sprintf( '%s trước', human_time_diff( strtotime( $c->comment_date_gmt ), time() ) ) ); ?></span>
											</div>
										</div>
									</div>
									<span class="ty-pdp-stars is-sm" aria-label="<?php echo esc_attr( $row['rating'] . ' trên 5 sao' ); ?>">
										<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
											<?php typee_the_icon( 'star', 14, $i <= $row['rating'] ? 'is-on' : 'is-off' ); ?>
										<?php endfor; ?>
									</span>
								</header>

								<div class="ty-pdp-rcard__body">
									<?php echo wp_kses_post( wpautop( $c->comment_content ) ); ?>
								</div>

								<?php if ( ! empty( $row['images'] ) ) : ?>
									<div class="ty-pdp-rcard__photos">
										<?php foreach ( array_slice( $row['images'], 0, 4 ) as $aid ) : ?>
											<?php
											$p_thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
											$p_full  = wp_get_attachment_image_url( $aid, 'full' );
											if ( ! $p_thumb ) {
												continue;
											}
											?>
											<a class="ty-pdp-rcard__photo" href="<?php echo esc_url( $p_full ? $p_full : $p_thumb ); ?>" target="_blank" rel="noopener">
												<img src="<?php echo esc_url( $p_thumb ); ?>" alt="Ảnh đánh giá của khách hàng" loading="lazy" decoding="async" />
											</a>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>

								<footer class="ty-pdp-rcard__foot">
									<span>Đánh giá được chia sẻ từ khách hàng đã trải nghiệm thực tế</span>
									<?php if ( $helpful > 0 ) : ?>
										<span class="ty-pdp-rcard__helpful"><?php echo esc_html( sprintf( 'Hữu ích (%d)', $helpful ) ); ?></span>
									<?php endif; ?>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>

					<?php if ( $rv['pages'] > 1 ) : ?>
						<!-- Phân trang (Figma 32:613) -->
						<nav class="ty-pdp-pager" aria-label="Phân trang đánh giá">
							<p>
								<?php
								$from = ( $rv['page'] - 1 ) * $rv_per_page + 1;
								$to   = min( $rv['total'], $rv['page'] * $rv_per_page );
								echo esc_html(
									sprintf(
										'Đang hiển thị %1$s - %2$s trong số %3$s đánh giá (Trang %4$s / %5$s)',
										number_format_i18n( $from ),
										number_format_i18n( $to ),
										number_format_i18n( $rv['total'] ),
										number_format_i18n( $rv['page'] ),
										number_format_i18n( $rv['pages'] )
									)
								);
								?>
							</p>
							<div class="ty-pdp-pager__nav">
								<?php if ( $rv['page'] > 1 ) : ?>
									<a class="ty-pdp-pager__btn" href="<?php echo esc_url( $rv_url( array( 'pdp_rf' => $rf, 'pdp_rs' => $rs, 'pdp_rp' => $rv['page'] - 1 ) ) ); ?>" aria-label="Trang trước">‹</a>
								<?php else : ?>
									<span class="ty-pdp-pager__btn is-disabled" aria-hidden="true">‹</span>
								<?php endif; ?>
								<?php for ( $pg = max( 1, $rv['page'] - 2 ); $pg <= min( $rv['pages'], $rv['page'] + 2 ); $pg++ ) : ?>
									<a class="ty-pdp-pager__btn<?php echo $pg === $rv['page'] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $rv_url( array( 'pdp_rf' => $rf, 'pdp_rs' => $rs, 'pdp_rp' => $pg ) ) ); ?>" <?php echo $pg === $rv['page'] ? 'aria-current="page"' : ''; ?>><?php echo (int) $pg; ?></a>
								<?php endfor; ?>
								<?php if ( $rv['page'] < $rv['pages'] ) : ?>
									<a class="ty-pdp-pager__btn" href="<?php echo esc_url( $rv_url( array( 'pdp_rf' => $rf, 'pdp_rs' => $rs, 'pdp_rp' => $rv['page'] + 1 ) ) ); ?>" aria-label="Trang kế tiếp">›</a>
								<?php else : ?>
									<span class="ty-pdp-pager__btn is-disabled" aria-hidden="true">›</span>
								<?php endif; ?>
							</div>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<!-- TAB 4: BẢO HÀNH & HỖ TRỢ -->
			<div class="ty-pdp-panel ty-tabpanel" role="tabpanel" id="tab-warranty" aria-labelledby="tab-btn-warranty" hidden>
				<div class="ty-pdp-panel__head">
					<h2>Chính Sách Bảo Hành e-RMA &amp; Hỗ Trợ Kỹ Thuật</h2>
					<p>Quy trình kiểm định KCS và bảo hành điện tử theo số điện thoại đặt hàng.</p>
				</div>
				<div class="ty-pdp-wgrid">
					<div class="ty-pdp-wcard">
						<strong>Bảo hành 12 tháng chính hãng</strong>
						<p>Áp dụng cho khung Kit CNC, mạch PCB hotswap và pin. Đổi mới 1-đổi-1 trong 7 ngày đầu nếu phát sinh lỗi từ nhà sản xuất.</p>
					</div>
					<div class="ty-pdp-wcard">
						<strong>Kích hoạt e-RMA tự động</strong>
						<p>Không cần giữ giấy bảo hành — hệ thống lưu theo số điện thoại đặt hàng và mã SKU. Tra cứu tại <a href="<?php echo esc_url( typee_url( 'tracking' ) ); ?>">trang tra cứu đơn hàng / RMA</a>.</p>
					</div>
					<div class="ty-pdp-wcard">
						<strong>Hỗ trợ QMK/VIA &amp; Modding Lab</strong>
						<p>Kỹ thuật viên TYPEE hỗ trợ cài đặt keymap JSON/VIA, hướng dẫn lube switch và cân wire stab qua Hotline <?php echo esc_html( typee_copy( 'hotline' ) ); ?>.</p>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- 4. BUNDLE: THƯỜNG ĐƯỢC MUA CÙNG (Figma 32:633) -->
	<?php if ( ! empty( $bundle_rows ) ) : ?>
		<section class="ty-pdp-bundle" aria-labelledby="ty-pdp-bundle-title">
			<div class="ty-container">
				<div class="ty-pdp-bundle__head">
					<span class="ty-pdp-eyebrow">Ecosystem match bundle</span>
					<h2 id="ty-pdp-bundle-title">Thường Được Mua Cùng (Combo Đầy Đủ Tối Ưu)</h2>
					<p>
						<?php
						echo esc_html(
							$bundle_save > 0
								? sprintf( 'Tiết kiệm thêm %s khi mua trọn bộ các sản phẩm đồng bộ.', typee_money( $bundle_save ) )
								: 'Mua cùng các linh kiện đồng bộ để có một bộ hoàn chỉnh.'
						);
						?>
					</p>
				</div>

				<div class="ty-pdp-bundle__card">
					<ul class="ty-pdp-bundle__items">
						<?php foreach ( $bundle_rows as $bi => $brow ) : ?>
							<?php
							$bp_obj  = $brow['product'];
							$bp_kick = $brow['is_current'] ? 'Sản phẩm này' : '';
							if ( ! $brow['is_current'] ) {
								$bp_terms = wp_get_post_terms( $bp_obj->get_id(), 'product_cat' );
								$bp_kick  = ( ! is_wp_error( $bp_terms ) && ! empty( $bp_terms ) ) ? $bp_terms[0]->name : 'Sản phẩm kèm';
							}
							?>
							<?php if ( $bi > 0 ) : ?>
								<li class="ty-pdp-bundle__plus" aria-hidden="true"><?php typee_the_icon( 'add', 14 ); ?></li>
							<?php endif; ?>
							<li class="ty-pdp-bundle__item<?php echo $brow['is_current'] ? ' is-current' : ''; ?>">
								<a class="ty-pdp-bundle__thumb" href="<?php echo esc_url( get_permalink( $bp_obj->get_id() ) ); ?>">
									<?php echo wp_kses_post( $bp_obj->get_image( 'woocommerce_gallery_thumbnail', array( 'loading' => 'lazy', 'alt' => $bp_obj->get_name() ) ) ); ?>
								</a>
								<div class="ty-pdp-bundle__info">
									<span class="ty-pdp-bundle__kick"><?php echo esc_html( mb_strtoupper( $bp_kick, 'UTF-8' ) ); ?></span>
									<a class="ty-pdp-bundle__name" href="<?php echo esc_url( get_permalink( $bp_obj->get_id() ) ); ?>"><?php echo esc_html( wp_trim_words( $bp_obj->get_name(), 5, '…' ) ); ?></a>
									<strong class="ty-pdp-bundle__price"><?php echo esc_html( typee_money( $brow['price'] ) ); ?></strong>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>

					<div class="ty-pdp-bundle__buy">
						<span class="ty-pdp-bundle__label">Giá trọn bộ <?php echo (int) count( $bundle_rows ); ?> món:</span>
						<div class="ty-pdp-bundle__prices">
							<strong><?php echo esc_html( typee_money( $bundle_total ) ); ?></strong>
							<?php if ( $bundle_save > 0 ) : ?>
								<del><?php echo esc_html( typee_money( $bundle_list ) ); ?></del>
							<?php endif; ?>
						</div>
						<?php if ( $bundle_save > 0 ) : ?>
							<span class="ty-pdp-bundle__save">Tiết kiệm thêm <?php echo esc_html( typee_money( $bundle_save ) ); ?></span>
						<?php endif; ?>
						<button
							type="button"
							class="ty-pdp-bundle__btn"
							data-pdp-bundle-add
							data-ids="<?php echo esc_attr( implode( ',', $bundle_ids ) ); ?>"
							<?php echo empty( $bundle_ids ) ? 'disabled' : ''; ?>
						>
							<?php typee_the_icon( 'add_shopping_cart', 16 ); ?>
							<span>THÊM TRỌN BỘ VÀO GIỎ</span>
						</button>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 5. SẢN PHẨM LIÊN QUAN -->
	<?php if ( ! empty( $related ) ) : ?>
		<section class="ty-pdp-related">
			<div class="ty-container">
				<div class="ty-pdp-related__head">
					<h2>Sản Phẩm Liên Quan</h2>
					<a class="ty-pdp-related__link" href="<?php echo esc_url( $primary_cat ? get_term_link( $primary_cat ) : typee_url( 'catalog' ) ); ?>">
						<span>Xem tất cả</span>
						<?php typee_the_icon( 'arrow_forward', 15 ); ?>
					</a>
				</div>
				<div class="ty-grid-4">
					<?php foreach ( $related as $rel_prod ) : ?>
						<?php get_template_part( 'template-parts/product/card', null, array( 'product' => $rel_prod ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- LIGHTBOX (phóng to ảnh) -->
	<div class="ty-pdp-lightbox" id="ty-pdp-lightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh phóng to" hidden>
		<button type="button" class="ty-pdp-lb__close" data-lb-close aria-label="Đóng ảnh"><?php typee_the_icon( 'close', 22 ); ?></button>
		<?php if ( count( $gallery ) > 1 ) : ?>
			<button type="button" class="ty-pdp-lb__nav is-prev" data-lb-prev aria-label="Ảnh trước"><?php typee_the_icon( 'chevron_left', 26 ); ?></button>
			<button type="button" class="ty-pdp-lb__nav is-next" data-lb-next aria-label="Ảnh kế tiếp"><?php typee_the_icon( 'chevron_right', 26 ); ?></button>
		<?php endif; ?>
		<figure class="ty-pdp-lb__figure">
			<img src="" alt="" data-lb-img />
			<figcaption data-lb-caption></figcaption>
		</figure>
	</div>

	<!-- THANH MUA NHANH TRÊN MOBILE (<= 767px) -->
	<?php if ( ! $is_out ) : ?>
		<div class="ty-pdp-sticky" data-pdp-sticky>
			<div class="ty-pdp-sticky__price">
				<span>Giá bán</span>
				<strong data-pdp-sticky-price><?php echo esc_html( $price_now > 0 ? typee_money( $price_now ) : 'Liên hệ' ); ?></strong>
			</div>
			<div class="ty-pdp-sticky__actions">
				<button type="button" class="ty-pdp-sticky__add" data-pdp-sticky-add>Thêm vào giỏ</button>
				<button type="button" class="ty-pdp-sticky__buy" data-pdp-sticky-buy>Mua ngay</button>
			</div>
		</div>
	<?php endif; ?>
</div>
<?php
do_action( 'woocommerce_after_single_product' );

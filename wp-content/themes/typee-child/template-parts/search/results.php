<?php
/**
 * Trang Kết Quả Tìm Kiếm – Figma 32:6866 (Search Results).
 * Dùng cho `/search/?q=<từ khóa>` (templates/search.php) và `/?s=<từ khóa>&post_type=product` (search.php).
 * Ba tab: product (mặc định) · guide (cẩm nang) · all (tất cả). Mọi class mang tiền tố `.typee-search-*`.
 * Thẻ sản phẩm dùng chung: template-parts/product/card.php (không chỉnh trong module này).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/* ---------- 1. THAM SỐ URL (chỉ đọc, không ghi dữ liệu nên không cần nonce) ---------- */
$keyword     = typee_search_get_keyword();
$tab_raw     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
$tab         = in_array( $tab_raw, array( 'all', 'product', 'guide' ), true ) ? $tab_raw : 'product';
$is_guide    = 'guide' === $tab;
$active_cat  = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$price_range = isset( $_GET['price_range'] ) ? sanitize_text_field( wp_unslash( $_GET['price_range'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$instock     = ! empty( $_GET['instock'] ); // phpcs:ignore WordPress.Security.NonceVerification
$via         = ! empty( $_GET['via'] ); // phpcs:ignore WordPress.Security.NonceVerification
$orderby     = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'relevance'; // phpcs:ignore WordPress.Security.NonceVerification
$paged       = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : max( 1, (int) get_query_var( 'paged' ) ); // phpcs:ignore WordPress.Security.NonceVerification

$per_page       = 12;
$guide_per_page = 6;
$search_base    = typee_url( 'search' );
$trending_kws   = typee_search_trending_keywords();

/* ---------- 2. TRUY VẤN ---------- */
$result = typee_search_run_query(
	$keyword,
	array(
		'cat'         => $active_cat,
		'price_range' => $price_range,
		'instock'     => $instock,
		'via'         => $via,
		'orderby'     => $orderby,
		'paged'       => $paged,
		'per_page'    => $per_page,
	)
);

/** @var WP_Query $query */
$query         = $result['query'];
$product_total = count( $result['all_ids'] );
$cat_counts    = $result['cat_counts'];
$instock_count = (int) $result['instock_count'];
$suggestions   = '' !== $keyword ? typee_search_suggestions( $result['all_ids'] ) : array();

$guide_query = null;
$guide_total = 0;
if ( '' !== $keyword ) {
	if ( $is_guide ) {
		$guide_query = typee_search_run_guides( $keyword, $paged, $guide_per_page );
	} else {
		$guide_query = typee_search_run_guides( $keyword, 1, 'all' === $tab ? 6 : 2 );
	}
	$guide_total = $guide_query ? (int) $guide_query->found_posts : 0;
}

$total_all    = $product_total + $guide_total;
$current_total = $is_guide ? $guide_total : ( 'all' === $tab ? $total_all : $product_total );

$has_products    = '' !== $keyword && ! $is_guide && $query->post_count > 0;
$has_guides_main = '' !== $keyword && $is_guide && $guide_query && $guide_query->post_count > 0;
$show_empty      = '' === $keyword || ( ! $has_products && ! $has_guides_main && ! ( 'all' === $tab && $guide_total > 0 ) );
$show_related    = '' !== $keyword && ! $is_guide && $guide_total > 0 && $guide_query && $guide_query->post_count > 0;

// Phân trang theo tab đang xem.
if ( '' === $keyword ) {
	$pagin_max = 0;
} elseif ( $is_guide ) {
	$pagin_max = $guide_query ? (int) $guide_query->max_num_pages : 0;
} else {
	$pagin_max = (int) $query->max_num_pages;
}

$is_all_filters = ! $instock && ! $via && '' === $price_range && '' === $active_cat;

/* ---------- 3. HELPER URL (giữ nguyên từ khóa, tab và bộ lọc) ---------- */
$url_params = function ( $overrides = array() ) use ( $keyword, $tab, $active_cat, $price_range, $instock, $via, $orderby ) {
	$params = array(
		'q'           => $keyword,
		'tab'         => 'product' !== $tab ? $tab : '',
		'cat'         => $active_cat,
		'price_range' => $price_range,
		'instock'     => $instock ? '1' : '',
		'via'         => $via ? '1' : '',
		'orderby'     => 'relevance' !== $orderby ? $orderby : '',
	);
	foreach ( $overrides as $key => $value ) {
		$params[ $key ] = $value;
	}
	return array_filter(
		$params,
		static function ( $v ) {
			return '' !== $v && null !== $v;
		}
	);
};

$build_url = function ( $overrides = array() ) use ( $search_base, $url_params ) {
	return add_query_arg( $url_params( $overrides ), $search_base );
};

$hidden_fields = function ( $skip = array() ) use ( $url_params ) {
	foreach ( $url_params() as $name => $value ) {
		if ( in_array( $name, $skip, true ) ) {
			continue;
		}
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
	}
};

$render_pagin = function ( $max_pages, $current ) use ( $search_base, $url_params ) {
	if ( $max_pages < 2 ) {
		return;
	}
	echo '<nav class="typee-search-pagin" aria-label="Phân trang kết quả tìm kiếm">';
	echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput
		array(
			'base'      => $search_base . '%_%',
			'format'    => '?paged=%#%',
			'add_args'  => $url_params(),
			'current'   => $current,
			'total'     => $max_pages,
			'prev_text' => typee_search_icon( 'chevron_left', 16 ) . '<span class="ty-sr">Trang trước</span>',
			'next_text' => typee_search_icon( 'chevron_right', 16 ) . '<span class="ty-sr">Trang sau</span>',
			'type'      => 'list',
		)
	);
	echo '</nav>';
};

$render_guide = function ( $post ) {
	$cats   = get_the_category( $post->ID );
	$cat    = $cats ? $cats[0]->name : '';
	$tags   = get_the_tags( $post->ID );
	$kicker = $tags ? $tags[0]->name : $cat;
	$mins   = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( $post->post_content ) ) / 200 ) );
	?>
	<article class="typee-search-guide">
		<div class="typee-search-guide__meta">
			<?php if ( $kicker ) : ?>
				<span class="typee-search-guide__kicker"><?php echo esc_html( mb_strtoupper( $kicker ) ); ?></span>
			<?php endif; ?>
			<span class="typee-search-guide__time">
				<?php typee_the_icon( 'schedule', 14 ); ?>
				<?php echo esc_html( sprintf( '%d phút đọc', $mins ) ); ?>
			</span>
		</div>
		<h3 class="typee-search-guide__title">
			<a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a>
		</h3>
	</article>
	<?php
};
?>
<div class="typee-search-page" data-typee-search-page>

	<!-- 1. DẢI TIÊU ĐỀ: breadcrumb, ô tìm kiếm, số kết quả, gợi ý, tab (Figma 32:6867 – 32:6915) -->
	<section class="typee-search-hero">
		<div class="ty-container typee-search-hero__inner">
			<?php typee_breadcrumb( array( array( 'Kết quả tìm kiếm' ) ) ); ?>

			<h1 class="ty-sr"><?php echo esc_html( '' !== $keyword ? 'Kết quả tìm kiếm: ' . $keyword : 'Tìm kiếm linh kiện và bàn phím cơ' ); ?></h1>

			<form class="typee-search-bar" role="search" method="get" action="<?php echo esc_url( $search_base ); ?>">
				<label class="ty-sr" for="typee-search-page-input">Tìm kiếm sản phẩm và cẩm nang</label>
				<span class="typee-search-bar__icon" aria-hidden="true"><?php typee_the_icon( 'search', 18 ); ?></span>
				<input
					id="typee-search-page-input"
					class="typee-search-bar__input"
					type="search"
					name="q"
					value="<?php echo esc_attr( $keyword ); ?>"
					placeholder="Tìm tên Kit, Switch, Keycap hoặc mã SKU..."
					autocomplete="off"
				/>
				<button type="button" class="typee-search-bar__clear" data-typee-search-clear aria-label="Xóa từ khóa" <?php echo '' === $keyword ? 'hidden' : ''; ?>>
					<?php typee_the_icon( 'close', 14 ); ?>
				</button>
				<button type="submit" class="typee-search-bar__submit">Tìm kiếm</button>
			</form>

			<div class="typee-search-meta">
				<?php if ( '' !== $keyword ) : ?>
					<p class="typee-search-count">
						Tìm thấy <strong class="typee-search-count__num"><?php echo (int) $current_total; ?></strong> kết quả cho từ khóa
						<strong>&ldquo;<?php echo esc_html( $keyword ); ?>&rdquo;</strong>
					</p>
					<?php if ( ! empty( $suggestions ) ) : ?>
						<div class="typee-search-suggest">
							<span class="typee-search-suggest__label">Gợi ý tìm kiếm:</span>
							<ul>
								<?php foreach ( $suggestions as $s ) : ?>
									<li><a href="<?php echo esc_url( add_query_arg( 'q', $s, $search_base ) ); ?>"><?php echo esc_html( $s ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				<?php else : ?>
					<p class="typee-search-count">Nhập tên sản phẩm, mã SKU hoặc chủ đề cẩm nang để bắt đầu tìm kiếm.</p>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $keyword ) : ?>
				<nav class="typee-search-tabs" aria-label="Loại kết quả">
					<a class="typee-search-tab<?php echo 'all' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'tab' => 'all', 'paged' => '' ) ) ); ?>"<?php echo 'all' === $tab ? ' aria-current="page"' : ''; ?>>
						Tất cả kết quả <span class="typee-search-tab__count">(<?php echo (int) $total_all; ?>)</span>
					</a>
					<a class="typee-search-tab<?php echo 'product' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'tab' => 'product', 'paged' => '' ) ) ); ?>"<?php echo 'product' === $tab ? ' aria-current="page"' : ''; ?>>
						Sản phẩm &amp; Linh kiện <span class="typee-search-tab__count">(<?php echo (int) $product_total; ?>)</span>
					</a>
					<a class="typee-search-tab<?php echo $is_guide ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'tab' => 'guide', 'paged' => '' ) ) ); ?>"<?php echo $is_guide ? ' aria-current="page"' : ''; ?>>
						Cẩm nang Modding <span class="typee-search-tab__count">(<?php echo (int) $guide_total; ?>)</span>
					</a>
				</nav>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( '' !== $keyword && ! $is_guide ) : ?>
		<!-- 2. CHIP LỌC NHANH + DANH MỤC + SẮP XẾP (Figma 32:6931 – 32:6944) -->
		<section class="typee-search-filters" aria-label="Bộ lọc và sắp xếp kết quả">
			<div class="ty-container typee-search-filters__inner">
				<div class="typee-search-chips" role="group" aria-label="Lọc nhanh">
					<a class="typee-search-chip<?php echo $is_all_filters ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'instock' => '', 'via' => '', 'price_range' => '', 'cat' => '', 'paged' => '' ) ) ); ?>">Tất cả</a>
					<a class="typee-search-chip<?php echo $instock ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'instock' => $instock ? '' : '1', 'paged' => '' ) ) ); ?>">Còn hàng tại HN/HCM</a>
					<a class="typee-search-chip<?php echo $via ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'via' => $via ? '' : '1', 'paged' => '' ) ) ); ?>">Hỗ trợ VIA/QMK</a>
					<a class="typee-search-chip<?php echo 'under-2m5' === $price_range ? ' is-active' : ''; ?>" href="<?php echo esc_url( $build_url( array( 'price_range' => 'under-2m5' === $price_range ? '' : 'under-2m5', 'paged' => '' ) ) ); ?>">Dưới 2.500.000₫</a>
				</div>

				<div class="typee-search-filters__right">
					<?php if ( ! empty( $cat_counts ) ) : ?>
						<form class="typee-search-filterform" method="get" action="<?php echo esc_url( $search_base ); ?>">
							<?php $hidden_fields( array( 'cat' ) ); ?>
							<label class="typee-search-filterform__label" for="typee-search-cat">Danh mục:</label>
							<span class="typee-search-select-wrap">
								<select id="typee-search-cat" name="cat" class="typee-search-select" data-typee-search-autosubmit>
									<option value="">Tất cả danh mục</option>
									<?php foreach ( $cat_counts as $slug => $cinfo ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $active_cat, $slug ); ?>><?php echo esc_html( $cinfo['name'] . ' (' . $cinfo['count'] . ')' ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="typee-search-select-wrap__icon" aria-hidden="true"><?php typee_the_icon( 'keyboard_arrow_down', 16 ); ?></span>
							</span>
						</form>
					<?php endif; ?>

					<form class="typee-search-sortform" method="get" action="<?php echo esc_url( $search_base ); ?>">
						<?php $hidden_fields( array( 'orderby' ) ); ?>
						<label class="typee-search-filterform__label" for="typee-search-orderby">Sắp xếp:</label>
						<span class="typee-search-select-wrap">
							<select id="typee-search-orderby" name="orderby" class="typee-search-select" data-typee-search-autosubmit>
								<option value="relevance" <?php selected( $orderby, 'relevance' ); ?>>Liên quan nhất</option>
								<option value="date" <?php selected( $orderby, 'date' ); ?>>Mới nhất</option>
								<option value="popularity" <?php selected( $orderby, 'popularity' ); ?>>Bán chạy nhất</option>
								<option value="price" <?php selected( $orderby, 'price' ); ?>>Giá thấp → cao</option>
								<option value="price-desc" <?php selected( $orderby, 'price-desc' ); ?>>Giá cao → thấp</option>
							</select>
							<span class="typee-search-select-wrap__icon" aria-hidden="true"><?php typee_the_icon( 'keyboard_arrow_down', 16 ); ?></span>
						</span>
					</form>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 3. LƯỚI KẾT QUẢ / EMPTY STATE -->
	<section class="typee-search-results">
		<div class="ty-container">
			<?php if ( $has_products ) : ?>
				<div class="typee-search-grid" data-typee-search-grid>
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						get_template_part( 'template-parts/product/card', null, array( 'product' => get_the_ID() ) );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php elseif ( $has_guides_main ) : ?>
				<div class="typee-search-guides typee-search-guides--grid">
					<?php
					foreach ( $guide_query->posts as $guide_post ) {
						$render_guide( $guide_post );
					}
					?>
				</div>
			<?php elseif ( $show_empty ) : ?>
				<section class="typee-search-empty">
					<img
						class="typee-search-empty__mascot"
						src="<?php echo esc_url( TYPEE_CHILD_URI . '/assets/images/logo-mascot.png' ); ?>"
						alt=""
						width="88"
						height="100"
						loading="lazy"
						decoding="async"
					/>
					<?php if ( '' !== $keyword ) : ?>
						<h2 class="typee-search-empty__title">Không tìm thấy kết quả khớp với &ldquo;<?php echo esc_html( $keyword ); ?>&rdquo;</h2>
						<p class="typee-search-empty__desc">
							Hãy kiểm tra lại chính tả, thử từ khóa ngắn gọn hơn (ví dụ: <strong>AKKO</strong>, <strong>Keycap</strong>, <strong>Switch</strong>) hoặc khám phá toàn bộ cửa hàng.
						</p>
					<?php else : ?>
						<h2 class="typee-search-empty__title">Bạn đang tìm kiếm bàn phím hay linh kiện nào?</h2>
						<p class="typee-search-empty__desc">Nhập tên sản phẩm hoặc mã SKU vào ô tìm kiếm phía trên để bắt đầu.</p>
						<div class="typee-search-empty__popular">
							<?php foreach ( typee_search_popular_keywords() as $kw ) : ?>
								<a class="typee-search-tag" href="<?php echo esc_url( add_query_arg( 'q', $kw, $search_base ) ); ?>"><?php echo esc_html( '#' . str_replace( ' ', '', $kw ) ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<form class="typee-search-retry" method="get" action="<?php echo esc_url( $search_base ); ?>">
						<label class="ty-sr" for="typee-search-retry-input">Tìm kiếm lại</label>
						<input id="typee-search-retry-input" class="typee-search-retry__input" type="search" name="q" value="<?php echo esc_attr( $keyword ); ?>" placeholder="Nhập tên Kit, Switch, Keycap hoặc mã SKU..." />
						<button type="submit" class="typee-search-retry__submit">Tìm kiếm</button>
					</form>

					<div class="typee-search-empty__actions">
						<?php if ( ! $is_all_filters ) : ?>
							<a class="typee-search-btn typee-search-btn--primary" href="<?php echo esc_url( $build_url( array( 'instock' => '', 'via' => '', 'price_range' => '', 'cat' => '', 'paged' => '' ) ) ); ?>">Bỏ bộ lọc phụ</a>
						<?php endif; ?>
						<a class="typee-search-btn typee-search-btn--soft" href="<?php echo esc_url( typee_url( 'catalog' ) ); ?>">Xem toàn bộ cửa hàng</a>
						<a class="typee-search-btn typee-search-btn--soft" href="<?php echo esc_url( typee_url( 'builder' ) ); ?>">Mở Custom Builder</a>
						<a class="typee-search-btn typee-search-btn--soft" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', typee_copy( 'hotline' ) ) ); ?>">
							<?php typee_the_icon( 'call', 15 ); ?>
							<span>Gọi TYPEE Lab</span>
						</a>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</section>

	<!-- 4. CẨM NANG LIÊN QUAN (Figma 32:6949 – 32:6964) -->
	<?php if ( $show_related ) : ?>
		<section class="typee-search-related" aria-labelledby="typee-search-related-title">
			<div class="ty-container">
				<header class="typee-search-related__head">
					<h2 id="typee-search-related-title" class="typee-search-related__title">Cẩm nang Modding liên quan</h2>
					<a class="typee-search-related__all" href="<?php echo esc_url( $build_url( array( 'tab' => 'guide', 'paged' => '' ) ) ); ?>">
						Xem tất cả <?php typee_the_icon( 'arrow_forward', 14 ); ?>
					</a>
				</header>
				<div class="typee-search-guides">
					<?php
					foreach ( $guide_query->posts as $guide_post ) {
						$render_guide( $guide_post );
					}
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 5. XU HƯỚNG TÌM KIẾM + PHÂN TRANG (Figma 32:6965 – 32:7012) -->
	<div class="ty-container typee-search-footbar">
		<div class="typee-search-trend">
			<span class="typee-search-trend__label">Xu hướng tìm kiếm:</span>
			<ul>
				<?php foreach ( $trending_kws as $kw ) : ?>
					<li>
						<a class="typee-search-trend__tag" href="<?php echo esc_url( add_query_arg( 'q', $kw, $search_base ) ); ?>"><?php echo esc_html( '#' . str_replace( ' ', '', $kw ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php $render_pagin( $pagin_max, $paged ); ?>
	</div>

</div>

<?php
/**
 * Tìm kiếm sản phẩm, cẩm nang & gợi ý Live Search – Figma 32:6866 (Trang kết quả tìm kiếm).
 *
 * - Tìm sản phẩm WooCommerce theo: Tên, Mã SKU (`_sku`), Tag & Danh mục (không quét mô tả để tránh khớp nhầm).
 * - Tìm cẩm nang (bài viết) theo tiêu đề, tóm tắt và nội dung cho tab "Cẩm nang Modding".
 * - Lọc phụ: danh mục, khoảng giá, còn hàng, hỗ trợ VIA/QMK, sắp xếp, phân trang.
 * - Tách biệt luồng `is_search()` để không ảnh hưởng trang Danh mục (`archive-product.php`) hay Header/Footer.
 * - Endpoint AJAX `typee_live_search` có xác thực Nonce (`typee_search_nonce`) cho Live Search Dropdown ở Header.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lấy từ khóa tìm kiếm sạch từ URL (`?q=` của trang ảo /search/ hoặc `?s=` chuẩn WordPress).
 */
function typee_search_get_keyword() {
	if ( isset( $_GET['q'] ) && '' !== trim( (string) $_GET['q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return sanitize_text_field( wp_unslash( $_GET['q'] ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	}
	if ( isset( $_GET['s'] ) && '' !== trim( (string) $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return sanitize_text_field( wp_unslash( $_GET['s'] ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	}
	return trim( (string) get_search_query( false ) );
}

/**
 * Tìm danh sách ID sản phẩm khớp với từ khóa (Tên, Mã SKU `_sku`, Tag, Danh mục).
 * Trả về mảng ID sắp xếp ưu tiên: khớp chính xác SKU / tiêu đề lên trước.
 *
 * @param string $keyword Từ khóa đã sanitize.
 * @return int[]
 */
function typee_search_find_product_ids( $keyword ) {
	$keyword = trim( (string) $keyword );
	if ( '' === $keyword ) {
		return array();
	}

	global $wpdb;
	$like = '%' . $wpdb->esc_like( $keyword ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT DISTINCT p.ID,
				CASE
					WHEN sku.meta_value = %s THEN 1
					WHEN p.post_title LIKE %s THEN 2
					WHEN sku.meta_value LIKE %s THEN 3
					ELSE 4
				END AS relevance
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} sku ON (sku.post_id = p.ID AND sku.meta_key = '_sku')
			LEFT JOIN {$wpdb->term_relationships} tr ON (tr.object_id = p.ID)
			LEFT JOIN {$wpdb->term_taxonomy} tt ON (tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy IN ('product_cat', 'product_tag'))
			LEFT JOIN {$wpdb->terms} t ON (t.term_id = tt.term_id)
			WHERE p.post_type = 'product'
				AND p.post_status = 'publish'
				AND (
					p.post_title LIKE %s
					OR sku.meta_value LIKE %s
					OR t.name LIKE %s
				)
			ORDER BY relevance ASC, p.post_date DESC
			LIMIT 500",
			$keyword,
			$like,
			$like,
			$like,
			$like,
			$like
		)
	);

	if ( empty( $rows ) ) {
		return array();
	}

	return array_values( array_unique( array_map( 'intval', wp_list_pluck( $rows, 'ID' ) ) ) );
}

/**
 * Giữ lại các ID sản phẩm có chứa một trong các thuật ngữ (ví dụ VIA, QMK) trong tiêu đề, tóm tắt hoặc mô tả.
 * Giữ nguyên thứ tự liên quan của danh sách đầu vào.
 *
 * @param int[]    $ids   Danh sách ID đầu vào.
 * @param string[] $terms Các thuật ngữ cần khớp (không phân biệt hoa thường).
 * @return int[]
 */
function typee_search_filter_ids_by_terms( $ids, $terms ) {
	$ids   = array_map( 'intval', (array) $ids );
	$terms = array_filter( array_map( 'trim', (array) $terms ) );
	if ( empty( $ids ) || empty( $terms ) ) {
		return $ids;
	}

	global $wpdb;
	$ids_sql = implode( ',', $ids );
	$conds   = array();
	$args    = array();
	foreach ( $terms as $term ) {
		$like    = '%' . $wpdb->esc_like( $term ) . '%';
		$conds[] = '(p.post_title LIKE %s OR p.post_excerpt LIKE %s OR p.post_content LIKE %s)';
		$args[]  = $like;
		$args[]  = $like;
		$args[]  = $like;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
	$rows = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p WHERE p.ID IN ({$ids_sql}) AND (" . implode( ' OR ', $conds ) . ')',
			$args
		)
	);

	return array_values( array_intersect( $ids, array_map( 'intval', (array) $rows ) ) );
}

/**
 * Truy vấn WP_Query cho trang kết quả tìm kiếm kèm lọc phụ (danh mục, khoảng giá, còn hàng, VIA/QMK, sắp xếp, phân trang).
 * Số đếm theo danh mục và số sản phẩm còn hàng được tính trên toàn bộ kết quả của từ khóa (chưa qua lọc phụ).
 *
 * @param string $keyword Từ khóa tìm kiếm.
 * @param array  $opts    Tuỳ chọn lọc { cat, price_range, instock, via, orderby, paged, per_page }.
 * @return array{query:WP_Query,all_ids:int[],cat_counts:array<string,array{name:string,count:int}>,instock_count:int}
 */
function typee_search_run_query( $keyword, $opts = array() ) {
	$all_ids  = typee_search_find_product_ids( $keyword );
	$cat      = isset( $opts['cat'] ) ? sanitize_title( $opts['cat'] ) : '';
	$prange   = isset( $opts['price_range'] ) ? sanitize_text_field( $opts['price_range'] ) : '';
	$instock  = ! empty( $opts['instock'] );
	$via      = ! empty( $opts['via'] );
	$orderby  = isset( $opts['orderby'] ) ? sanitize_text_field( $opts['orderby'] ) : 'relevance';
	$paged    = isset( $opts['paged'] ) ? max( 1, absint( $opts['paged'] ) ) : 1;
	$per_page = isset( $opts['per_page'] ) ? max( 1, absint( $opts['per_page'] ) ) : 12;

	$cat_counts    = array();
	$instock_count = 0;

	if ( ! empty( $all_ids ) ) {
		global $wpdb;
		$ids_sql = implode( ',', array_map( 'intval', $all_ids ) );

		// Đếm số kết quả khớp theo từng danh mục `product_cat`.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		$c_rows = $wpdb->get_results(
			"SELECT t.slug, t.name, COUNT(DISTINCT tr.object_id) AS cnt
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_cat'
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tr.object_id IN ({$ids_sql})
			GROUP BY t.slug, t.name
			ORDER BY cnt DESC"
		);
		foreach ( $c_rows as $cr ) {
			$cat_counts[ $cr->slug ] = array(
				'name'  => $cr->name,
				'count' => (int) $cr->cnt,
			);
		}

		// Đếm số sản phẩm sẵn hàng trong tập kết quả.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		$instock_count = (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta}
			WHERE post_id IN ({$ids_sql}) AND meta_key = '_stock_status' AND meta_value = 'instock'"
		);
	}

	// Chip "Hỗ trợ VIA/QMK": lọc theo nội dung sản phẩm, giữ thứ tự liên quan.
	$matched_ids = $via ? typee_search_filter_ids_by_terms( $all_ids, array( 'VIA', 'QMK' ) ) : $all_ids;

	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'post__in'       => ! empty( $matched_ids ) ? $matched_ids : array( 0 ),
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'meta_query'     => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog', 'exclude-from-search' ),
				'operator' => 'NOT IN',
			),
		),
	);

	if ( $cat ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cat,
		);
	}

	if ( $instock ) {
		$args['meta_query'][] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	}

	$price_map = array(
		'under-2m5'  => array( 0, 2500000 ),
		'under-500k' => array( 0, 500000 ),
		'500k-1m5'   => array( 500000, 1500000 ),
		'1m5-3m'     => array( 1500000, 3000000 ),
		'over-3m'    => array( 3000000, 999999999 ),
	);
	if ( isset( $price_map[ $prange ] ) ) {
		$args['meta_query'][] = array(
			'key'     => '_price',
			'value'   => $price_map[ $prange ],
			'compare' => 'BETWEEN',
			'type'    => 'NUMERIC',
		);
	}

	switch ( $orderby ) {
		case 'date':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'popularity':
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
			break;
		case 'price':
			$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array( 'meta_value_num' => 'ASC', 'date' => 'DESC' );
			break;
		case 'price-desc':
			$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
			break;
		case 'relevance':
		default:
			$args['orderby'] = 'post__in';
			break;
	}

	$query = new WP_Query( $args );

	return array(
		'query'         => $query,
		'all_ids'       => $all_ids,
		'cat_counts'    => $cat_counts,
		'instock_count' => $instock_count,
	);
}

/**
 * Truy vấn cẩm nang (bài viết) khớp từ khóa cho tab "Cẩm nang Modding" và khối "Cẩm nang liên quan".
 *
 * @param string $keyword  Từ khóa tìm kiếm.
 * @param int    $paged    Trang hiện tại.
 * @param int    $per_page Số bài mỗi trang.
 * @return WP_Query|null  Null khi không có từ khóa.
 */
function typee_search_run_guides( $keyword, $paged = 1, $per_page = 6 ) {
	$keyword = trim( (string) $keyword );
	if ( '' === $keyword ) {
		return null;
	}

	return new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			's'              => $keyword,
			'posts_per_page' => max( 1, absint( $per_page ) ),
			'paged'          => max( 1, absint( $paged ) ),
			'orderby'        => 'relevance',
			'ignore_sticky_posts' => true,
		)
	);
}

/**
 * Gợi ý "Gợi ý tìm kiếm": tên ngắn của các sản phẩm khớp nhất (lấy từ kết quả, không dùng dữ liệu cứng).
 *
 * @param int[] $ids   Danh sách ID sản phẩm đã sắp xếp theo độ liên quan.
 * @param int   $limit Số gợi ý tối đa.
 * @return string[]
 */
function typee_search_suggestions( $ids, $limit = 5 ) {
	$out = array();
	foreach ( array_slice( (array) $ids, 0, 12 ) as $pid ) {
		$title = get_the_title( (int) $pid );
		if ( '' === $title ) {
			continue;
		}
		$out[] = wp_trim_words( $title, 4, '' );
	}
	$out = array_values( array_unique( array_filter( $out ) ) );
	return apply_filters( 'typee_search_suggestions', array_slice( $out, 0, (int) $limit ), $ids );
}

/**
 * Từ khóa phổ biến để hiển thị gợi ý khi tìm kiếm hoặc khi không có kết quả.
 *
 * @return string[]
 */
function typee_search_popular_keywords() {
	return apply_filters(
		'typee_search_popular_keywords',
		array( 'AKKO', 'Keycap Cherry', 'Switch Linear', 'Kit 75%', 'Gasket', 'PBT' )
	);
}

/**
 * Các từ khóa "Xu hướng tìm kiếm" dưới trang kết quả.
 *
 * @return string[]
 */
function typee_search_trending_keywords() {
	return apply_filters(
		'typee_search_trending_keywords',
		array( 'Rainy75 Pro', 'QK75N', 'Switch Linear', 'Krytox 205g0', 'Keycap PBT', 'Cân wire stab', 'Custom Builder' )
	);
}

/**
 * Chuỗi HTML của một icon theme (để truyền vào tham số text của paginate_links).
 *
 * @param string $name Tên icon trong assets/icons.
 * @param int    $size Kích thước px.
 * @return string
 */
function typee_search_icon( $name, $size = 16 ) {
	ob_start();
	typee_the_icon( $name, $size );
	return (string) ob_get_clean();
}

/**
 * AJAX: Gợi ý tìm kiếm nhanh (Live Search Dropdown ở Header – Figma 82:2423).
 * Giới hạn tối đa 5 sản phẩm phù hợp nhất + tổng số kết quả.
 */
function typee_ajax_live_search() {
	check_ajax_referer( 'typee_search_nonce', 'nonce' );

	$keyword = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$keyword = trim( $keyword );

	if ( mb_strlen( $keyword, 'UTF-8' ) < 1 ) {
		wp_send_json_success(
			array(
				'keyword' => '',
				'total'   => 0,
				'items'   => array(),
				'popular' => typee_search_popular_keywords(),
				'allUrl'  => typee_url( 'search' ),
			)
		);
	}

	$ids   = typee_search_find_product_ids( $keyword );
	$total = count( $ids );
	$top5  = array_slice( $ids, 0, 5 );
	$items = array();

	foreach ( $top5 as $pid ) {
		$product = wc_get_product( $pid );
		if ( ! $product || ! $product->is_visible() ) {
			continue;
		}
		$img_id  = $product->get_image_id();
		$thumb   = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
		$cats    = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) );
		$cat_lbl = ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? $cats[0] : 'Sản phẩm';
		$stock   = typee_stock_label( $product );

		$now = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product ) );
		$reg = 0;
		if ( $product->is_on_sale() ) {
			$reg = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_regular_price( 'min', true ) : wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) );
		}

		$items[] = array(
			'id'          => $pid,
			'name'        => $product->get_name(),
			'url'         => $product->get_permalink(),
			'thumb'       => $thumb,
			'sku'         => $product->get_sku(),
			'category'    => $cat_lbl,
			'stockText'   => $stock['text'],
			'stockState'  => $stock['state'],
			'priceText'   => $now > 0 ? typee_money( $now ) : 'Liên hệ',
			'regularText' => ( $reg > $now ) ? typee_money( $reg ) : '',
		);
	}

	// add_query_arg tự mã hóa giá trị: truyền chuỗi thô để tránh mã hóa kép.
	$all_url = add_query_arg( 'q', $keyword, typee_url( 'search' ) );

	wp_send_json_success(
		array(
			'keyword' => $keyword,
			'total'   => $total,
			'items'   => $items,
			'popular' => typee_search_popular_keywords(),
			'allUrl'  => $all_url,
		)
	);
}
add_action( 'wp_ajax_typee_live_search', 'typee_ajax_live_search' );
add_action( 'wp_ajax_nopriv_typee_live_search', 'typee_ajax_live_search' );

/**
 * Tách biệt luồng `is_search()` chuẩn WordPress/WooCommerce (`/?s=...&post_type=product`):
 * luôn nạp `search.php` của theme con thay vì để `archive-product.php` chặn lại.
 */
add_filter( 'template_include', function ( $template ) {
	if ( is_search() && ! typee_current_virtual() ) {
		$own = TYPEE_CHILD_DIR . '/search.php';
		if ( file_exists( $own ) ) {
			return $own;
		}
	}
	return $template;
}, 60 );

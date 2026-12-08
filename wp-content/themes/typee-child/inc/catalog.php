<?php
/**
 * Màn 02–03: Trang Danh Mục Sản Phẩm / Cửa Hàng + Bộ lọc Off-Canvas (Figma 46:1482).
 *
 * - Hỗ trợ đồng thời:
 *   1. Danh mục sản phẩm (`product_cat` qua tham số `cat[]` hoặc trang danh mục / danh mục con)
 *   2. Thuộc tính kỹ thuật ACF/postmeta (`attribute_*`: Layout, Kiểu mount, Chuẩn mạch PCB, Kết nối, Loại switch, Số chân switch, Profile keycap, Chất liệu keycap)
 *   3. Thuộc tính chuẩn WooCommerce (`pa_*` tự động nhận diện từ `wc_get_attribute_taxonomies()`)
 *   4. Khoảng giá (`min_price`, `max_price`) & Tình trạng kho hàng (`instock=1`)
 *   5. Sắp xếp chuẩn WooCommerce (`orderby`) & Phân trang giữ nguyên bộ lọc
 *   6. AJAX lọc + đếm kết quả trực tiếp có xác thực Nonce (`typee_catalog_nonce`)
 *
 * Nguyên tắc ổn định giao diện:
 *   - Mọi trang danh mục (cửa hàng, /catalog/, danh mục cha/con, thẻ, thuộc tính, tìm kiếm sản phẩm)
 *     luôn dùng `woocommerce/archive-product.php` của TYPEE.
 *   - Lần tải trang (SSR) và AJAX dùng chung một bộ quy tắc truy vấn (giá, kho, sắp xếp, tìm kiếm)
 *     nên kết quả không lệch nhau sau khi lọc.
 *   - Dữ liệu hiển thị (tên, mô tả, badge, banner, breadcrumb, danh mục con, bộ lọc) lấy từ
 *     `typee_catalog_context()` – luôn theo đúng term đang xem, không dùng chung nội dung giữa các danh mục.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Các nhóm lọc kỹ thuật: tham số URL => [ key, nhãn, compare, source('meta'|'tax') ].
 */
function typee_filter_groups() {
	static $groups = null;
	if ( null !== $groups ) {
		return $groups;
	}

	$base = array(
		'layout'          => array( 'attribute_layout', 'Layout bàn phím', '=', 'meta' ),
		'mount'           => array( 'attribute_mount', 'Kiểu mount', '=', 'meta' ),
		'pcb'             => array( 'attribute_pcb', 'Chuẩn mạch (PCB)', '=', 'meta' ),
		'connection'      => array( 'attribute_connection', 'Kết nối', '=', 'meta' ),
		'switch_type'     => array( 'attribute_switch_type', 'Loại switch', '=', 'meta' ),
		'pin'             => array( 'attribute_pin', 'Số chân switch', 'LIKE', 'meta' ),
		'profile'         => array( 'attribute_profile', 'Profile keycap', '=', 'meta' ),
		'material'        => array( 'attribute_material', 'Chất liệu keycap', '=', 'meta' ),
		'keycap_material' => array( 'attribute_keycap_material', 'Keycap đi kèm', '=', 'meta' ),
	);

	// Tự động nạp thêm các Global Attributes chuẩn WooCommerce (pa_*) nếu quản trị viên tạo trong WP-Admin.
	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $attr ) {
			$tax = wc_attribute_taxonomy_name( $attr->attribute_name );
			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}
			$param          = 'filter_' . $attr->attribute_name;
			$base[ $param ] = array( $tax, $attr->attribute_label, 'IN', 'tax' );
		}
	}

	$groups = apply_filters( 'typee_filter_groups', $base );
	return $groups;
}

/**
 * Hồ sơ hiển thị riêng của từng danh mục (khóa theo slug): badge + mô tả dự phòng khi danh mục chưa có mô tả trong WP-Admin.
 * Ưu tiên: mô tả trong WP-Admin > hồ sơ này > câu mô tả chung dựng từ chính tên danh mục (không bao giờ mượn nội dung danh mục khác).
 * Có thể mở rộng qua filter `typee_category_profiles`.
 *
 * @return array<string, array{badge:string,desc:string}>
 */
function typee_category_profiles() {
	static $profiles = null;
	if ( null === $profiles ) {
		$profiles = apply_filters(
			'typee_category_profiles',
			array(
				'kit'       => array(
					'badge' => 'Kit CNC',
					'desc'  => 'Kit bàn phím cơ nhôm CNC: lọc theo layout, kiểu mount và chuẩn mạch PCB hotswap.',
					'ready' => 'Kho máy CNC & Anodizing Studio sẵn sàng giao 2H',
				),
				'switch'    => array(
					'badge' => 'Switch',
					'desc'  => 'Switch rời theo gói 10/35/70/90 cái: lọc theo loại switch (Linear, Tactile, Silent, Clicky) và số chân.',
				),
				'keycap'    => array(
					'badge' => 'Keycap',
					'desc'  => 'Bộ keycap chính hãng: lọc theo profile và chất liệu.',
				),
				'pre-built' => array(
					'badge' => 'Pre-built',
					'desc'  => 'Bàn phím cơ lắp sẵn nguyên chiếc: lọc theo layout, kiểu kết nối và keycap đi kèm.',
				),
			)
		);
	}
	return $profiles;
}

/**
 * Danh mục cấp cao nhất có sản phẩm (dùng cho lọc danh mục ở cửa hàng tổng và nút lọc nhanh).
 *
 * @return WP_Term[]
 */
function typee_catalog_categories() {
	$default_cat = (int) get_option( 'default_product_cat' );
	$terms       = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => 0,
			'pad_counts' => true,
			'exclude'    => $default_cat ? array( $default_cat ) : array(),
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Đọc nguồn tham số (mặc định $_GET hoặc mảng truyền vào cho AJAX).
 */
function typee_catalog_input( $source = null ) {
	return is_array( $source ) ? $source : $_GET; // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Term (danh mục, thẻ, thuộc tính) đang xem. Với AJAX truyền term_taxonomy_id; trả null nếu là cửa hàng tổng / tìm kiếm.
 *
 * @param int $tt term_taxonomy_id (0 = lấy từ truy vấn chính).
 * @return WP_Term|null
 */
function typee_catalog_term( $tt = 0 ) {
	if ( $tt ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt );
		return ( $term instanceof WP_Term && is_object_in_taxonomy( 'product', $term->taxonomy ) ) ? $term : null;
	}
	$obj = get_queried_object();
	return ( $obj instanceof WP_Term && is_object_in_taxonomy( 'product', $obj->taxonomy ) ) ? $obj : null;
}

/**
 * term_taxonomy_id của term đang xem (0 nếu là trang cửa hàng tổng).
 */
function typee_current_cat_ttid() {
	$term = typee_catalog_term();
	return $term ? (int) $term->term_taxonomy_id : 0;
}

/**
 * Danh sách term_taxonomy_id gồm term hiện tại và toàn bộ term con (để đếm facet đúng phạm vi danh mục cha).
 *
 * @param int $tt term_taxonomy_id.
 * @return int[]
 */
function typee_scope_ttids( $tt ) {
	$tt = (int) $tt;
	if ( ! $tt ) {
		return array();
	}
	$ids  = array( $tt );
	$term = get_term_by( 'term_taxonomy_id', $tt );
	if ( $term instanceof WP_Term && is_taxonomy_hierarchical( $term->taxonomy ) ) {
		$children = get_term_children( $term->term_id, $term->taxonomy );
		if ( ! is_wp_error( $children ) ) {
			foreach ( $children as $child_id ) {
				$child = get_term( $child_id, $term->taxonomy );
				if ( $child instanceof WP_Term ) {
					$ids[] = (int) $child->term_taxonomy_id;
				}
			}
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Ngữ cảnh hiển thị của trang danh mục: gom MỌI dữ liệu phụ thuộc term vào một chỗ để SSR và AJAX luôn khớp nhau.
 *
 * @param int        $tt     term_taxonomy_id (0 = lấy từ truy vấn chính).
 * @param array|null $source Nguồn tham số (mặc định $_GET).
 * @return array
 */
function typee_catalog_context( $tt = 0, $source = null ) {
	$in     = typee_catalog_input( $source );
	$term   = typee_catalog_term( $tt );
	$search = isset( $in['s'] ) ? trim( sanitize_text_field( wp_unslash( $in['s'] ) ) ) : '';

	$ctx = array(
		'term'     => $term,
		'tt'       => $term ? (int) $term->term_taxonomy_id : 0,
		'kind'     => 'shop',
		'title'    => 'Tất cả sản phẩm',
		'desc'     => 'Tuyển chọn các mẫu Kit phím cơ nhôm CNC 6063 nguyên khối, bàn phím cơ nguyên chiếc, switch và keycap chính hãng. Lọc trực tiếp theo thông số kỹ thuật thật từ kho hàng TYPEE.',
		'badge'    => '',
		'ready'    => 'Kho Đồng Nai & TP.HCM sẵn sàng giao 2H',
		'banner'   => '',
		'search'   => $search,
		'crumbs'   => array(),
		'children' => array(),
		'nav'      => array(),
	);

	$crumbs = array( array( 'Cửa hàng', typee_url( 'catalog' ) ) );

	if ( $term && 'product_cat' === $term->taxonomy ) {
		$ctx['kind']  = 'cat';
		$ctx['title'] = $term->name;

		$profiles = typee_category_profiles();
		$profile  = isset( $profiles[ $term->slug ] ) ? $profiles[ $term->slug ] : array();
		$own_desc = trim( wp_strip_all_tags( (string) $term->description ) );
		if ( '' !== $own_desc ) {
			$ctx['desc'] = $own_desc;
		} elseif ( ! empty( $profile['desc'] ) ) {
			$ctx['desc'] = $profile['desc'];
		} else {
			$ctx['desc'] = sprintf( 'Tuyển chọn %s chính hãng tại TYPEE. Lọc trực tiếp theo thông số kỹ thuật thật từ kho hàng.', $term->name );
		}

		$parent_term = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
		if ( ! empty( $profile['ready'] ) ) {
			$ctx['ready'] = $profile['ready'];
		}
		if ( ! empty( $profile['badge'] ) ) {
			$ctx['badge'] = $profile['badge'];
		} elseif ( $parent_term instanceof WP_Term ) {
			$ctx['badge'] = $parent_term->name;
		}

		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumb_id ) {
			$img = wp_get_attachment_image_url( $thumb_id, 'full' );
			if ( $img ) {
				$ctx['banner'] = $img;
			}
		}

		// Breadcrumb: Cửa hàng > danh mục cha… > danh mục hiện tại.
		foreach ( array_reverse( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ) as $anc_id ) {
			$anc = get_term( $anc_id, 'product_cat' );
			if ( $anc instanceof WP_Term ) {
				$link     = get_term_link( $anc );
				$crumbs[] = array( $anc->name, is_wp_error( $link ) ? '' : $link );
			}
		}
		$crumbs[] = array( $term->name, '' );

		// Điều hướng danh mục: danh mục con (nếu có) hoặc danh mục cùng cấp.
		$child_args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'pad_counts' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		);
		$children   = get_terms( array_merge( $child_args, array( 'parent' => $term->term_id ) ) );
		$children   = is_wp_error( $children ) ? array() : $children;
		if ( $children ) {
			$ctx['children'] = $children;
			$ctx['nav']      = array(
				'items'     => $children,
				'all_label' => 'Tất cả ' . $term->name,
				'all_url'   => '',
				'ajax_all'  => true,
				'aria'      => 'Danh mục con của ' . $term->name,
			);
		} elseif ( $parent_term instanceof WP_Term ) {
			$siblings = get_terms( array_merge( $child_args, array( 'parent' => $parent_term->term_id ) ) );
			$p_link   = get_term_link( $parent_term );
			if ( ! is_wp_error( $siblings ) && $siblings ) {
				$ctx['nav'] = array(
					'items'     => $siblings,
					'all_label' => 'Tất cả ' . $parent_term->name,
					'all_url'   => is_wp_error( $p_link ) ? '' : $p_link,
					'ajax_all'  => false,
					'aria'      => 'Danh mục cùng cấp trong ' . $parent_term->name,
				);
			}
		}
	} elseif ( $term && 'product_tag' === $term->taxonomy ) {
		$ctx['kind']  = 'tag';
		$ctx['title'] = 'Thẻ: ' . $term->name;
		$own_desc     = trim( wp_strip_all_tags( (string) $term->description ) );
		$ctx['desc']  = '' !== $own_desc ? $own_desc : sprintf( 'Các sản phẩm được gắn thẻ “%s” tại TYPEE.', $term->name );
		$crumbs[]     = array( $ctx['title'], '' );
	} elseif ( $term ) {
		$label        = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $term->taxonomy ) : $term->taxonomy;
		$ctx['kind']  = 'attr';
		$ctx['title'] = $label . ': ' . $term->name;
		$own_desc     = trim( wp_strip_all_tags( (string) $term->description ) );
		$ctx['desc']  = '' !== $own_desc ? $own_desc : sprintf( 'Các sản phẩm có %1$s là %2$s tại TYPEE.', mb_strtolower( $label, 'UTF-8' ), $term->name );
		$crumbs[]     = array( $ctx['title'], '' );
	} elseif ( '' !== $search ) {
		$ctx['kind']  = 'search';
		$ctx['title'] = sprintf( 'Kết quả cho “%s”', $search );
		$ctx['desc']  = 'Các sản phẩm khớp từ khóa trong cửa hàng TYPEE. Dùng bộ lọc để thu hẹp kết quả.';
		$crumbs[]     = array( 'Kết quả tìm kiếm', '' );
	}

	// Cửa hàng tổng & tìm kiếm: nút lọc nhanh theo danh mục cấp cao nhất.
	if ( ! $term ) {
		$top = typee_catalog_categories();
		if ( $top ) {
			$ctx['nav'] = array(
				'items'     => $top,
				'all_label' => 'Tất cả',
				'all_url'   => '',
				'ajax_all'  => true,
				'aria'      => 'Lọc nhanh theo danh mục',
			);
		}
	}

	$ctx['crumbs'] = $crumbs;
	return apply_filters( 'typee_catalog_context', $ctx, $term );
}

/**
 * Giá trị lọc danh mục đang chọn thêm từ bộ lọc `cat[]`.
 *
 * @param array|null $source Nguồn tham số.
 * @return string[]
 */
function typee_active_cats( $source = null ) {
	$in = typee_catalog_input( $source );
	if ( empty( $in['cat'] ) ) {
		return array();
	}
	$raw = wp_unslash( $in['cat'] );
	$arr = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
	return array_values( array_unique( array_filter( array_map( 'sanitize_title', $arr ) ) ) );
}

/**
 * Giá trị lọc kỹ thuật đang chọn: [ 'layout' => ['75%','65%'], ... ].
 *
 * @param array|null $source Nguồn tham số.
 * @return array<string, string[]>
 */
function typee_active_filters( $source = null ) {
	$in  = typee_catalog_input( $source );
	$out = array();
	foreach ( array_keys( typee_filter_groups() ) as $key ) {
		if ( empty( $in[ $key ] ) ) {
			continue;
		}
		$raw  = wp_unslash( $in[ $key ] );
		$vals = array_filter( array_map( 'sanitize_text_field', (array) $raw ) );
		if ( $vals ) {
			$out[ $key ] = array_values( array_unique( $vals ) );
		}
	}
	return $out;
}

/**
 * Xây meta_query cho các nhóm lọc dạng postmeta (`attribute_*`).
 */
function typee_filter_meta_query( $active ) {
	$groups = typee_filter_groups();
	$mq     = array( 'relation' => 'AND' );
	foreach ( $active as $key => $vals ) {
		if ( empty( $groups[ $key ] ) || 'meta' !== $groups[ $key ][3] ) {
			continue;
		}
		list( $meta, , $cmp ) = $groups[ $key ];
		if ( 'LIKE' === $cmp ) {
			$or = array( 'relation' => 'OR' );
			foreach ( $vals as $v ) {
				$or[] = array(
					'key'     => $meta,
					'value'   => $v,
					'compare' => 'LIKE',
				);
			}
			$mq[] = $or;
		} else {
			$mq[] = array(
				'key'     => $meta,
				'value'   => $vals,
				'compare' => 'IN',
			);
		}
	}
	return count( $mq ) > 1 ? $mq : array();
}

/**
 * Xây tax_query cho các nhóm lọc dạng taxonomy (`pa_*` và `cat[]`).
 */
function typee_filter_tax_query( $active, $cats = array() ) {
	$groups = typee_filter_groups();
	$tq     = array();
	if ( ! empty( $cats ) ) {
		$tq[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cats,
			'operator' => 'IN',
		);
	}
	foreach ( $active as $key => $vals ) {
		if ( empty( $groups[ $key ] ) || 'tax' !== $groups[ $key ][3] ) {
			continue;
		}
		$tq[] = array(
			'taxonomy' => $groups[ $key ][0],
			'field'    => 'slug',
			'terms'    => $vals,
			'operator' => 'IN',
		);
	}
	return $tq;
}

/**
 * Trang hiện tại có phải trang danh mục TYPEE không (cửa hàng, /catalog/, danh mục, thẻ, thuộc tính, tìm kiếm sản phẩm).
 */
function typee_is_catalog() {
	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}
	return is_shop() || is_product_taxonomy() || is_post_type_archive( 'product' ) || ( is_search() && 'product' === get_query_var( 'post_type' ) );
}

/**
 * Áp bộ lọc vào truy vấn danh mục chính của WooCommerce (SSR).
 * Khoảng giá do WooCommerce tự xử lý trên truy vấn chính (min_price / max_price).
 */
add_action(
	'woocommerce_product_query',
	function ( $q ) {
		$active = typee_active_filters();
		$cats   = typee_active_cats();

		$mq = typee_filter_meta_query( $active );
		if ( $mq ) {
			$existing = (array) $q->get( 'meta_query' );
			$q->set( 'meta_query', array_merge( $existing, array( $mq ) ) );
		}

		if ( ! empty( $_GET['instock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$existing   = (array) $q->get( 'meta_query' );
			$existing[] = array(
				'key'   => '_stock_status',
				'value' => 'instock',
			);
			$q->set( 'meta_query', $existing );
		}

		$tq = typee_filter_tax_query( $active, $cats );
		if ( $tq ) {
			$existing_tq = (array) $q->get( 'tax_query' );
			$q->set( 'tax_query', array_merge( $existing_tq, $tq ) );
		}
	}
);

add_filter(
	'loop_shop_per_page',
	function () {
		return 16;
	},
	30
);
add_filter(
	'loop_shop_columns',
	function () {
		return 4;
	},
	30
);

/**
 * Tùy chỉnh danh sách sắp xếp tiếng Việt chuẩn Figma 46:1560.
 */
add_filter(
	'woocommerce_catalog_orderby',
	function () {
		return array(
			'date'       => 'Sắp xếp: Mới nhất',
			'popularity' => 'Sắp xếp: Phổ biến nhất',
			'price'      => 'Sắp xếp: Giá thấp → cao',
			'price-desc' => 'Sắp xếp: Giá cao → thấp',
			'menu_order' => 'Sắp xếp: Mặc định',
		);
	},
	20
);

/**
 * Sắp xếp mặc định của trang danh mục là "Mới nhất" – khớp với ô chọn và với kết quả AJAX
 * (trước đây lần tải đầu theo menu_order của WooCommerce nên thứ tự đổi ngay khi người dùng lọc).
 */
add_filter(
	'woocommerce_default_catalog_orderby',
	function ( $default ) {
		return typee_is_catalog() ? 'date' : $default;
	}
);

/**
 * Đếm số sản phẩm theo từng giá trị thông số trong phạm vi term hiện tại (gồm cả term con), hỗ trợ meta và pa_*.
 *
 * @param int $term_taxonomy_id 0 = toàn cửa hàng.
 * @return array<string, array<string, array{label:string,count:int}>>
 */
function typee_facet_counts( $term_taxonomy_id = 0 ) {
	$scope  = typee_scope_ttids( $term_taxonomy_id );
	$key    = 'facets_v3_' . md5( implode( ',', $scope ) ) . '_v' . (int) wp_cache_get( 'ver', 'typee' );
	$cached = wp_cache_get( $key, 'typee' );
	if ( false !== $cached ) {
		return $cached;
	}
	global $wpdb;
	$groups   = typee_filter_groups();
	$meta_map = array();
	$tax_map  = array();
	foreach ( $groups as $param => $g ) {
		if ( 'tax' === $g[3] ) {
			$tax_map[ $param ] = $g[0];
		} else {
			$meta_map[ $param ] = $g[0];
		}
	}

	$scope_in = $scope ? implode( ',', array_map( 'intval', $scope ) ) : '';

	$out = array();
	if ( $meta_map ) {
		$metas = array_values( $meta_map );
		$in    = implode( ',', array_fill( 0, count( $metas ), '%s' ) );
		$join  = $scope_in ? "INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID AND tr.term_taxonomy_id IN ({$scope_in})" : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_key, pm.meta_value, COUNT(DISTINCT p.ID) c FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID {$join} WHERE p.post_type = 'product' AND p.post_status = 'publish' AND pm.meta_value <> '' AND pm.meta_key IN ($in) GROUP BY pm.meta_key, pm.meta_value", $metas ) );
		foreach ( (array) $rows as $r ) {
			$param = array_search( $r->meta_key, $meta_map, true );
			if ( false === $param ) {
				continue;
			}
			if ( 'pin' === $param ) {
				foreach ( array_map( 'trim', explode( ',', $r->meta_value ) ) as $pin ) {
					if ( '' === $pin ) {
						continue;
					}
					$prev               = isset( $out['pin'][ $pin ]['count'] ) ? $out['pin'][ $pin ]['count'] : 0;
					$out['pin'][ $pin ] = array(
						'label' => $pin,
						'count' => $prev + (int) $r->c,
					);
				}
				continue;
			}
			$out[ $param ][ $r->meta_value ] = array(
				'label' => $r->meta_value,
				'count' => (int) $r->c,
			);
		}
	}

	// Đếm các Global Attributes WooCommerce (`pa_*`) – theo đúng phạm vi term đang xem.
	if ( $tax_map ) {
		if ( $scope_in ) {
			$taxes = array_values( $tax_map );
			$in_t  = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT t.slug, t.name, x.taxonomy, COUNT(DISTINCT p.ID) c FROM {$wpdb->posts} p INNER JOIN {$wpdb->term_relationships} sc ON sc.object_id = p.ID AND sc.term_taxonomy_id IN ({$scope_in}) INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID INNER JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy IN ($in_t) INNER JOIN {$wpdb->terms} t ON t.term_id = x.term_id WHERE p.post_type = 'product' AND p.post_status = 'publish' GROUP BY x.term_taxonomy_id, t.slug, t.name, x.taxonomy", $taxes ) );
			foreach ( (array) $rows as $r ) {
				$param = array_search( $r->taxonomy, $tax_map, true );
				if ( false === $param ) {
					continue;
				}
				$out[ $param ][ $r->slug ] = array(
					'label' => $r->name,
					'count' => (int) $r->c,
				);
			}
		} else {
			foreach ( $tax_map as $param => $taxonomy ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => true,
					)
				);
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					continue;
				}
				foreach ( $terms as $t ) {
					$out[ $param ][ $t->slug ] = array(
						'label' => $t->name,
						'count' => (int) $t->count,
					);
				}
			}
		}
	}

	foreach ( $out as &$vals ) {
		uasort(
			$vals,
			function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);
	}
	unset( $vals );

	wp_cache_set( $key, $out, 'typee', HOUR_IN_SECONDS );
	return $out;
}

/**
 * URL cơ sở sạch (không query string, không /page/N/).
 */
function typee_catalog_base_url( $base = '' ) {
	if ( ! $base ) {
		$base = strtok( add_query_arg( null, null ), '?' );
	}
	return preg_replace( '#/page/\d+/?#', '/', $base );
}

/**
 * URL cơ sở cho phản hồi AJAX: chỉ chấp nhận URL cùng site; không hợp lệ thì quay về URL của chính term / trang /catalog/.
 *
 * @param WP_Term|null $term Term đang xem.
 * @return string
 */
function typee_catalog_ajax_base_url( $term ) {
	$raw  = isset( $_GET['base_url'] ) ? esc_url_raw( wp_unslash( $_GET['base_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$safe = $raw ? wp_validate_redirect( $raw, '' ) : '';
	if ( $safe ) {
		return typee_catalog_base_url( $safe );
	}
	if ( $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}
	return typee_url( 'catalog' );
}

/**
 * URL hiện tại sau khi thay đổi một tham số lọc (giữ các tham số khác, bỏ phân trang).
 */
function typee_filter_url( $changes, $base_override = '' ) {
	$base = $base_override ? $base_override : add_query_arg( null, null );
	$base = remove_query_arg( array( 'paged', 'product-page' ), $base );
	$base = preg_replace( '#/page/\d+/?#', '/', $base );
	foreach ( $changes as $k => $v ) {
		$base = remove_query_arg( $k, $base );
		if ( null !== $v && array() !== $v && '' !== $v ) {
			$base = add_query_arg( $k, is_array( $v ) ? array_map( 'rawurlencode', array_values( $v ) ) : rawurlencode( (string) $v ), $base );
		}
	}
	return $base;
}

/**
 * Lọc khoảng giá cho WP_Query tự dựng (AJAX) theo cùng quy tắc với bộ lọc giá của WooCommerce trên truy vấn chính:
 * dùng bảng wc_product_meta_lookup (sản phẩm biến thể tính theo giá thấp nhất/cao nhất của cả nhóm).
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		$range = $query->get( 'typee_price_range' );
		if ( empty( $range ) || ! is_array( $range ) ) {
			return $clauses;
		}
		global $wpdb;
		$clauses['join']  .= " INNER JOIN {$wpdb->wc_product_meta_lookup} typee_price_lookup ON {$wpdb->posts}.ID = typee_price_lookup.product_id ";
		$clauses['where'] .= $wpdb->prepare( ' AND typee_price_lookup.min_price >= %f AND typee_price_lookup.max_price <= %f ', (float) $range[0], (float) $range[1] );
		return $clauses;
	},
	10,
	2
);

/**
 * Xây WP_Query args chuẩn cho bộ lọc danh mục (dùng chung cho AJAX đếm và AJAX render danh sách).
 * Quy tắc hiển thị / kho / giá / sắp xếp / tìm kiếm khớp với truy vấn chính của WooCommerce ở lần tải trang.
 *
 * @param array $source  Tham số (GET).
 * @param int   $tt      term_taxonomy_id đang xem (0 = cửa hàng tổng).
 * @param int   $paged   Trang.
 * @param int   $per_page Số sản phẩm / trang.
 * @param bool  $ordered Có áp sắp xếp không (đếm kết quả không cần).
 */
function typee_build_catalog_query_args( $source, $tt = 0, $paged = 1, $per_page = 16, $ordered = true ) {
	$active   = typee_active_filters( $source );
	$cats     = typee_active_cats( $source );
	$search   = isset( $source['s'] ) ? trim( sanitize_text_field( wp_unslash( $source['s'] ) ) ) : '';
	$hide_tax = $search ? 'exclude-from-search' : 'exclude-from-catalog';
	$hidden   = array( $hide_tax );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$hidden[] = 'outofstock';
	}

	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => max( 1, (int) $paged ),
		'meta_query'     => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			),
		),
	);

	if ( '' !== $search ) {
		$args['s'] = $search;
	}

	if ( $tt ) {
		$term = typee_catalog_term( $tt );
		if ( $term ) {
			$args['tax_query'][] = array(
				'taxonomy' => $term->taxonomy,
				'field'    => 'term_id',
				'terms'    => (int) $term->term_id,
			);
		}
	}

	$tq = typee_filter_tax_query( $active, $cats );
	if ( $tq ) {
		$args['tax_query'] = array_merge( $args['tax_query'], $tq ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	$mq = typee_filter_meta_query( $active );
	if ( $mq ) {
		$args['meta_query'][] = $mq;
	}

	if ( ! empty( $source['instock'] ) ) {
		$args['meta_query'][] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	}

	$min = isset( $source['min_price'] ) && '' !== $source['min_price'] ? max( 0, (float) $source['min_price'] ) : 0;
	$max = isset( $source['max_price'] ) && '' !== $source['max_price'] ? max( 0, (float) $source['max_price'] ) : 0;
	if ( $min || $max ) {
		$args['typee_price_range'] = array( $min, $max ? $max : 999999999999 );
	}

	if ( $ordered && function_exists( 'WC' ) && WC()->query ) {
		$allowed = array_keys( apply_filters( 'woocommerce_catalog_orderby', array() ) );
		$orderby = isset( $source['orderby'] ) ? sanitize_text_field( wp_unslash( $source['orderby'] ) ) : 'date';
		if ( ! in_array( $orderby, $allowed, true ) ) {
			$orderby = 'date';
		}
		$parts    = explode( '-', $orderby );
		$ordering = WC()->query->get_catalog_ordering_args( $parts[0], isset( $parts[1] ) ? strtoupper( $parts[1] ) : '' );
		if ( ! empty( $ordering['orderby'] ) ) {
			$args['orderby'] = $ordering['orderby'];
			$args['order']   = isset( $ordering['order'] ) ? $ordering['order'] : 'DESC';
		}
		if ( ! empty( $ordering['meta_key'] ) ) {
			$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}

	return $args;
}

/**
 * Chạy WP_Query của danh mục và gỡ các hook sắp xếp mà WooCommerce đã gắn thêm (không ảnh hưởng truy vấn khác).
 */
function typee_run_catalog_query( $args ) {
	$query = new WP_Query( $args );
	if ( function_exists( 'WC' ) && WC()->query && method_exists( WC()->query, 'remove_ordering_args' ) ) {
		WC()->query->remove_ordering_args();
	}
	return $query;
}

/**
 * Render danh sách chip bộ lọc đang áp dụng (dùng chung cho SSR & AJAX).
 */
function typee_render_active_chips( $source, $base_url ) {
	$groups = typee_filter_groups();
	$active = typee_active_filters( $source );
	$cats   = typee_active_cats( $source );
	$min_p  = isset( $source['min_price'] ) && '' !== $source['min_price'] ? (float) $source['min_price'] : 0;
	$max_p  = isset( $source['max_price'] ) && '' !== $source['max_price'] ? (float) $source['max_price'] : 0;
	$instk  = ! empty( $source['instock'] );
	$n_act  = array_sum( array_map( 'count', $active ) ) + count( $cats ) + ( $instk ? 1 : 0 ) + ( ( $min_p || $max_p ) ? 1 : 0 );

	$current_url = $base_url;
	foreach ( $source as $k => $v ) {
		if ( in_array( $k, array( 'action', 'nonce', 'tt', 'base_url', 'paged' ), true ) || '' === $v || array() === $v ) {
			continue;
		}
		$current_url = add_query_arg( $k, is_array( $v ) ? array_map( 'rawurlencode', array_values( $v ) ) : rawurlencode( (string) $v ), $current_url );
	}

	// "Xóa tất cả" giữ lại từ khóa tìm kiếm (không phải bộ lọc) để không rời khỏi kết quả tìm kiếm.
	$clear_url = $base_url;
	if ( isset( $source['s'] ) && '' !== $source['s'] ) {
		$clear_url = add_query_arg(
			array(
				's'         => rawurlencode( (string) wp_unslash( $source['s'] ) ),
				'post_type' => 'product',
			),
			$base_url
		);
	}

	ob_start();
	foreach ( $cats as $slug ) :
		$term_obj = get_term_by( 'slug', $slug, 'product_cat' );
		$label    = $term_obj && ! is_wp_error( $term_obj ) ? $term_obj->name : $slug;
		$next     = array_values( array_diff( $cats, array( $slug ) ) );
		?>
		<a class="ty-chip" href="<?php echo esc_url( typee_filter_url( array( 'cat' => $next ), $current_url ) ); ?>" data-catalog-link aria-label="<?php echo esc_attr( 'Bỏ lọc danh mục: ' . $label ); ?>">
			Danh mục: <strong><?php echo esc_html( $label ); ?></strong> <?php typee_the_icon( 'close', 12 ); ?>
		</a>
	<?php endforeach; ?>
	<?php foreach ( $active as $key => $vals ) : ?>
		<?php foreach ( $vals as $v ) : ?>
			<?php
			$disp = $v;
			if ( isset( $groups[ $key ] ) && 'tax' === $groups[ $key ][3] ) {
				$t = get_term_by( 'slug', $v, $groups[ $key ][0] );
				if ( $t && ! is_wp_error( $t ) ) {
					$disp = $t->name;
				}
			}
			$next = array_values( array_diff( $vals, array( $v ) ) );
			?>
			<a class="ty-chip" href="<?php echo esc_url( typee_filter_url( array( $key => $next ), $current_url ) ); ?>" data-catalog-link aria-label="<?php echo esc_attr( 'Bỏ lọc ' . $groups[ $key ][1] . ': ' . $disp ); ?>">
				<?php echo esc_html( $groups[ $key ][1] . ': ' ); ?><strong><?php echo esc_html( $disp ); ?></strong> <?php typee_the_icon( 'close', 12 ); ?>
			</a>
		<?php endforeach; ?>
	<?php endforeach; ?>
	<?php if ( $instk ) : ?>
		<a class="ty-chip" href="<?php echo esc_url( typee_filter_url( array( 'instock' => null ), $current_url ) ); ?>" data-catalog-link>
			Kho: <strong>Có sẵn (Giao 2H)</strong> <?php typee_the_icon( 'close', 12 ); ?>
		</a>
	<?php endif; ?>
	<?php if ( $min_p || $max_p ) : ?>
		<a class="ty-chip" href="<?php echo esc_url( typee_filter_url( array( 'min_price' => null, 'max_price' => null ), $current_url ) ); ?>" data-catalog-link>
			Giá: <strong><?php echo esc_html( ( $min_p ? typee_money( $min_p ) : '0₫' ) . ' – ' . ( $max_p ? typee_money( $max_p ) : '∞' ) ); ?></strong> <?php typee_the_icon( 'close', 12 ); ?>
		</a>
	<?php endif; ?>
	<?php if ( $n_act ) : ?>
		<a class="ty-cattools__clear" href="<?php echo esc_url( $clear_url ); ?>" data-catalog-link>Xóa tất cả</a>
	<?php endif; ?>
	<?php
	return array(
		'html'  => ob_get_clean(),
		'count' => $n_act,
	);
}

/**
 * Hàng nút lọc nhanh dưới tiêu đề: danh mục (cửa hàng tổng), danh mục con / cùng cấp, hoặc layout.
 * Liên kết sang term khác là điều hướng thường (trang vẫn dùng đúng template danh mục và nạp đúng dữ liệu của term đó);
 * chỉ các nút lọc trong cùng term mới chạy AJAX (`data-catalog-link`).
 *
 * @param array $ctx      Ngữ cảnh từ typee_catalog_context().
 * @param array $source   Tham số hiện tại.
 * @param array $facets   Kết quả typee_facet_counts().
 * @param int   $all_total Số sản phẩm hiển thị cạnh nút "Tất cả" ở cửa hàng tổng.
 * @return string
 */
function typee_render_quick_pills( $ctx, $source, $facets, $all_total = 0 ) {
	$sel_cats = typee_active_cats( $source );
	$active   = typee_active_filters( $source );
	$nav      = $ctx['nav'];

	ob_start();
	if ( ! empty( $nav['items'] ) ) :
		$cur_id   = ! empty( $ctx['term'] ) ? (int) $ctx['term']->term_id : 0;
		$all_url  = ! empty( $nav['ajax_all'] ) ? typee_filter_url( array( 'cat' => null ), typee_catalog_pills_current_url( $source ) ) : $nav['all_url'];
		$all_on   = ! empty( $nav['ajax_all'] ) ? empty( $sel_cats ) : false;
		?>
		<div class="ty-pills ty-cathero__quick" data-catalog-quick aria-label="<?php echo esc_attr( $nav['aria'] ); ?>">
			<?php if ( $all_url ) : ?>
				<a class="ty-pill<?php echo $all_on ? ' is-active' : ''; ?>" href="<?php echo esc_url( $all_url ); ?>"<?php echo ! empty( $nav['ajax_all'] ) ? ' data-catalog-link' : ''; ?>>
					<?php echo esc_html( $nav['all_label'] ); ?><?php echo ( ! $ctx['term'] && $all_total ) ? ' <small>(' . (int) $all_total . ')</small>' : ''; ?>
				</a>
			<?php endif; ?>
			<?php foreach ( array_slice( $nav['items'], 0, 8 ) as $nav_term ) : ?>
				<?php
				$nav_link = get_term_link( $nav_term );
				if ( is_wp_error( $nav_link ) ) {
					continue;
				}
				$on = $cur_id ? ( (int) $nav_term->term_id === $cur_id ) : ( array( $nav_term->slug ) === $sel_cats );
				?>
				<a class="ty-pill<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url( $nav_link ); ?>">
					<?php echo esc_html( $nav_term->name ); ?> <small>(<?php echo (int) $nav_term->count; ?>)</small>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	elseif ( ! empty( $facets['layout'] ) ) :
		$quick_layouts = array_slice( $facets['layout'], 0, 6, true );
		$cur           = typee_catalog_pills_current_url( $source );
		?>
		<div class="ty-pills ty-cathero__quick" data-catalog-quick aria-label="Lọc nhanh theo layout">
			<a class="ty-pill<?php echo empty( $active['layout'] ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( typee_filter_url( array( 'layout' => null ), $cur ) ); ?>" data-catalog-link>
				Tất cả
			</a>
			<?php foreach ( $quick_layouts as $val => $info ) : ?>
				<?php $on = ! empty( $active['layout'] ) && array( (string) $val ) === $active['layout']; ?>
				<a class="ty-pill<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url( typee_filter_url( array( 'layout' => $on ? null : array( $val ) ), $cur ) ); ?>" data-catalog-link>
					Layout <?php echo esc_html( $info['label'] ); ?> <small>(<?php echo (int) $info['count']; ?>)</small>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	endif;
	return ob_get_clean();
}

/**
 * URL hiện tại (kèm các tham số lọc, bỏ tham số kỹ thuật của AJAX) để dựng liên kết lọc nhanh.
 */
function typee_catalog_pills_current_url( $source ) {
	$base = typee_catalog_base_url( isset( $source['base_url'] ) ? esc_url_raw( wp_unslash( $source['base_url'] ) ) : '' );
	foreach ( $source as $k => $v ) {
		if ( in_array( $k, array( 'action', 'nonce', 'tt', 'base_url', 'paged' ), true ) || '' === $v || array() === $v ) {
			continue;
		}
		$base = add_query_arg( $k, is_array( $v ) ? array_map( 'rawurlencode', array_values( $v ) ) : rawurlencode( (string) $v ), $base );
	}
	return $base;
}

/**
 * Trạng thái rỗng dùng chung cho SSR và AJAX (giữ nguyên khung giao diện khi không có sản phẩm).
 */
function typee_render_empty_state( $base_url ) {
	ob_start();
	?>
	<div class="ty-panel ty-empty">
		<img
			class="ty-empty__mascot"
			src="<?php echo esc_url( TYPEE_CHILD_URI . '/assets/images/logo-mascot.png' ); ?>"
			alt="TYPEE Mascot"
			width="84"
			height="96"
			loading="lazy"
			decoding="async"
		/>
		<h2 class="ty-empty__title">Không tìm thấy sản phẩm phù hợp bộ lọc</h2>
		<p class="ty-empty__desc">Thử bỏ bớt điều kiện lọc, nới rộng khoảng giá hoặc xem toàn bộ cửa hàng.</p>
		<div class="ty-empty__actions">
			<a class="ty-btn ty-btn--primary" href="<?php echo esc_url( $base_url ); ?>" data-catalog-link>Xóa tất cả bộ lọc</a>
			<a class="ty-btn ty-btn--soft" href="<?php echo esc_url( typee_url( 'builder' ) ); ?>">Mở Custom Builder</a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Render chuỗi đếm kết quả chuẩn Figma 46:1559 ("Hiển thị 1 - 16 trong 48 sản phẩm").
 */
function typee_render_result_count( $total, $paged, $per_page ) {
	if ( $total <= 0 ) {
		return 'Không tìm thấy sản phẩm nào';
	}
	$from = ( ( max( 1, (int) $paged ) - 1 ) * $per_page ) + 1;
	$to   = min( $total, $paged * $per_page );
	return sprintf(
		'Hiển thị <strong>%1$d - %2$d</strong> trong <strong>%3$d</strong> sản phẩm',
		$from,
		$to,
		$total
	);
}

/**
 * Render phân trang chuẩn WooCommerce giữ nguyên mọi tham số lọc.
 */
function typee_render_pagination( $max_pages, $current_page, $base_url, $query_args = array() ) {
	if ( $max_pages <= 1 ) {
		return '';
	}
	$clean_args = array();
	foreach ( $query_args as $k => $v ) {
		if ( in_array( $k, array( 'action', 'nonce', 'tt', 'base_url', 'paged', 'product-page' ), true ) || '' === $v || array() === $v ) {
			continue;
		}
		$clean_args[ $k ] = $v;
	}

	$current = max( 1, (int) $current_page );
	$total   = (int) $max_pages;
	$items   = paginate_links(
		array(
			'base'      => trailingslashit( $base_url ) . 'page/%#%/',
			'format'    => '',
			'add_args'  => $clean_args,
			'current'   => $current,
			'total'     => $total,
			'prev_text' => '&lsaquo;',
			'next_text' => 'Kế tiếp &rsaquo;',
			'type'      => 'array',
			'end_size'  => 1,
			'mid_size'  => 1,
		)
	);
	if ( ! $items ) {
		return '';
	}
	// Figma 46:1995: luôn có nút "‹" (mờ khi ở trang đầu) và "Kế tiếp ›" (mờ khi ở trang cuối).
	if ( $current <= 1 ) {
		array_unshift( $items, '<span class="page-numbers prev is-disabled" aria-disabled="true">&lsaquo;</span>' );
	}
	if ( $current >= $total ) {
		$items[] = '<span class="page-numbers next is-disabled" aria-disabled="true">Kế tiếp &rsaquo;</span>';
	}

	$html  = '<div class="typee-catalog-pagin">';
	$html .= '<p class="typee-catalog-pagin__info">' . sprintf(
		'Trang <strong>%1$d</strong> trên tổng số <strong>%2$d</strong> trang kết quả',
		$current,
		$total
	) . '</p>';
	$html .= '<nav class="woocommerce-pagination" aria-label="Phân trang sản phẩm"><ul class="typee-catalog-pagin__list">';
	foreach ( $items as $item ) {
		$html .= '<li>' . $item . '</li>';
	}
	$html .= '</ul></nav></div>';
	return $html;
}

/**
 * AJAX: Đếm nhanh số kết quả trong Filter Drawer trước khi bấm Áp dụng.
 */
function typee_ajax_filter_count() {
	$term = typee_catalog_term( isset( $_GET['tt'] ) ? absint( $_GET['tt'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$tt   = $term ? (int) $term->term_taxonomy_id : 0;
	$args = typee_build_catalog_query_args( $_GET, $tt, 1, 1, false ); // phpcs:ignore WordPress.Security.NonceVerification
	$args['fields']        = 'ids';
	$args['no_found_rows'] = false;

	$ck    = 'count_v3_' . md5( wp_json_encode( $args ) ) . '_v' . (int) wp_cache_get( 'ver', 'typee' );
	$count = wp_cache_get( $ck, 'typee' );
	if ( false === $count ) {
		$q     = new WP_Query( $args );
		$count = (int) $q->found_posts;
		wp_cache_set( $ck, $count, 'typee', 10 * MINUTE_IN_SECONDS );
	}
	wp_send_json_success( array( 'count' => (int) $count ) );
}
add_action( 'wp_ajax_typee_filter_count', 'typee_ajax_filter_count' );
add_action( 'wp_ajax_nopriv_typee_filter_count', 'typee_ajax_filter_count' );

/**
 * AJAX: Lọc, Sắp xếp & Phân trang danh mục sản phẩm trực tiếp (không cần reload trang, có Nonce bảo mật).
 * Nonce hết hạn (ví dụ trang bị cache) → trả mã `bad_nonce` kèm nonce mới để trình duyệt tự thử lại, không phải tải lại trang.
 */
function typee_ajax_filter_catalog() {
	if ( ! check_ajax_referer( 'typee_catalog_nonce', 'nonce', false ) ) {
		wp_send_json_error(
			array(
				'code'  => 'bad_nonce',
				'nonce' => wp_create_nonce( 'typee_catalog_nonce' ),
			),
			403
		);
	}

	$term     = typee_catalog_term( isset( $_GET['tt'] ) ? absint( $_GET['tt'] ) : 0 );
	$tt       = $term ? (int) $term->term_taxonomy_id : 0;
	$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$per_page = (int) apply_filters( 'loop_shop_per_page', 16 );
	$base_url = typee_catalog_ajax_base_url( $term );

	$args  = typee_build_catalog_query_args( $_GET, $tt, $paged, $per_page );
	$query = typee_run_catalog_query( $args );
	$total = (int) $query->found_posts;

	ob_start();
	if ( $query->have_posts() ) {
		echo '<div class="ty-grid-4 ty-catalog__grid" data-catalog-grid>';
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/product/card', null, array( 'product' => get_the_ID() ) );
		}
		echo '</div>';
		wp_reset_postdata();
	} else {
		echo typee_render_empty_state( $base_url ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$grid_html = ob_get_clean();

	$ctx    = typee_catalog_context( $tt, $_GET );
	$chips  = typee_render_active_chips( $_GET, $base_url );
	$pagin  = typee_render_pagination( (int) $query->max_num_pages, $paged, $base_url, $_GET );
	$quick  = typee_render_quick_pills( $ctx, array_merge( $_GET, array( 'base_url' => $base_url ) ), typee_facet_counts( $tt ), (int) wp_count_posts( 'product' )->publish );

	wp_send_json_success(
		array(
			'total'          => $total,
			'activeCount'    => $chips['count'],
			'chipsHtml'      => $chips['html'],
			'countHtml'      => typee_render_result_count( $total, $paged, $per_page ),
			'gridHtml'       => $grid_html,
			'paginationHtml' => $pagin,
			'quickHtml'      => $quick,
		)
	);
}
add_action( 'wp_ajax_typee_filter_catalog', 'typee_ajax_filter_catalog' );
add_action( 'wp_ajax_nopriv_typee_filter_catalog', 'typee_ajax_filter_catalog' );

/**
 * Khoảng giá của term hiện tại (gồm term con) cho ô giá tối thiểu/tối đa và dual slider.
 */
function typee_price_bounds( $tt = 0 ) {
	global $wpdb;
	$scope = typee_scope_ttids( $tt );
	$join  = $scope ? "INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = l.product_id AND tr.term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $scope ) ) . ')' : '';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
	$row = $wpdb->get_row( "SELECT MIN(l.min_price) mn, MAX(l.max_price) mx FROM {$wpdb->wc_product_meta_lookup} l {$join} WHERE l.min_price > 0" );
	return array(
		'min' => $row ? (float) $row->mn : 0,
		'max' => $row ? (float) $row->mx : 10000000,
	);
}

/**
 * Bỏ thanh tiêu đề danh mục mặc định của Flatsome & các khối đếm/sắp xếp/phân trang trùng lặp của WooCommerce
 * (vì archive-product.php của TYPEE đã render sẵn trong thanh công cụ và vùng AJAX riêng).
 */
add_action(
	'wp',
	function () {
		if ( typee_is_catalog() ) {
			remove_action( 'flatsome_after_header', 'flatsome_category_header' );
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
			remove_action( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 );
			remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
			remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
		}
	}
);

/**
 * Mọi trang danh mục (cửa hàng, danh mục, thẻ, thuộc tính, tìm kiếm sản phẩm) dùng chung giao diện danh mục của TYPEE.
 * Ưu tiên 999 để không plugin/theme nào (Flatsome, WooCommerce) ghi đè sang template mặc định.
 */
add_filter(
	'template_include',
	function ( $template ) {
		if ( typee_is_catalog() && ! typee_current_virtual() ) {
			$own = TYPEE_CHILD_DIR . '/woocommerce/archive-product.php';
			if ( file_exists( $own ) ) {
				return $own;
			}
		}
		return $template;
	},
	999
);

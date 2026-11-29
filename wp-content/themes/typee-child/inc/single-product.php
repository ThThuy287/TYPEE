<?php
/**
 * Trang Chi Tiết Sản Phẩm (Single Product – Figma 32:2, file sFrv4oiIgRBRbGIaBbUgTw).
 *
 * - Thư viện ảnh, bảng thông số kỹ thuật (ACF `attribute_*` + thuộc tính WooCommerce + SKU/trọng lượng/kích thước).
 * - Dữ liệu đánh giá thật từ WooCommerce (thống kê sao, lọc, sắp xếp, phân trang) – render bằng markup của theme, không dùng danh sách mặc định của WooCommerce.
 * - Bundle "Thường được mua cùng" lấy từ sản phẩm liên kết chéo (cross-sell) của WooCommerce.
 * - Endpoint AJAX `typee_single_add_to_cart` có Nonce, hỗ trợ Simple & Variable, dịch vụ Modding và chế độ `buy_now`.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tổng hợp toàn bộ ảnh sản phẩm (Featured + Gallery) dưới dạng mảng chuẩn cho Gallery & Lightbox.
 *
 * @param WC_Product $product Sản phẩm.
 * @return array<int, array{id:int,full:string,large:string,thumb:string,alt:string}>
 */
function typee_single_gallery_items( $product ) {
	$ids  = array();
	$main = (int) $product->get_image_id();
	if ( $main ) {
		$ids[] = $main;
	}
	foreach ( $product->get_gallery_image_ids() as $gid ) {
		$gid = (int) $gid;
		if ( $gid && ! in_array( $gid, $ids, true ) ) {
			$ids[] = $gid;
		}
	}

	$items = array();
	$title = $product->get_name();
	foreach ( $ids as $id ) {
		$full  = wp_get_attachment_image_url( $id, 'full' );
		$large = wp_get_attachment_image_url( $id, 'woocommerce_single' );
		$thumb = wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' );
		if ( ! $full && ! $large ) {
			continue;
		}
		$alt     = get_post_meta( $id, '_wp_attachment_image_alt', true );
		$items[] = array(
			'id'    => $id,
			'full'  => $full ? $full : $large,
			'large' => $large ? $large : $full,
			'thumb' => $thumb ? $thumb : ( $large ? $large : $full ),
			'alt'   => $alt ? $alt : $title,
		);
	}

	if ( empty( $items ) ) {
		$ph      = wc_placeholder_img_src( 'woocommerce_single' );
		$items[] = array(
			'id'    => 0,
			'full'  => $ph,
			'large' => $ph,
			'thumb' => $ph,
			'alt'   => $title,
		);
	}

	return $items;
}

/**
 * Tổng hợp toàn bộ bảng thông số kỹ thuật từ DB (ACF `attribute_*`, WooCommerce Product Attributes, SKU, Trọng lượng, Kích thước).
 *
 * @param WC_Product $product Sản phẩm.
 * @return array<int, array{label:string,value:string}>
 */
function typee_single_specs_rows( $product ) {
	$rows = array();
	$seen = array();

	$add_row = function ( $label, $value ) use ( &$rows, &$seen ) {
		$label = trim( (string) $label );
		$value = trim( wp_strip_all_tags( (string) $value ) );
		if ( '' === $label || '' === $value ) {
			return;
		}
		$key = mb_strtolower( $label, 'UTF-8' );
		if ( isset( $seen[ $key ] ) ) {
			return;
		}
		$seen[ $key ] = true;
		$rows[]       = array(
			'label' => $label,
			'value' => $value,
		);
	};

	// 1. Thông số EAV theo nhóm sản phẩm (ACF postmeta `attribute_*`).
	foreach ( typee_product_specs( $product ) as $spec ) {
		$add_row( $spec['label'], $spec['value'] );
	}

	// 2. Các thuộc tính WooCommerce chuẩn (Product Attributes / `pa_*` và Custom Attributes).
	foreach ( $product->get_attributes() as $attr ) {
		if ( ! $attr instanceof WC_Product_Attribute ) {
			continue;
		}
		$label = wc_attribute_label( $attr->get_name(), $product );
		if ( $attr->is_taxonomy() ) {
			$vals = wc_get_product_terms( $product->get_id(), $attr->get_name(), array( 'fields' => 'names' ) );
			$val  = is_array( $vals ) ? implode( ', ', $vals ) : '';
		} else {
			$val = implode( ', ', $attr->get_options() );
		}
		$add_row( $label, $val );
	}

	// 3. Thông tin cơ bản từ WC_Product.
	if ( $product->get_sku() ) {
		$add_row( 'Mã sản phẩm (SKU)', $product->get_sku() );
	}
	$cats = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
	if ( ! is_wp_error( $cats ) && ! empty( $cats ) ) {
		$add_row( 'Danh mục', implode( ', ', $cats ) );
	}
	if ( $product->has_weight() ) {
		$add_row( 'Trọng lượng', wc_format_weight( $product->get_weight() ) );
	}
	if ( $product->has_dimensions() ) {
		$add_row( 'Kích thước', wc_format_dimensions( $product->get_dimensions( false ) ) );
	}

	return $rows;
}

/**
 * Nhận diện mã màu swatch trực quan nếu tên tùy chọn là màu sắc phổ biến (tiếng Việt & tiếng Anh).
 *
 * @param string $label Tên tùy chọn (vd: "Đen (Black)", "Silver", "Vàng Gold").
 * @return string Hex color hoặc '' nếu không phải màu.
 */
function typee_guess_swatch_color( $label ) {
	$s   = mb_strtolower( $label, 'UTF-8' );
	$map = array(
		'đen'        => '#18181b',
		'black'      => '#18181b',
		'trắng'      => '#f8fafc',
		'white'      => '#f8fafc',
		'bạc'        => '#cbd5e1',
		'silver'     => '#cbd5e1',
		'xám'        => '#64748b',
		'gray'       => '#64748b',
		'grey'       => '#64748b',
		'vàng'       => '#eab308',
		'gold'       => '#d97706',
		'yellow'     => '#eab308',
		'cam'        => '#ff5722',
		'orange'     => '#ff5722',
		'đỏ'         => '#dc2626',
		'red'        => '#dc2626',
		'hồng'       => '#ec4899',
		'pink'       => '#ec4899',
		'tím'        => '#7c3aed',
		'purple'     => '#7c3aed',
		'violet'     => '#7c3aed',
		'xanh dương' => '#2563eb',
		'navy'       => '#1e2a44',
		'midnight'   => '#082f49',
		'blue'       => '#2563eb',
		'xanh lá'    => '#16a34a',
		'green'      => '#16a34a',
		'kem'        => '#f5f0e1',
		'cream'      => '#f5f0e1',
		'nâu'        => '#78350f',
		'brown'      => '#78350f',
	);
	foreach ( $map as $kw => $hex ) {
		if ( false !== mb_strpos( $s, $kw, 0, 'UTF-8' ) ) {
			return $hex;
		}
	}
	return '';
}

/* ==========================================================================
   Thương hiệu, Modding & Bundle
   ========================================================================== */

/**
 * Thương hiệu hiển thị ở dòng đầu khối thông tin (postmeta `_typee_brand`).
 *
 * @param WC_Product $product Sản phẩm.
 * @return string
 */
function typee_single_brand( $product ) {
	$brand = trim( (string) get_post_meta( $product->get_id(), '_typee_brand', true ) );
	return '' !== $brand ? $brand : 'TYPEE Studio';
}

/**
 * Dịch vụ Modding tại Studio có được bật cho sản phẩm không (postmeta `_typee_modding_enabled` = yes).
 *
 * @param WC_Product $product Sản phẩm.
 * @return bool
 */
function typee_single_modding_enabled( $product ) {
	return 'yes' === get_post_meta( $product->get_id(), '_typee_modding_enabled', true );
}

/**
 * Giá dịch vụ Modding (VNĐ, 0 = miễn phí) – postmeta `_typee_modding_price`.
 *
 * @param WC_Product $product Sản phẩm.
 * @return float
 */
function typee_single_modding_price( $product ) {
	return (float) get_post_meta( $product->get_id(), '_typee_modding_price', true );
}

/**
 * Giá niêm yết của dịch vụ Modding để gạch ngang – postmeta `_typee_modding_list`.
 *
 * @param WC_Product $product Sản phẩm.
 * @return float
 */
function typee_single_modding_list( $product ) {
	return (float) get_post_meta( $product->get_id(), '_typee_modding_list', true );
}

/**
 * Sản phẩm trong bundle "Thường được mua cùng": tối đa 2 sản phẩm Simple liên kết chéo, còn hàng.
 *
 * @param WC_Product $product Sản phẩm hiện tại.
 * @return WC_Product[]
 */
function typee_single_bundle_items( $product ) {
	$items = array();
	$ids   = array_values( array_filter( array_map( 'absint', (array) $product->get_cross_sell_ids() ) ) );
	foreach ( $ids as $id ) {
		if ( count( $items ) >= 2 ) {
			break;
		}
		if ( $id === (int) $product->get_id() ) {
			continue;
		}
		$p = wc_get_product( $id );
		if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() || ! $p->is_type( 'simple' ) || ! $p->is_purchasable() || ! $p->is_in_stock() ) {
			continue;
		}
		$items[] = $p;
	}
	return $items;
}

/* ==========================================================================
   Đánh giá (WooCommerce comments type "review")
   ========================================================================== */

/**
 * Danh sách ảnh thực tế đính kèm đánh giá (comment meta `typee_review_images`: mảng attachment ID).
 *
 * @param int $comment_id ID bình luận.
 * @return int[]
 */
function typee_single_review_images( $comment_id ) {
	$ids = get_comment_meta( $comment_id, 'typee_review_images', true );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'absint', $ids ) ) );
}

/**
 * Thống kê đánh giá đã duyệt: tổng, điểm trung bình, phân bố 1–5 sao, tỷ lệ khuyên dùng, ảnh thực tế.
 *
 * @param WC_Product $product Sản phẩm.
 * @return array
 */
function typee_single_review_stats( $product ) {
	$comments = get_comments(
		array(
			'post_id' => $product->get_id(),
			'status'  => 'approve',
			'type'    => 'review',
			'number'  => 0,
		)
	);

	$dist        = array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 );
	$rated       = 0;
	$sum         = 0;
	$with_images = 0;
	$image_total = 0;
	$gallery     = array();

	foreach ( $comments as $c ) {
		$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		if ( $rating >= 1 && $rating <= 5 ) {
			$dist[ $rating ]++;
			$sum += $rating;
			$rated++;
		}
		$imgs = typee_single_review_images( $c->comment_ID );
		if ( ! empty( $imgs ) ) {
			$with_images++;
			$image_total += count( $imgs );
			foreach ( $imgs as $aid ) {
				if ( count( $gallery ) < 6 ) {
					$gallery[] = $aid;
				}
			}
		}
	}

	return array(
		'total'       => count( $comments ),
		'rated'       => $rated,
		'avg'         => $rated ? round( $sum / $rated, 1 ) : 0,
		'dist'        => $dist,
		'recommend'   => $rated ? (int) round( ( $dist[4] + $dist[5] ) / $rated * 100 ) : 0,
		'with_images' => $with_images,
		'image_total' => $image_total,
		'gallery'     => $gallery,
	);
}

/**
 * Danh sách đánh giá theo bộ lọc / sắp xếp / trang.
 *
 * @param WC_Product $product  Sản phẩm.
 * @param string     $filter   all | images | 1..5.
 * @param string     $sort     newest | highest | images.
 * @param int        $page     Trang hiện tại (từ 1).
 * @param int        $per_page Số đánh giá mỗi trang.
 * @return array{items:array,total:int,pages:int,page:int}
 */
function typee_single_reviews_list( $product, $filter, $sort, $page, $per_page ) {
	$comments = get_comments(
		array(
			'post_id' => $product->get_id(),
			'status'  => 'approve',
			'type'    => 'review',
			'number'  => 0,
		)
	);

	$rows = array();
	foreach ( $comments as $c ) {
		$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		$images = typee_single_review_images( $c->comment_ID );
		if ( 'images' === $filter && empty( $images ) ) {
			continue;
		}
		if ( ctype_digit( (string) $filter ) && (int) $filter !== $rating ) {
			continue;
		}
		$rows[] = array(
			'comment' => $c,
			'rating'  => $rating,
			'images'  => $images,
		);
	}

	if ( 'highest' === $sort ) {
		usort(
			$rows,
			function ( $a, $b ) {
				if ( $a['rating'] !== $b['rating'] ) {
					return $b['rating'] - $a['rating'];
				}
				return strcmp( $b['comment']->comment_date_gmt, $a['comment']->comment_date_gmt );
			}
		);
	} elseif ( 'images' === $sort ) {
		$with    = array();
		$without = array();
		foreach ( $rows as $r ) {
			if ( ! empty( $r['images'] ) ) {
				$with[] = $r;
			} else {
				$without[] = $r;
			}
		}
		$rows = array_merge( $with, $without );
	}

	$total = count( $rows );
	$pages = max( 1, (int) ceil( $total / $per_page ) );
	$page  = min( max( 1, (int) $page ), $pages );

	return array(
		'items' => array_slice( $rows, ( $page - 1 ) * $per_page, $per_page ),
		'total' => $total,
		'pages' => $pages,
		'page'  => $page,
	);
}

/**
 * Chữ viết tắt trên avatar: chữ cái đầu của tên đầu và tên cuối (bỏ phần trong ngoặc).
 *
 * @param string $name Tên tác giả.
 * @return string
 */
function typee_single_initials( $name ) {
	$name  = trim( preg_replace( '/\(.*?\)/u', '', (string) $name ) );
	$parts = array_values( array_filter( preg_split( '/\s+/u', $name ) ) );
	if ( empty( $parts ) ) {
		return '?';
	}
	$first = mb_substr( $parts[0], 0, 1, 'UTF-8' );
	$last  = mb_substr( $parts[ count( $parts ) - 1 ], 0, 1, 'UTF-8' );
	return mb_strtoupper( $first . ( count( $parts ) > 1 ? $last : '' ), 'UTF-8' );
}

/* ==========================================================================
   AJAX Thêm vào giỏ (Simple, Variable, Modding, Mua ngay)
   ========================================================================== */

/**
 * AJAX: Thêm vào giỏ hàng từ trang Chi tiết sản phẩm (hỗ trợ cả Simple & Variable + chế độ Mua ngay).
 */
function typee_ajax_single_add_to_cart() {
	check_ajax_referer( 'typee_single_cart_nonce', 'nonce' );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Giỏ hàng hiện chưa sẵn sàng.' ), 400 );
	}

	$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$quantity     = isset( $_POST['quantity'] ) ? max( 1, wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) ) : 1; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$buy_now      = ! empty( $_POST['buy_now'] );

	$product = wc_get_product( $product_id );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.' ), 404 );
	}

	$variations = array();
	foreach ( $_POST as $k => $v ) {
		if ( 0 === strpos( (string) $k, 'attribute_' ) ) {
			$variations[ sanitize_text_field( wp_unslash( $k ) ) ] = sanitize_text_field( wp_unslash( $v ) );
		}
	}

	if ( $product->is_type( 'variable' ) ) {
		if ( ! $variation_id ) {
			wp_send_json_error( array( 'message' => 'Vui lòng chọn đầy đủ phiên bản / thuộc tính sản phẩm trước khi mua.' ), 400 );
		}
		$var_obj = wc_get_product( $variation_id );
		if ( ! $var_obj || (int) $var_obj->get_parent_id() !== $product_id ) {
			wp_send_json_error( array( 'message' => 'Biến thể không hợp lệ. Vui lòng chọn lại.' ), 400 );
		}
		if ( ! $var_obj->is_purchasable() || ! $var_obj->is_in_stock() ) {
			wp_send_json_error( array( 'message' => 'Phiên bản bạn chọn hiện đã hết hàng.' ), 400 );
		}
	} elseif ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		wp_send_json_error( array( 'message' => 'Sản phẩm hiện đang hết hàng.' ), 400 );
	}

	$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations );
	if ( ! $passed ) {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();
		$msg = ! empty( $notices[0]['notice'] ) ? wp_strip_all_tags( $notices[0]['notice'] ) : 'Không thể thêm sản phẩm vào giỏ hàng.';
		wp_send_json_error( array( 'message' => $msg ), 400 );
	}

	// Dịch vụ Modding: chỉ ghi nhận khi sản phẩm bật dịch vụ (kiểm tra lại phía server).
	$cart_item_data = array();
	if ( isset( $_POST['typee_modding'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['typee_modding'] ) ) && typee_single_modding_enabled( $product ) ) {
		$cart_item_data['typee_modding'] = 1;
	}

	$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variations, $cart_item_data );
	if ( ! $added ) {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();
		$msg = ! empty( $notices[0]['notice'] ) ? wp_strip_all_tags( $notices[0]['notice'] ) : 'Số lượng vượt quá tồn kho hiện có hoặc sản phẩm không thể mua.';
		wp_send_json_error( array( 'message' => $msg ), 400 );
	}

	do_action( 'woocommerce_ajax_added_to_cart', $product_id );
	WC()->cart->calculate_totals();

	$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', array() );

	wp_send_json_success(
		array(
			'message'     => 'Đã thêm sản phẩm vào giỏ hàng!',
			'cartCount'   => (int) WC()->cart->get_cart_contents_count(),
			'fragments'   => $fragments,
			'redirectUrl' => $buy_now ? wc_get_checkout_url() : '',
		)
	);
}
add_action( 'wp_ajax_typee_single_add_to_cart', 'typee_ajax_single_add_to_cart' );
add_action( 'wp_ajax_nopriv_typee_single_add_to_cart', 'typee_ajax_single_add_to_cart' );

/**
 * Hiển thị dịch vụ Modding trong giỏ hàng và tính phí (giá × số lượng) nếu giá > 0.
 */
add_filter(
	'woocommerce_get_item_data',
	function ( $data, $cart_item ) {
		if ( ! empty( $cart_item['typee_modding'] ) ) {
			$data[] = array(
				'name'  => 'Dịch vụ',
				'value' => 'Modding tại Studio',
			);
		}
		return $data;
	},
	10,
	2
);

add_action(
	'woocommerce_cart_calculate_fees',
	function ( $cart ) {
		if ( ! $cart || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}
		$total = 0.0;
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['typee_modding'] ) || empty( $item['product_id'] ) ) {
				continue;
			}
			$p = wc_get_product( $item['product_id'] );
			if ( $p ) {
				$total += typee_single_modding_price( $p ) * (int) $item['quantity'];
			}
		}
		if ( $total > 0 ) {
			$cart->add_fee( 'Dịch vụ Modding tại Studio', $total );
		}
	}
);

/**
 * Bỏ các thanh tiêu đề / breadcrumb mặc định của Flatsome trên trang Chi tiết sản phẩm.
 */
add_action(
	'wp',
	function () {
		if ( function_exists( 'is_product' ) && is_product() ) {
			remove_action( 'flatsome_after_header', 'flatsome_product_header' );
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		}
	}
);

/**
 * Đảm bảo mọi trang Chi tiết sản phẩm luôn nạp template single-product.php của theme con TYPEE
 * (tránh Flatsome chặn trước bằng layout mặc định).
 */
add_filter(
	'template_include',
	function ( $template ) {
		if ( function_exists( 'is_product' ) && is_product() && ! typee_current_virtual() ) {
			$own = TYPEE_CHILD_DIR . '/woocommerce/single-product.php';
			if ( file_exists( $own ) ) {
				return $own;
			}
		}
		return $template;
	},
	50
);

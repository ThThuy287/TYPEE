<?php
// Kiểm tra nhanh sau khi sửa: docker exec -i typee-wordpress php -d memory_limit=-1 < scripts/verify-typee.php
require '/var/www/html/wp-load.php';
global $wpdb;
$fail = 0;
$ok   = function ( $cond, $label ) use ( &$fail ) {
	echo ( $cond ? 'PASS' : 'FAIL' ) . '  ' . $label . "\n";
	if ( ! $cond ) {
		$fail++;
	}
};
$count = function ( $t ) use ( $wpdb ) {
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . TYPEE_Addon_DB::table( $t ) ); // phpcs:ignore WordPress.DB
};

// --- Bí mật & cấu hình ---
$smtp = get_option( 'wp_mail_smtp' );
$ok( false === get_option( 'wp_mail_smtp_mail_key' ), 'wp_mail_smtp_mail_key đã xóa' );
$ok( empty( $smtp['smtp']['pass'] ) && empty( $smtp['smtp']['user'] ), 'SMTP user/pass rỗng trong DB' );
$ok( ! in_array( 'snapchat-for-woocommerce/snapchat-for-woocommerce.php', (array) get_option( 'active_plugins' ), true ), 'snapchat plugin không active' );
$ok( '15' === (string) get_option( 'woocommerce_hold_stock_minutes' ), 'hold_stock_minutes = 15' );
$ok( ! get_post( 1 ) && ! get_post( 2 ), 'bài/trang mẫu WP đã xóa' );

// --- 7 bảng add-on ---
foreach ( array( 'eav_attribute', 'product_value', 'compatibility_rule', 'compatibility_rule_condition', 'inventory_hold', 'inventory_hold_item', 'payment_transaction' ) as $t ) {
	$ok( (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', TYPEE_Addon_DB::table( $t ) ) ), "bảng typee_$t tồn tại" ); // phpcs:ignore WordPress.DB
}
$ok( $count( 'eav_attribute' ) >= 14 && $count( 'product_value' ) > 100 && $count( 'compatibility_rule' ) >= 3, 'seed EAV / product_value / rule' );

// --- Dữ liệu demo ---
$k3 = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='attribute_pcb' AND meta_value='Hotswap 3-pin'" ); // phpcs:ignore WordPress.DB
$ok( $k3 >= 10, "kit mạch 3-pin >= 10 ($k3)" );
$ok( count( wc_get_product_ids_on_sale() ) >= 10, 'sản phẩm giảm giá >= 10' );
$ok( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='_price' AND meta_value+0>1000 AND MOD(meta_value+0,1000)<>0" ), 'không còn giá lẻ' ); // phpcs:ignore WordPress.DB

// --- Tiện ích chọn dữ liệu thật ---
$kits = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'category' => array( 'kit' ), 'stock_status' => 'instock' ) );
$caps = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'category' => array( 'keycap' ), 'stock_status' => 'instock' ) );
$sws  = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'category' => array( 'switch' ), 'stock_status' => 'instock' ) );
$attr = function ( $p, $names ) {
	return TYPEE_Rule_Engine::get_attribute_value( $p, $names );
};
$kit_with = function ( $pred ) use ( $kits, $attr ) {
	foreach ( $kits as $k ) {
		if ( $pred( $attr( $k, array( 'pcb', 'attribute_pcb' ) ), $attr( $k, array( 'layout', 'attribute_layout' ) ) ) ) {
			return $k;
		}
	}
	return null;
};
$cap_with = function ( $needle ) use ( $caps ) {
	foreach ( $caps as $c ) {
		if ( false !== stripos( (string) get_post_meta( $c->get_id(), 'attribute_supported_layout', true ), $needle ) ) {
			return $c;
		}
	}
	return null;
};
// Trả [switch_id, variation_id, pin] đầu tiên còn hàng, thỏa $want ('5' hoặc 'not5').
$sw_pick = function ( $want ) use ( $sws, $attr ) {
	foreach ( $sws as $s ) {
		$cands = $s->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $s->get_children() ) ) : array( $s );
		foreach ( $cands as $c ) {
			if ( ! $c->is_in_stock() ) {
				continue;
			}
			$pin = $attr( $c, array( 'so-chan-pin', 'attribute_so-chan-pin', 'pin', 'attribute_pin' ) );
			$is5 = ( false !== stripos( $pin, '5-pin' ) && false === stripos( $pin, '3-pin' ) );
			if ( ( '5' === $want && $is5 ) || ( 'not5' === $want && ! $is5 ) ) {
				return array( $s->get_id(), $c->is_type( 'variation' ) ? $c->get_id() : 0, $pin );
			}
		}
	}
	return null;
};
$v = function ( $kit, $sw, $cap, $packs = 10 ) {
	return TYPEE_Rule_Engine::validate_configuration( $kit ? $kit->get_id() : 0, $sw ? $sw[0] : 0, $cap ? $cap->get_id() : 0, $packs, array( 'switch_variation_id' => $sw ? $sw[1] : 0, 'switches_per_pack' => 35 ) );
};

// --- Rule 1 ---
$k3pin = $kit_with( function ( $pcb ) { return false !== stripos( $pcb, '3-pin' ); } );
$k5pin = $kit_with( function ( $pcb ) { return false === stripos( $pcb, '3-pin' ); } );
$sw5   = $sw_pick( '5' );
$sw3   = $sw_pick( 'not5' );
$ok( $k3pin && $sw5, 'tìm được Kit 3-pin và Switch 5-pin còn hàng' );
if ( $k3pin && $sw5 ) {
	$r = $v( $k3pin, $sw5, null );
	$ok( ! $r['is_valid'], 'Rule 1: Kit 3-pin + Switch 5-pin bị chặn' );
	$wpdb->update( TYPEE_Addon_DB::table( 'compatibility_rule' ), array( 'is_active' => 0 ), array( 'rule_code' => 'RULE_PIN_3_VS_5' ) ); // phpcs:ignore WordPress.DB
	TYPEE_Addon_DB::bump_cache();
	$r2 = $v( $k3pin, $sw5, null );
	$ok( $r2['is_valid'], 'Tắt RULE_PIN_3_VS_5 trong Admin → hợp lệ (' . implode( '|', $r2['errors'] ) . ')' );
	$wpdb->update( TYPEE_Addon_DB::table( 'compatibility_rule' ), array( 'is_active' => 1 ), array( 'rule_code' => 'RULE_PIN_3_VS_5' ) ); // phpcs:ignore WordPress.DB
	TYPEE_Addon_DB::bump_cache();
	$ok( ! $v( $k3pin, $sw5, null )['is_valid'], 'Bật lại luật → chặn lại' );
}
if ( $k3pin && $sw3 ) {
	$ok( $v( $k3pin, $sw3, null )['is_valid'], 'Kit 3-pin + Switch không 5-pin hợp lệ' );
}

// --- Rule 2 / Alice ---
$ok( 70 === TYPEE_Rule_Engine::get_min_switches_needed( 'Alice' ), 'Alice cần 70 switch' );

// --- Rule 3 ---
$kbig = $kit_with( function ( $pcb, $layout ) { return in_array( strtolower( $layout ), array( 'tkl', '75%', '96%', '98%', 'fullsize', 'alice' ), true ); } );
$cc   = $cap_with( '60% / 65% Compact' );
$ca   = $cap_with( 'Base Kit 104' );
$ok( $kbig && $cc, 'tìm được Kit layout lớn và Keycap compact' );
if ( $kbig && $cc ) {
	$ok( ! $v( $kbig, null, $cc, 0 )['is_valid'], 'Rule 3: keycap compact trên Kit ' . $attr( $kbig, array( 'layout' ) ) . ' bị chặn' );
}
$k65 = $kit_with( function ( $pcb, $layout ) { return in_array( strtolower( $layout ), array( '65%', '75%', '96%', '98%', 'alice' ), true ); } );
if ( $k65 && $ca ) {
	$ok( ! empty( $v( $k65, null, $ca, 0 )['warnings'] ), 'Rule 3: keycap ANSI 104 trên Kit ' . $attr( $k65, array( 'layout' ) ) . ' có cảnh báo' );
}

// --- Giảm giá Bundle chỉ cho dòng từ Builder ---
$bk = $k5pin; $bs = $sw_pick( 'not5' ); $bc = $cap_with( 'Full' );
if ( $bk && $bs && $bc ) {
	wc_load_cart();
	$add = function ( $id, $qty, $data ) {
		$p = wc_get_product( $id );
		$vid = 0; $attrs = array(); $pid = $id;
		if ( $p && $p->is_type( 'variation' ) ) {
			$vid = $p->get_id(); $pid = $p->get_parent_id(); $attrs = $p->get_variation_attributes();
		}
		return WC()->cart->add_to_cart( $pid, $qty, $vid, $attrs, $data );
	};
	$sid = $bs[1] ? $bs[1] : $bs[0];
	WC()->cart->empty_cart();
	$add( $bk->get_id(), 1, array() ); $add( $sid, 1, array() ); $add( $bc->get_id(), 1, array() );
	WC()->cart->calculate_totals();
	$info = TYPEE_Checkout_Service::inspect_cart_bundle( WC()->cart );
	$ok( ! $info['is_bundle'] && 0.0 === (float) $info['bundle_sub'], 'Mua lẻ Kit+Switch+Keycap: KHÔNG được -5%' );
	WC()->cart->empty_cart();
	$data = array( 'is_typee_builder' => 1, 'typee_bundle_id' => 'BND-TEST', 'kit_id' => $bk->get_id(), 'switch_id' => $bs[0], 'keycap_id' => $bc->get_id(), 'switch_pack_qty' => 10, 'switch_variation_id' => $bs[1], 'switches_per_pack' => 35 );
	$a = $add( $bk->get_id(), 1, $data ); $b = $add( $sid, 10, $data ); $c = $add( $bc->get_id(), 1, $data );
	WC()->cart->calculate_totals();
	$info = TYPEE_Checkout_Service::inspect_cart_bundle( WC()->cart );
	$ok( $a && $b && $c, 'thêm 3 dòng Builder vào giỏ' );
	$ok( $info['is_bundle'] && $info['bundle_sub'] > 0, 'Dòng từ Builder hợp lệ: được -5%' );
	WC()->cart->empty_cart();
} else {
	$ok( false, 'không đủ dữ liệu để test bundle' );
}

// --- Mã giảm giá TYPEENEW10 & TYPEENUMBERONE ---
TYPEE_Checkout_Service::sync_promo_coupons();
$cid1 = wc_get_coupon_id_by_code( 'typeenew10' );
$cid2 = wc_get_coupon_id_by_code( 'typeenumberone' );
$c1   = $cid1 ? new WC_Coupon( $cid1 ) : null;
$c2   = $cid2 ? new WC_Coupon( $cid2 ) : null;
$ok( $cid1 > 0 && $c1 && 1 === (int) $c1->get_usage_limit_per_user(), 'DB lưu TYPEENEW10 với usage_limit_per_user = 1' );
$ok( $cid2 > 0 && $c2 && 5000001 === (int) $c2->get_minimum_amount(), 'DB lưu TYPEENUMBERONE với minimum_amount = 5.000.001' );

$simples = wc_get_products( array( 'status' => 'publish', 'type' => 'simple', 'limit' => 30, 'stock_status' => 'instock' ) );
$non_bundles = array();
foreach ( $simples as $sp ) {
	$slugs = wp_get_post_terms( $sp->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	if ( ! is_wp_error( $slugs ) && ! in_array( 'bundle', $slugs, true ) && (float) $sp->get_price() > 0 && (float) $sp->get_price() <= 5000000.0 ) {
		$non_bundles[] = $sp;
	}
}
if ( $c1 && $c2 && count( $non_bundles ) >= 2 ) {
	wc_load_cart();
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $non_bundles[0]->get_id(), 1 );
	WC()->cart->calculate_totals();

	wp_set_current_user( 0 );
	$ok( is_wp_error( ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c1 ) ), 'TYPEENEW10: chặn khách chưa đăng nhập' );
	wp_set_current_user( 1 );
	$ok( is_wp_error( ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c1 ) ), 'TYPEENEW10: chặn tài khoản đã từng dùng/đặt đơn (ID=1)' );

	$tmp_uid = wp_create_user( 'typee_test_' . wp_generate_password( 6, false, false ), wp_generate_password( 12 ), 'typee_test_' . wp_generate_password( 6, false, false ) . '@example.com' );
	$tmp_oid = 0;
	if ( ! is_wp_error( $tmp_uid ) && $tmp_uid > 0 ) {
		try {
			wp_set_current_user( $tmp_uid );
			$ok( true === ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c1 ), 'TYPEENEW10: hợp lệ cho đơn đầu tiên của tài khoản mới' );
			$tmp_o = wc_create_order( array( 'customer_id' => $tmp_uid, 'status' => 'processing' ) );
			if ( ! is_wp_error( $tmp_o ) && $tmp_o ) {
				$tmp_oid = $tmp_o->get_id();
				$ok( is_wp_error( ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c1 ) ), 'TYPEENEW10: chặn từ đơn thứ 2 trở đi của tài khoản' );
			}
		} finally {
			wp_set_current_user( 0 );
			if ( $tmp_oid ) {
				$del_o = wc_get_order( $tmp_oid );
				if ( $del_o ) {
					$del_o->delete( true );
				}
			}
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $tmp_uid );
		}
	} else {
		$ok( false, 'không tạo được tài khoản test TYPEENEW10' );
	}

	$ok( is_wp_error( ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c2 ) ), 'TYPEENUMBERONE: chặn đơn <= 5.000.000₫' );
	for ( $i = 1; $i < count( $non_bundles ) && (float) WC()->cart->get_subtotal() <= 5000000.0; $i++ ) {
		WC()->cart->add_to_cart( $non_bundles[ $i ]->get_id(), 1 );
	}
	WC()->cart->calculate_totals();
	if ( (float) WC()->cart->get_subtotal() > 5000000.0 ) {
		$ok( true === ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c2 ), 'TYPEENUMBERONE: hợp lệ cho đơn > 5.000.000₫ không phải bundle' );
	} else {
		$ok( false, 'không đủ sản phẩm lẻ để test tổng > 5.000.000₫' );
	}

	if ( $bk && $bs && $bc ) {
		WC()->cart->empty_cart();
		$bdata = array( 'is_typee_builder' => 1, 'typee_bundle_id' => 'BND-TEST-5M', 'kit_id' => $bk->get_id(), 'switch_id' => $bs[0], 'keycap_id' => $bc->get_id(), 'switch_pack_qty' => 10, 'switch_variation_id' => $bs[1], 'switches_per_pack' => 35 );
		$sid   = $bs[1] ? $bs[1] : $bs[0];
		WC()->cart->add_to_cart( $bk->get_id(), 1, 0, array(), $bdata );
		WC()->cart->add_to_cart( $bs[0], 10, $bs[1], $bs[1] ? wc_get_product( $bs[1] )->get_variation_attributes() : array(), $bdata );
		WC()->cart->add_to_cart( $bc->get_id(), 1, 0, array(), $bdata );
		for ( $i = 0; $i < count( $non_bundles ) && (float) WC()->cart->get_subtotal() <= 5000000.0; $i++ ) {
			WC()->cart->add_to_cart( $non_bundles[ $i ]->get_id(), 1 );
		}
		WC()->cart->calculate_totals();
		$ok( (float) WC()->cart->get_subtotal() > 5000000.0 && is_wp_error( ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c2 ) ), 'TYPEENUMBERONE: chặn đơn > 5.000.000₫ có Bundle' );
	}
	WC()->cart->empty_cart();
} else {
	$ok( false, 'không đủ dữ liệu để test coupon' );
}

// --- Hold Inventory ---
if ( $kits ) {
	$h = TYPEE_Addon_DB::create_or_refresh_hold( array( $kits[0]->get_id() => 1 ), 0, 'verify-test' );
	$ok( ! is_wp_error( $h ) && 900 === $h['ttl_seconds'], 'Hold 15 phút tạo được' . ( is_wp_error( $h ) ? ': ' . $h->get_error_message() : '' ) );
	if ( ! is_wp_error( $h ) ) {
		$wpdb->delete( TYPEE_Addon_DB::table( 'inventory_hold_item' ), array( 'hold_id' => $h['hold_id'] ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( TYPEE_Addon_DB::table( 'inventory_hold' ), array( 'hold_id' => $h['hold_id'] ) ); // phpcs:ignore WordPress.DB
	}
}

// --- Bảo hành chỉ khi đã giao ---
$o = new WC_Order();
$o->set_status( 'pending' );
$ok( ! typee_tracking_calc_warranty( $o )['isActive'], 'Đơn pending: bảo hành chưa kích hoạt' );
$o->set_status( 'completed' );
$ok( typee_tracking_calc_warranty( $o )['isActive'], 'Đơn completed: bảo hành có hiệu lực' );

echo $fail ? "\n$fail FAILED\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );

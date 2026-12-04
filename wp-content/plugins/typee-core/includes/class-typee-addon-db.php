<?php
/**
 * TYPEE Add-on DB: 7 bảng riêng theo ERD (BT3), Hold Inventory 15 phút, luật tương thích động.
 *
 * @package typee-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TYPEE_Addon_DB {

	const SCHEMA_VER      = '1.0.0';
	const HOLD_TTL        = 900; // 15 phút (UR-003 / FR-004).
	const CRON_HOOK       = 'typee_cron_release_holds';
	const SYSTEM_RULES    = array( 'RULE_PIN_3_VS_5', 'RULE_MIN_SWITCH_QTY', 'RULE_KEYCAP_LAYOUT' );
	const PAYMENT_METHODS = array( 'typee_vietqr', 'typee_momo', 'typee_vnpay' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 5 );
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_interval' ) );
		add_action( 'init', array( __CLASS__, 'schedule_cron' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'release_expired_holds' ) );
		// Phòng khi WP-Cron bị tắt: dọn kho hết hạn tối đa mỗi phút theo lượt truy cập.
		add_action( 'wp_loaded', array( __CLASS__, 'lazy_release' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'sync_product_eav_values' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'sync_product_eav_values' ) );
	}

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'typee_' . $name;
	}

	/* ---------------------------------------------------------------- Schema */

	public static function maybe_install() {
		if ( get_option( 'typee_addon_schema_ver' ) === self::SCHEMA_VER ) {
			return;
		}
		self::ensure_schema();
	}

	public static function ensure_schema() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		$sql = array();
		$sql[] = 'CREATE TABLE ' . self::table( 'eav_attribute' ) . " (
  attribute_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  attribute_code VARCHAR(64) NOT NULL,
  attribute_label VARCHAR(120) NOT NULL,
  entity_group VARCHAR(24) NOT NULL,
  data_type VARCHAR(24) NOT NULL DEFAULT 'text',
  is_filterable TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY  (attribute_id),
  UNIQUE KEY uniq_code (attribute_code)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'product_value' ) . " (
  value_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  attribute_id BIGINT UNSIGNED NOT NULL,
  value_text VARCHAR(255) NOT NULL,
  PRIMARY KEY  (value_id),
  UNIQUE KEY uniq_prod_attr (product_id,attribute_id),
  KEY idx_product (product_id)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'compatibility_rule' ) . " (
  rule_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_code VARCHAR(64) NOT NULL,
  rule_name VARCHAR(190) NOT NULL,
  severity VARCHAR(16) NOT NULL DEFAULT 'error',
  error_message TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  priority INT NOT NULL DEFAULT 10,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (rule_id),
  UNIQUE KEY uniq_rule_code (rule_code)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'compatibility_rule_condition' ) . " (
  condition_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_id BIGINT UNSIGNED NOT NULL,
  source_group VARCHAR(24) NOT NULL,
  attribute_code VARCHAR(64) NOT NULL,
  operator VARCHAR(32) NOT NULL,
  compare_value VARCHAR(190) NOT NULL,
  PRIMARY KEY  (condition_id),
  KEY idx_rule (rule_id)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'inventory_hold' ) . " (
  hold_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  hold_token VARCHAR(64) NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  customer_key VARCHAR(96) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (hold_id),
  UNIQUE KEY uniq_token (hold_token),
  KEY idx_status_exp (status,expires_at),
  KEY idx_order (order_id)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'inventory_hold_item' ) . " (
  hold_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  hold_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY  (hold_item_id),
  KEY idx_hold (hold_id),
  KEY idx_prod (product_id)
) $c;";
		$sql[] = 'CREATE TABLE ' . self::table( 'payment_transaction' ) . " (
  transaction_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  gateway_id VARCHAR(40) NOT NULL,
  external_trans_id VARCHAR(96) NOT NULL DEFAULT '',
  amount DECIMAL(14,0) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL,
  is_late_payment TINYINT(1) NOT NULL DEFAULT 0,
  raw_payload LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (transaction_id),
  KEY idx_order (order_id)
) $c;";

		foreach ( $sql as $q ) {
			dbDelta( $q );
		}

		self::seed();
		update_option( 'typee_addon_schema_ver', self::SCHEMA_VER, false );
	}

	private static function seed() {
		global $wpdb;
		$attrs = array(
			array( 'layout', 'Layout phím', 'kit' ),
			array( 'pcb', 'Mạch PCB', 'kit' ),
			array( 'mount', 'Kiểu mounting', 'kit' ),
			array( 'case_material', 'Chất liệu vỏ', 'kit' ),
			array( 'plate', 'Plate', 'kit' ),
			array( 'connection', 'Kết nối', 'kit' ),
			array( 'battery', 'Pin', 'kit' ),
			array( 'pin', 'Số chân pin', 'switch' ),
			array( 'switch_type', 'Loại switch', 'switch' ),
			array( 'bottom_out', 'Lực nhấn', 'switch' ),
			array( 'so-luong', 'Số lượng / gói', 'switch' ),
			array( 'profile', 'Profile keycap', 'keycap' ),
			array( 'material', 'Chất liệu keycap', 'keycap' ),
			array( 'supported_layout', 'Layout hỗ trợ', 'keycap' ),
		);
		foreach ( $attrs as $i => $a ) {
			$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . self::table( 'eav_attribute' ) . ' (attribute_code, attribute_label, entity_group, sort_order) VALUES (%s,%s,%s,%d)', $a[0], $a[1], $a[2], $i ) ); // phpcs:ignore WordPress.DB
		}

		$rules = array(
			array( 'RULE_PIN_3_VS_5', 'Kit mạch 3-pin không cắm vừa Switch 5-pin', 'error', 'Kit mạch 3-pin không cắm vừa Switch 5-pin. Vui lòng chọn Switch 3-pin hoặc Kit hỗ trợ mạch 5-pin.', 1,
				array( array( 'kit', 'pcb', 'contains', '3-pin' ), array( 'switch', 'pin', 'contains', '5-pin' ) ) ),
			array( 'RULE_MIN_SWITCH_QTY', 'Số lượng switch tối thiểu theo layout', 'error', 'Số lượng switch không đủ cho layout của Kit.', 2,
				array( array( 'kit', 'layout', 'not_equals', '' ) ) ),
			array( 'RULE_KEYCAP_LAYOUT', 'Layout keycap phải đủ phím cho layout Kit', 'error', 'Bộ keycap không đủ phím cho layout của Kit.', 3,
				array( array( 'keycap', 'supported_layout', 'not_equals', '' ) ) ),
		);
		foreach ( $rules as $r ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT rule_id FROM ' . self::table( 'compatibility_rule' ) . ' WHERE rule_code=%s', $r[0] ) ); // phpcs:ignore WordPress.DB
			if ( $exists ) {
				continue;
			}
			$wpdb->insert( self::table( 'compatibility_rule' ), array( 'rule_code' => $r[0], 'rule_name' => $r[1], 'severity' => $r[2], 'error_message' => $r[3], 'is_active' => 1, 'priority' => $r[4] ) ); // phpcs:ignore WordPress.DB
			$rid = (int) $wpdb->insert_id;
			foreach ( $r[5] as $c ) {
				$wpdb->insert( self::table( 'compatibility_rule_condition' ), array( 'rule_id' => $rid, 'source_group' => $c[0], 'attribute_code' => $c[1], 'operator' => $c[2], 'compare_value' => $c[3] ) ); // phpcs:ignore WordPress.DB
			}
		}
	}

	/* ------------------------------------------------------------- EAV sync */

	public static function sync_product_eav_values( $product_id ) {
		global $wpdb;
		$product_id = (int) $product_id;
		if ( ! $product_id || 'product' !== get_post_type( $product_id ) || ! class_exists( 'TYPEE_Rule_Engine' ) ) {
			return;
		}
		$attrs = $wpdb->get_results( 'SELECT attribute_id, attribute_code FROM ' . self::table( 'eav_attribute' ) ); // phpcs:ignore WordPress.DB
		if ( ! $attrs ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		$wpdb->delete( self::table( 'product_value' ), array( 'product_id' => $product_id ) ); // phpcs:ignore WordPress.DB
		foreach ( $attrs as $a ) {
			$val = TYPEE_Rule_Engine::get_attribute_value( $product, array( 'attribute_' . $a->attribute_code, $a->attribute_code ) );
			if ( '' === $val ) {
				continue;
			}
			$wpdb->insert( self::table( 'product_value' ), array( 'product_id' => $product_id, 'attribute_id' => (int) $a->attribute_id, 'value_text' => mb_substr( $val, 0, 255 ) ) ); // phpcs:ignore WordPress.DB
		}
	}

	public static function sync_all_products() {
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
		foreach ( $ids as $id ) {
			self::sync_product_eav_values( $id );
		}
		return count( $ids );
	}

	/* ----------------------------------------------------------------- Rules */

	public static function bump_cache() {
		wp_cache_set( 'ver', (int) wp_cache_get( 'ver', 'typee_builder' ) + 1, 'typee_builder' );
		wp_cache_set( 'ver', (int) wp_cache_get( 'ver', 'typee' ) + 1, 'typee' );
	}

	/**
	 * @return array{system:array<string,array>,custom:array<int,array>}
	 */
	public static function get_active_rules_map() {
		global $wpdb;
		static $memo = null;
		static $memo_ver = null;
		$ver = (int) wp_cache_get( 'ver', 'typee_builder' );
		if ( null !== $memo && $memo_ver === $ver ) {
			return $memo;
		}
		$out  = array( 'system' => array(), 'custom' => array() );
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table( 'compatibility_rule' ) . ' ORDER BY priority ASC, rule_id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $r ) {
			$r['is_active'] = (int) $r['is_active'];
			if ( in_array( $r['rule_code'], self::SYSTEM_RULES, true ) ) {
				$out['system'][ $r['rule_code'] ] = $r;
				continue;
			}
			if ( ! $r['is_active'] ) {
				continue;
			}
			$r['conditions'] = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'compatibility_rule_condition' ) . ' WHERE rule_id=%d', $r['rule_id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB
			$out['custom'][] = $r;
		}
		$memo     = $out;
		$memo_ver = $ver;
		return $out;
	}

	/** Luật hệ thống bật? Mặc định bật nếu bảng chưa có dữ liệu. */
	public static function rule_enabled( $code ) {
		$m = self::get_active_rules_map();
		return isset( $m['system'][ $code ] ) ? (bool) $m['system'][ $code ]['is_active'] : true;
	}

	public static function rule_message( $code, $default ) {
		$m = self::get_active_rules_map();
		return ( isset( $m['system'][ $code ] ) && '' !== trim( $m['system'][ $code ]['error_message'] ) ) ? $m['system'][ $code ]['error_message'] : $default;
	}

	/* ------------------------------------------------------- Hold Inventory */

	private static function now_utc() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/** Số lượng đang bị giữ bởi các hold ACTIVE khác (bỏ qua đơn đã trừ kho thật để không tính đôi). */
	private static function held_qty( $product_id, $exclude_hold = 0 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			'SELECT h.hold_id, h.order_id, i.quantity FROM ' . self::table( 'inventory_hold_item' ) . ' i JOIN ' . self::table( 'inventory_hold' ) . " h ON h.hold_id = i.hold_id WHERE i.product_id = %d AND h.status = 'ACTIVE' AND h.expires_at > %s AND h.hold_id <> %d FOR UPDATE",
			$product_id,
			self::now_utc(),
			$exclude_hold
		) );
		$sum = 0;
		foreach ( (array) $rows as $r ) {
			if ( (int) $r->order_id > 0 ) {
				$o = wc_get_order( (int) $r->order_id );
				if ( $o && $o->get_data_store()->get_stock_reduced( $o->get_id() ) ) {
					continue;
				}
			}
			$sum += (int) $r->quantity;
		}
		return $sum;
	}

	/**
	 * Giữ kho nguyên tử 15 phút. $items: [ product_id => qty ] (product_id có thể là variation).
	 *
	 * @return array|WP_Error
	 */
	public static function create_or_refresh_hold( array $items, $order_id = 0, $customer_key = '' ) {
		global $wpdb;
		self::release_expired_holds();

		$clean = array();
		foreach ( $items as $pid => $qty ) {
			$pid = absint( $pid );
			$qty = absint( $qty );
			if ( $pid && $qty ) {
				$clean[ $pid ] = ( isset( $clean[ $pid ] ) ? $clean[ $pid ] : 0 ) + $qty;
			}
		}
		if ( ! $clean ) {
			return new WP_Error( 'typee_hold_empty', 'Không có sản phẩm nào để giữ kho.' );
		}

		$existing = 0;
		if ( $order_id > 0 ) {
			$existing = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT hold_id FROM ' . self::table( 'inventory_hold' ) . " WHERE order_id=%d AND status='ACTIVE' LIMIT 1", $order_id ) ); // phpcs:ignore WordPress.DB
		} elseif ( '' !== $customer_key ) {
			$existing = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT hold_id FROM ' . self::table( 'inventory_hold' ) . " WHERE customer_key=%s AND order_id=0 AND status='ACTIVE' LIMIT 1", $customer_key ) ); // phpcs:ignore WordPress.DB
		}

		$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB
		foreach ( $clean as $pid => $qty ) {
			$p = wc_get_product( $pid );
			if ( ! $p || ! $p->is_in_stock() ) {
				$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB
				return new WP_Error( 'typee_hold_oos', 'Sản phẩm "' . ( $p ? $p->get_name() : '#' . $pid ) . '" đã hết hàng.' );
			}
			if ( $p->managing_stock() ) {
				$avail = (int) $p->get_stock_quantity() - self::held_qty( $pid, $existing );
				if ( $avail < $qty && 'no' === $p->get_backorders() ) {
					$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB
					return new WP_Error( 'typee_hold_short', 'Sản phẩm "' . $p->get_name() . '" chỉ còn ' . max( 0, $avail ) . ' (đang được khách khác giữ chỗ).' );
				}
			}
		}

		$expires = gmdate( 'Y-m-d H:i:s', time() + self::HOLD_TTL );
		if ( $existing ) {
			$wpdb->update( self::table( 'inventory_hold' ), array( 'expires_at' => $expires ), array( 'hold_id' => $existing ) ); // phpcs:ignore WordPress.DB
			$wpdb->delete( self::table( 'inventory_hold_item' ), array( 'hold_id' => $existing ) ); // phpcs:ignore WordPress.DB
			$hold_id = $existing;
			$token   = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT hold_token FROM ' . self::table( 'inventory_hold' ) . ' WHERE hold_id=%d', $hold_id ) ); // phpcs:ignore WordPress.DB
		} else {
			$token = wp_generate_password( 32, false, false );
			$wpdb->insert( self::table( 'inventory_hold' ), array( 'hold_token' => $token, 'order_id' => (int) $order_id, 'customer_key' => (string) $customer_key, 'status' => 'ACTIVE', 'expires_at' => $expires ) ); // phpcs:ignore WordPress.DB
			$hold_id = (int) $wpdb->insert_id;
		}
		foreach ( $clean as $pid => $qty ) {
			$wpdb->insert( self::table( 'inventory_hold_item' ), array( 'hold_id' => $hold_id, 'product_id' => $pid, 'quantity' => $qty ) ); // phpcs:ignore WordPress.DB
		}
		$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB

		return array(
			'hold_id'     => $hold_id,
			'hold_token'  => $token,
			'expires_at'  => $expires . ' UTC',
			'ttl_seconds' => self::HOLD_TTL,
		);
	}

	public static function attach_hold_to_order( $order_id, $customer_key = '' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error( 'typee_hold_order', 'Không tìm thấy đơn hàng.' );
		}
		$items = array();
		foreach ( $order->get_items() as $it ) {
			if ( $it instanceof WC_Order_Item_Product ) {
				$pid           = $it->get_variation_id() ? $it->get_variation_id() : $it->get_product_id();
				$items[ $pid ] = ( isset( $items[ $pid ] ) ? $items[ $pid ] : 0 ) + (int) $it->get_quantity();
			}
		}
		$res = self::create_or_refresh_hold( $items, (int) $order_id, $customer_key );
		if ( ! is_wp_error( $res ) ) {
			$order->update_meta_data( '_typee_hold_expires_at', time() + self::HOLD_TTL );
			$order->save();
		}
		return $res;
	}

	/** @return bool true nếu thanh toán đến muộn (hold đã hết hạn). */
	public static function confirm_hold_for_order( $order_id ) {
		global $wpdb;
		$order   = wc_get_order( $order_id );
		$expires = $order ? (int) $order->get_meta( '_typee_hold_expires_at' ) : 0;
		$hold    = $wpdb->get_row( $wpdb->prepare( 'SELECT hold_id, status FROM ' . self::table( 'inventory_hold' ) . ' WHERE order_id=%d ORDER BY hold_id DESC LIMIT 1', $order_id ) ); // phpcs:ignore WordPress.DB
		$late    = ( $hold && in_array( $hold->status, array( 'EXPIRED', 'CANCELLED' ), true ) ) || ( $expires && $expires < time() );
		if ( $hold ) {
			$wpdb->update( self::table( 'inventory_hold' ), array( 'status' => 'CONFIRMED' ), array( 'hold_id' => (int) $hold->hold_id ) ); // phpcs:ignore WordPress.DB
		}
		if ( $late && $order ) {
			$order->add_order_note( '⚠ LATE PAYMENT (BT4-E16): Giao dịch thanh toán hoàn tất sau thời hạn giữ kho 15 phút. Cần CSKH kiểm tra tồn kho thực tế hoặc hoàn tiền.' );
		}
		return (bool) $late;
	}

	public static function cancel_hold_for_order( $order_id ) {
		global $wpdb;
		$wpdb->update( self::table( 'inventory_hold' ), array( 'status' => 'CANCELLED' ), array( 'order_id' => (int) $order_id, 'status' => 'ACTIVE' ) ); // phpcs:ignore WordPress.DB
		if ( function_exists( 'wc_maybe_increase_stock_levels' ) ) {
			wc_maybe_increase_stock_levels( $order_id );
		}
	}

	public static function release_expired_holds() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table( 'inventory_hold' ) . " SET status='EXPIRED' WHERE status='ACTIVE' AND expires_at <= %s", self::now_utc() ) ); // phpcs:ignore WordPress.DB

		$orders = wc_get_orders( array(
			'status'         => array( 'pending', 'on-hold' ),
			'payment_method' => self::PAYMENT_METHODS,
			'limit'          => 50,
			'return'         => 'objects',
		) );
		foreach ( $orders as $o ) {
			$exp = (int) $o->get_meta( '_typee_hold_expires_at' );
			if ( $exp && $exp <= time() && ! $o->is_paid() ) {
				$o->update_status( 'cancelled', 'Tự động hủy đơn & nhả kho giữ tạm sau 15 phút chưa thanh toán (Hold Inventory TTL).' );
				self::cancel_hold_for_order( $o->get_id() );
			}
		}
	}

	public static function lazy_release() {
		if ( get_transient( 'typee_lazy_release' ) ) {
			return;
		}
		set_transient( 'typee_lazy_release', 1, 60 );
		self::release_expired_holds();
	}

	public static function cron_interval( $s ) {
		$s['typee_every_minute'] = array( 'interval' => 60, 'display' => 'Mỗi phút (TYPEE Hold Inventory)' );
		return $s;
	}

	public static function schedule_cron() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'typee_every_minute', self::CRON_HOOK );
		}
	}

	public static function log_payment_transaction( $order_id, $gateway_id, $ext_id, $amount, $status, $is_late = false, $payload = '' ) {
		global $wpdb;
		$wpdb->insert( self::table( 'payment_transaction' ), array( // phpcs:ignore WordPress.DB
			'order_id'          => (int) $order_id,
			'gateway_id'        => (string) $gateway_id,
			'external_trans_id' => mb_substr( (string) $ext_id, 0, 96 ),
			'amount'            => (float) $amount,
			'status'            => (string) $status,
			'is_late_payment'   => $is_late ? 1 : 0,
			'raw_payload'       => is_string( $payload ) ? $payload : wp_json_encode( $payload ),
		) );
	}
}

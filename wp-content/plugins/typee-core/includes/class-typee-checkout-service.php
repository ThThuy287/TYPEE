<?php
/**
 * Nghiệp vụ Trang Thanh Toán WooCommerce cho TYPEE (Figma 82:1187)
 *
 * - Tự động chuyển trang Checkout từ Block (`wp:woocommerce/checkout`) sang Classic Shortcode
 *   trong bộ nhớ RAM để không cần sửa tay dữ liệu DB của nhóm.
 * - Ép duy nhất 1 phương thức giao hàng Miễn Phí (`Free Shipping - 0₫`), tự chọn mặc định.
 * - Chuẩn hóa trường nhập liệu, kiểm tra hợp lệ (Họ tên, SĐT VN, Email, Tỉnh/Thành, Quận/Huyện,
 *   Địa chỉ chi tiết, thông tin VAT, điều khoản e-RMA) và lưu vào `wc_orders` (tương thích HPOS).
 * - Hỗ trợ ưu đãi tự động `Custom Bundle (-5%)` và mã giảm giá quảng bá `TYPEENEW10`, `TYPEENUMBERONE`.
 *
 * @package typee-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TYPEE_Checkout_Service {

	/**
	 * ID phương thức giao hàng miễn phí duy nhất.
	 */
	const FREE_SHIP_RATE_ID           = 'free_shipping:1';
	const PROMO_COUPON_VER            = '2';
	const TYPEENUMBERONE_MIN_SUBTOTAL = 5000000.0;

	/**
	 * Khởi tạo toàn bộ hooks nghiệp vụ Checkout.
	 */
	public static function init() {
		// 1. Chuyển Block Checkout sang Classic Shortcode và ép dùng template Checkout TYPEE.
		add_filter( 'the_posts', array( __CLASS__, 'force_classic_checkout_in_memory' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'ensure_classic_checkout_shortcode' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'use_typee_checkout_layout' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'ensure_classic_checkout_scripts' ), 30 );

		// 2. Duy nhất 1 phương thức giao hàng miễn phí (Free Shipping - 0đ) & tự chọn mặc định.
		add_filter( 'woocommerce_package_rates', array( __CLASS__, 'enforce_single_free_shipping' ), 99999, 2 );
		add_filter( 'woocommerce_shipping_chosen_method', array( __CLASS__, 'default_free_shipping_method' ), 99999, 3 );
		add_filter( 'woocommerce_ship_to_different_address_checked', '__return_false' );

		// 3. Chuẩn hóa trường nhập liệu Checkout khớp Figma 82:1242 & woo-vietnam-checkout.
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'customize_checkout_fields' ), 1000000 );
		add_filter( 'default_checkout_billing_country', array( __CLASS__, 'default_country_vn' ), 10000 );
		add_filter( 'default_checkout_billing_state', array( __CLASS__, 'default_state_vn' ), 10000 );

		// 4. Validation dữ liệu đầu vào & Lưu meta đơn hàng (chuẩn HPOS).
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_checkout_submission' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_custom_order_meta' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'render_admin_vat_info' ), 15, 1 );

		// 5. Cập nhật động số món & tổng tiền trên nút ĐẶT HÀNG NGAY khi áp/gỡ mã giảm giá.
		add_filter( 'woocommerce_update_order_review_fragments', array( __CLASS__, 'add_checkout_fragments' ) );

		// 6. Khuyến mãi đồng bộ với Header & Custom Builder: Custom Bundle (-5%) + mã TYPEENEW10, TYPEENUMBERONE.
		add_action( 'init', array( __CLASS__, 'maybe_sync_promo_coupons' ), 20 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'apply_custom_bundle_discount' ), 20 );
		add_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, 'provide_promo_coupon_fallback' ), 10, 2 );
		add_filter( 'woocommerce_coupon_get_discount_amount', array( __CLASS__, 'cap_typeenew10_discount' ), 10, 5 );
		add_filter( 'woocommerce_coupon_is_valid', array( __CLASS__, 'validate_promo_coupon' ), 10, 3 );
		add_filter( 'woocommerce_coupon_error', array( __CLASS__, 'format_promo_coupon_error' ), 10, 3 );

		// 7. Bundle meta, chặn COD (Limited Edition / đơn giá trị cao), e-Invoice, giữ kho 15 phút.
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'show_bundle_item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_bundle_line_meta' ), 10, 3 );
		add_filter( 'woocommerce_available_payment_gateways', array( __CLASS__, 'restrict_cod' ) );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'hold_inventory_for_order' ), 10, 3 );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'mark_einvoice_issued' ) );
	}

	/**
	 * Hiển thị mã gói Custom Bundle trong giỏ/checkout.
	 */
	public static function show_bundle_item_data( $item_data, $cart_item ) {
		if ( ! empty( $cart_item['typee_bundle_id'] ) ) {
			$item_data[] = array(
				'key'   => 'Gói lắp ráp',
				'value' => 'Custom Bundle #' . esc_html( $cart_item['typee_bundle_id'] ),
			);
		}
		return $item_data;
	}

	/**
	 * Ghi mã gói Custom Bundle lên từng dòng sản phẩm của đơn (kho nhặt theo BOM Kit + Switch + Keycap).
	 */
	public static function save_bundle_line_meta( $item, $cart_item_key, $values ) {
		if ( ! empty( $values['typee_bundle_id'] ) ) {
			$item->add_meta_data( '_typee_bundle_id', sanitize_text_field( $values['typee_bundle_id'] ), true );
			$item->add_meta_data( 'Gói lắp ráp', 'Custom Bundle #' . sanitize_text_field( $values['typee_bundle_id'] ), true );
		}
	}

	/**
	 * Ẩn COD khi giỏ có hàng Limited Edition hoặc tổng tiền >= 15.000.000₫ (giảm rủi ro boom hàng).
	 */
	public static function restrict_cod( $gateways ) {
		if ( ! isset( $gateways['cod'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $gateways;
		}
		$limited = false;
		foreach ( WC()->cart->get_cart() as $item ) {
			$pid = ! empty( $item['product_id'] ) ? $item['product_id'] : 0;
			if ( $pid && 'yes' === get_post_meta( $pid, '_typee_limited_edition', true ) ) {
				$limited = true;
				break;
			}
		}
		if ( $limited || (float) WC()->cart->get_subtotal() >= 15000000 ) {
			unset( $gateways['cod'] );
		}
		return $gateways;
	}

	/**
	 * Giữ kho 15 phút cho đơn thanh toán online; thiếu hàng do khách khác giữ → hủy đơn & báo lỗi (BT4 E10).
	 */
	public static function hold_inventory_for_order( $order_id, $posted_data, $order ) {
		if ( ! class_exists( 'TYPEE_Addon_DB' ) || ! $order instanceof WC_Order || 'cod' === $order->get_payment_method() ) {
			return;
		}
		$res = TYPEE_Addon_DB::attach_hold_to_order( $order_id );
		if ( is_wp_error( $res ) ) {
			$order->update_status( 'cancelled', 'Không giữ được kho: ' . $res->get_error_message() );
			throw new Exception( esc_html( $res->get_error_message() ) );
		}
	}

	public static function mark_einvoice_issued( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order && 'pending_issue' === $order->get_meta( '_typee_einvoice_status' ) ) {
			$order->update_meta_data( '_typee_einvoice_status', 'issued' );
			$order->save();
		}
	}

	/**
	 * Thay nội dung Gutenberg Block Checkout sang `[woocommerce_checkout]` trong bộ nhớ khi truy vấn trang Thanh toán.
	 *
	 * @param WP_Post[] $posts Danh sách bài viết/trang.
	 * @param WP_Query  $query Đối tượng truy vấn.
	 * @return WP_Post[]
	 */
	public static function force_classic_checkout_in_memory( $posts, $query ) {
		if ( is_admin() || empty( $posts ) || ! function_exists( 'wc_get_page_id' ) ) {
			return $posts;
		}
		$checkout_id = (int) get_option( 'woocommerce_checkout_page_id' );
		if ( $checkout_id <= 0 ) {
			return $posts;
		}
		foreach ( $posts as $post ) {
			if ( $post instanceof WP_Post && (int) $post->ID === $checkout_id ) {
				if ( false !== strpos( (string) $post->post_content, 'wp:woocommerce/checkout' ) ) {
					$post->post_content = '[woocommerce_checkout]';
				}
			}
		}
		return $posts;
	}

	/**
	 * Dự phòng ở tầng `the_content` để chắc chắn render `[woocommerce_checkout]`.
	 *
	 * @param string $content Nội dung trang.
	 * @return string
	 */
	public static function ensure_classic_checkout_shortcode( $content ) {
		if ( function_exists( 'is_checkout' ) && is_checkout() && false !== strpos( (string) $content, 'wp:woocommerce/checkout' ) ) {
			return '[woocommerce_checkout]';
		}
		return $content;
	}

	/**
	 * Bảo đảm các script chuẩn của Classic Checkout (`wc-checkout`, `selectWoo`) luôn được nạp đầy đủ.
	 */
	public static function ensure_classic_checkout_scripts() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}
		wp_enqueue_script( 'wc-country-select' );
		wp_enqueue_script( 'wc-address-i18n' );
		wp_enqueue_script( 'wc-checkout' );
		wp_enqueue_script( 'selectWoo' );
		wp_enqueue_style( 'select2' );
	}

	/**
	 * Ép trang Checkout sử dụng layout Figma của theme `typee-child` thay vì page.php mặc định.
	 *
	 * @param string $template Đường dẫn template hiện tại.
	 * @return string
	 */
	public static function use_typee_checkout_layout( $template ) {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-pay' ) ) {
			$custom = get_stylesheet_directory() . '/woocommerce/checkout/layouts/checkout.php';
			if ( file_exists( $custom ) ) {
				return $custom;
			}
		}
		return $template;
	}

	/**
	 * Ép duy nhất 1 phương thức vận chuyển Miễn Phí (0₫) cho mọi khu vực.
	 *
	 * @param array $rates   Danh sách WC_Shipping_Rate hiện tại.
	 * @param array $package Gói hàng.
	 * @return array
	 */
	public static function enforce_single_free_shipping( $rates, $package ) {
		if ( ! class_exists( 'WC_Shipping_Rate' ) ) {
			return $rates;
		}

		// Giữ instance_id của free_shipping nếu đã có trong DB, ngược lại khởi tạo rate 0₫ chuẩn.
		foreach ( (array) $rates as $rate_id => $rate ) {
			if ( $rate instanceof WC_Shipping_Rate && 'free_shipping' === $rate->get_method_id() ) {
				$rate->set_cost( 0 );
				$rate->set_taxes( array() );
				$rate->set_label( 'Miễn phí vận chuyển chống sốc Studio' );
				return array( $rate_id => $rate );
			}
		}

		$single_rate = new WC_Shipping_Rate(
			self::FREE_SHIP_RATE_ID,
			'Miễn phí vận chuyển chống sốc Studio',
			0,
			array(),
			'free_shipping',
			1
		);

		return array( self::FREE_SHIP_RATE_ID => $single_rate );
	}

	/**
	 * Luôn tự động chọn sẵn phương thức Free Shipping duy nhất.
	 *
	 * @param string $default        Rate mặc định.
	 * @param array  $rates          Danh sách rates.
	 * @param string $chosen_method  Phương thức đang chọn.
	 * @return string
	 */
	public static function default_free_shipping_method( $default, $rates, $chosen_method ) {
		if ( ! empty( $rates ) && is_array( $rates ) ) {
			$keys = array_keys( $rates );
			return reset( $keys );
		}
		return self::FREE_SHIP_RATE_ID;
	}

	public static function default_country_vn() {
		return 'VN';
	}

	public static function default_state_vn( $state ) {
		return $state ? $state : '';
	}

	/**
	 * Chuẩn hóa nhãn, placeholder, độ ưu tiên và class bố cục 2 cột của các trường nhập liệu (Figma 82:1242).
	 *
	 * @param array $fields Mảng trường checkout của WooCommerce.
	 * @return array
	 */
	public static function customize_checkout_fields( $fields ) {
		// Nếu plugin woo-vietnam-checkout đang tắt, gộp first_name vào last_name để giữ đúng 1 ô Họ và tên.
		if ( isset( $fields['billing']['billing_first_name'] ) && ! class_exists( 'Woo_Address_Selectbox_Class' ) ) {
			unset( $fields['billing']['billing_first_name'] );
		}
		unset( $fields['billing']['billing_company'] );
		unset( $fields['billing']['billing_postcode'] );

		$fields['billing']['billing_last_name'] = array_merge(
			isset( $fields['billing']['billing_last_name'] ) ? $fields['billing']['billing_last_name'] : array(),
			array(
				'label'        => 'Họ và tên người nhận',
				'placeholder'  => 'VD: Nguyễn Hoàng Minh',
				'required'     => true,
				'class'        => array( 'form-row-wide', 'ty-co-field', 'ty-co-field--icon-person' ),
				'autocomplete' => 'name',
				'priority'     => 10,
			)
		);

		$fields['billing']['billing_phone'] = array_merge(
			isset( $fields['billing']['billing_phone'] ) ? $fields['billing']['billing_phone'] : array(),
			array(
				'label'        => 'Số điện thoại liên hệ',
				'placeholder'  => 'VD: 0918 248 899',
				'required'     => true,
				'type'         => 'tel',
				'class'        => array( 'form-row-first', 'ty-co-field', 'ty-co-field--icon-phone' ),
				'autocomplete' => 'tel',
				'priority'     => 20,
			)
		);

		$fields['billing']['billing_email'] = array_merge(
			isset( $fields['billing']['billing_email'] ) ? $fields['billing']['billing_email'] : array(),
			array(
				'label'        => 'Email nhận hóa đơn & e-RMA',
				'placeholder'  => 'VD: minh.nguyen@gmail.com',
				'required'     => true,
				'type'         => 'email',
				'class'        => array( 'form-row-last', 'ty-co-field', 'ty-co-field--icon-mail' ),
				'autocomplete' => 'email',
				'priority'     => 21,
			)
		);

		if ( isset( $fields['billing']['billing_state'] ) ) {
			$fields['billing']['billing_state']['label']       = 'Tỉnh / Thành phố';
			$fields['billing']['billing_state']['placeholder'] = 'Chọn Tỉnh / Thành phố';
			$fields['billing']['billing_state']['required']    = true;
			$fields['billing']['billing_state']['class']       = array( 'form-row-first', 'address-field', 'update_totals_on_change', 'ty-co-field', 'ty-co-field--icon-pin' );
			$fields['billing']['billing_state']['priority']    = 30;
		}

		if ( isset( $fields['billing']['billing_city'] ) ) {
			$fields['billing']['billing_city']['label']       = class_exists( 'Woo_Address_Selectbox_Class' ) ? 'Quận / Huyện / Phường' : 'Quận / Huyện';
			$fields['billing']['billing_city']['placeholder'] = 'Chọn Quận / Huyện';
			$fields['billing']['billing_city']['required']    = true;
			$fields['billing']['billing_city']['class']       = array( 'form-row-last', 'address-field', 'ty-co-field', 'ty-co-field--icon-map' );
			$fields['billing']['billing_city']['priority']    = 40;
		}

		if ( isset( $fields['billing']['billing_address_2'] ) ) {
			$fields['billing']['billing_address_2']['label']    = 'Phường / Xã';
			$fields['billing']['billing_address_2']['priority'] = 45;
		}

		$fields['billing']['billing_address_1'] = array_merge(
			isset( $fields['billing']['billing_address_1'] ) ? $fields['billing']['billing_address_1'] : array(),
			array(
				'label'        => 'Địa chỉ chi tiết',
				'placeholder'  => 'Số nhà, tên đường, tòa nhà / căn hộ...',
				'required'     => true,
				'class'        => array( 'form-row-wide', 'address-field', 'ty-co-field', 'ty-co-field--icon-home' ),
				'autocomplete' => 'street-address',
				'priority'     => 60,
			)
		);

		$fields['order']['order_comments'] = array(
			'type'        => 'textarea',
			'label'       => 'Ghi chú đơn hàng & Yêu cầu kỹ thuật Modding',
			'placeholder' => 'VD: Nhờ kỹ thuật viên TYPEE Studio cân wire stab phím Spacebar và Enter, hoặc ghi chú giờ nhận hàng...',
			'required'    => false,
			'class'       => array( 'form-row-wide', 'notes', 'ty-co-field', 'ty-co-field--notes' ),
			'custom_attributes' => array(
				'rows' => 3,
			),
		);

		return $fields;
	}

	/**
	 * Kiểm tra hợp lệ dữ liệu đầu vào bằng tiếng Việt rõ ràng khi khách bấm Đặt hàng.
	 *
	 * @param array    $data   Dữ liệu đã chuẩn hóa của WooCommerce.
	 * @param WP_Error $errors Đối tượng lỗi.
	 */
	public static function validate_checkout_submission( $data, $errors ) {
		// Xóa các thông báo mặc định tiếng Anh nếu trùng để trả thông báo tiếng Việt thân thiện.
		$full_name = isset( $data['billing_last_name'] ) ? trim( (string) $data['billing_last_name'] ) : '';
		if ( mb_strlen( $full_name, 'UTF-8' ) < 2 ) {
			$errors->remove( 'billing_last_name_required' );
			$errors->add( 'typee_name_invalid', 'Vui lòng nhập đầy đủ <strong>Họ và tên người nhận</strong> (tối thiểu 2 ký tự).' );
		}

		$raw_phone   = isset( $data['billing_phone'] ) ? (string) $data['billing_phone'] : '';
		$clean_phone = preg_replace( '/[\s\.\-\(\)]+/', '', $raw_phone );
		if ( ! preg_match( '/^(0|\+84)[0-9]{8,10}$/', $clean_phone ) ) {
			$errors->remove( 'billing_phone_required' );
			$errors->remove( 'billing_phone_validation' );
			$errors->add( 'typee_phone_invalid', '<strong>Số điện thoại liên hệ</strong> chưa đúng định dạng di động Việt Nam (VD: 0918248899).' );
		}

		$email = isset( $data['billing_email'] ) ? trim( (string) $data['billing_email'] ) : '';
		if ( ! is_email( $email ) ) {
			$errors->remove( 'billing_email_required' );
			$errors->remove( 'billing_email_validation' );
			$errors->add( 'typee_email_invalid', 'Vui lòng nhập địa chỉ <strong>Email</strong> hợp lệ để nhận hóa đơn và kích hoạt bảo hành điện tử e-RMA.' );
		}

		if ( empty( $data['billing_state'] ) ) {
			$errors->remove( 'billing_state_required' );
			$errors->add( 'typee_state_required', 'Vui lòng chọn <strong>Tỉnh / Thành phố</strong> nhận hàng.' );
		}

		if ( empty( $data['billing_city'] ) ) {
			$errors->remove( 'billing_city_required' );
			$errors->add( 'typee_city_required', 'Vui lòng chọn <strong>Quận / Huyện / Phường</strong> nhận hàng.' );
		}

		$addr = isset( $data['billing_address_1'] ) ? trim( (string) $data['billing_address_1'] ) : '';
		if ( mb_strlen( $addr, 'UTF-8' ) < 4 ) {
			$errors->remove( 'billing_address_1_required' );
			$errors->add( 'typee_address_required', 'Vui lòng nhập <strong>Địa chỉ chi tiết</strong> (số nhà, tên đường/tòa nhà).' );
		}

		// Kiểm tra thông tin hóa đơn VAT nếu khách tích chọn.
		if ( ! empty( $_POST['typee_require_vat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Đã được WooCommerce xác thực nonce process_checkout.
			$vat_company = isset( $_POST['typee_vat_company'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['typee_vat_company'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$vat_tax     = isset( $_POST['typee_vat_tax_code'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['typee_vat_tax_code'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' === $vat_company || '' === $vat_tax ) {
				$errors->add( 'typee_vat_incomplete', 'Bạn đã chọn xuất hóa đơn VAT doanh nghiệp: vui lòng nhập đủ <strong>Tên công ty</strong> và <strong>Mã số thuế</strong>.' );
			}
		}

		// Kiểm tra xác nhận điều khoản & chính sách bảo hành điện tử e-RMA.
		if ( empty( $_POST['typee_terms_accepted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$errors->add( 'typee_terms_required', 'Vui lòng tích xác nhận đồng ý với <strong>Điều khoản dịch vụ &amp; Chính sách bảo hành điện tử e-RMA</strong> trước khi đặt hàng.' );
		}
	}

	/**
	 * Lưu thông tin mở rộng (hóa đơn VAT, số điện thoại chuẩn hóa) vào WC_Order theo chuẩn HPOS.
	 *
	 * @param WC_Order $order Đối tượng đơn hàng.
	 * @param array    $data  Dữ liệu checkout.
	 */
	public static function save_custom_order_meta( $order, $data ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		// Gán mặc định quốc gia VN nếu form ẩn trường quốc gia.
		if ( ! $order->get_billing_country() ) {
			$order->set_billing_country( 'VN' );
		}

		if ( ! empty( $_POST['typee_require_vat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$company = isset( $_POST['typee_vat_company'] ) ? sanitize_text_field( wp_unslash( $_POST['typee_vat_company'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$tax     = isset( $_POST['typee_vat_tax_code'] ) ? sanitize_text_field( wp_unslash( $_POST['typee_vat_tax_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$v_addr  = isset( $_POST['typee_vat_address'] ) ? sanitize_text_field( wp_unslash( $_POST['typee_vat_address'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

			$order->update_meta_data( '_typee_require_vat', 'yes' );
			$order->update_meta_data( '_typee_vat_company', $company );
			$order->update_meta_data( '_typee_vat_tax_code', $tax );
			$order->update_meta_data( '_typee_vat_address', $v_addr );
			$order->update_meta_data( '_typee_einvoice_status', 'pending_issue' );
			if ( $company ) {
				$order->set_billing_company( $company );
			}
		}

		$order->update_meta_data( '_typee_erma_activated', 'yes' );
	}

	/**
	 * Hiển thị thông tin xuất hóa đơn VAT trong màn quản trị đơn hàng WP-Admin.
	 *
	 * @param WC_Order $order Đơn hàng.
	 */
	public static function render_admin_vat_info( $order ) {
		if ( ! $order instanceof WC_Order || 'yes' !== $order->get_meta( '_typee_require_vat' ) ) {
			return;
		}
		echo '<div class="address" style="margin-top:12px;padding:10px;background:#fff8f5;border-left:3px solid #ff5722;">';
		echo '<p><strong>Yêu cầu xuất hóa đơn VAT:</strong><br/>';
		echo 'Công ty: ' . esc_html( $order->get_meta( '_typee_vat_company' ) ) . '<br/>';
		echo 'Mã số thuế: ' . esc_html( $order->get_meta( '_typee_vat_tax_code' ) ) . '<br/>';
		if ( $order->get_meta( '_typee_vat_address' ) ) {
			echo 'Địa chỉ ĐKKD: ' . esc_html( $order->get_meta( '_typee_vat_address' ) );
		}
		echo '</p></div>';
	}

	/**
	 * Định dạng nút ĐẶT HÀNG NGAY kèm tổng thanh toán hiện tại của giỏ hàng.
	 *
	 * @return string
	 */
	public static function place_order_button_label() {
		$total_plain = '';
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$total_plain = html_entity_decode( wp_strip_all_tags( wc_price( (float) WC()->cart->get_total( 'edit' ) ) ), ENT_QUOTES, 'UTF-8' );
		}
		return $total_plain ? 'ĐẶT HÀNG NGAY • ' . $total_plain : 'ĐẶT HÀNG NGAY';
	}

	/**
	 * Trả thêm fragments để khi áp mã giảm giá AJAX, số lượng món và giá trên nút Đặt hàng cập nhật ngay.
	 *
	 * @param array $fragments Fragments của WooCommerce.
	 * @return array
	 */
	public static function add_checkout_fragments( $fragments ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $fragments;
		}
		$count = (int) WC()->cart->get_cart_contents_count();
		$label = self::place_order_button_label();

		$fragments['.ty-co-summary__count'] = '<span class="ty-co-summary__count">' . esc_html( $count . ' món' ) . '</span>';
		$fragments['#ty-co-submit-box']     = self::render_submit_button_box( $label );
		return $fragments;
	}

	/**
	 * Render hộp nút ĐẶT HÀNG NGAY (tách icon bên ngoài #place_order để wc-checkout.js không xóa icon khi đổi cổng).
	 *
	 * @param string $label Nhãn nút.
	 * @return string
	 */
	public static function render_submit_button_box( $label = '' ) {
		if ( '' === $label ) {
			$label = self::place_order_button_label();
		}
		ob_start();
		?>
		<div id="ty-co-submit-box" class="ty-co-submit-box">
			<span class="ty-co-submit-ic ty-co-submit-ic--left" aria-hidden="true">
				<?php if ( function_exists( 'typee_the_icon' ) ) { typee_the_icon( 'lock', 18 ); } ?>
			</span>
			<button
				type="submit"
				class="button alt ty-co-submit-btn"
				name="woocommerce_checkout_place_order"
				id="place_order"
				value="<?php echo esc_attr( $label ); ?>"
				data-value="<?php echo esc_attr( $label ); ?>"
			><?php echo esc_html( $label ); ?></button>
			<span class="ty-co-submit-ic ty-co-submit-ic--right" aria-hidden="true">
				<?php if ( function_exists( 'typee_the_icon' ) ) { typee_the_icon( 'arrow_forward', 18 ); } ?>
			</span>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Phân tích giỏ hàng có đang cấu thành Custom Bundle (đủ 3 nhóm: kit + switch + keycap) hoặc chứa sản phẩm bundle không.
	 *
	 * @param WC_Cart|null $cart Giỏ hàng.
	 * @return array{is_bundle:bool,bundle_sub:float}
	 */
	public static function inspect_cart_bundle( $cart = null ) {
		if ( ! $cart && function_exists( 'WC' ) ) {
			$cart = WC()->cart;
		}
		if ( ! $cart || $cart->is_empty() ) {
			return array(
				'is_bundle'  => false,
				'bundle_sub' => 0.0,
			);
		}

		$groups        = array(); // typee_bundle_id => cats + subtotal của các dòng thêm từ Custom Builder.
		$has_bundle_it = false;

		foreach ( $cart->get_cart() as $item ) {
			$prod = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $prod instanceof WC_Product ) {
				continue;
			}
			if ( 'bundle' === $prod->get_type() ) {
				$has_bundle_it = true;
			}
			$pid   = $prod->get_parent_id() ? $prod->get_parent_id() : $prod->get_id();
			$slugs = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'slugs' ) );
			if ( is_wp_error( $slugs ) ) {
				continue;
			}
			if ( in_array( 'bundle', $slugs, true ) ) {
				$has_bundle_it = true;
			}
			// Chỉ tính ưu đãi cho dòng thêm từ Custom Builder; mua lẻ ngoài Builder không được giảm.
			if ( empty( $item['is_typee_builder'] ) ) {
				continue;
			}
			$has_bundle_it = true;
			$gid           = ! empty( $item['typee_bundle_id'] ) ? (string) $item['typee_bundle_id'] : '_legacy_builder';
			foreach ( array( 'kit', 'switch', 'keycap' ) as $target ) {
				if ( in_array( $target, $slugs, true ) ) {
					if ( ! isset( $groups[ $gid ] ) ) {
						$groups[ $gid ] = array( 'cats' => array(), 'sub' => 0.0, 'item' => $item );
					}
					$groups[ $gid ]['cats'][ $target ] = true;
					$groups[ $gid ]['sub']            += (float) $item['line_subtotal'];
					break;
				}
			}
		}

		$bundle_sub       = 0.0;
		$is_custom_bundle = false;
		foreach ( $groups as $g ) {
			if ( ! isset( $g['cats']['kit'], $g['cats']['switch'], $g['cats']['keycap'] ) ) {
				continue;
			}
			$valid = true;
			if ( class_exists( 'TYPEE_Rule_Engine' ) ) {
				$it    = $g['item'];
				$res   = TYPEE_Rule_Engine::validate_configuration(
					(int) ( $it['kit_id'] ?? 0 ),
					(int) ( $it['switch_id'] ?? 0 ),
					(int) ( $it['keycap_id'] ?? 0 ),
					(int) ( $it['switch_pack_qty'] ?? 0 ),
					array(
						'switch_variation_id' => (int) ( $it['switch_variation_id'] ?? 0 ),
						'switches_per_pack'   => (int) ( $it['switches_per_pack'] ?? 0 ),
					)
				);
				$valid = ! empty( $res['is_valid'] );
			}
			if ( $valid ) {
				$bundle_sub      += $g['sub'];
				$is_custom_bundle = true;
			}
		}

		return array(
			'is_bundle'  => ( $is_custom_bundle || $has_bundle_it ),
			'bundle_sub' => $is_custom_bundle ? $bundle_sub : 0.0,
		);
	}

	/**
	 * Tự động áp dụng "Ưu đãi Custom Bundle (-5%)" khi giỏ hàng có đủ cả 3 nhóm linh kiện: Kit + Switch + Keycap.
	 *
	 * @param WC_Cart $cart Giỏ hàng.
	 */
	public static function apply_custom_bundle_discount( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		if ( ! $cart || $cart->is_empty() ) {
			return;
		}

		$info = self::inspect_cart_bundle( $cart );
		if ( $info['bundle_sub'] > 0 ) {
			$rate     = (float) apply_filters( 'typee_builder_bundle_rate', 0.05 );
			$discount = round( $info['bundle_sub'] * $rate );
			if ( $discount > 0 ) {
				$cart->add_fee( 'Ưu đãi Custom Bundle (-5%)', -$discount, false );
			}
		}
	}

	/**
	 * Đồng bộ cấu hình 2 mã giảm giá chuẩn (`TYPEENEW10`, `TYPEENUMBERONE`) vào DB đúng 1 lần theo phiên bản.
	 */
	public static function maybe_sync_promo_coupons() {
		if ( self::PROMO_COUPON_VER === get_option( 'typee_promo_coupons_ver' ) || get_transient( 'typee_syncing_promo_coupons' ) ) {
			return;
		}
		set_transient( 'typee_syncing_promo_coupons', '1', 30 );
		self::sync_promo_coupons();
		delete_transient( 'typee_syncing_promo_coupons' );
	}

	/**
	 * Lưu/cập nhật cấu hình 2 mã `TYPEENEW10` và `TYPEENUMBERONE` trong `shop_coupon` (giữ nguyên `_used_by` và `usage_count`).
	 */
	public static function sync_promo_coupons() {
		if ( ! class_exists( 'WC_Coupon' ) || ! function_exists( 'wc_get_coupon_id_by_code' ) ) {
			return;
		}

		$specs = array(
			'typeenew10'     => array(
				'discount_type'        => 'percent',
				'amount'               => 10,
				'description'          => 'Giảm 10% tối đa 100.000₫ cho đơn hàng đầu tiên của mỗi tài khoản tại TYPEE Studio',
				'free_shipping'        => true,
				'minimum_amount'       => '',
				'usage_limit'          => 0,
				'usage_limit_per_user' => 1,
			),
			'typeenumberone' => array(
				'discount_type'        => 'percent',
				'amount'               => 5,
				'description'          => 'Giảm 5% cho đơn hàng trên 5.000.000₫ (không áp dụng đối với Bundle)',
				'free_shipping'        => false,
				'minimum_amount'       => '5000001',
				'usage_limit'          => 0,
				'usage_limit_per_user' => 0,
			),
		);

		foreach ( $specs as $code => $spec ) {
			remove_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, 'provide_promo_coupon_fallback' ), 10 );
			$id = wc_get_coupon_id_by_code( $code );
			add_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, 'provide_promo_coupon_fallback' ), 10, 2 );

			if ( $id > 0 ) {
				$coupon = new WC_Coupon( $id );
			} else {
				$coupon = new WC_Coupon();
				$coupon->set_code( $code );
			}

			$coupon->set_status( 'publish' );
			$coupon->set_discount_type( $spec['discount_type'] );
			$coupon->set_amount( $spec['amount'] );
			$coupon->set_description( $spec['description'] );
			$coupon->set_free_shipping( $spec['free_shipping'] );
			$coupon->set_minimum_amount( $spec['minimum_amount'] );
			$coupon->set_usage_limit( $spec['usage_limit'] );
			$coupon->set_usage_limit_per_user( $spec['usage_limit_per_user'] );
			$coupon->save();
		}

		update_option( 'typee_promo_coupons_ver', self::PROMO_COUPON_VER, false );
	}

	/**
	 * Hỗ trợ các mã giảm giá chuẩn của TYPEE (`TYPEENEW10`, `TYPEENUMBERONE`) nếu trong DB chưa tạo tay.
	 * Nếu Admin đã tạo coupon thật cùng tên trong WP-Admin thì ưu tiên dùng coupon thật trong DB.
	 *
	 * @param mixed  $data Dữ liệu coupon ảo.
	 * @param string $code Mã coupon khách nhập.
	 * @return mixed
	 */
	public static function provide_promo_coupon_fallback( $data, $code ) {
		if ( $data ) {
			return $data;
		}
		$normalized = strtolower( trim( (string) $code ) );
		if ( ! in_array( $normalized, array( 'typeenew10', 'typeenumberone' ), true ) ) {
			return $data;
		}
		if ( function_exists( 'wc_get_coupon_id_by_code' ) ) {
			remove_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, __FUNCTION__ ), 10 );
			$real_id = wc_get_coupon_id_by_code( $code );
			add_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, __FUNCTION__ ), 10, 2 );
			if ( $real_id > 0 ) {
				return $data;
			}
		}

		$base = array(
			'individual_use'              => false,
			'product_ids'                 => array(),
			'excluded_product_ids'        => array(),
			'usage_limit'                 => 0,
			'usage_limit_per_user'        => 0,
			'limit_usage_to_x_items'      => null,
			'product_categories'          => array(),
			'excluded_product_categories' => array(),
			'exclude_sale_items'          => false,
			'maximum_amount'              => 0,
		);

		if ( 'typeenew10' === $normalized ) {
			return array_merge(
				$base,
				array(
					'id'                   => 9999901,
					'amount'               => 10,
					'discount_type'        => 'percent',
					'description'          => 'Giảm 10% tối đa 100.000₫ cho đơn hàng đầu tiên của mỗi tài khoản tại TYPEE Studio',
					'free_shipping'        => true,
					'minimum_amount'       => 0,
					'usage_limit_per_user' => 1,
				)
			);
		}

		return array_merge(
			$base,
			array(
				'id'             => 9999902,
				'amount'         => 5,
				'discount_type'  => 'percent',
				'description'    => 'Giảm 5% cho đơn hàng trên 5.000.000₫ (không áp dụng đối với Bundle)',
				'free_shipping'  => false,
				'minimum_amount' => 5000001,
			)
		);
	}

	/**
	 * Kiểm tra điều kiện riêng cho `TYPEENEW10` (chỉ đơn đầu tiên của tài khoản)
	 * và `TYPEENUMBERONE` (đơn trên 5.000.000₫ & không áp dụng với Bundle).
	 *
	 * @param bool         $valid     Trạng thái hợp lệ hiện tại.
	 * @param WC_Coupon    $coupon    Đối tượng coupon.
	 * @param WC_Discounts $discounts Đối tượng tính giảm giá.
	 * @return bool
	 * @throws Exception Khi không đủ điều kiện áp dụng mã.
	 */
	public static function validate_promo_coupon( $valid, $coupon, $discounts = null ) {
		if ( ! $valid || ! $coupon instanceof WC_Coupon ) {
			return $valid;
		}
		$code = strtolower( $coupon->get_code() );
		$obj  = ( $discounts instanceof WC_Discounts && method_exists( $discounts, 'get_object' ) ) ? $discounts->get_object() : null;

		if ( 'typeenew10' === $code ) {
			$user_id = ( $obj instanceof WC_Order ) ? (int) $obj->get_customer_id() : get_current_user_id();
			if ( $user_id <= 0 ) {
				throw new Exception( 'Vui lòng đăng nhập tài khoản để sử dụng mã TYPEENEW10 (chỉ áp dụng cho đơn hàng đầu tiên của mỗi tài khoản).' );
			}
			$exclude_ids = array();
			if ( $obj instanceof WC_Order && $obj->get_id() ) {
				$exclude_ids[] = (int) $obj->get_id();
			}
			if ( function_exists( 'WC' ) && WC()->session ) {
				$awaiting = (int) WC()->session->get( 'order_awaiting_payment' );
				if ( $awaiting > 0 ) {
					$exclude_ids[] = $awaiting;
				}
			}
			if ( self::user_has_prior_order( $user_id, $exclude_ids ) ) {
				throw new Exception( 'Mã TYPEENEW10 chỉ áp dụng cho đơn hàng đầu tiên của mỗi tài khoản.' );
			}
			return $valid;
		}

		if ( 'typeenumberone' !== $code ) {
			return $valid;
		}

		$cart = ( $obj instanceof WC_Cart ) ? $obj : ( ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart : null );
		if ( $cart && ! $cart->is_empty() ) {
			$info = self::inspect_cart_bundle( $cart );
			if ( $info['is_bundle'] ) {
				throw new Exception( 'Mã TYPEENUMBERONE không áp dụng cho đơn hàng Bundle (combo Kit + Switch + Keycap).' );
			}
			$sub = (float) $cart->get_subtotal();
			if ( $sub <= self::TYPEENUMBERONE_MIN_SUBTOTAL ) {
				throw new Exception( 'Mã TYPEENUMBERONE chỉ áp dụng cho đơn hàng có tổng tiền trên 5.000.000₫.' );
			}
		} elseif ( $obj instanceof WC_Order ) {
			foreach ( $obj->get_items() as $item ) {
				if ( $item->get_meta( '_typee_bundle_id' ) ) {
					throw new Exception( 'Mã TYPEENUMBERONE không áp dụng cho đơn hàng Bundle (combo Kit + Switch + Keycap).' );
				}
				$prod = $item->get_product();
				if ( $prod instanceof WC_Product ) {
					if ( 'bundle' === $prod->get_type() ) {
						throw new Exception( 'Mã TYPEENUMBERONE không áp dụng cho đơn hàng Bundle (combo Kit + Switch + Keycap).' );
					}
					$pid   = $prod->get_parent_id() ? $prod->get_parent_id() : $prod->get_id();
					$slugs = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'slugs' ) );
					if ( ! is_wp_error( $slugs ) && in_array( 'bundle', $slugs, true ) ) {
						throw new Exception( 'Mã TYPEENUMBERONE không áp dụng cho đơn hàng Bundle (combo Kit + Switch + Keycap).' );
					}
				}
			}
			if ( (float) $obj->get_subtotal() <= self::TYPEENUMBERONE_MIN_SUBTOTAL ) {
				throw new Exception( 'Mã TYPEENUMBERONE chỉ áp dụng cho đơn hàng có tổng tiền trên 5.000.000₫.' );
			}
		}

		return $valid;
	}

	/**
	 * Kiểm tra tài khoản đã từng có đơn hàng hợp lệ trước đó chưa (tương thích HPOS).
	 * Bỏ qua các đơn đã hủy/thất bại/nháp để không làm mất quyền đơn đầu tiên khi thanh toán lỗi.
	 *
	 * @param int   $user_id     ID tài khoản.
	 * @param int[] $exclude_ids Danh sách ID đơn đang thanh toán lại cần loại trừ.
	 * @return bool
	 */
	private static function user_has_prior_order( $user_id, $exclude_ids = array() ) {
		if ( (int) $user_id <= 0 || ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}
		$exclude_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $exclude_ids ) ) ) );
		$order_ids   = wc_get_orders(
			array(
				'type'        => 'shop_order',
				'customer_id' => (int) $user_id,
				'status'      => array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed' ),
				'limit'       => count( $exclude_ids ) + 1,
				'return'      => 'ids',
			)
		);
		foreach ( (array) $order_ids as $oid ) {
			if ( ! in_array( (int) $oid, $exclude_ids, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Chuẩn hóa thông báo lỗi tiếng Việt khi WooCommerce chặn mã ở tầng native (usage_limit_per_user, minimum_amount).
	 *
	 * @param string    $err      Thông báo mặc định.
	 * @param int       $err_code Mã lỗi WC_Coupon.
	 * @param WC_Coupon $coupon   Đối tượng coupon.
	 * @return string
	 */
	public static function format_promo_coupon_error( $err, $err_code, $coupon ) {
		if ( ! $coupon instanceof WC_Coupon ) {
			return $err;
		}
		$code = strtolower( $coupon->get_code() );
		if ( 'typeenew10' === $code && in_array( (int) $err_code, array( WC_Coupon::E_WC_COUPON_USAGE_LIMIT_REACHED, WC_Coupon::E_WC_COUPON_USAGE_LIMIT_COUPON_STUCK ), true ) ) {
			return 'Mã TYPEENEW10 chỉ dùng 1 lần cho đơn hàng đầu tiên của mỗi tài khoản.';
		}
		if ( 'typeenumberone' === $code && WC_Coupon::E_WC_COUPON_MIN_SPEND_LIMIT_NOT_MET === (int) $err_code ) {
			if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() && self::inspect_cart_bundle( WC()->cart )['is_bundle'] ) {
				return 'Mã TYPEENUMBERONE không áp dụng cho đơn hàng Bundle (combo Kit + Switch + Keycap).';
			}
			return 'Mã TYPEENUMBERONE chỉ áp dụng cho đơn hàng có tổng tiền trên 5.000.000₫.';
		}
		return $err;
	}

	/**
	 * Lấy danh sách các mã giảm giá có thể áp dụng được cho giỏ hàng hiện tại.
	 *
	 * @param WC_Cart|null $cart Giỏ hàng.
	 * @return array<int, array{code:string,label:string,desc:string,applied:bool}>
	 */
	public static function get_available_coupons_for_cart( $cart = null ) {
		if ( ! $cart && function_exists( 'WC' ) ) {
			$cart = WC()->cart;
		}
		if ( ! $cart || $cart->is_empty() || ! function_exists( 'wc_coupons_enabled' ) || ! wc_coupons_enabled() ) {
			return array();
		}

		$codes   = array();
		$db_list = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $db_list as $post ) {
			$c = strtoupper( trim( (string) $post->post_title ) );
			if ( '' !== $c ) {
				$codes[ $c ] = true;
			}
		}

		// Đảm bảo 2 mã chuẩn của TYPEE luôn có mặt kể cả khi DB chưa tạo sẵn.
		$codes['TYPEENEW10']     = true;
		$codes['TYPEENUMBERONE'] = true;

		$applied   = array_map( 'strtolower', (array) $cart->get_applied_coupons() );
		$discounts = new WC_Discounts( $cart );
		$available = array();

		foreach ( array_keys( $codes ) as $code ) {
			$coupon = new WC_Coupon( $code );
			if ( ! $coupon->get_id() && ! $coupon->get_amount() ) {
				continue;
			}
			$valid = $discounts->is_coupon_valid( $coupon );
			if ( is_wp_error( $valid ) ) {
				continue;
			}

			$norm  = strtolower( $coupon->get_code() );
			$dtype = $coupon->get_discount_type();
			$amt   = (float) $coupon->get_amount();
			if ( 'typeenew10' === $norm ) {
				$label = 'Giảm 10% (đơn đầu, tối đa 100K)';
			} elseif ( 'typeenumberone' === $norm ) {
				$label = 'Giảm 5% (đơn > 5tr)';
			} elseif ( 'percent' === $dtype ) {
				$label = sprintf( 'Giảm %s%%', rtrim( rtrim( number_format( $amt, 2, '.', '' ), '0' ), '.' ) );
			} else {
				$label = sprintf( 'Giảm %s', wp_strip_all_tags( wc_price( $amt ) ) );
			}

			$available[] = array(
				'code'    => strtoupper( $coupon->get_code() ),
				'label'   => $label,
				'desc'    => (string) $coupon->get_description(),
				'applied' => in_array( $norm, $applied, true ),
			);
		}

		return $available;
	}

	/**
	 * Giới hạn mức giảm tối đa 100.000₫ cho mã `TYPEENEW10` theo đúng nội dung thanh Topbar.
	 *
	 * @param float      $discount           Số tiền giảm dự kiến.
	 * @param float      $discounting_amount Giá trị tính giảm.
	 * @param array|null $cart_item          Dòng sản phẩm.
	 * @param bool       $single             Đơn lẻ hay tổng.
	 * @param WC_Coupon  $coupon             Đối tượng coupon.
	 * @return float
	 */
	public static function cap_typeenew10_discount( $discount, $discounting_amount, $cart_item, $single, $coupon ) {
		if ( ! $coupon instanceof WC_Coupon || 'typeenew10' !== strtolower( $coupon->get_code() ) ) {
			return $discount;
		}
		$max_cap = 100000.0;
		$sub     = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
		if ( $sub > 0 && ( $sub * 0.10 ) > $max_cap ) {
			$ratio = $discounting_amount / $sub;
			return round( $max_cap * $ratio );
		}
		return min( $discount, $max_cap );
	}
}

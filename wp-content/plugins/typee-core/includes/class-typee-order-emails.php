<?php
/**
 * Email thông báo trạng thái đơn hàng & bảo hành e-RMA cho TYPEE Studio (khớp thiết kế Figma).
 *
 * - Đăng ký trạng thái đơn `wc-shipping` ("Đang giao hàng").
 * - Email 1: Hộp thanh toán chuyển khoản VietQR / MoMo cá nhân trong email đơn Tạm giữ (on-hold).
 * - Email 2: Thông báo đơn hàng đang trên đường giao (`shipping`) kèm thanh tiến trình 4 bước & lưu ý đồng kiểm.
 * - Email 3: Khối mời đánh giá sản phẩm (5 sao + CTA từng sản phẩm) trong email Hoàn thành (`customer_completed_order`).
 * - Email 4: Cập nhật tình trạng bảo hành / sửa chữa e-RMA kèm thanh tiến trình 4 bước & phản hồi KTV Lab.
 *
 * @package typee-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TYPEE_Order_Emails {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shipping_status' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add_shipping_status_to_list' ) );
		add_action( 'woocommerce_order_status_shipping', array( __CLASS__, 'send_shipping_email' ), 10, 2 );
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'render_transfer_info_in_email' ), 15, 4 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'render_review_request_in_email' ), 20, 4 );
	}

	/**
	 * Đăng ký trạng thái `wc-shipping` để Admin chọn và kích hoạt hook gửi mail.
	 */
	public static function register_shipping_status() {
		register_post_status(
			'wc-shipping',
			array(
				'label'                     => 'Đang giao hàng',
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: count */
				'label_count'               => _n_noop( 'Đang giao hàng <span class="count">(%s)</span>', 'Đang giao hàng <span class="count">(%s)</span>', 'typee-core' ),
			)
		);
	}

	public static function add_shipping_status_to_list( $statuses ) {
		$out = array();
		foreach ( (array) $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-processing' === $key ) {
				$out['wc-shipping'] = 'Đang giao hàng';
			}
		}
		if ( ! isset( $out['wc-shipping'] ) ) {
			$out['wc-shipping'] = 'Đang giao hàng';
		}
		return $out;
	}

	/**
	 * Gửi email HTML theo giao diện WooCommerce của TYPEE.
	 */
	public static function send_html( $to, $subject, $heading, $body_html ) {
		$to = sanitize_email( (string) $to );
		if ( ! $to || ! is_email( $to ) ) {
			return false;
		}

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$mailer       = WC()->mailer();
			$wrapped      = $mailer->wrap_message( $heading, $body_html );
			$email_helper = new WC_Email();
			$styled       = $email_helper->style_inline( $wrapped );
			return (bool) $mailer->send( $to, $subject, $styled, array( 'Content-Type: text/html; charset=UTF-8' ), array() );
		}

		return (bool) wp_mail( $to, $subject, $body_html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * Thanh tiến trình 4 bước dùng chung cho email Giao hàng (Figma 129:243) & email e-RMA (Figma 129:481).
	 *
	 * @param array<int, string> $steps       Danh sách 4 nhãn bước.
	 * @param int                $active_step Bước đang hoạt động (1..4) hoặc 0 nếu bị từ chối.
	 * @return string
	 */
	private static function render_stepper( $steps, $active_step ) {
		$total = count( $steps );
		ob_start();
		?>
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:20px 0;background:#fafafa;border:1px solid #e4e4e7;border-radius:10px;">
			<tr>
				<td style="padding:18px 12px;">
					<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
						<tr>
							<?php foreach ( array_values( $steps ) as $idx => $label ) : ?>
								<?php
								$num       = $idx + 1;
								$is_done   = $active_step > 0 && $num < $active_step;
								$is_active = $active_step > 0 && $num === $active_step;
								$bg        = $is_done ? '#18181b' : ( $is_active ? '#ff5722' : '#ffffff' );
								$bd        = $is_done ? '#18181b' : ( $is_active ? '#ff5722' : '#d4d4d8' );
								$fg        = ( $is_done || $is_active ) ? '#ffffff' : '#a1a1aa';
								$txt_color = $is_active ? '#ff5722' : ( $is_done ? '#18181b' : '#a1a1aa' );
								$txt_wt    = ( $is_active || $is_done ) ? '700' : '500';
								$circle    = $is_done ? '&#10003;' : sprintf( '%02d', $num );
								?>
								<td width="<?php echo (int) floor( 100 / $total ); ?>%" align="center" valign="top" style="padding:0 4px;">
									<div style="display:inline-block;width:28px;height:28px;line-height:28px;border-radius:999px;background:<?php echo esc_attr( $bg ); ?>;border:1px solid <?php echo esc_attr( $bd ); ?>;color:<?php echo esc_attr( $fg ); ?>;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;text-align:center;">
										<?php echo $circle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<div style="margin-top:8px;font-size:11.5px;line-height:135%;font-weight:<?php echo esc_attr( $txt_wt ); ?>;color:<?php echo esc_attr( $txt_color ); ?>;">
										<?php echo esc_html( $label ); ?>
									</div>
								</td>
							<?php endforeach; ?>
						</tr>
					</table>
				</td>
			</tr>
		</table>
		<?php
		return ob_get_clean();
	}

	/**
	 * Email 1 (Figma 129:2): Hộp thông tin chuyển khoản VietQR / MoMo cá nhân trong email đơn Tạm giữ (on-hold).
	 */
	public static function render_transfer_info_in_email( $order, $sent_to_admin, $plain_text, $email ) {
		if ( $sent_to_admin || $plain_text || ! $order instanceof WC_Order ) {
			return;
		}
		if ( ! $email || ! in_array( $email->id, array( 'customer_on_hold_order', 'customer_invoice' ), true ) ) {
			return;
		}
		$method   = $order->get_payment_method();
		$gateways = ( function_exists( 'WC' ) && WC()->payment_gateways() ) ? WC()->payment_gateways()->payment_gateways() : array();

		$box_title  = '';
		$badge_text = '';
		$channel    = '';
		$acc_name   = '';
		$acc_label  = '';
		$acc_val    = '';
		$memo       = '';
		$qr_url     = '';

		if ( 'typee_vietqr' === $method && isset( $gateways['typee_vietqr'] ) && method_exists( $gateways['typee_vietqr'], 'get_qr_details' ) ) {
			$d          = $gateways['typee_vietqr']->get_qr_details( $order );
			$box_title  = 'THÔNG TIN CHUYỂN KHOẢN VIETQR';
			$badge_text = 'NAPAS 24/7';
			$channel    = $d['bank_name'];
			$acc_name   = $d['account_name'];
			$acc_label  = 'SỐ TÀI KHOẢN';
			$acc_val    = $d['account_no'];
			$memo       = $d['memo'];
			$qr_url     = $d['qr_url'];
		} elseif ( 'typee_momo' === $method && isset( $gateways['typee_momo'] ) && 'personal' === $gateways['typee_momo']->mode && method_exists( $gateways['typee_momo'], 'get_personal_details' ) ) {
			$d          = $gateways['typee_momo']->get_personal_details( $order );
			$box_title  = 'THÔNG TIN CHUYỂN KHOẢN VÍ MOMO';
			$badge_text = 'VÍ MOMO 24/7';
			$channel    = 'Ví điện tử MoMo';
			$acc_name   = $d['account_name'];
			$acc_label  = 'SỐ ĐIỆN THOẠI MOMO';
			$acc_val    = $d['phone'];
			$memo       = $d['memo'];
			$qr_url     = $d['qr_url'];
		} else {
			return;
		}
		?>
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;border:1px solid #fed7aa;border-radius:10px;overflow:hidden;background:#fff7ed;">
			<tr>
				<td style="background:#18181b;padding:10px 18px;">
					<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
						<tr>
							<td align="left" style="padding:0;color:#ffffff;font-size:12px;font-weight:700;letter-spacing:0.05em;">
								<?php echo esc_html( $box_title ); ?>
							</td>
							<td align="right" style="padding:0;color:#ff5722;font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;">
								<?php echo esc_html( $badge_text ); ?>
							</td>
						</tr>
					</table>
				</td>
			</tr>
			<tr>
				<td style="padding:18px;">
					<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
						<tr>
							<?php if ( $qr_url ) : ?>
								<td width="160" valign="top" align="center" style="padding:0 16px 0 0;">
									<div style="background:#ffffff;border:1px solid #e4e4e7;border-radius:8px;padding:8px;text-align:center;">
										<img src="<?php echo esc_url( $qr_url ); ?>" alt="Mã QR thanh toán đơn hàng" width="140" style="display:block;width:140px;height:auto;border:0;" />
										<div style="margin-top:6px;font-size:10px;font-weight:600;color:#71717a;">QUÉT MÃ QR ĐỂ CHUYỂN</div>
									</div>
								</td>
							<?php endif; ?>
							<td valign="top" style="padding:0;">
								<div style="padding-bottom:8px;margin-bottom:8px;border-bottom:1px dashed #fed7aa;">
									<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">NGÂN HÀNG / VÍ ĐIỆN TỬ</div>
									<div style="font-size:14px;font-weight:700;color:#18181b;margin-top:2px;"><?php echo esc_html( $channel ); ?></div>
								</div>
								<div style="padding-bottom:8px;margin-bottom:8px;border-bottom:1px dashed #fed7aa;">
									<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">CHỦ TÀI KHOẢN</div>
									<div style="font-size:14px;font-weight:700;color:#18181b;margin-top:2px;"><?php echo esc_html( $acc_name ); ?></div>
								</div>
								<div style="padding-bottom:8px;margin-bottom:8px;border-bottom:1px dashed #fed7aa;">
									<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;"><?php echo esc_html( $acc_label ); ?></div>
									<div style="font-family:'JetBrains Mono',monospace;font-size:15px;font-weight:700;color:#18181b;margin-top:2px;"><?php echo esc_html( $acc_val ); ?></div>
								</div>
								<div style="padding-bottom:8px;margin-bottom:8px;border-bottom:1px dashed #fed7aa;">
									<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">SỐ TIỀN CHÍNH XÁC</div>
									<div style="font-family:'JetBrains Mono',monospace;font-size:16px;font-weight:700;color:#ff5722;margin-top:2px;"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></div>
								</div>
								<div>
									<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:4px;">NỘI DUNG CHUYỂN KHOẢN (BẮT BUỘC)</div>
									<span style="display:inline-block;background:#18181b;color:#ffffff;font-family:'JetBrains Mono',monospace;font-size:13px;font-weight:700;padding:5px 12px;border-radius:6px;letter-spacing:0.04em;"><?php echo esc_html( $memo ); ?></span>
								</div>
							</td>
						</tr>
					</table>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Email 2 (Figma 129:213): Gửi thông báo khi đơn chuyển sang trạng thái Đang giao hàng (`shipping`).
	 */
	public static function send_shipping_email( $order_id, $order = null ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}
		$to = $order->get_billing_email();
		if ( ! $to ) {
			return;
		}
		$code         = '#TY-' . $order->get_order_number();
		$tracking_url = function_exists( 'typee_url' ) ? typee_url( 'tracking' ) : home_url( '/tracking-rma/' );
		$address      = wp_strip_all_tags( str_replace( '<br/>', ', ', $order->get_formatted_billing_address() ) );

		ob_start();
		?>
		<div style="margin-bottom:10px;">
			<span style="display:inline-block;background:#fff7ed;border:1px solid #fed7aa;color:#ea580c;font-size:11px;font-weight:700;letter-spacing:0.06em;padding:5px 12px;border-radius:6px;text-transform:uppercase;">XUẤT KHO &amp; GIAO VẬN</span>
			<span style="display:inline-block;background:#f4f4f5;border:1px solid #e4e4e7;color:#18181b;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;padding:5px 10px;border-radius:6px;margin-left:6px;"><?php echo esc_html( $code ); ?></span>
		</div>
		<p style="font-size:14px;color:#52525b;margin:0 0 14px;">Xin chào <strong><?php echo esc_html( $order->get_formatted_billing_full_name() ?: 'Quý khách' ); ?></strong>, sản phẩm đã vượt qua quy trình kiểm định KCS tại TYPEE Lab, được đóng gói chống sốc tiêu chuẩn và bàn giao cho đơn vị vận chuyển.</p>

		<?php echo self::render_stepper( array( 'Đặt hàng', 'Kiểm định KCS', 'Đang giao hàng', 'Hoàn thành' ), 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;margin:16px 0 22px;">
			<tr>
				<td style="background:#f4f4f5;border-bottom:1px solid #e4e4e7;padding:12px 18px;font-size:12px;font-weight:700;letter-spacing:0.05em;color:#18181b;">THÔNG TIN GIAO NHẬN</td>
			</tr>
			<tr>
				<td style="padding:16px 18px;background:#ffffff;">
					<div style="padding-bottom:12px;margin-bottom:12px;border-bottom:1px dashed #e4e4e7;">
						<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">ĐỊA CHỈ GIAO HÀNG</div>
						<div style="font-size:13.5px;font-weight:600;color:#18181b;margin-top:3px;"><?php echo esc_html( $address ); ?></div>
					</div>
					<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
						<tr>
							<td width="50%" valign="top" style="padding:0 8px 12px 0;">
								<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">NGƯỜI NHẬN</div>
								<div style="font-size:13.5px;font-weight:600;color:#18181b;margin-top:3px;"><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></div>
							</td>
							<td width="50%" valign="top" style="padding:0 0 12px 8px;">
								<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">SỐ ĐIỆN THOẠI</div>
								<div style="font-family:'JetBrains Mono',monospace;font-size:13.5px;font-weight:600;color:#18181b;margin-top:3px;"><?php echo esc_html( $order->get_billing_phone() ); ?></div>
							</td>
						</tr>
					</table>
					<div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:12px 14px;font-size:13px;font-weight:600;color:#9a3412;line-height:145%;">
						&#10003; Hỗ trợ đồng kiểm ngoại quan trước khi nhận hàng (không test switch / bóc seal sản phẩm).
					</div>
				</td>
			</tr>
		</table>

		<div style="text-align:center;margin:22px 0 6px;">
			<a href="<?php echo esc_url( $tracking_url ); ?>" style="display:inline-block;background:#ff5722;color:#ffffff;font-size:14px;font-weight:700;padding:13px 28px;border-radius:8px;text-decoration:none;">Theo dõi đơn hàng <?php echo esc_html( $code ); ?></a>
			<div style="margin-top:10px;font-size:12px;color:#71717a;">Dự kiến giao trong <strong style="color:#18181b;">1–2 ngày</strong> làm việc (Giờ hành chính)</div>
		</div>
		<?php
		$body = ob_get_clean();

		self::send_html(
			$to,
			sprintf( '[TYPEE Studio] Đơn hàng %s đang trên đường giao đến bạn', $code ),
			sprintf( 'Đơn hàng của bạn đang trên đường giao!' ),
			$body
		);
	}

	/**
	 * Email 3 (Figma 129:335): Mời đánh giá từng sản phẩm đã mua trong email Hoàn thành (`customer_completed_order`).
	 */
	public static function render_review_request_in_email( $order, $sent_to_admin, $plain_text, $email ) {
		if ( $sent_to_admin || $plain_text || ! $order instanceof WC_Order ) {
			return;
		}
		if ( ! $email || 'customer_completed_order' !== $email->id ) {
			return;
		}

		$items_out = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$pid = $item->get_product_id();
			if ( ! $pid ) {
				continue;
			}
			$url = get_permalink( $pid );
			if ( $url ) {
				$prod        = $item->get_product();
				$items_out[] = array(
					'name' => $item->get_name(),
					'sku'  => $prod && $prod->get_sku() ? 'SKU: ' . $prod->get_sku() : 'Chính hãng TYPEE',
					'url'  => trailingslashit( $url ) . '#reviews',
				);
			}
		}

		if ( empty( $items_out ) ) {
			return;
		}
		?>
		<div style="margin:20px 0 14px;">
			<span style="display:inline-block;background:#ecfdf5;border:1px solid #bbf7d0;color:#15803d;font-size:11px;font-weight:700;letter-spacing:0.05em;padding:6px 13px;border-radius:6px;text-transform:uppercase;">&#10003; GIAO HÀNG THÀNH CÔNG &bull; ĐÃ KÍCH HOẠT E-RMA 12 THÁNG</span>
		</div>

		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 12px;background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;overflow:hidden;">
			<tr>
				<td align="center" style="padding:20px 18px 16px;border-bottom:1px dashed #fed7aa;">
					<div style="font-size:20px;line-height:1;letter-spacing:4px;color:#ff5722;margin-bottom:8px;">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
					<div style="font-size:17px;font-weight:700;color:#18181b;margin-bottom:6px;">Cảm giác gõ của bạn thế nào?</div>
					<div style="font-size:13px;color:#52525b;line-height:150%;">Chia sẻ đánh giá thực tế về từng món sản phẩm đã mua để giúp cộng đồng phím cơ chọn đúng linh kiện.</div>
				</td>
			</tr>
			<tr>
				<td style="padding:14px 16px;background:#ffffff;">
					<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
						<?php foreach ( $items_out as $idx => $it ) : ?>
							<tr>
								<td style="padding:10px 0;<?php echo $idx > 0 ? 'border-top:1px solid #f4f4f5;' : ''; ?>">
									<div style="font-size:13.5px;font-weight:600;color:#18181b;"><?php echo esc_html( $it['name'] ); ?></div>
									<div style="font-size:11.5px;color:#71717a;margin-top:2px;"><?php echo esc_html( $it['sku'] ); ?></div>
								</td>
								<td align="right" valign="middle" style="padding:10px 0 10px 12px;white-space:nowrap;<?php echo $idx > 0 ? 'border-top:1px solid #f4f4f5;' : ''; ?>">
									<a href="<?php echo esc_url( $it['url'] ); ?>" style="display:inline-block;background:#ff5722;color:#ffffff;font-size:12px;font-weight:600;padding:8px 14px;border-radius:6px;text-decoration:none;">Viết đánh giá ngay &rarr;</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Email 4 (Figma 129:450): Gửi thông báo tình trạng bảo hành / sửa chữa e-RMA cho khách hàng.
	 */
	public static function send_rma_email( $post_id, $status_key, $admin_note = '' ) {
		$rma_code = (string) get_post_meta( $post_id, '_rma_code', true ) ?: ( 'RMA-' . $post_id );
		$order_id = (int) get_post_meta( $post_id, '_rma_order_id', true );
		$prod     = (string) get_post_meta( $post_id, '_rma_product_name', true );
		$cust     = (string) get_post_meta( $post_id, '_rma_customer_name', true );
		$contact  = (string) get_post_meta( $post_id, '_rma_contact', true );
		$issue    = (string) get_post_meta( $post_id, '_rma_issue_type', true );

		$order = $order_id ? wc_get_order( $order_id ) : null;
		$to    = is_email( $contact ) ? $contact : ( $order ? $order->get_billing_email() : '' );
		if ( ! $to || ! is_email( $to ) ) {
			return false;
		}

		$statuses = function_exists( 'typee_warranty_statuses' ) ? typee_warranty_statuses() : array(
			'pending'    => array( 'label' => 'Đã tiếp nhận' ),
			'inspecting' => array( 'label' => 'Đang kiểm định KCS' ),
			'repairing'  => array( 'label' => 'Đang sửa chữa / Đổi mới' ),
			'completed'  => array( 'label' => 'Hoàn tất & Đã trả hàng' ),
			'rejected'   => array( 'label' => 'Từ chối bảo hành' ),
		);
		$st_label     = isset( $statuses[ $status_key ]['label'] ) ? $statuses[ $status_key ]['label'] : $status_key;
		$step_map     = array( 'pending' => 1, 'inspecting' => 2, 'repairing' => 3, 'completed' => 4, 'rejected' => 0 );
		$active_step  = isset( $step_map[ $status_key ] ) ? $step_map[ $status_key ] : 1;
		$tracking_url = function_exists( 'typee_url' ) ? typee_url( 'tracking' ) : home_url( '/tracking-rma/' );

		ob_start();
		?>
		<div style="margin-bottom:10px;">
			<span style="display:inline-block;background:#fff7ed;border:1px solid #fed7aa;color:#ea580c;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;padding:5px 12px;border-radius:6px;"><?php echo esc_html( $rma_code ); ?></span>
			<?php if ( $order_id ) : ?>
				<span style="display:inline-block;background:#f4f4f5;border:1px solid #e4e4e7;color:#18181b;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;padding:5px 10px;border-radius:6px;margin-left:6px;">#TY-<?php echo (int) $order_id; ?></span>
			<?php endif; ?>
		</div>
		<p style="font-size:14px;color:#52525b;margin:0 0 12px;">Xin chào <strong><?php echo esc_html( $cust ?: 'Quý khách' ); ?></strong>, hệ thống bảo hành điện tử e-RMA của TYPEE Studio xin cập nhật tình trạng xử lý thiết bị của bạn:</p>

		<?php echo self::render_stepper( array( 'Đã tiếp nhận', 'Kiểm định KCS', 'Đang sửa chữa / Đổi mới', 'Hoàn tất & Trả hàng' ), $active_step ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e4e4e7;border-radius:10px;background:#ffffff;margin:16px 0;">
			<tr>
				<td style="padding:16px 18px;">
					<div style="padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid #f4f4f5;">
						<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">SẢN PHẨM TIẾP NHẬN</div>
						<div style="font-size:14px;font-weight:700;color:#18181b;margin-top:3px;"><?php echo esc_html( $prod ); ?></div>
					</div>
					<?php if ( $issue ) : ?>
						<div style="padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid #f4f4f5;">
							<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;">PHÂN LOẠI LỖI</div>
							<div style="font-size:13.5px;font-weight:500;color:#18181b;margin-top:3px;"><?php echo esc_html( $issue ); ?></div>
						</div>
					<?php endif; ?>
					<div>
						<div style="font-size:11px;color:#71717a;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:5px;">TRẠNG THÁI HIỆN TẠI</div>
						<span style="display:inline-block;background:#fff7ed;border:1px solid #fed7aa;color:#ea580c;font-size:12px;font-weight:700;padding:5px 12px;border-radius:6px;"><?php echo esc_html( $st_label ); ?></span>
					</div>
				</td>
			</tr>
		</table>

		<?php if ( '' !== trim( (string) $admin_note ) ) : ?>
			<div style="margin:0 0 20px;padding:14px 16px;border-left:3px solid #ff5722;background:#fff7ed;border-radius:8px;">
				<div style="font-size:12px;font-weight:700;color:#18181b;margin-bottom:4px;">Phản hồi từ Kỹ thuật viên Lab</div>
				<div style="font-size:13px;color:#3f3f46;line-height:150%;"><?php echo nl2br( esc_html( $admin_note ) ); ?></div>
			</div>
		<?php endif; ?>

		<div style="text-align:center;margin:20px 0 6px;">
			<a href="<?php echo esc_url( $tracking_url ); ?>" style="display:inline-block;background:#18181b;color:#ffffff;font-size:14px;font-weight:700;padding:13px 28px;border-radius:8px;text-decoration:none;">Tra cứu tiến trình e-RMA</a>
		</div>
		<?php
		$body = ob_get_clean();

		return self::send_html(
			$to,
			sprintf( '[TYPEE e-RMA %s] Cập nhật trạng thái: %s', $rma_code, $st_label ),
			sprintf( 'Cập nhật bảo hành %s', $rma_code ),
			$body
		);
	}
}

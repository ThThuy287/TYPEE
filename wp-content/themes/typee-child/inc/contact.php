<?php
/**
 * Xử lý gửi Form Liên hệ & Tư vấn kỹ thuật qua AJAX (wp_ajax_typee_contact_submit).
 * Bảo mật bằng wp_nonce, kiểm tra dữ liệu phía server và gửi thông báo về email quản trị.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Danh sách chủ đề tư vấn hợp lệ cho Form Liên hệ.
 *
 * @return array<string, string>
 */
function typee_contact_topics() {
	return array(
		'custom-build' => 'Tư vấn build phím cơ Custom & phối màu linh kiện',
		'lab-modding'  => 'Đặt lịch lube switch, cân stabilizer tại Lab',
		'warranty-rma' => 'Hỗ trợ kỹ thuật & Bảo hành e-RMA',
		'order-status' => 'Kiểm tra đơn hàng & vận chuyển hỏa tốc',
		'b2b-other'    => 'Hợp tác doanh nghiệp / Groupbuy / Khác',
	);
}

/**
 * Handler AJAX tiếp nhận form liên hệ.
 */
function typee_handle_contact_submit() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'typee_contact_nonce' ) ) {
		wp_send_json_error(
			array(
				'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử gửi lại.',
			),
			403
		);
	}

	$full_name   = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone_raw   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$phone_clean = preg_replace( '/[\s\.\-\(\)]+/', '', $phone_raw );
	$topic_key   = isset( $_POST['topic'] ) ? sanitize_key( wp_unslash( $_POST['topic'] ) ) : '';
	$order_code  = isset( $_POST['order_code'] ) ? sanitize_text_field( wp_unslash( $_POST['order_code'] ) ) : '';
	$message     = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$zalo_notify = ! empty( $_POST['zalo_notify'] );

	$topics = typee_contact_topics();
	$errors = array();

	if ( '' === $full_name || mb_strlen( $full_name ) < 2 ) {
		$errors['full_name'] = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
	}
	if ( '' === $email || ! is_email( $email ) ) {
		$errors['email'] = 'Địa chỉ email không đúng định dạng.';
	}
	if ( '' === $phone_clean || ! preg_match( '/^(0|\+84|84)[0-9]{8,10}$/', $phone_clean ) ) {
		$errors['phone'] = 'Số điện thoại không hợp lệ (ví dụ: 0918248899).';
	}
	if ( '' === $topic_key || ! isset( $topics[ $topic_key ] ) ) {
		$errors['topic'] = 'Vui lòng chọn chủ đề tư vấn.';
	}
	if ( '' === $message || mb_strlen( $message ) < 10 ) {
		$errors['message'] = 'Vui lòng mô tả chi tiết yêu cầu (tối thiểu 10 ký tự).';
	}

	if ( ! empty( $errors ) ) {
		wp_send_json_error(
			array(
				'message' => 'Vui lòng kiểm tra lại các thông tin được đánh dấu bên dưới.',
				'fields'  => $errors,
			),
			422
		);
	}

	$ticket_code = 'TY-MSG-' . strtoupper( substr( wp_hash( $email . microtime( true ) ), 0, 6 ) );
	$topic_label = $topics[ $topic_key ];
	$admin_email = get_option( 'admin_email' );

	$mail_subject = sprintf( '[TYPEE Contact %s] %s - %s', $ticket_code, $topic_label, $full_name );
	$mail_lines   = array(
		'Yêu cầu liên hệ mới từ trang Liên hệ TYPEE Studio',
		'--------------------------------------------------',
		'Mã tiếp nhận: ' . $ticket_code,
		'Họ và tên: ' . $full_name,
		'Email: ' . $email,
		'Số điện thoại: ' . $phone_raw,
		'Chủ đề tư vấn: ' . $topic_label,
		'Mã đơn hàng: ' . ( '' !== $order_code ? $order_code : 'Không cung cấp' ),
		'Nhận cập nhật qua Zalo/SMS: ' . ( $zalo_notify ? 'Có' : 'Không' ),
		'--------------------------------------------------',
		'Nội dung chi tiết:',
		$message,
	);
	$mail_headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		sprintf( 'Reply-To: %s <%s>', $full_name, $email ),
	);

	// Gửi email tới quản trị viên (không chặn phản hồi thành công nếu môi trường local chưa cấu hình SMTP).
	if ( $admin_email && is_email( $admin_email ) ) {
		@wp_mail( $admin_email, $mail_subject, implode( "\n", $mail_lines ), $mail_headers ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	wp_send_json_success(
		array(
			'ticket'  => $ticket_code,
			'message' => sprintf(
				'Đã tiếp nhận yêu cầu thành công (Mã hồ sơ: %s). Kỹ thuật viên TYPEE Lab sẽ phản hồi qua SĐT %s trong vòng 15 phút.',
				$ticket_code,
				$phone_raw
			),
		)
	);
}
add_action( 'wp_ajax_typee_contact_submit', 'typee_handle_contact_submit' );
add_action( 'wp_ajax_nopriv_typee_contact_submit', 'typee_handle_contact_submit' );

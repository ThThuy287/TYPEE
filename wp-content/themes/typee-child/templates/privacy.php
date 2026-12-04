<?php
/**
 * Chính sách bảo mật (`/chinh-sach-bao-mat/`) – theo Nghị định 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part(
	'template-parts/legal-page',
	null,
	array(
		'title'    => 'Chính sách bảo mật',
		'docref'   => 'TYP-PRV-2026-V1',
		'updated'  => '01/12/2026',
		'desc'     => 'Cách TYPEE thu thập, sử dụng và bảo vệ dữ liệu cá nhân của bạn, tuân thủ Nghị định 13/2023/NĐ-CP.',
		'sections' => array(
			array(
				'id'         => 'muc-1',
				'label'      => '1. Dữ liệu thu thập',
				'title'      => 'Dữ liệu chúng tôi thu thập',
				'paragraphs' => array(
					'Họ tên, số điện thoại, email, địa chỉ nhận hàng, thông tin xuất hóa đơn VAT (nếu có), lịch sử đơn hàng, cấu hình Custom Builder đã lưu và danh sách yêu thích khi bạn đăng nhập. TYPEE không lưu số thẻ ngân hàng; việc thanh toán do cổng VietQR / MoMo / VNPay xử lý.',
				),
			),
			array(
				'id'         => 'muc-2',
				'label'      => '2. Mục đích sử dụng',
				'title'      => 'Mục đích sử dụng dữ liệu',
				'paragraphs' => array(
					'Xử lý và giao đơn hàng, xuất hóa đơn, kích hoạt bảo hành điện tử e-RMA, chăm sóc khách hàng và gửi thông báo ưu đãi nếu bạn đăng ký nhận tin.',
				),
			),
			array(
				'id'         => 'muc-3',
				'label'      => '3. Chia sẻ dữ liệu',
				'title'      => 'Chia sẻ với bên thứ ba',
				'paragraphs' => array(
					'Dữ liệu chỉ được chia sẻ với đơn vị vận chuyển, cổng thanh toán và cơ quan có thẩm quyền khi pháp luật yêu cầu, trong phạm vi cần thiết để hoàn tất đơn hàng. TYPEE không bán dữ liệu cá nhân.',
				),
			),
			array(
				'id'         => 'muc-4',
				'label'      => '4. Thời gian lưu trữ',
				'title'      => 'Thời gian lưu trữ',
				'paragraphs' => array(
					'Dữ liệu đơn hàng được lưu trong thời gian cần thiết cho bảo hành và nghĩa vụ kế toán – thuế. Dữ liệu tài khoản được lưu đến khi bạn yêu cầu xóa.',
				),
			),
			array(
				'id'         => 'muc-5',
				'label'      => '5. Quyền của bạn',
				'title'      => 'Quyền của chủ thể dữ liệu',
				'paragraphs' => array(
					'Bạn có quyền truy cập, chỉnh sửa, xóa dữ liệu, rút lại sự đồng ý và khiếu nại theo Nghị định 13/2023/NĐ-CP. Gửi yêu cầu qua email support@typee.vn hoặc hotline; TYPEE phản hồi trong thời hạn pháp luật quy định.',
				),
			),
			array(
				'id'         => 'muc-6',
				'label'      => '6. Bảo mật & Cookie',
				'title'      => 'Bảo mật và cookie',
				'paragraphs' => array(
					'Website dùng cookie phiên để duy trì giỏ hàng và đăng nhập, cùng bộ nhớ trình duyệt (localStorage) để lưu danh sách yêu thích, so sánh và bản nháp Builder. Dữ liệu này được xóa khi bạn đăng xuất hoặc chuyển tài khoản trên cùng trình duyệt.',
				),
			),
		),
	)
);
get_footer();

<?php
/**
 * Điều khoản dịch vụ (`/dieu-khoan-dich-vu/`).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part(
	'template-parts/legal-page',
	null,
	array(
		'title'    => 'Điều khoản dịch vụ',
		'docref'   => 'TYP-TOS-2026-V1',
		'updated'  => '01/12/2026',
		'desc'     => 'Quy định áp dụng khi bạn mua sắm, tự ráp bàn phím bằng Custom Builder và sử dụng dịch vụ tại TYPEE Studio.',
		'sections' => array(
			array(
				'id'         => 'muc-1',
				'label'      => '1. Phạm vi áp dụng',
				'title'      => 'Phạm vi áp dụng',
				'paragraphs' => array(
					'Điều khoản này áp dụng cho mọi giao dịch mua bàn phím cơ, bộ Kit, switch, keycap và dịch vụ liên quan trên website TYPEE. Khi đặt hàng, bạn xác nhận đã đọc và đồng ý với các điều khoản dưới đây.',
				),
			),
			array(
				'id'         => 'muc-2',
				'label'      => '2. Đặt hàng & giá bán',
				'title'      => 'Đặt hàng & giá bán',
				'paragraphs' => array(
					'Giá niêm yết bằng VNĐ, đã bao gồm VAT theo quy định. Đơn hàng chỉ được xác nhận khi linh kiện còn hàng tại thời điểm đặt; hệ thống tự kiểm tra tồn kho và tương thích (chân pin switch, số lượng switch, layout keycap) trước khi thêm cấu hình Custom Builder vào giỏ.',
					'Nếu cần hóa đơn VAT doanh nghiệp, vui lòng điền đủ tên công ty và mã số thuế ở bước thanh toán.',
				),
			),
			array(
				'id'         => 'muc-3',
				'label'      => '3. Thanh toán & giữ kho 15 phút',
				'title'      => 'Thanh toán & giữ kho 15 phút',
				'paragraphs' => array(
					'Với các phương thức thanh toán trực tuyến (VietQR, MoMo, VNPay), hàng được giữ cho bạn trong 15 phút kể từ lúc đặt. Quá thời hạn mà chưa thanh toán, đơn tự động hủy và hàng được nhả về kho.',
					'Nếu bạn thanh toán sau khi giữ kho đã hết hạn, đơn được đánh dấu để bộ phận CSKH kiểm tra tồn kho thực tế; trường hợp hết hàng, TYPEE hoàn tiền đầy đủ.',
					'Thanh toán khi nhận hàng (COD) không áp dụng cho sản phẩm Limited Edition hoặc đơn có giá trị từ 15.000.000₫ trở lên.',
				),
			),
			array(
				'id'         => 'muc-4',
				'label'      => '4. Ưu đãi & mã giảm giá',
				'title'      => 'Ưu đãi & mã giảm giá',
				'paragraphs' => array(
					'Ưu đãi Custom Bundle (-5%) chỉ áp dụng cho cấu hình Kit + Switch + Keycap hợp lệ được thêm từ công cụ Custom Builder; linh kiện mua lẻ ngoài Builder không được giảm.',
					'Mã TYPEENEW10 giảm 10% (tối đa 100.000₫), chỉ áp dụng cho đơn hàng đầu tiên của mỗi tài khoản. Mã TYPEENUMBERONE giảm 5% cho đơn hàng trên 5.000.000₫ và không áp dụng cho đơn Bundle.',
				),
			),
			array(
				'id'         => 'muc-5',
				'label'      => '5. Vận chuyển & nhận hàng',
				'title'      => 'Vận chuyển & nhận hàng',
				'paragraphs' => array(
					'TYPEE miễn phí vận chuyển toàn quốc. Vui lòng kiểm tra hàng khi nhận; nếu phát hiện hư hỏng do vận chuyển, hãy quay video mở kiện và liên hệ hotline trong vòng 48 giờ.',
				),
			),
			array(
				'id'         => 'muc-6',
				'label'      => '6. Đổi trả & bảo hành e-RMA',
				'title'      => 'Đổi trả & bảo hành e-RMA',
				'paragraphs' => array(
					'Bảo hành điện tử e-RMA có hiệu lực sau khi đơn hàng được giao thành công (trạng thái Hoàn thành). Chi tiết thời hạn, điều kiện và quy trình xem tại trang Chính sách bảo hành & đổi trả.',
				),
			),
			array(
				'id'         => 'muc-7',
				'label'      => '7. Trách nhiệm & tranh chấp',
				'title'      => 'Trách nhiệm & giải quyết tranh chấp',
				'paragraphs' => array(
					'TYPEE không chịu trách nhiệm với hư hỏng phát sinh do sử dụng sai hướng dẫn, tự ý can thiệp phần cứng ngoài phạm vi cho phép hoặc sự kiện bất khả kháng. Mọi tranh chấp ưu tiên giải quyết thương lượng; nếu không đạt, thực hiện theo pháp luật Việt Nam.',
				),
			),
		),
	)
);
get_footer();

<?php
/**
 * Chính sách Bảo hành & Đổi trả Điện tử e-RMA (Màn 14 – `/chinh-sach-bao-hanh/`).
 * Tham chiếu Figma: Node 82:5019 (Bố cục 2 cột Sticky TOC).
 *
 * Tách biệt hoàn toàn với trang Tra cứu đơn & Bảo hành e-RMA (`page-tracking-warranty.php`).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$rma_new_url  = function_exists( 'typee_url' ) ? typee_url( 'rma_new' ) : home_url( '/rma/new-ticket/' );
$tracking_url = function_exists( 'typee_url' ) ? typee_url( 'tracking' ) : home_url( '/tracking-rma/' );
$hotline      = function_exists( 'typee_copy' ) ? typee_copy( 'hotline' ) : '1900 8899';

$toc_items = array(
	array( 'id' => 'muc-1', 'label' => '1. Tổng quan & Cam kết chất lượng' ),
	array( 'id' => 'muc-2', 'label' => '2. Thời hạn bảo hành linh kiện' ),
	array( 'id' => 'muc-3', 'label' => '3. Chính sách 1-đổi-1 trong 7 ngày' ),
	array( 'id' => 'muc-4', 'label' => '4. Điều kiện được tiếp nhận' ),
	array( 'id' => 'muc-5', 'label' => '5. Trường hợp từ chối bảo hành' ),
	array( 'id' => 'muc-6', 'label' => '6. Quy trình tiếp nhận 4 bước' ),
	array( 'id' => 'muc-7', 'label' => '7. Địa điểm & Liên hệ gửi phím' ),
	array( 'id' => 'muc-8', 'label' => '8. Câu hỏi thường gặp (FAQ)' ),
);

$faqs = array(
	array(
		'q' => 'Tôi làm mất hóa đơn giấy thì có được bảo hành tại TYPEE không?',
		'a' => 'Hoàn toàn được. Toàn bộ đơn hàng tại TYPEE được kích hoạt bảo hành điện tử e-RMA theo Số Serial Number (SN) dập trên đáy case hoặc Số điện thoại đặt hàng. Bạn chỉ cần nhập SĐT hoặc mã đơn tại trang Tra cứu e-RMA để kiểm tra thời hạn bảo hành còn lại.',
	),
	array(
		'q' => 'Tôi tự thay switch, keycap hoặc lube switch trên phím hotswap có bị mất bảo hành không?',
		'a' => 'Không mất bảo hành nếu bạn thao tác đúng kỹ thuật và không gây bung pad đồng socket hotswap hay chập mạch PCB. Tuy nhiên, việc tự dán băng dính dẫn điện, đổ keo silicon hoặc cắm switch cong chân làm gãy socket sẽ nằm ngoài phạm vi bảo hành miễn phí (TYPEE Lab vẫn hỗ trợ sửa có phí ưu đãi từ 50.000₫ – 150.000₫).',
	),
	array(
		'q' => 'Chi phí vận chuyển khi gửi bảo hành e-RMA được tính như thế nào?',
		'a' => 'Đối với sản phẩm lỗi nhà sản xuất trong 7 ngày đầu (1-đổi-1), TYPEE miễn phí 100% cước vận chuyển 2 chiều. Trong thời gian bảo hành 12 tháng, TYPEE hỗ trợ miễn phí lượt thu gom bảo hành qua bưu tá liên kết Viettel Post / GHN đối với lỗi phần cứng xác nhận từ hãng.',
	),
	array(
		'q' => 'Thời gian kiểm định và hoàn trả bàn phím sau bảo hành mất bao lâu?',
		'a' => 'Thời gian xử lý trung bình tại TYPEE Lab là 24–48 giờ làm việc kể từ khi nhận thiết bị. Trước khi đóng gói hoàn trả, kỹ thuật viên sẽ quay clip test đầy đủ từng phím (key-tester), kết nối 2.4GHz/Bluetooth và gửi trực tiếp qua Zalo/SMS của bạn.',
	),
	array(
		'q' => 'Vì sao không được dùng củ sạc nhanh điện thoại (PD / QuickCharge) để sạc bàn phím cơ?',
		'a' => 'Mạch sạc trên hầu hết bàn phím cơ custom được thiết kế cho nguồn chuẩn USB máy tính (5V – 0.5A/1A). Củ sạc nhanh điện thoại có thể cấp dòng/áp vượt ngưỡng gây cháy IC sạc hoặc phù pin Li-Po — trường hợp này bị từ chối bảo hành miễn phí theo quy định của hãng.',
	),
);

get_header();
?>

<div class="typee-warranty-page" data-node="82:5019" data-typee-warranty-root>

	<!-- PHẦN 1: BREADCRUMBS & DOCUMENT SUB-HEADER BAR (Figma 82:5022) -->
	<section class="typee-warranty-subbar">
		<div class="ty-container typee-warranty-subbar__inner">
			<nav class="typee-warranty-breadcrumb" aria-label="Breadcrumb">
				<ol class="typee-warranty-breadcrumb__list">
					<li class="typee-warranty-breadcrumb__item">
						<a class="typee-warranty-breadcrumb__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
							<?php typee_the_icon( 'home_pin', 14 ); ?>
							<span>Trang chủ</span>
						</a>
					</li>
					<li class="typee-warranty-breadcrumb__sep" aria-hidden="true">
						<?php typee_the_icon( 'chevron_right', 14 ); ?>
					</li>
					<li class="typee-warranty-breadcrumb__item">
						<span class="typee-warranty-breadcrumb__muted">Chính sách dịch vụ</span>
					</li>
					<li class="typee-warranty-breadcrumb__sep" aria-hidden="true">
						<?php typee_the_icon( 'chevron_right', 14 ); ?>
					</li>
					<li class="typee-warranty-breadcrumb__item">
						<span class="typee-warranty-breadcrumb__current" aria-current="page">Chính sách bảo hành &amp; Đổi trả</span>
					</li>
				</ol>
			</nav>

			<span class="typee-warranty-docref ty-mono">
				<span class="typee-warranty-docref__dot" aria-hidden="true"></span>
				<span>Doc Ref: TYP-RMA-2025-V4</span>
			</span>
		</div>
	</section>

	<!-- PHẦN 2: MAIN HERO CONTEXT BANNER (Figma 82:5040) -->
	<section class="typee-warranty-hero">
		<div class="ty-container typee-warranty-hero__inner">
			<div class="typee-warranty-hero__copy">
				<div class="typee-warranty-hero__badges">
					<span class="typee-warranty-pill typee-warranty-pill--accent">
						<?php typee_the_icon( 'verified_user', 14 ); ?>
						<span>BẢO HÀNH ĐIỆN TỬ E-RMA</span>
					</span>
					<span class="typee-warranty-pill typee-warranty-pill--neutral">
						<?php typee_the_icon( 'history', 13 ); ?>
						<span>Cập nhật lần cuối: 24/10/2025</span>
					</span>
					<span class="typee-warranty-pill typee-warranty-pill--success">
						<span>Minh bạch 100%</span>
					</span>
				</div>

				<h1 class="typee-warranty-hero__title">Chính Sách Bảo Hành &amp; Đổi Trả Điện Tử e-RMA</h1>
				<p class="typee-warranty-hero__desc">
					TYPEE cung cấp chính sách bảo hành và đổi trả nhằm đảm bảo quyền lợi khách hàng trong quá trình mua sắm, sử dụng bàn phím cơ và linh kiện. Thông tin về điều kiện bảo hành, thời hạn hỗ trợ và quy trình xử lý được trình bày dưới đây để khách hàng thuận tiện tra cứu và thực hiện yêu cầu khi cần thiết.
				</p>
			</div>

			<div class="typee-warranty-hero__stats">
				<div class="typee-warranty-stat">
					<div class="typee-warranty-stat__top">
						<?php typee_the_icon( 'schedule', 16 ); ?>
						<strong>48 Giờ</strong>
					</div>
					<span>Thời gian xử lý &amp; hoàn trả trung bình</span>
				</div>
				<div class="typee-warranty-stat">
					<div class="typee-warranty-stat__top">
						<?php typee_the_icon( 'videocam', 16 ); ?>
						<strong>100% Clip Test</strong>
					</div>
					<span>Video test mạch &amp; đóng gói gửi khách</span>
				</div>
			</div>
		</div>
	</section>

	<!-- PHẦN 3: POLICY BODY – 2-COLUMN STICKY TOC LAYOUT (Figma 82:5076) -->
	<div class="ty-container typee-warranty-body">
		<div class="typee-warranty-layout">

			<!-- CỘT TRÁI (3 cols): STICKY TOC + HELPDESK HOTLINE (Figma 82:5457) -->
			<aside class="typee-warranty-sidebar" aria-label="Mục lục chính sách và hỗ trợ kỹ thuật">
				<div class="typee-warranty-toc">
					<div class="typee-warranty-toc__head">
						<h2>Mục lục nhanh</h2>
						<?php typee_the_icon( 'toc', 18 ); ?>
					</div>
					<nav class="typee-warranty-toc__nav" aria-label="Điều hướng đề mục chính sách">
						<?php foreach ( $toc_items as $idx => $item ) : ?>
							<a
								class="typee-warranty-toc__link<?php echo 0 === $idx ? ' is-active' : ''; ?>"
								href="#<?php echo esc_attr( $item['id'] ); ?>"
								data-typee-warranty-toc-link="<?php echo esc_attr( $item['id'] ); ?>"
							>
								<span><?php echo esc_html( $item['label'] ); ?></span>
								<?php typee_the_icon( 'chevron_right', 14, 'typee-warranty-toc__arrow' ); ?>
							</a>
						<?php endforeach; ?>
					</nav>
				</div>

				<div class="typee-warranty-helpdesk">
					<div class="typee-warranty-helpdesk__head">
						<?php typee_the_icon( 'support_agent', 20 ); ?>
						<h3>Hỗ trợ kỹ thuật</h3>
					</div>
					<p class="typee-warranty-helpdesk__desc">
						Gặp trở ngại khi mod phím, cắm switch kẹt chân socket hoặc mất tín hiệu kết nối 2.4GHz? Kỹ thuật viên sẵn sàng tư vấn xử lý tức thì.
					</p>
					<div class="typee-warranty-helpdesk__box">
						<div>
							<span class="typee-warranty-helpdesk__label">HOTLINE KỸ THUẬT / ZALO</span>
							<strong class="typee-warranty-helpdesk__num ty-mono"><?php echo esc_html( $hotline ); ?></strong>
						</div>
						<a class="typee-warranty-helpdesk__call" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $hotline ) ); ?>" aria-label="Gọi hotline kỹ thuật">
							<?php typee_the_icon( 'call', 16 ); ?>
						</a>
					</div>
					<div class="typee-warranty-helpdesk__hours">
						<span class="typee-warranty-helpdesk__dot" aria-hidden="true"></span>
						<span>Trực tổng đài: 08:30 - 21:30 hàng ngày</span>
					</div>
				</div>
			</aside>

			<!-- CỘT PHẢI (9 cols): CHI TIẾT CÁC MỤC CHÍNH SÁCH (Figma 82:5078) -->
			<div class="typee-warranty-content">

				<!-- MỤC 01: Tổng quan & Cam kết chất lượng điện tử e-RMA -->
				<article id="muc-1" class="typee-warranty-section" data-typee-warranty-section="muc-1">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 01</span>
						<h2 class="typee-warranty-section__title">Tổng quan chính sách bảo hành</h2>
					</div>
					<p class="typee-warranty-section__lead">
						TYPEE tiếp nhận yêu cầu bảo hành đối với các sản phẩm được phân phối qua hệ thống, bao gồm bàn phím cơ hoàn thiện, bộ kit lắp ráp và linh kiện liên quan. Việc xác minh thông tin được thực hiện dựa trên mã đơn hàng, thông tin mua hàng và mã nhận diện sản phẩm (nếu có). <strong>e-RMA (Electronic Return Merchandise Authorization)</strong> trên toàn bộ linh kiện kit nhôm, bàn phím hoàn thiện và phụ kiện modding. Tất cả dữ liệu giao dịch, xuất kho và lịch sử can thiệp kỹ thuật được mã hóa trực tiếp thông qua <strong class="typee-warranty-accent-text">Số Serial Number (SN)</strong> dập laser trên đáy case phím hoặc số điện thoại định danh khách hàng khi mua hàng.
					</p>

					<div class="typee-warranty-pillars">
						<div class="typee-warranty-pillar">
							<div class="typee-warranty-pillar__head">
								<?php typee_the_icon( 'qr_code', 18 ); ?>
								<h3>Tra cứu thuận tiện</h3>
							</div>
							<p>Khách hàng có thể cung cấp mã đơn hàng hoặc thông tin mua hàng để kiểm tra điều kiện bảo hành mà không cần tìm lại toàn bộ chứng từ giấy.</p>
						</div>
						<div class="typee-warranty-pillar">
							<div class="typee-warranty-pillar__head">
								<?php typee_the_icon( 'memory', 18 ); ?>
								<h3>Linh kiện thay thế phù hợp</h3>
							</div>
							<p>Linh kiện sử dụng trong quá trình bảo hành được lựa chọn theo thông số kỹ thuật và khả năng tương thích với sản phẩm.</p>
						</div>
						<div class="typee-warranty-pillar">
							<div class="typee-warranty-pillar__head">
								<?php typee_the_icon( 'shield', 18 ); ?>
								<h3>Theo dõi tình trạng xử lý</h3>
							</div>
							<p>Khách hàng được cập nhật thông tin tiếp nhận, kết quả kiểm tra và phương án xử lý theo từng yêu cầu bảo hành.</p>
						</div>
					</div>
				</article>

				<!-- MỤC 02: Thời hạn bảo hành theo nhóm linh kiện -->
				<article id="muc-2" class="typee-warranty-section" data-typee-warranty-section="muc-2">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 02</span>
						<h2 class="typee-warranty-section__title">Thời hạn bảo hành theo nhóm sản phẩm</h2>
					</div>
					<p class="typee-warranty-section__lead">
						Thời hạn bảo hành được xác định theo từng nhóm sản phẩm và điều kiện áp dụng tại thời điểm mua hàng.
					</p>

					<div class="typee-warranty-cat-grid">
						<!-- Nhóm 1: Kit & Pre-built -->
						<div class="typee-warranty-cat-card">
							<div class="typee-warranty-cat-card__top">
								<h3>Khung Kit Barebone &amp; Pre-built</h3>
								<span class="typee-warranty-dur typee-warranty-dur--strong">12 THÁNG</span>
							</div>
							<p class="typee-warranty-cat-card__desc">Bao gồm bàn phím cơ nguyên chiếc hoàn thiện, barebone nhôm CNC anodized, acrylic và kit nhựa cao cấp.</p>
							<ul class="typee-warranty-list">
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Mạch PCB hotswap, diode, cổng sạc Type-C, Daughterboard JST.</span></li>
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Module kết nối Tri-mode (Bluetooth 5.1, Wireless 2.4GHz) &amp; MCU điều khiển.</span></li>
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Pin Li-Po tích hợp (chống chai phù quá 30% dung lượng ban đầu).</span></li>
							</ul>
							<p class="typee-warranty-cat-card__note">* Lưu ý: Không bảo hành vết xước xát cơ học trên vỏ nhôm phát sinh sau khi khách nhận hàng.</p>
						</div>

						<!-- Nhóm 2: Switch & Keycap -->
						<div class="typee-warranty-cat-card">
							<div class="typee-warranty-cat-card__top">
								<h3>Switch Cơ học &amp; Keycap Set</h3>
								<span class="typee-warranty-dur">7 NGÀY (1 ĐỔI 1)</span>
							</div>
							<p class="typee-warranty-cat-card__desc">Áp dụng cho các dòng switch đóng hộp/túi lẻ (Gateron, Cherry, TTC, JWK) và set keycap PBT/ABS Dyesub, Doubleshot.</p>
							<ul class="typee-warranty-list">
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Gãy chân đồng leaf khi mở hộp, kẹt lá đồng, switch chập cheng xuất xưởng.</span></li>
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Keycap cong vênh quá mức (stem không vào vừa switch), in sai font, thiếu nút trong layout.</span></li>
								<li class="is-danger"><?php typee_the_icon( 'cancel', 15 ); ?><span>Không áp dụng sau khi switch đã bị hàn chì vào mạch hoặc tháo mở lube thủ công.</span></li>
							</ul>
							<p class="typee-warranty-cat-card__note">* Hỗ trợ đổi từng con switch bị lỗi hoặc bù nút lẻ keycap nhanh chóng.</p>
						</div>

						<!-- Nhóm 3: Dịch vụ Lube & Cân Stab -->
						<div class="typee-warranty-cat-card">
							<div class="typee-warranty-cat-card__top">
								<h3>Dịch vụ Lube Switch &amp; Cân Wire Stab</h3>
								<span class="typee-warranty-dur typee-warranty-dur--peach">30 NGÀY HỖ TRỢ</span>
							</div>
							<p class="typee-warranty-cat-card__desc">Gói dịch vụ thủ công thực hiện trực tiếp tại TYPEE Lab bởi kỹ thuật viên kinh nghiệm.</p>
							<ul class="typee-warranty-list">
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Hỗ trợ nắn thẳng lại thanh wire stab, tra bù mỡ Krytox 205g0/XHT-BDZ miễn phí.</span></li>
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Khắc phục hiện tượng phát sinh tiếng tick dây thép, lỏng stem hoặc kẹt thanh Spacebar.</span></li>
							</ul>
							<p class="typee-warranty-cat-card__note">* Miễn phí công cân chỉnh tại quầy Studio cho khách hàng đặt gói build hoàn thiện.</p>
						</div>

						<!-- Nhóm 4: Phụ kiện & Dụng cụ Modding -->
						<div class="typee-warranty-cat-card">
							<div class="typee-warranty-cat-card__top">
								<h3>Phụ kiện &amp; Dụng cụ Modding</h3>
								<span class="typee-warranty-dur">7 NGÀY ĐỔI MỚI</span>
							</div>
							<p class="typee-warranty-cat-card__desc">Lube station mica, nhíp gắp stem, switch puller kim loại, chổi cọ lube, film switch, mỡ bôi trơn chính hãng.</p>
							<ul class="typee-warranty-list">
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Hư hại, nứt vỡ trong quá trình vận chuyển bưu điện đến tay khách.</span></li>
								<li><?php typee_the_icon( 'check_circle', 15 ); ?><span>Hũ mỡ lube bị nứt nắp, rò rỉ dung dịch trước khi bóc tem niêm phong.</span></li>
							</ul>
							<p class="typee-warranty-cat-card__note">* Vui lòng quay video mở kiện hàng đối với phụ kiện dụng cụ dễ vỡ.</p>
						</div>
					</div>
				</article>

				<!-- MỤC 03: Chính sách đổi mới 1-đổi-1 (Trong vòng 7 ngày đầu) -->
				<article id="muc-3" class="typee-warranty-section" data-typee-warranty-section="muc-3">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 03</span>
						<h2 class="typee-warranty-section__title">Chính sách đổi mới 1-đổi-1 (Trong vòng 7 ngày đầu)</h2>
					</div>
					<p class="typee-warranty-section__lead">
						Nhằm bảo vệ quyền lợi tối đa cho Builder khi unbox sản phẩm mới, TYPEE áp dụng chính sách <strong>Đổi Ngay Sản Phẩm Mới Nguyên Hộp</strong> trong vòng 7 ngày kể từ ngày nhận hàng thành công nếu phát hiện lỗi từ quy trình sản xuất của hãng:
					</p>

					<div class="typee-warranty-swap-box">
						<div class="typee-warranty-swap-box__left">
							<span class="typee-warranty-swap-box__icon" aria-hidden="true">
								<?php typee_the_icon( 'autorenew', 24 ); ?>
							</span>
							<div>
								<h3>Đổi mới linh kiện hoặc sản phẩm nguyên seal</h3>
								<p>Áp dụng khi PCB không nhận diện tín hiệu khi cắm thử (dead on arrival), hỏng cổng Type-C, hoặc switch bị mất tiếng/lỗi lá đồng.</p>
							</div>
						</div>
						<span class="typee-warranty-swap-box__badge">Miễn phí 100% 2 chiều ship</span>
					</div>

					<p class="typee-warranty-section__footnote">
						<strong>Điều kiện đổi mới:</strong> Sản phẩm còn nguyên hộp, đầy đủ phụ kiện đi kèm (dây cáp, keycap puller, switch puller, feet cao su dự phòng, ốc vít đi kèm) và không có dấu hiệu va đập cơ học hoặc rơi chất lỏng vào linh kiện.
					</p>
				</article>

				<!-- MỤC 04 & 05: Điều kiện tiếp nhận & Trường hợp từ chối bảo hành -->
				<article id="muc-4" class="typee-warranty-section" data-typee-warranty-section="muc-4">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 04 &amp; 05</span>
						<h2 class="typee-warranty-section__title">Điều kiện tiếp nhận &amp; Các trường hợp từ chối bảo hành</h2>
					</div>
					<p class="typee-warranty-section__lead">
						Bàn phím cơ Custom là thiết bị kỹ thuật cao có thể can thiệp modding. Xin lưu ý kỹ bảng đối chiếu các trường hợp được hỗ trợ miễn phí và các trường hợp nằm ngoài phạm vi bảo hành:
					</p>

					<div class="typee-warranty-matrix">
						<div class="typee-warranty-matrix__col typee-warranty-matrix__col--ok">
							<div class="typee-warranty-matrix__head">
								<?php typee_the_icon( 'verified_user', 20 ); ?>
								<h3>Được tiếp nhận bảo hành</h3>
							</div>
							<ul class="typee-warranty-matrix__list">
								<li><?php typee_the_icon( 'check', 16 ); ?><span>Sản phẩm còn trong thời hạn bảo hành căn cứ theo mã Serial Number hoặc SĐT mua hàng.</span></li>
								<li><?php typee_the_icon( 'check', 16 ); ?><span>PCB bị lỗi mất hàng (matrix column/row), không nhận switch dù socket hotswap nguyên vẹn.</span></li>
								<li><?php typee_the_icon( 'check', 16 ); ?><span>Lỗi mất kết nối Bluetooth, 2.4GHz chập chờn hoặc không sạc được pin trong điều kiện cắm sạc chuẩn máy tính (5V - 0.5A/1A).</span></li>
								<li><?php typee_the_icon( 'check', 16 ); ?><span>Đèn LED RGB hỏng bóng hoặc chập màu hiển thị do lỗi nhà sản xuất trên bo mạch.</span></li>
								<li><?php typee_the_icon( 'check', 16 ); ?><span>Núm vặn xoay (Rotary Encoder) bị lờn nấc hoặc đứt tín hiệu click.</span></li>
							</ul>
						</div>

						<div id="muc-5" class="typee-warranty-matrix__col typee-warranty-matrix__col--no" data-typee-warranty-section="muc-5">
							<div class="typee-warranty-matrix__head">
								<?php typee_the_icon( 'warning', 20 ); ?>
								<h3>Từ chối bảo hành miễn phí</h3>
							</div>
							<ul class="typee-warranty-matrix__list">
								<li><?php typee_the_icon( 'close', 16 ); ?><span><strong class="typee-warranty-danger-text">CẮM SẠC NHANH:</strong> Cháy nổ chip sạc do cắm củ sạc điện thoại công suất cao (&gt;5V-1A, củ sạc PD/QuickCharge).</span></li>
								<li><?php typee_the_icon( 'close', 16 ); ?><span>Bung tróc pad đồng socket hotswap do dùng lực ấn quá mạnh khi cắm switch bị cong chân.</span></li>
								<li><?php typee_the_icon( 'close', 16 ); ?><span>Tự ý mod PE foam, tape mod bằng băng dính dẫn điện hoặc đổ keo silicon gây chập mạch PCB.</span></li>
								<li><?php typee_the_icon( 'close', 16 ); ?><span>Sản phẩm bị ngấm nước, cà phê, chất lỏng, ẩm mốc, hoặc rơi rớt móp méo vỏ nhôm CNC.</span></li>
								<li><?php typee_the_icon( 'close', 16 ); ?><span>Flash nhầm firmware không đúng mã model dẫn đến brick bo mạch điều khiển MCU.</span></li>
							</ul>
						</div>
					</div>

					<div class="typee-warranty-paid-note">
						<?php typee_the_icon( 'handyman', 18 ); ?>
						<p>
							<strong>Dịch vụ hỗ trợ có phí:</strong> Đối với các trường hợp cháy chập socket hoặc rách pad đồng ngoài bảo hành, TYPEE Lab nhận hàn câu dây, thay thế socket Kailh hotswap với mức phí ưu đãi hỗ trợ chỉ từ 50.000₫ – 150.000₫.
						</p>
					</div>
				</article>

				<!-- MỤC 06: Quy trình tiếp nhận e-RMA 4 bước chuẩn hoá -->
				<article id="muc-6" class="typee-warranty-section" data-typee-warranty-section="muc-6">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 06</span>
						<h2 class="typee-warranty-section__title">Quy trình tiếp nhận e-RMA 4 bước chuẩn hoá</h2>
					</div>
					<p class="typee-warranty-section__lead">
						Khách hàng không cần trực tiếp đến showroom. Mọi thao tác gửi phím, thẩm định và nhận lại thiết bị đều được vận hành khép kín qua 4 bước:
					</p>

					<div class="typee-warranty-steps">
						<div class="typee-warranty-step">
							<span class="typee-warranty-step__num ty-mono" aria-hidden="true">01</span>
							<span class="typee-warranty-step__icon" aria-hidden="true"><?php typee_the_icon( 'edit', 18 ); ?></span>
							<h3>Tạo yêu cầu e-RMA</h3>
							<p>Điền biểu mẫu trực tuyến: nhập SĐT, mã Serial phím và mô tả tình trạng sự cố (kèm video ngắn nếu có).</p>
							<span class="typee-warranty-step__meta">Thời gian: 2 phút</span>
						</div>

						<div class="typee-warranty-step">
							<span class="typee-warranty-step__num ty-mono" aria-hidden="true">02</span>
							<span class="typee-warranty-step__icon" aria-hidden="true"><?php typee_the_icon( 'local_shipping', 18 ); ?></span>
							<h3>Thu gom tận nơi</h3>
							<p>Bưu tá liên kết (Viettel Post / GHN) đến tận nhà lấy sản phẩm đã đóng gói hoặc bạn ghé gửi trực tiếp tại Showroom.</p>
							<span class="typee-warranty-step__meta">Miễn phí lượt gửi bảo hành</span>
						</div>

						<div class="typee-warranty-step">
							<span class="typee-warranty-step__num ty-mono" aria-hidden="true">03</span>
							<span class="typee-warranty-step__icon" aria-hidden="true"><?php typee_the_icon( 'handyman', 18 ); ?></span>
							<h3>Thẩm định &amp; Xử lý</h3>
							<p>Kỹ thuật viên đo kiểm bo mạch, quay video xác nhận nguyên nhân và tiến hành đổi mới PCB hoặc thay thế linh kiện.</p>
							<span class="typee-warranty-step__meta">Clip test gửi qua Zalo/SMS</span>
						</div>

						<div class="typee-warranty-step">
							<span class="typee-warranty-step__num ty-mono" aria-hidden="true">04</span>
							<span class="typee-warranty-step__icon" aria-hidden="true"><?php typee_the_icon( 'inventory_2', 18 ); ?></span>
							<h3>Đóng gói &amp; Hoàn trả</h3>
							<p>Phím được dán tem niêm phong kỹ thuật, vệ sinh bụi mịn và ship hoàn trả nhanh về tận tay khách hàng trong 48h làm việc.</p>
							<span class="typee-warranty-step__meta">Hoàn tất trong 48 giờ</span>
						</div>
					</div>
				</article>

				<!-- MỤC 07: Hotline & Địa điểm gửi phím bảo hành -->
				<article id="muc-7" class="typee-warranty-section" data-typee-warranty-section="muc-7">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 07</span>
						<h2 class="typee-warranty-section__title">Hotline &amp; Địa điểm gửi phím bảo hành</h2>
					</div>
					<p class="typee-warranty-section__lead">
						Nếu bạn muốn mang bàn phím đến kiểm tra trực tiếp tại quầy hoặc gửi bưu điện theo phương thức tự túc, xin vui lòng gửi về 2 trung tâm tiếp nhận chính:
					</p>

					<div class="typee-warranty-hubs">
						<div class="typee-warranty-hub">
							<div class="typee-warranty-hub__top">
								<div class="typee-warranty-hub__title">
									<?php typee_the_icon( 'location_on', 18 ); ?>
									<h3>TYPEE Studio Thủ Đức</h3>
								</div>
								<span class="typee-warranty-hub__badge">Lab &amp; Hub Miền Bắc</span>
							</div>
							<dl class="typee-warranty-hub__info">
								<div><dt>Địa chỉ tiếp nhận:</dt><dd>Khu phố 34, Phường Linh Xuân, TP.HCM</dd></div>
								<div><dt>Người nhận:</dt><dd>Bộ phận Kỹ thuật e-RMA TYPEE</dd></div>
								<div><dt>Điện thoại nội bộ:</dt><dd class="ty-mono"><strong>024 7799 8899</strong> (Ext: 102)</dd></div>
								<div><dt>Giờ làm việc:</dt><dd>09:00 - 21:00 (Thứ 2 đến Chủ Nhật)</dd></div>
							</dl>
						</div>

						<div class="typee-warranty-hub">
							<div class="typee-warranty-hub__top">
								<div class="typee-warranty-hub__title">
									<?php typee_the_icon( 'location_on', 18 ); ?>
									<h3>TYPEE Studio Đồng Nai</h3>
								</div>
								<span class="typee-warranty-hub__badge">Lab &amp; Hub Miền Nam</span>
							</div>
							<dl class="typee-warranty-hub__info">
								<div><dt>Địa chỉ tiếp nhận:</dt><dd>113 Nguyễn Huệ, Khu phố Phú Trung, Bình Long, Đồng Nai</dd></div>
								<div><dt>Người nhận:</dt><dd>Trung tâm Dịch vụ Kỹ thuật TYPEE Lab</dd></div>
								<div><dt>Điện thoại nội bộ:</dt><dd class="ty-mono"><strong>028 7799 8899</strong> (Ext: 201)</dd></div>
								<div><dt>Giờ làm việc:</dt><dd>09:00 - 21:00 (Thứ 2 đến Chủ Nhật)</dd></div>
							</dl>
						</div>
					</div>
				</article>

				<!-- MỤC 08: Câu hỏi thường gặp (FAQ Accordion) -->
				<article id="muc-8" class="typee-warranty-section" data-typee-warranty-section="muc-8">
					<div class="typee-warranty-section__head">
						<span class="typee-warranty-section__tag">MỤC 08</span>
						<h2 class="typee-warranty-section__title">Câu hỏi thường gặp về bảo hành &amp; đổi trả</h2>
					</div>

					<div class="typee-warranty-faq" data-typee-warranty-faq>
						<?php foreach ( $faqs as $i => $faq ) : ?>
							<?php $is_open = ( 0 === $i ); ?>
							<div class="typee-warranty-faq__item<?php echo $is_open ? ' is-open' : ''; ?>">
								<button
									type="button"
									class="typee-warranty-faq__trigger"
									aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
									aria-controls="typee-warranty-faq-panel-<?php echo (int) $i; ?>"
									data-typee-faq-trigger
								>
									<span><?php echo esc_html( $faq['q'] ); ?></span>
									<?php typee_the_icon( 'keyboard_arrow_down', 20, 'typee-warranty-faq__caret' ); ?>
								</button>
								<div
									id="typee-warranty-faq-panel-<?php echo (int) $i; ?>"
									class="typee-warranty-faq__panel"
									<?php echo $is_open ? '' : 'hidden'; ?>
								>
									<p><?php echo esc_html( $faq['a'] ); ?></p>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</article>

				<!-- SECTION 8: SPECIAL CALLOUT CTA BOX (Figma 82:5437) -->
				<aside class="typee-warranty-cta" aria-label="Gửi yêu cầu và tra cứu bảo hành e-RMA">
					<div class="typee-warranty-cta__flare" aria-hidden="true"></div>
					<div class="typee-warranty-cta__copy">
						<span class="typee-warranty-cta__eyebrow">
							<?php typee_the_icon( 'bolt', 15 ); ?>
							<span>TYPEE FAST-TRACK E-RMA DESK</span>
						</span>
						<h2 class="typee-warranty-cta__title">Sản phẩm của bạn gặp sự cố kỹ thuật?</h2>
						<p class="typee-warranty-cta__desc">
							Tạo yêu cầu bảo hành điện tử e-RMA chỉ trong 2 phút để kỹ thuật viên TYPEE Lab tiếp nhận và xử lý nhanh chóng. Bưu tá liên kết sẽ đến nhận phím tận nơi hoàn toàn thuận tiện.
						</p>
					</div>

					<div class="typee-warranty-cta__actions">
						<a class="typee-warranty-cta__btn typee-warranty-cta__btn--primary" href="<?php echo esc_url( $rma_new_url ); ?>">
							<?php typee_the_icon( 'verified_user', 17 ); ?>
							<span>Gửi yêu cầu bảo hành e-RMA ngay</span>
						</a>
						<a class="typee-warranty-cta__btn typee-warranty-cta__btn--secondary" href="<?php echo esc_url( $tracking_url ); ?>">
							<?php typee_the_icon( 'search', 17 ); ?>
							<span>Tra cứu tiến trình bảo hành</span>
						</a>
					</div>
				</aside>

			</div>
		</div>
	</div>

</div>

<?php
get_footer();

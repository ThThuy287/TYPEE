<?php
/**
 * Trang Về chúng tôi & Câu chuyện thương hiệu (About Us)
 * Figma node: 82:9609 (TYPEE - Về Chúng Tôi & Câu Chuyện Thương Hiệu)
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$img_base    = TYPEE_CHILD_URI . '/assets/images/about/';
$builder_url = typee_url( 'builder' ) ?: home_url( '/builder/' );
$catalog_url = typee_url( 'catalog' ) ?: home_url( '/catalog/' );
$home_url    = home_url( '/' );

$stats = array(
	array(
		'value'  => '500+',
		'icon'   => 'inventory_2',
		'title'  => 'Linh kiện chính hãng',
		'desc'   => 'Kit barebone CNC, Switch cơ học, Keycap PBT Dyesub tuyển chọn nghiêm ngặt từ các hãng danh tiếng toàn cầu.',
		'footer' => 'Đầy đủ CO/CQ xuất xứ',
	),
	array(
		'value'  => '1.100+',
		'icon'   => 'tune',
		'title'  => 'Tùy chọn biến thể',
		'desc'   => 'Đầy đủ plate FR4, POM, Alu, mỡ bôi trơn Krytox 205g0/XHT-BDZ và hệ thống foam tiêu âm Poron cao cấp.',
		'footer' => 'Đa dạng acoustic profile',
	),
	array(
		'value'  => '12T',
		'icon'   => 'verified_user',
		'title'  => 'Bảo hành e-RMA điện tử',
		'desc'   => 'Tra cứu bảo hành 1 chạm theo SĐT cá nhân, đổi mới kit lỗi trong 7 ngày, hỗ trợ kỹ thuật và vệ sinh trọn đời.',
		'footer' => 'Hệ thống số hóa 100%',
	),
	array(
		'value'  => '15.000+',
		'icon'   => 'hub',
		'title'  => 'Cộng đồng Builder',
		'desc'   => 'Thành viên đam mê trao đổi cấu hình, chia sẻ kinh nghiệm modding âm học và tham gia groupbuy nội bộ.',
		'footer' => 'TYPEE Enthusiast Guild',
	),
);

$core_values = array(
	array(
		'icon'      => 'verified',
		'eyebrow'   => 'TIÊU CHUẨN VẬT LÝ',
		'title'     => 'Kiểm định khắt khe 100%',
		'desc'      => 'Từng switch được rã vỏ bôi trơn đồng đều liều lượng mỡ, thanh wire stabilizer được cân phẳng tuyệt đối trên kính hiển vi micro và từng chân socket hotswap được test điện áp kỹ thuật số trước khi đóng hộp.',
		'foot_icon' => 'check_circle',
		'foot_text' => 'Quy chuẩn loại bỏ rung lắc tích tắc',
	),
	array(
		'icon'      => 'build_circle',
		'eyebrow'   => 'GIẢI PHÁP ĐỘC QUYỀN',
		'title'     => 'Custom Builder Độc Quyền',
		'desc'      => 'Tự ráp bàn phím qua 3 bước: chọn khung Kit, chọn Switch và chọn Keycap. Sau đó, xem lại cấu hình và kết quả kiểm tra tương thích trước khi thêm cả bộ vào giỏ hàng.',
		'foot_icon' => 'bolt',
		'foot_text' => 'Báo giá minh bạch, đồng bộ giỏ hàng',
	),
	array(
		'icon'      => 'support_agent',
		'eyebrow'   => 'DỊCH VỤ CHUYÊN GIA',
		'title'     => 'Hỗ trợ kỹ thuật 1-1 tận tâm',
		'desc'      => 'Đội ngũ Master Modder luôn sẵn sàng tư vấn trực tiếp tại Studio hoặc qua kênh Zalo VIP. Nhận can thiệp cân chỉnh lại wire stab, nạp firmware QMK/VIA, thay diode hotswap hỏng và bảo dưỡng vệ sinh trọn đời.',
		'foot_icon' => 'schedule',
		'foot_text' => 'Hỗ trợ khẩn cấp 24/7 toàn hệ thống',
	),
);

$lab_steps = array(
	array(
		'num'    => '01',
		'icon'   => 'science',
		'title'  => 'Tuyển Chọn Phôi Nhôm & Linh Kiện',
		'desc'   => 'Kiểm tra dung sai vỏ nhôm CNC 6063, kiểm định lớp anodized đều màu không tì vết và đo kiểm trở kháng mạch PCB điện tử.',
		'metric' => 'Sai số cho phép: ±0.05mm',
	),
	array(
		'num'    => '02',
		'icon'   => 'graphic_eq',
		'title'  => 'Xử Lý Âm Học & Cân Stab',
		'desc'   => 'Lube switch bằng cọ lông chuyên dụng, nắn phẳng thanh wire stabilizer trên bàn đá hoa cương và mod tape tiêu âm buồng đáy theo yêu cầu.',
		'metric' => 'Triệt tiêu 100% tiếng tích wire',
	),
	array(
		'num'    => '03',
		'icon'   => 'package_2',
		'title'  => 'Đóng Gói 3 Lớp Chống Sốc Niêm Phong',
		'desc'   => 'Phím được bọc túi tĩnh điện chuyên dụng, chèn xốp định hình EPE chống va đập và dán tem seal kiểm định QC Pass kèm chữ ký thợ.',
		'metric' => 'Niêm phong Hologram chống hàng giả',
	),
	array(
		'num'    => '04',
		'icon'   => 'local_shipping',
		'title'  => 'Giao Hoả Tốc & Kích Hoạt e-RMA',
		'desc'   => 'Giao tiêu chuẩn miễn phí toàn quốc. Khách nội thành Đồng Nai và TP.HCM có thể liên hệ showroom để kiểm tra khả năng giao hỏa tốc trong 2 giờ. Sau khi nhận hàng, bạn có thể tra cứu bảo hành bằng mã đơn và số điện thoại hoặc email đặt hàng.',
		'metric' => 'Tra cứu RMA 1-chạm mọi lúc',
	),
);

$team_members = array(
	array(
		'name'  => 'Trần Tuấn Kiên',
		'role'  => 'Lead Modder',
		'bio'   => 'Chuyên gia cân chỉnh wire & tối ưu cấu trúc gasket mount âm trầm clack/thock.',
		'image' => $img_base . 'member-kien-162a88.png',
	),
	array(
		'name'  => 'Lê Hoàng Nam',
		'role'  => 'PCB & Hardware Master',
		'bio'   => 'Phụ trách kiểm chuẩn đường mạch, fix diode hotswap và tối ưu firmware VIA.',
		'image' => $img_base . 'member-nam-162a88.png',
	),
);
?>

<div class="typee-about-page" data-node="82:9609">

	<!-- BREADCRUMB SECTION (#82:9612) -->
	<section class="typee-about-breadcrumb-bar" aria-label="Đường dẫn điều hướng">
		<div class="typee-about-container">
			<nav class="typee-about-breadcrumb" aria-label="Breadcrumb">
				<a class="typee-about-breadcrumb__link" href="<?php echo esc_url( $home_url ); ?>">
					<?php typee_the_icon( 'home_pin', 14 ); ?>
					<span>Trang chủ</span>
				</a>
				<span class="typee-about-breadcrumb__sep" aria-hidden="true">
					<?php typee_the_icon( 'chevron_right', 14 ); ?>
				</span>
				<span class="typee-about-breadcrumb__current" aria-current="page">Giới thiệu về TYPEE Studio</span>
			</nav>
		</div>
	</section>

	<!-- HERO STORYTELLING SECTION (#82:9622) -->
	<section class="typee-about-hero">
		<div class="typee-about-container">
			<div class="typee-about-hero__grid">
				<div class="typee-about-hero__content">
					<div class="typee-about-eyebrow">
						<span class="typee-about-eyebrow__dot" aria-hidden="true"></span>
						<span>TYPEE CRAFTING SANCTUARY</span>
					</div>

					<h1 class="typee-about-hero__title">
						Định Chuẩn Cơ Khí,<br />
						<span class="typee-about-hero__accent">Nâng Tầm Cảm Giác Gõ</span> Phím Cơ Custom
					</h1>

					<p class="typee-about-hero__lead">
						Khởi nguồn từ niềm đam mê tột độ với âm học, xúc giác và sự tinh xảo cơ khí của từng khối nhôm CNC anodized, TYPEE ra đời với sứ mệnh mang chuẩn mực phím cơ Custom cao cấp đến gần hơn với cộng đồng bàn phím cơ Việt Nam. Chúng tôi tin rằng mỗi chiếc phím không chỉ là công cụ làm việc hàng ngày, mà là một tác phẩm nghệ thuật mang đậm dấu ấn cá nhân.
					</p>

					<div class="typee-about-hero__actions">
						<a class="typee-about-btn typee-about-btn--primary" href="<?php echo esc_url( $builder_url ); ?>">
							<span>Khám phá Custom Builder</span>
							<?php typee_the_icon( 'arrow_forward', 16 ); ?>
						</a>
						<a class="typee-about-btn typee-about-btn--secondary" href="#lab-process" data-about-scroll="#lab-process">
							<?php typee_the_icon( 'handyman', 16 ); ?>
							<span>Xem Hành Trình Chế Tác Lab</span>
						</a>
					</div>

					<div class="typee-about-hero__trust">
						<div class="typee-about-trust-item">
							<?php typee_the_icon( 'verified', 18 ); ?>
							<span>Đạt tiêu chuẩn QC Studio 5 sao</span>
						</div>
						<div class="typee-about-trust-item">
							<?php typee_the_icon( 'construction', 18 ); ?>
							<span>Lắp ráp thủ công 100%</span>
						</div>
					</div>
				</div>

				<div class="typee-about-hero__visual">
					<div class="typee-about-mosaic">
						<div class="typee-about-mosaic__floating-badge">
							<span class="typee-about-mosaic__status-dot" aria-hidden="true"></span>
							<div class="typee-about-mosaic__floating-text">
								<span class="typee-about-mosaic__floating-label">Môi trường kiểm định</span>
								<strong class="typee-about-mosaic__floating-val">Cleanroom Class 1000</strong>
							</div>
						</div>

						<div class="typee-about-mosaic__frame">
							<img
								class="typee-about-mosaic__img"
								src="<?php echo esc_url( $img_base . 'hero-modding-station-281975.png' ); ?>"
								alt="Trạm modding chính xác TYPEE Studio – Cân chỉnh thanh wire stabilizer"
								width="480"
								height="360"
								loading="eager"
								decoding="async"
							/>
							<div class="typee-about-mosaic__gradient" aria-hidden="true"></div>
							<div class="typee-about-mosaic__caption">
								<div class="typee-about-mosaic__caption-text">
									<span class="typee-about-mosaic__caption-kicker">PRECISION MODDING STATION</span>
									<strong class="typee-about-mosaic__caption-title">Cân chỉnh thanh Wire Sai số &lt; 0.02mm</strong>
								</div>
								<span class="typee-about-mosaic__caption-icon" aria-hidden="true">
									<?php typee_the_icon( 'tune', 18 ); ?>
								</span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- 4-COLUMN STATS METRIC BAR (#82:9681) -->
	<section class="typee-about-stats" aria-label="Những con số nổi bật của TYPEE">
		<div class="typee-about-container">
			<div class="typee-about-stats__grid">
				<?php foreach ( $stats as $stat ) : ?>
					<article class="typee-about-stat-card">
						<div class="typee-about-stat-card__body">
							<div class="typee-about-stat-card__top">
								<span class="typee-about-stat-card__number"><?php echo esc_html( $stat['value'] ); ?></span>
								<span class="typee-about-stat-card__icon" aria-hidden="true">
									<?php typee_the_icon( $stat['icon'], 24 ); ?>
								</span>
							</div>
							<h3 class="typee-about-stat-card__title"><?php echo esc_html( $stat['title'] ); ?></h3>
							<p class="typee-about-stat-card__desc"><?php echo esc_html( $stat['desc'] ); ?></p>
						</div>
						<div class="typee-about-stat-card__footer">
							<span><?php echo esc_html( $stat['footer'] ); ?></span>
							<?php typee_the_icon( 'check', 14 ); ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 3 CORE VALUES GRID (#82:9751) -->
	<section class="typee-about-values" aria-labelledby="typee-about-values-heading">
		<div class="typee-about-container">
			<header class="typee-about-section-head typee-about-section-head--center">
				<span class="typee-about-pill typee-about-pill--neutral">TRIẾT LÝ HÀNH ĐỘNG</span>
				<h2 id="typee-about-values-heading" class="typee-about-section-head__title">3 Giá Trị Cốt Lõi Tạo Nên Sự Khác Biệt</h2>
				<p class="typee-about-section-head__desc">
					Mỗi chiếc phím xuất xưởng từ TYPEE Studio là kết tinh của sự tận tụy, tư duy kỹ thuật chuẩn xác và đam mê xúc giác không thỏa hiệp.
				</p>
			</header>

			<div class="typee-about-values__grid">
				<?php foreach ( $core_values as $val ) : ?>
					<article class="typee-about-value-card">
						<div class="typee-about-value-card__top">
							<div class="typee-about-value-card__icon-box" aria-hidden="true">
								<?php typee_the_icon( $val['icon'], 26 ); ?>
							</div>
							<span class="typee-about-value-card__eyebrow"><?php echo esc_html( $val['eyebrow'] ); ?></span>
							<h3 class="typee-about-value-card__title"><?php echo esc_html( $val['title'] ); ?></h3>
							<p class="typee-about-value-card__desc"><?php echo esc_html( $val['desc'] ); ?></p>
						</div>
						<div class="typee-about-value-card__badge">
							<?php typee_the_icon( $val['foot_icon'], 15 ); ?>
							<span><?php echo esc_html( $val['foot_text'] ); ?></span>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- LAB PROCESS TIMELINE SECTION (#82:9810) -->
	<section id="lab-process" class="typee-about-process" aria-labelledby="typee-about-process-heading">
		<div class="typee-about-container">
			<header class="typee-about-process__head">
				<div class="typee-about-process__head-left">
					<span class="typee-about-pill typee-about-pill--accent">HÀNH TRÌNH TIÊU CHUẨN</span>
					<h2 id="typee-about-process-heading" class="typee-about-section-head__title">
						Quy Trình Chế Tác &amp; Kiểm Chuẩn Tại TYPEE Lab
					</h2>
				</div>
				<p class="typee-about-process__head-desc">
					Mỗi công đoạn được thực thi với độ chuẩn xác micromet, đảm bảo cảm giác gõ đồng nhất trên từng nút phím.
				</p>
			</header>

			<div class="typee-about-process__grid" role="list">
				<?php foreach ( $lab_steps as $idx => $step ) : ?>
					<article
						class="typee-about-step-card<?php echo 0 === $idx ? ' is-active' : ''; ?>"
						role="listitem"
						tabindex="0"
						data-about-step="<?php echo esc_attr( $step['num'] ); ?>"
					>
						<div class="typee-about-step-card__body">
							<div class="typee-about-step-card__top">
								<span class="typee-about-step-card__num"><?php echo esc_html( $step['num'] ); ?></span>
								<span class="typee-about-step-card__icon" aria-hidden="true">
									<?php typee_the_icon( $step['icon'], 20 ); ?>
								</span>
							</div>
							<h3 class="typee-about-step-card__title"><?php echo esc_html( $step['title'] ); ?></h3>
							<p class="typee-about-step-card__desc"><?php echo esc_html( $step['desc'] ); ?></p>
						</div>
						<div class="typee-about-step-card__footer">
							<span><?php echo esc_html( $step['metric'] ); ?></span>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- MODDER TEAM SPOTLIGHT (#82:9876) -->
	<section class="typee-about-team" aria-labelledby="typee-about-team-heading">
		<div class="typee-about-container">
			<div class="typee-about-team__grid">
				<div class="typee-about-team__intro">
					<span class="typee-about-pill typee-about-pill--neutral">CON NGƯỜI TYPEE</span>
					<h2 id="typee-about-team-heading" class="typee-about-team__title">
						Đội Ngũ Kỹ Thuật Viên &amp; Master Modder
					</h2>
					<p class="typee-about-team__desc">
						Mỗi nhân sự tại TYPEE Lab không đơn thuần là một nhân viên lắp ráp, họ là những người chơi phím cơ thâm niên từ những ngày đầu phong trào nhen nhóm tại Việt Nam. Bàn tay tài hoa cùng cảm nhận tinh tế về độ nảy lò xo, độ mượt của lá đồng và tiếng bottom-out chính là linh hồn của từng sản phẩm.
					</p>

					<div class="typee-about-team__highlights">
						<div class="typee-about-highlight-box">
							<span class="typee-about-highlight-box__icon" aria-hidden="true">
								<?php typee_the_icon( 'verified', 18 ); ?>
							</span>
							<div class="typee-about-highlight-box__text">
								<strong>Kinh nghiệm trung bình 5+ năm</strong>
								<span>Đã xử lý và modding hơn 20.000 bộ switch và bàn phím cao cấp.</span>
							</div>
						</div>

						<div class="typee-about-highlight-box">
							<span class="typee-about-highlight-box__icon" aria-hidden="true">
								<?php typee_the_icon( 'memory', 18 ); ?>
							</span>
							<div class="typee-about-highlight-box__text">
								<strong>Chứng chỉ đào tạo hàn mạch &amp; phục hồi PCB</strong>
								<span>Khả năng sửa chữa lỗi hỏng hóc phần cứng và cứu mạch khó.</span>
							</div>
						</div>
					</div>
				</div>

				<div class="typee-about-team__members">
					<?php foreach ( $team_members as $member ) : ?>
						<article class="typee-about-member-card">
							<div class="typee-about-member-card__media">
								<img
									class="typee-about-member-card__img"
									src="<?php echo esc_url( $member['image'] ); ?>"
									alt="<?php echo esc_attr( $member['name'] . ' – ' . $member['role'] ); ?>"
									width="320"
									height="224"
									loading="lazy"
									decoding="async"
								/>
							</div>
							<div class="typee-about-member-card__body">
								<div class="typee-about-member-card__head">
									<h3 class="typee-about-member-card__name"><?php echo esc_html( $member['name'] ); ?></h3>
									<span class="typee-about-member-card__role"><?php echo esc_html( $member['role'] ); ?></span>
								</div>
								<p class="typee-about-member-card__bio"><?php echo esc_html( $member['bio'] ); ?></p>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- CTA ACTION BANNER (#82:9926) -->
	<section class="typee-about-cta" aria-labelledby="typee-about-cta-heading">
		<div class="typee-about-container">
			<div class="typee-about-cta__card">
				<div class="typee-about-cta__copy">
					<span class="typee-about-cta__eyebrow">CÁ NHÂN HOÁ KHÔNG GIỚI HẠN</span>
					<h2 id="typee-about-cta-heading" class="typee-about-cta__title">
						Sẵn sàng tạo nên chiếc bàn phím cơ mang phong cách của riêng bạn?
					</h2>
					<p class="typee-about-cta__desc">
						Thử nghiệm phối màu kit nhôm, switch và keycap với công cụ trực quan 3D hàng đầu. Đội ngũ TYPEE sẽ biến ý tưởng của bạn thành hiện thực hoàn mỹ.
					</p>
				</div>

				<div class="typee-about-cta__actions">
					<a class="typee-about-btn typee-about-btn--cta-primary" href="<?php echo esc_url( $builder_url ); ?>">
						<?php typee_the_icon( 'build_circle', 16 ); ?>
						<span>Trải nghiệm Custom Builder ngay</span>
					</a>
					<button type="button" class="typee-about-btn typee-about-btn--cta-ghost" data-about-open-showroom>
						<?php typee_the_icon( 'location_on', 16 ); ?>
						<span>Đến Showroom Trải Nghiệm</span>
					</button>
				</div>
			</div>
		</div>
	</section>

	<!-- SHOWROOM MODAL (kích hoạt khi bấm "Đến Showroom Trải Nghiệm") -->
	<div class="typee-about-modal" id="typee-about-showroom-modal" role="dialog" aria-modal="true" aria-labelledby="typee-about-modal-title" hidden>
		<div class="typee-about-modal__backdrop" data-about-close-showroom></div>
		<div class="typee-about-modal__panel">
			<div class="typee-about-modal__head">
				<div>
					<span class="typee-about-pill typee-about-pill--accent">HỆ THỐNG SHOWROOM TYPEE</span>
					<h3 id="typee-about-modal-title" class="typee-about-modal__title">Trải nghiệm gõ thử trực tiếp tại Studio</h3>
				</div>
				<button type="button" class="typee-about-modal__close" aria-label="Đóng cửa sổ" data-about-close-showroom>
					<?php typee_the_icon( 'close', 18 ); ?>
				</button>
			</div>

			<div class="typee-about-modal__grid">
				<div class="typee-about-showroom-card">
					<span class="typee-about-showroom-card__city">ĐỒNG NAI STUDIO</span>
					<strong class="typee-about-showroom-card__addr"><?php echo esc_html( typee_copy( 'address_hn' ) ); ?></strong>
					<p class="typee-about-showroom-card__meta">
						<?php typee_the_icon( 'schedule', 14 ); ?>
						<span><?php echo esc_html( typee_copy( 'showroom' ) ); ?></span>
					</p>
				</div>

				<div class="typee-about-showroom-card">
					<span class="typee-about-showroom-card__city">TP.HCM STUDIO</span>
					<strong class="typee-about-showroom-card__addr"><?php echo esc_html( typee_copy( 'address_hcm' ) ); ?></strong>
					<p class="typee-about-showroom-card__meta">
						<?php typee_the_icon( 'schedule', 14 ); ?>
						<span><?php echo esc_html( typee_copy( 'showroom' ) ); ?></span>
					</p>
				</div>
			</div>

			<div class="typee-about-modal__foot">
				<div class="typee-about-modal__hotline">
					<?php typee_the_icon( 'call', 16 ); ?>
					<span>Hotline đặt lịch test phím: <strong><?php echo esc_html( typee_copy( 'hotline_note' ) ); ?></strong></span>
				</div>
				<a class="typee-about-btn typee-about-btn--primary" href="<?php echo esc_url( $catalog_url ); ?>">
					<?php typee_the_icon( 'shopping_bag', 16 ); ?>
					<span>Xem Cửa hàng sản phẩm</span>
				</a>
			</div>
		</div>
	</div>

</div>

<?php
get_footer();

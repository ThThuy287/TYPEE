<?php
/**
 * Trang Liên hệ & Hệ thống Showroom (Contact Us)
 * Figma node: 82:10131 (TYPEE - Liên Hệ & Hệ Thống Showroom)
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$home_url     = home_url( '/' );
$tracking_url = typee_url( 'tracking' ) ?: home_url( '/tracking-rma/' );
$topics       = function_exists( 'typee_contact_topics' ) ? typee_contact_topics() : array();

$current_user = is_user_logged_in() ? wp_get_current_user() : null;
$prefill_name = $current_user ? trim( $current_user->display_name ) : '';
$prefill_mail = $current_user ? $current_user->user_email : '';
$prefill_tel  = $current_user ? (string) get_user_meta( $current_user->ID, 'billing_phone', true ) : '';
?>

<div class="typee-contact-page" data-node="82:10131">
	<div class="typee-contact-container">

		<!-- BREADCRUMB (#82:10134) -->
		<nav class="typee-contact-breadcrumb" aria-label="Breadcrumb">
			<a class="typee-contact-breadcrumb__link" href="<?php echo esc_url( $home_url ); ?>">
				<?php typee_the_icon( 'home_pin', 14 ); ?>
				<span>Trang chủ</span>
			</a>
			<span class="typee-contact-breadcrumb__sep" aria-hidden="true">/</span>
			<span class="typee-contact-breadcrumb__current" aria-current="page">Liên hệ &amp; Hệ thống Showroom</span>
		</nav>

		<!-- HEADER SECTION (#82:10143) -->
		<header class="typee-contact-header">
			<div class="typee-contact-eyebrow">
				<span class="typee-contact-eyebrow__dot" aria-hidden="true"></span>
				<span>DIRECT STUDIO CONTACT &amp; LAB LOCATIONS</span>
			</div>
			<h1 class="typee-contact-header__title">Liên Hệ Với TYPEE Studio</h1>
			<p class="typee-contact-header__desc">
				Chúng tôi luôn sẵn sàng lắng nghe mọi thắc mắc, tư vấn phối màu linh kiện, hoặc hỗ trợ kỹ thuật bảo hành e-RMA cho chiếc bàn phím cơ của bạn.
			</p>
		</header>

		<!-- MAIN 2-COLUMN SECTION (#82:10151) -->
		<div class="typee-contact-main-grid">

			<!-- LEFT COLUMN (span 5): Showrooms + Interactive Map + Service Commitment -->
			<div class="typee-contact-left">

				<!-- Showroom TP.HCM Card (#82:10153) -->
				<article
					class="typee-contact-showroom typee-contact-showroom--flagship is-selected"
					data-showroom-card="hcm"
					tabindex="0"
					role="button"
					aria-pressed="true"
				>
					<div class="typee-contact-showroom__head">
						<div class="typee-contact-showroom__title-group">
							<div class="typee-contact-showroom__badges">
								<span class="typee-contact-badge typee-contact-badge--accent">FLAGSHIP STUDIO &amp; MODDING LAB</span>
								<span class="typee-contact-status-dot" title="Đang mở cửa" aria-hidden="true"></span>
							</div>
							<h2 class="typee-contact-showroom__name">Showroom TP. Hồ Chí Minh</h2>
						</div>
						<div class="typee-contact-showroom__icon-box typee-contact-showroom__icon-box--accent" aria-hidden="true">
							<?php typee_the_icon( 'location_on', 20 ); ?>
						</div>
					</div>

					<ul class="typee-contact-showroom__list">
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--accent" aria-hidden="true">
								<?php typee_the_icon( 'location_on', 16 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong>188 Nam Kỳ Khởi Nghĩa, Phường Võ Thị Sáu, Quận 3, TP. Hồ Chí Minh</strong>
								<span>Tòa nhà Heritage, Ngã 4 Điện Biên Phủ &amp; NKKN</span>
							</div>
						</li>
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--accent" aria-hidden="true">
								<?php typee_the_icon( 'call', 15 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong><a class="typee-contact-inline-link" href="tel:19008899">1900 8899</a></strong>
								<span class="typee-contact-branch-note">
									<em>Nhánh 1:</em> Tư vấn bán hàng | <em>Nhánh 2:</em> Hỗ trợ kỹ thuật Lab
								</span>
							</div>
						</li>
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--accent" aria-hidden="true">
								<?php typee_the_icon( 'mail', 15 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text typee-contact-emails">
								<a class="typee-contact-email-link" href="mailto:support@typee.vn">support@typee.vn</a>
								<span class="typee-contact-email-sep">/</span>
								<a class="typee-contact-email-link" href="mailto:cskh@typee.vn">cskh@typee.vn</a>
							</div>
						</li>
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--accent" aria-hidden="true">
								<?php typee_the_icon( 'schedule', 16 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong>09:00 - 21:00</strong>
								<span>Từ Thứ Hai đến Chủ Nhật (Cả ngày lễ, Tết)</span>
							</div>
						</li>
					</ul>
				</article>

				<!-- Showroom Đồng Nai Card (#82:10193) -->
				<article
					class="typee-contact-showroom typee-contact-showroom--north"
					data-showroom-card="dn"
					tabindex="0"
					role="button"
					aria-pressed="false"
				>
					<div class="typee-contact-showroom__head">
						<div class="typee-contact-showroom__title-group">
							<div class="typee-contact-showroom__badges">
								<span class="typee-contact-badge typee-contact-badge--neutral">HUB MIỀN BẮC &amp; RMA CENTER</span>
								<span class="typee-contact-status-dot" title="Đang mở cửa" aria-hidden="true"></span>
							</div>
							<h2 class="typee-contact-showroom__name">Showroom Đồng Nai</h2>
						</div>
						<div class="typee-contact-showroom__icon-box typee-contact-showroom__icon-box--neutral" aria-hidden="true">
							<?php typee_the_icon( 'home_pin', 20 ); ?>
						</div>
					</div>

					<ul class="typee-contact-showroom__list">
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--neutral" aria-hidden="true">
								<?php typee_the_icon( 'location_on', 16 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong>113 Nguyễn Huệ, Khu phố Phú Trung, Bình Long, Đồng Nai</strong>
								<span>Mặt tiền đường Nguyễn Huệ, có khu trải nghiệm phím &amp; bãi đỗ xe</span>
							</div>
						</li>
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--neutral" aria-hidden="true">
								<?php typee_the_icon( 'call', 15 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong><a class="typee-contact-inline-link" href="tel:19008899">1900 8899</a> <span class="typee-contact-muted-inline">(Nhánh 3: Showroom Đồng Nai)</span></strong>
							</div>
						</li>
						<li class="typee-contact-showroom__item">
							<span class="typee-contact-showroom__item-icon typee-contact-showroom__item-icon--neutral" aria-hidden="true">
								<?php typee_the_icon( 'schedule', 16 ); ?>
							</span>
							<div class="typee-contact-showroom__item-text">
								<strong>09:00 - 21:00</strong>
								<span>Thứ Hai - Chủ Nhật</span>
							</div>
						</li>
					</ul>
				</article>

				<!-- Simulated Interactive Map Card (#82:10225) -->
				<section class="typee-contact-map-card" aria-label="Bản đồ vị trí Showroom TYPEE">
					<div class="typee-contact-map-card__head">
						<div class="typee-contact-map-card__title-wrap">
							<span class="typee-contact-map-card__icon" aria-hidden="true">
								<?php typee_the_icon( 'location_on', 16 ); ?>
							</span>
							<strong class="typee-contact-map-card__title" data-map-title>Bản đồ Showroom Quận 3</strong>
						</div>
						<span class="typee-contact-map-card__gps" data-map-gps>GPS: 10.7828° N, 106.6912° E</span>
					</div>

					<div class="typee-contact-map-canvas" data-map-canvas>
						<div class="typee-contact-map-viewport" data-map-viewport>
							<svg class="typee-contact-map-svg" viewBox="0 0 448 256" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
								<rect width="448" height="256" fill="#F4F3F0" />
								<rect x="313" y="0" width="135" height="128" fill="#D2EDCE" opacity="0.6" />
								<rect x="0" y="170" width="102" height="86" fill="#D2EDCE" opacity="0.6" />

								<!-- Secondary roads -->
								<path d="M 45 0 L 403 256" stroke="#FFFFFF" stroke-width="12" fill="none" />
								<path d="M 90 0 L 358 256" stroke="#FFFFFF" stroke-width="10" fill="none" />
								<path d="M 0 36 L 448 136" stroke="#FFFFFF" stroke-width="7" fill="none" />
								<line x1="134" y1="0" x2="134" y2="256" stroke="#FFFFFF" stroke-width="6" />
								<line x1="324" y1="0" x2="324" y2="256" stroke="#FFFFFF" stroke-width="6" />

								<!-- Major artery horizontal (Điện Biên Phủ) -->
								<path d="M 0 112 Q 224 148 448 124" stroke="#FFFFFF" stroke-width="20" fill="none" />
								<path d="M 0 112 Q 224 148 448 124" stroke="#FCD8A5" stroke-width="11" fill="none" />

								<!-- Major artery vertical (Nam Kỳ Khởi Nghĩa) -->
								<path d="M 216 0 L 232 256" stroke="#FFFFFF" stroke-width="22" fill="none" />
								<path d="M 216 0 L 232 256" stroke="#FED7AA" stroke-width="13" fill="none" />

								<!-- Road labels -->
								<text x="236" y="88" fill="#78716C" font-size="9" font-weight="600" font-family="Inter, sans-serif" transform="rotate(86 236 88)" data-map-road-v>NAM KỲ KHỞI NGHĨA</text>
								<text x="86" y="114" fill="#78716C" font-size="9" font-weight="600" font-family="Inter, sans-serif" transform="rotate(8 86 114)" data-map-road-h1>ĐIỆN BIÊN PHỦ</text>
								<text x="342" y="152" fill="#78716C" font-size="8.5" font-weight="500" font-family="Inter, sans-serif" data-map-road-h2>VÕ THỊ SÁU</text>
							</svg>

							<!-- Custom TYPEE Pin (#82:10260) -->
							<div class="typee-contact-map-pin">
								<div class="typee-contact-map-pin__label">
									<span class="typee-contact-map-pin__dot" aria-hidden="true"></span>
									<span data-map-pin-label>TYPEE Studio &amp; Mod Lab (188 NKKN)</span>
								</div>
								<div class="typee-contact-map-pin__marker" aria-hidden="true">
									<?php typee_the_icon( 'location_on', 14 ); ?>
								</div>
							</div>
						</div>

						<!-- Map Zoom Controls (#82:10254) -->
						<div class="typee-contact-map-controls" aria-label="Điều khiển phóng to thu nhỏ bản đồ">
							<button type="button" class="typee-contact-map-ctrl-btn" data-map-zoom="in" aria-label="Phóng to bản đồ">+</button>
							<span class="typee-contact-map-ctrl-sep" aria-hidden="true"></span>
							<button type="button" class="typee-contact-map-ctrl-btn" data-map-zoom="out" aria-label="Thu nhỏ bản đồ">&minus;</button>
						</div>

						<!-- Geolocation Badge (#82:10271) -->
						<div class="typee-contact-map-badge">
							<span class="typee-contact-map-badge__dot" aria-hidden="true"></span>
							<span>Bản đồ tương tác TYPEE Lab Geolocation</span>
						</div>
					</div>

					<!-- Map Utility Buttons (#82:10274) -->
					<div class="typee-contact-map-actions">
						<a
							class="typee-contact-map-btn typee-contact-map-btn--neutral"
							href="https://www.google.com/maps/search/?api=1&query=188+Nam+Ky+Khoi+Nghia,+Quan+3,+Ho+Chi+Minh"
							target="_blank"
							rel="noopener noreferrer"
							data-map-open-link
						>
							<?php typee_the_icon( 'open_in_new', 14 ); ?>
							<span>Mở trong Google Maps</span>
						</a>
						<a
							class="typee-contact-map-btn typee-contact-map-btn--primary"
							href="https://www.google.com/maps/dir/?api=1&destination=188+Nam+Ky+Khoi+Nghia,+Quan+3,+Ho+Chi+Minh"
							target="_blank"
							rel="noopener noreferrer"
							data-map-dir-link
						>
							<?php typee_the_icon( 'arrow_forward', 14 ); ?>
							<span>Chỉ đường đi</span>
						</a>
					</div>
				</section>

				<!-- Service Commitment Block (#82:10283) -->
				<aside class="typee-contact-commitment" aria-label="Cam kết dịch vụ tại Showroom">
					<div class="typee-contact-commitment__icon" aria-hidden="true">
						<?php typee_the_icon( 'verified_user', 20 ); ?>
					</div>
					<div class="typee-contact-commitment__body">
						<h3 class="typee-contact-commitment__title">Cam kết dịch vụ tại Showroom</h3>
						<p class="typee-contact-commitment__desc">
							Trải nghiệm gõ thực tế trên <strong>50+ mẫu phím custom</strong>, hỗ trợ <strong>cân wire lube switch</strong> tại chỗ bởi kỹ thuật viên tay nghề cao, gửi xe ô tô &amp; xe máy miễn phí.
						</p>
					</div>
				</aside>
			</div>

			<!-- RIGHT COLUMN (span 7): Contact / Booking Form (#82:10292) -->
			<section class="typee-contact-form-card" aria-labelledby="typee-contact-form-heading">
				<header class="typee-contact-form-card__head">
					<h2 id="typee-contact-form-heading" class="typee-contact-form-card__title">
						Gửi tin nhắn trực tiếp đến Đội ngũ Kỹ thuật Lab
					</h2>
					<div class="typee-contact-sla-badge">
						<span class="typee-contact-status-dot" aria-hidden="true"></span>
						<span>Cam kết phản hồi trong vòng 15 phút trong giờ làm việc (09:00 - 21:00)</span>
					</div>
				</header>

				<div class="typee-contact-alert" id="typee-contact-alert" role="status" aria-live="polite" hidden></div>

				<form class="typee-contact-form" id="typee-contact-form" method="post" novalidate>
					<div class="typee-contact-form__row typee-contact-form__row--2col">
						<div class="typee-contact-field" data-field="full_name">
							<label class="typee-contact-field__label" for="typee-contact-name">
								Họ và tên của bạn <span class="typee-contact-field__req" aria-hidden="true">*</span>
							</label>
							<input
								class="typee-contact-field__input"
								type="text"
								id="typee-contact-name"
								name="full_name"
								value="<?php echo esc_attr( $prefill_name ); ?>"
								placeholder="Ví dụ: Nguyễn Hoàng Minh"
								autocomplete="name"
								required
							/>
							<span class="typee-contact-field__error" data-error-for="full_name" aria-live="polite"></span>
						</div>

						<div class="typee-contact-field" data-field="email">
							<label class="typee-contact-field__label" for="typee-contact-email">
								Địa chỉ Email <span class="typee-contact-field__req" aria-hidden="true">*</span>
							</label>
							<input
								class="typee-contact-field__input"
								type="email"
								id="typee-contact-email"
								name="email"
								value="<?php echo esc_attr( $prefill_mail ); ?>"
								placeholder="minh.nguyen.keeb@gmail.com"
								autocomplete="email"
								required
							/>
							<span class="typee-contact-field__error" data-error-for="email" aria-live="polite"></span>
						</div>
					</div>

					<div class="typee-contact-form__row typee-contact-form__row--2col">
						<div class="typee-contact-field" data-field="phone">
							<label class="typee-contact-field__label" for="typee-contact-phone">
								Số điện thoại liên hệ <span class="typee-contact-field__req" aria-hidden="true">*</span>
							</label>
							<input
								class="typee-contact-field__input"
								type="tel"
								id="typee-contact-phone"
								name="phone"
								value="<?php echo esc_attr( $prefill_tel ); ?>"
								placeholder="0918 248 899 - Dùng để đồng bộ e-RMA"
								autocomplete="tel"
								required
							/>
							<span class="typee-contact-field__error" data-error-for="phone" aria-live="polite"></span>
						</div>

						<div class="typee-contact-field" data-field="topic">
							<label class="typee-contact-field__label" for="typee-contact-topic">
								Chủ đề tư vấn <span class="typee-contact-field__req" aria-hidden="true">*</span>
							</label>
							<div class="typee-contact-select-wrap">
								<select class="typee-contact-field__select" id="typee-contact-topic" name="topic" required>
									<option value="">Chọn chủ đề yêu cầu hỗ trợ...</option>
									<?php foreach ( $topics as $topic_key => $topic_label ) : ?>
										<option value="<?php echo esc_attr( $topic_key ); ?>"><?php echo esc_html( $topic_label ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="typee-contact-select-wrap__chevron" aria-hidden="true">
									<?php typee_the_icon( 'keyboard_arrow_down', 18 ); ?>
								</span>
							</div>
							<span class="typee-contact-field__error" data-error-for="topic" aria-live="polite"></span>
						</div>
					</div>

					<div class="typee-contact-field" data-field="order_code">
						<div class="typee-contact-field__label-row">
							<label class="typee-contact-field__label" for="typee-contact-order">Mã đơn hàng (nếu có)</label>
							<span class="typee-contact-field__optional">Không bắt buộc</span>
						</div>
						<input
							class="typee-contact-field__input"
							type="text"
							id="typee-contact-order"
							name="order_code"
							placeholder="Ví dụ: #TY-202688 (không bắt buộc)"
						/>
					</div>

					<div class="typee-contact-field" data-field="message">
						<label class="typee-contact-field__label" for="typee-contact-message">
							Nội dung tin nhắn / Yêu cầu chi tiết <span class="typee-contact-field__req" aria-hidden="true">*</span>
						</label>
						<textarea
							class="typee-contact-field__textarea"
							id="typee-contact-message"
							name="message"
							rows="5"
							placeholder="Mô tả chi tiết câu hỏi hoặc cấu hình bạn mong muốn..."
							required
						></textarea>
						<span class="typee-contact-field__error" data-error-for="message" aria-live="polite"></span>
					</div>

					<label class="typee-contact-checkbox">
						<input class="typee-contact-checkbox__input" type="checkbox" name="zalo_notify" value="1" checked />
						<span class="typee-contact-checkbox__box" aria-hidden="true"></span>
						<span class="typee-contact-checkbox__text">
							Tôi muốn nhận thông báo tiến độ xử lý và cập nhật voucher linh kiện qua <strong>Zalo / SMS</strong>.
						</span>
					</label>

					<div class="typee-contact-form__submit-wrap">
						<button type="submit" class="typee-contact-submit-btn" id="typee-contact-submit-btn">
							<?php typee_the_icon( 'mail', 16 ); ?>
							<span data-submit-label>Gửi Tin Nhắn Cho Kỹ Thuật Viên</span>
						</button>
						<p class="typee-contact-form__security">
							Thông tin được mã hóa bảo mật theo tiêu chuẩn TYPEE Studio Data Guard
						</p>
					</div>
				</form>
			</section>
		</div>

		<!-- QUICK EMERGENCY SUPPORT CHANNELS (3-COLUMN GRID, #82:10367) -->
		<section class="typee-contact-channels" aria-labelledby="typee-contact-channels-heading">
			<header class="typee-contact-channels__head">
				<h3 id="typee-contact-channels-heading" class="typee-contact-channels__title">
					KÊNH HỖ TRỢ KHẨN CẤP &amp; DỊCH VỤ NHANH
				</h3>
				<p class="typee-contact-channels__desc">
					Liên hệ tức thì với các bộ phận chức năng chuyên môn
				</p>
			</header>

			<div class="typee-contact-channels__grid">
				<!-- Channel 1: Zalo Direct Chat -->
				<a
					class="typee-contact-channel-card"
					href="https://zalo.me/19008899"
					target="_blank"
					rel="noopener noreferrer"
				>
					<div class="typee-contact-channel-card__icon typee-contact-channel-card__icon--zalo" aria-hidden="true">
						<?php typee_the_icon( 'support_agent', 24 ); ?>
					</div>
					<div class="typee-contact-channel-card__body">
						<div class="typee-contact-channel-card__head">
							<h4 class="typee-contact-channel-card__title">Chat Zalo Kỹ Thuật</h4>
							<span class="typee-contact-tag typee-contact-tag--online">ONLINE</span>
						</div>
						<p class="typee-contact-channel-card__desc">
							Gửi ảnh bàn phím, quay clip lỗi switch, nhận tư vấn trực tiếp 1:1.
						</p>
						<span class="typee-contact-channel-card__cta">
							<span>Kết nối Zalo Kỹ thuật</span>
							<?php typee_the_icon( 'open_in_new', 12 ); ?>
						</span>
					</div>
				</a>

				<!-- Channel 2: 24/7 Hotline -->
				<a class="typee-contact-channel-card" href="tel:19008899">
					<div class="typee-contact-channel-card__icon typee-contact-channel-card__icon--hotline" aria-hidden="true">
						<?php typee_the_icon( 'call', 24 ); ?>
					</div>
					<div class="typee-contact-channel-card__body">
						<div class="typee-contact-channel-card__head">
							<h4 class="typee-contact-channel-card__title">Hotline 1900 8899</h4>
							<span class="typee-contact-tag typee-contact-tag--hot">24/7</span>
						</div>
						<p class="typee-contact-channel-card__desc">
							Hỗ trợ khẩn cấp mọi vấn đề phần cứng, chập PCB hoặc kẹt switch.
						</p>
						<span class="typee-contact-channel-card__cta">
							<span>Gọi ngay 1900 8899</span>
							<?php typee_the_icon( 'call', 12 ); ?>
						</span>
					</div>
				</a>

				<!-- Channel 3: e-RMA Portal -->
				<a class="typee-contact-channel-card" href="<?php echo esc_url( $tracking_url ); ?>">
					<div class="typee-contact-channel-card__icon typee-contact-channel-card__icon--rma" aria-hidden="true">
						<?php typee_the_icon( 'verified_user', 24 ); ?>
					</div>
					<div class="typee-contact-channel-card__body">
						<div class="typee-contact-channel-card__head">
							<h4 class="typee-contact-channel-card__title">Cổng Tra Cứu e-RMA</h4>
							<span class="typee-contact-tag typee-contact-tag--auto">TỰ ĐỘNG</span>
						</div>
						<p class="typee-contact-channel-card__desc">
							Kiểm tra thời hạn bảo hành qua Số Điện Thoại hoặc Serial Number PCB.
						</p>
						<span class="typee-contact-channel-card__cta">
							<span>Tra cứu tiến độ sửa chữa</span>
							<?php typee_the_icon( 'arrow_forward', 12 ); ?>
						</span>
					</div>
				</a>
			</div>
		</section>

	</div>
</div>

<?php
get_footer();

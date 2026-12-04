<?php
/**
 * Màn 06 & 08 – Custom Keyboard Builder 4 bước + Studio 3D Exploded Preview.
 * Bước: 01 Khung Kit → 02 Switch cơ học → 03 Keycap Profile → 04 Kiểm tra & Hoàn tất (tổng kết luôn hiển thị ở cột phải).
 * Toàn bộ dữ liệu linh kiện lấy từ WooCommerce; kiểm tra tương thích gọi API typee-core
 * (POST /wp-json/typee/v1/validate). Bản build lưu ở trình duyệt (PRD Giai đoạn 2: client store).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$catalog = typee_builder_catalog();
$config  = array(
	'catalog'     => $catalog,
	'minSwitches' => typee_min_switches_map(),
	'validateUrl' => esc_url_raw( rest_url( 'typee/v1/validate' ) ),
	'addToCart'   => esc_url_raw( add_query_arg( 'wc-ajax', 'add_to_cart', home_url( '/' ) ) ),
	'bundleAddUrl' => esc_url_raw( add_query_arg( 'wc-ajax', 'typee_add_bundle_to_cart', home_url( '/' ) ) ), // Thêm trọn bộ 1 request (typee-core).
	'serverBuilds' => is_user_logged_in() ? array_values( (array) get_user_meta( get_current_user_id(), 'typee_saved_builds', true ) ) : array(),
	'cartUrl'     => typee_url( 'cart' ),
	'builderUrl'  => typee_url( 'builder' ),
	'savedUrl'    => typee_url( 'saved_builds' ),
	'bundleRate'  => (float) apply_filters( 'typee_builder_bundle_rate', 0.05 ), // Rule ADP "Auto Discount 5% - Custom Bundle".
	'currency'    => html_entity_decode( get_woocommerce_currency_symbol() ),
);

get_header();
?>
<div class="ty-builder" data-typee-builder>
	<script type="application/json" id="typee-builder-data"><?php echo wp_json_encode( $config ); ?></script>

	<div class="ty-container ty-container--wide ty-builder__wrap">
		<!-- Banner nạp bản build đã lưu (màn 08 – Figma 32:2321) -->
		<div class="ty-builder__loaded" data-b-loaded hidden>
			<span class="ty-builder__loaded-ic"><?php typee_the_icon( 'history', 18 ); ?></span>
			<div class="ty-builder__loaded-text">
				<strong data-b-loaded-name></strong>
				<span>Đã nạp cấu hình từ bản lưu. Chỉnh sửa linh kiện rồi chọn "Lưu đè" hoặc "Lưu bản mới".</span>
			</div>
			<div class="ty-builder__loaded-actions">
				<button type="button" class="ty-btn ty-btn--soft" data-b-save-over>Lưu đè</button>
				<button type="button" class="ty-btn ty-btn--primary" data-b-save-new>Lưu bản mới</button>
			</div>
		</div>

		<div class="ty-builder__grid">
			<!-- Cột 1: Danh mục linh kiện của bước hiện tại -->
			<section class="ty-builder__catalog" aria-labelledby="b-step-title">
				<div class="ty-builder__head">
					<div class="ty-builder__head-top">
						<div>
							<span class="ty-builder__eyebrow" data-b-eyebrow>CẤU HÌNH BƯỚC 01</span>
							<h1 class="ty-builder__title" id="b-step-title" data-b-title>Chọn Khung Kit</h1>
						</div>
						<span class="ty-badge ty-builder__count" data-b-count></span>
					</div>
					<p class="ty-builder__desc" data-b-desc></p>
					<label class="ty-sr" for="b-search">Tìm trong danh sách</label>
					<input id="b-search" type="search" class="ty-input ty-builder__search" placeholder="Tìm theo tên hoặc SKU…" data-b-search>
					<div class="ty-builder__filters" data-b-filters></div>
				</div>
				<div class="ty-builder__list" data-b-list aria-live="polite"></div>
				<button type="button" class="ty-btn ty-btn--soft ty-builder__more" data-b-more hidden>Xem thêm</button>
			</section>

			<!-- Cột 2: Studio 3D Preview tách lớp & Thông số EAV -->
			<section class="ty-builder__preview" aria-label="Xem trước cấu hình 3D">
				<div class="ty-preview ty-preview--3d" data-b-preview-box data-compat-state="idle">
					<div class="ty-preview__bar">
						<span class="ty-preview__live">
							<span class="ty-dot ty-dot--ok"></span>
							<span>STUDIO 3D PREVIEW</span>
						</span>
						<div class="ty-preview__bar-right">
							<div class="ty-preview__modes" role="tablist" aria-label="Chế độ xem trước">
								<button type="button" class="ty-preview__mode is-active" data-b-view="exploded" role="tab" aria-selected="true" title="Mô hình 3D tách lớp linh kiện">
									<?php typee_the_icon( 'layers', 14 ); ?>
									<span>Mô hình 3D</span>
								</button>
								<button type="button" class="ty-preview__mode" data-b-view="photo" role="tab" aria-selected="false" title="Xem ảnh thực tế sản phẩm">
									<?php typee_the_icon( 'photo_camera', 14 ); ?>
									<span>Ảnh thật</span>
								</button>
							</div>
							<span class="ty-preview__chip" data-b-layout-chip>Layout: —</span>
						</div>
					</div>

					<!-- Sân khấu ảnh 3D tách lớp (không xoay, không âm thanh) -->
					<div class="ty-preview__stage ty-stage3d" data-b-stage data-view="exploded">
						<div class="ty-stage3d__ambient" aria-hidden="true"></div>
						<div class="ty-stage3d__gridfloor" aria-hidden="true"></div>

						<!-- Thông báo ngắn khi vừa gắn linh kiện tương thích -->
						<div class="ty-stage3d__banner" data-b-stage-banner hidden aria-live="polite"></div>

						<!-- Ảnh 3D tách 3 lớp + nhãn tên linh kiện động -->
						<div class="ty-stage3d__showcase" data-b-scene3d>
							<div class="ty-stage3d__scene" aria-hidden="true">
								<div class="ty-stage3d__camera">
									<div class="ty-kb3d" data-b-kb3d data-layout="75%" data-has-kit="0" data-has-sw="0" data-has-kc="0">
										<div class="ty-kb3d__shadow"></div>
										<div class="ty-kb3d__underglow"></div>

										<!-- Lớp 1: Khung CNC Case & PCB -->
										<div class="ty-kb3d__layer ty-kb3d__layer--case">
											<div class="ty-kb3d__case-side ty-kb3d__case-side--front"></div>
											<div class="ty-kb3d__case-side ty-kb3d__case-side--right"></div>
											<div class="ty-kb3d__case-top">
												<div class="ty-kb3d__bezel-head">
													<span class="ty-kb3d__brand">TYPEE STUDIO</span>
													<span class="ty-kb3d__model" data-b-kb-name>Chưa chọn Kit</span>
													<span class="ty-kb3d__knob"></span>
												</div>
												<div class="ty-kb3d__pcb" data-b-pcb-grid></div>
											</div>
										</div>

										<!-- Lớp 2: Switch cơ học -->
										<div class="ty-kb3d__layer ty-kb3d__layer--switches">
											<div class="ty-kb3d__switch-grid" data-b-sw-grid></div>
										</div>

										<!-- Lớp 3: Bộ Keycap -->
										<div class="ty-kb3d__layer ty-kb3d__layer--keycaps">
											<div class="ty-kb3d__keycap-grid" data-b-kc-grid></div>
										</div>
									</div>
								</div>
							</div>

							<!-- 3 nhãn tên linh kiện tách lớp bên phải, tự đổi khi khách tích chọn -->
							<div class="ty-stage3d__labels" aria-label="Linh kiện trên mô hình tách lớp">
								<button type="button" class="ty-layer-tag ty-layer-tag--kc" data-goto="3" data-b-tag-kc>
									<span class="ty-layer-tag__kicker" data-b-tag-kc-kicker>03 · KEYCAP</span>
									<strong class="ty-layer-tag__name" data-b-tag-kc-name>Chưa chọn Keycap</strong>
								</button>
								<button type="button" class="ty-layer-tag ty-layer-tag--sw" data-goto="2" data-b-tag-sw>
									<span class="ty-layer-tag__kicker" data-b-tag-sw-kicker>02 · SWITCH</span>
									<strong class="ty-layer-tag__name" data-b-tag-sw-name>Chưa chọn Switch</strong>
								</button>
								<button type="button" class="ty-layer-tag ty-layer-tag--kit" data-goto="1" data-b-tag-kit>
									<span class="ty-layer-tag__kicker" data-b-tag-kit-kicker>01 · KHUNG KIT</span>
									<strong class="ty-layer-tag__name" data-b-tag-kit-name>Chưa chọn Khung Kit</strong>
								</button>
							</div>
						</div>

						<!-- Chế độ Ảnh thật sản phẩm -->
						<div class="ty-stage3d__photo" data-b-photo-view hidden>
							<img class="ty-preview__img" data-b-preview-img alt="" width="480" height="320" decoding="async" hidden>
							<div class="ty-stage3d__photo-empty" data-b-photo-empty>
								<?php typee_the_icon( 'keyboard', 34 ); ?>
								<span>Chọn linh kiện ở cột bên trái để xem ảnh chụp thực tế</span>
							</div>
						</div>
					</div>

					<!-- Thanh 3 linh kiện thực tế đang lắp ráp -->
					<div class="ty-preview__dock" data-b-dock aria-label="Các lớp linh kiện đang lắp"></div>

					<div class="ty-preview__foot">
						<span data-b-preview-caption>Chọn Khung Kit để xem cấu hình tách lớp 3D</span>
						<a class="ty-preview__link" data-b-preview-link href="#" hidden>Xem trang sản phẩm <?php typee_the_icon( 'open_in_new', 14 ); ?></a>
					</div>
				</div>

				<div class="ty-eav">
					<div class="ty-eav__head">
						<span class="ty-eav__ic"><?php typee_the_icon( 'memory', 18 ); ?></span>
						<div>
							<span class="ty-eav__kicker">EAV COMPATIBILITY ENGINE</span>
							<strong>Thông số tương thích linh kiện</strong>
						</div>
					</div>
					<dl class="ty-eav__rows" data-b-eav></dl>
				</div>
			</section>

			<!-- Cột 3: Trạng thái tương thích & tóm tắt -->
			<aside class="ty-builder__summary" aria-label="Tóm tắt cấu hình">
				<div class="ty-compat" data-b-compat data-state="idle" role="status" aria-live="polite">
					<span class="ty-compat__ic" data-b-compat-ic><?php typee_the_icon( 'help', 20 ); ?></span>
					<div>
						<strong data-b-compat-title>Chưa đủ linh kiện để kiểm tra</strong>
						<p data-b-compat-msg>Chọn Kit, Switch và Keycap – hệ thống sẽ kiểm tra chân pin, số switch và layout keycap.</p>
					</div>
				</div>

				<div class="ty-sumcard">
					<div class="ty-sumcard__head">
						<strong>CẤU HÌNH ĐANG RÁP</strong>
						<span class="ty-mono" data-b-build-id></span>
					</div>
					<ol class="ty-sumcard__rows" data-b-rows></ol>
					<div class="ty-sumcard__calc">
						<div><span>Tạm tính linh kiện:</span><span data-b-subtotal>0₫</span></div>
						<div class="is-accent" data-b-bundle-row hidden><span>Ưu đãi Custom Bundle (-5%)*:</span><span data-b-bundle>0₫</span></div>
						<div class="is-success"><span>Công lắp ráp &amp; cân chỉnh:</span><span>Miễn phí</span></div>
						<div class="ty-sumcard__total"><span>TỔNG CỘNG:</span><strong data-b-total>0₫</strong></div>
						<small>* Ưu đãi bundle được giỏ hàng áp dụng tự động khi đủ Kit + Switch + Keycap.</small>
					</div>
					<button type="button" class="ty-btn ty-btn--primary ty-sumcard__next" data-b-next>Tiếp tục <?php typee_the_icon( 'arrow_forward', 16 ); ?></button>
					<button type="button" class="ty-btn ty-btn--primary ty-sumcard__order" data-b-order hidden><?php typee_the_icon( 'shopping_cart_checkout', 18 ); ?> Đặt hàng trọn bộ combo</button>
					<div class="ty-sumcard__secondary">
						<button type="button" class="ty-btn ty-btn--soft" data-typee-open="#b-save-modal"><?php typee_the_icon( 'bookmark_add', 16 ); ?> Lưu cấu hình</button>
						<button type="button" class="ty-btn ty-btn--soft" data-b-share><?php typee_the_icon( 'share', 16 ); ?> Chia sẻ link</button>
					</div>
					<p class="ty-sumcard__toast" data-b-toast role="status" hidden></p>
					<ul class="ty-sumcard__trust">
						<li><?php typee_the_icon( 'verified', 16 ); ?> Bảo hành chính hãng 12 tháng toàn bộ Kit</li>
						<li><?php typee_the_icon( 'task_alt', 16 ); ?> Kiểm định KCS 100% phím trước khi đóng gói</li>
						<li><?php typee_the_icon( 'support_agent', 16 ); ?> Hỗ trợ kỹ thuật lube/mod trọn đời máy</li>
					</ul>
					<?php if ( typee_url( 'saved_builds' ) ) : ?>
						<a class="ty-sumcard__saved" href="<?php echo esc_url( typee_url( 'saved_builds' ) ); ?>"><?php typee_the_icon( 'bookmark', 14 ); ?> Xem các cấu hình đã lưu</a>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	</div>

	<!-- Modal lưu cấu hình (FR-05) -->
	<div class="ty-modal" id="b-save-modal" role="dialog" aria-modal="true" aria-labelledby="b-save-title" aria-hidden="true">
		<div class="ty-drawer__head">
			<h2 class="ty-drawer__title" id="b-save-title">Lưu cấu hình</h2>
			<button type="button" class="ty-icon-btn" data-typee-close aria-label="Đóng"><?php typee_the_icon( 'close', 20 ); ?></button>
		</div>
		<form class="ty-drawer__body" data-b-save-form>
			<div class="ty-field">
				<label for="b-save-name">Tên bản build</label>
				<input id="b-save-name" class="ty-input" name="name" required maxlength="60" placeholder="VD: QK75N Creamy Dream" autofocus>
			</div>
			<div class="ty-field">
				<label for="b-save-note">Ghi chú linh kiện</label>
				<textarea id="b-save-note" class="ty-textarea" name="note" maxlength="300" placeholder="VD: Switch linear êm, keycap PBT retro…"></textarea>
			</div>
			<p class="ty-help">Bản build được đồng bộ vào tài khoản (nếu đã đăng nhập) và lưu trên trình duyệt này. Dùng "Chia sẻ link" để gửi cho bạn bè.</p>
			<div class="ty-empty__actions" style="justify-content:flex-end">
				<button type="button" class="ty-btn ty-btn--soft" data-typee-close>Hủy</button>
				<button type="submit" class="ty-btn ty-btn--primary">Lưu bản build</button>
			</div>
		</form>
	</div>
</div>
<?php
get_footer();

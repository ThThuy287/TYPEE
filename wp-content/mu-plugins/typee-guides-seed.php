<?php
/**
 * Đồng bộ 7 bài viết Cẩm nang cho 7 thành viên nhóm TYPEE và xóa avatar tác giả cũ.
 * Chỉ chạy tự động đúng 1 lần qua option `typee_guides_7_members_v1`.
 *
 * @package typee-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tạo attachment trỏ về ảnh trong theme (kèm meta chuẩn để `functions.php` fallback mượt).
 *
 * @param int    $parent_id ID bài viết cha.
 * @param string $rel_asset Đường dẫn tương đối dưới `assets/images/`, vd `guides/abc.jpg`.
 * @param string $alt       Văn bản thay thế ảnh.
 * @return int ID attachment hoặc 0 nếu lỗi.
 */
function typee_guides_seed_create_cover_attachment( $parent_id, $rel_asset, $alt ) {
	$basename      = basename( $rel_asset );
	$attached_file = '2026/12/typee-' . $basename;
	$slug          = sanitize_title( pathinfo( $attached_file, PATHINFO_FILENAME ) );
	$existing      = get_page_by_path( $slug, OBJECT, 'attachment' );
	if ( $existing instanceof WP_Post ) {
		update_post_meta( $existing->ID, '_typee_theme_asset', $rel_asset );
		if ( '' !== $alt ) {
			update_post_meta( $existing->ID, '_wp_attachment_image_alt', $alt );
		}
		return (int) $existing->ID;
	}

	$upload_dir = wp_upload_dir();
	$guid       = trailingslashit( $upload_dir['baseurl'] ) . $attached_file;
	$att_id     = wp_insert_post(
		array(
			'post_title'     => pathinfo( $basename, PATHINFO_FILENAME ),
			'post_name'      => $slug,
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => 'image/jpeg',
			'post_parent'    => (int) $parent_id,
			'guid'           => $guid,
		),
		true
	);
	if ( is_wp_error( $att_id ) || ! $att_id ) {
		return 0;
	}

	update_post_meta( $att_id, '_wp_attached_file', $attached_file );
	update_post_meta(
		$att_id,
		'_wp_attachment_metadata',
		array(
			'width'  => 1408,
			'height' => 792,
			'file'   => $attached_file,
			'sizes'  => array(),
		)
	);
	update_post_meta( $att_id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att_id, '_typee_theme_asset', $rel_asset );

	return (int) $att_id;
}

/**
 * Cập nhật 5 bài cũ + thêm 2 bài mới để mỗi thành viên trong 7 thành viên đứng tên riêng 1 bài.
 */
function typee_seed_seven_guide_authors() {
	if ( '1' === get_option( 'typee_guides_7_members_v1' ) ) {
		return;
	}
	if ( get_transient( 'typee_guides_seeding' ) ) {
		return;
	}
	set_transient( 'typee_guides_seeding', '1', 60 );

	$existing_map = array(
		'remap-phim-va-macro-voi-via-qmk-cho-nguoi-moi' => 'Thạch Thanh Thủy',
		'huong-dan-chon-kit-switch-keycap-cho-newbie'   => 'Đinh Thị Quỳnh Thư',
		'ky-thuat-lube-switch-krytox-205g0-chuan-lab'   => 'Đặng Thị Trúc Quỳnh',
		'can-chinh-wire-stabilizer-het-tieng-tich'      => 'Đinh Trần Diễm Quỳnh',
		'so-sanh-foam-poron-pe-foam-va-tape-mod-am-hoc' => 'Ngô Gia Hân',
	);

	foreach ( $existing_map as $slug => $author_name ) {
		$post_obj = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $post_obj instanceof WP_Post ) {
			update_post_meta( $post_obj->ID, '_typee_author_name', $author_name );
			update_post_meta( $post_obj->ID, '_typee_author_role', 'Biên tập viên / TYPEE Lab' );
			delete_post_meta( $post_obj->ID, '_typee_author_avatar' );
		}
	}

	$new_guides = array(
		array(
			'slug'             => 'phan-biet-switch-linear-tactile-silent-va-chon-lo-xo',
			'title'            => 'Phân Biệt Switch Linear, Tactile & Silent: Cách Chọn Lực Lò Xo Và Switch Film Chuẩn Gu Gõ',
			'excerpt'          => 'Hướng dẫn phân biệt chi tiết cơ chế lá đồng của switch Linear, Tactile, Silent, cách đọc biểu đồ lực lò xo (g) và thời điểm nên dán Switch Film để hết rung lắc.',
			'author'           => 'Lê Thị Lệ Quyên',
			'date'             => '2026-11-25 15:00:00',
			'cat_slug'         => 'lube-switch',
			'cat_name'         => 'Lube Switch',
			'tags'             => array( 'Switch Cơ Học', 'Switch Film', 'Lube Switch', 'Âm Học Phím Cơ' ),
			'read_time'        => 8,
			'difficulty'       => 'Newbie',
			'related_products' => '3140,2750,3138',
			'cover_asset'      => 'guides/phan-biet-switch-linear-tactile-silent-cover.jpg',
			'cover_alt'        => 'Bộ ba switch cơ học Linear, Tactile, Silent cùng lò xo và switch film trên bàn kỹ thuật TYPEE Lab',
			'content'          => <<<'HTML'
<p>Switch được xem là trái tim quyết định trực tiếp 70% cảm giác xúc giác và âm thanh của một chiếc bàn phím cơ custom. Tuy nhiên, khi đứng trước hàng trăm mã switch từ Linear, Tactile cho đến Silent với vô số thông số lực nhấn, chiều dài lò xo và độ rơ housing, người mới rất dễ chọn nhầm loại khiến ngón tay nhanh mỏi hoặc âm thanh không như kỳ vọng. Bài viết này tổng hợp kinh nghiệm thực tế tại TYPEE Lab giúp bạn chọn đúng cấu hình switch ngay từ bộ build đầu tiên.</p>

<h2>1. Cấu trúc lá đồng &amp; cơ chế tạo cảm giác nhấn</h2>
<p>Dù có hàng nghìn biến thể màu sắc và tên gọi thương mại, toàn bộ switch cơ học dạng MX hiện nay đều xoay quanh hai bộ phận cốt lõi bên trong: chân trượt (stem) và cặp lá đồng tiếp điểm (contact leaf). Sự khác biệt về hình dạng rãnh trượt trên hai chân của stem chính là yếu tố phân chia switch thành các nhóm đặc trưng.</p>

<h3>Switch Linear: Hành trình trơn tru cho tốc độ &amp; âm thanh sạch</h3>
<p>Ở switch Linear, hai chân trượt của stem được đúc thẳng hoàn toàn, không có gờ khấc nào cản trở lá đồng trong suốt hành trình 4.0mm. Khi bạn nhấn xuống, lực cản tăng tuyến tính đều đặn từ lúc chạm đỉnh cho đến khi chạm đáy (bottom-out). Nhờ không tạo va chạm cơ học giữa đường, switch Linear cho tốc độ phản hồi cực nhanh khi chơi game và đặc biệt dễ đạt được chất âm sạch sẽ, trầm ấm (thock) hoặc đanh gọn (clack) sau khi lube mỡ Krytox 205g0.</p>

<h3>Switch Tactile &amp; Silent: Khấc phản hồi rõ nét hoặc triệt tiêu tiếng ồn</h3>
<p>Switch Tactile sở hữu một gờ lồi (tactile bump) trên chân stem. Khi nhấn qua điểm khoảng 0.5mm – 2.0mm, gờ này đẩy lá đồng bật nhẹ tạo cảm giác khấc phản hồi rõ rệt dưới đầu ngón tay, giúp người gõ văn bản hoặc lập trình viên cảm nhận chính xác thời điểm phím nhận tín hiệu mà không cần nhấn lút cán. Trong khi đó, dòng switch Silent (có thể là Silent Linear hoặc Silent Tactile) được đúc thêm hai miếng đệm silicone nhỏ ở vai trên và chân dưới của stem để hấp thụ hoàn toàn lực va chạm lên top/bottom housing, giảm độ ồn xuống mức tương đương bàn phím laptop văn phòng.</p>

<table>
<thead>
<tr><th>Nhóm Switch</th><th>Cảm giác nhấn</th><th>Độ ồn tự nhiên</th><th>Nhu cầu phù hợp nhất</th></tr>
</thead>
<tbody>
<tr><td><strong>Linear</strong></td><td>Trơn đều từ đầu tới đáy, không khấc</td><td>Trung bình – Vang sạch</td><td>Gaming tốc độ cao, gõ lướt nhẹ, thích âm thanh đều đặn</td></tr>
<tr><td><strong>Tactile</strong></td><td>Có khấc phản hồi rõ ở nửa đầu hành trình</td><td>Trung bình – Đanh rõ</td><td>Soạn thảo văn bản, lập trình, thích cảm giác nhấn dứt khoát</td></tr>
<tr><td><strong>Silent</strong></td><td>Êm, hành trình đáy có độ nệm silicone</td><td>Rất thấp (&lt; 40 dBA)</td><td>Văn phòng đông người, làm việc ban đêm, họp trực tuyến</td></tr>
</tbody>
</table>

<h2>2. Cách đọc lực lò xo &amp; chọn độ dài lò xo (Single-stage vs Long Spring)</h2>
<p>Rất nhiều người mới thường nhìn nhầm giữa hai thông số <strong>Actuation Force</strong> (lực tại điểm nhận phím ~2.0mm) và <strong>Bottom-out Force</strong> (lực khi nhấn chạm đáy 4.0mm). Một switch ghi 45g actuation thường có lực bottom-out rơi vào khoảng 55g–62g. Nếu bạn gõ văn bản liên tục 8 tiếng mỗi ngày, mức bottom-out lý tưởng nên nằm trong khoảng <strong>45g – 58g</strong> để tránh mỏi khớp ngón út và ngón áp út.</p>

<figure class="typee-guide-figure"><img src="/wp-content/themes/typee-child/assets/images/guides/ky-thuat-lube-switch-krytox-205g0-chuan-lab-inline-1.jpg" alt="Kỹ thuật viên TYPEE Lab phân loại stem, lò xo mạ vàng và switch film trên khay nhôm trước khi lắp ráp" loading="lazy" decoding="async" /><figcaption>Kiểm tra độ rơ giữa nắp trên và đáy switch trước khi quyết định có cần dán thêm Switch Film hay không.</figcaption></figure>

<h3>So sánh lò xo 15mm truyền thống và lò xo dài 20–22mm</h3>
<p>Bên cạnh cân nặng, chiều dài lò xo quyết định độ "nảy" khi trả phím. Lò xo ngắn 14–15mm (Single-stage) có lực khởi đầu nhẹ nhưng tăng lực mạnh ở cuối hành trình, tạo cảm giác nhấn nhẹ nhàng nhưng hồi chậm hơn một nhịp. Ngược lại, lò xo dài 20–22mm (Long Spring hoặc Double-stage) được nén sẵn nhiều hơn trong vỏ switch, giúp lực nhấn đầu hành trình căng đầy và đẩy ngón tay bật lên cực kỳ dứt khoát.</p>

<h2>3. Khi nào nên dán Switch Film và chọn chất liệu nào?</h2>
<p>Switch Film là một miếng đệm mỏng kích thước khoảng 0.125mm – 0.15mm đặt kẹp giữa nắp trên (top housing) và đáy (bottom housing) của switch. Tác dụng duy nhất nhưng cực kỳ giá trị của Switch Film là lấp đầy khe hở lắp ráp của khuôn đúc, giúp housing khít chặt, triệt tiêu tiếng rung lắc nhựa (wobble) và làm âm bottom-out trầm đục, chắc nịch hơn.</p>

<ul>
<li><strong>Nên dán Switch Film:</strong> Với các dòng switch có ngàm 4 chân truyền thống (như Cherry MX, Gateron Milky, JWK) sau khi bạn mở switch để lube — vì quá trình cạy ngàm thường làm nắp trên hơi giãn nhẹ.</li>
<li><strong>Không cần hoặc không thể dán:</strong> Các dòng switch khuôn mới khít sẵn (như HMX, BSUN thế hệ mới) hoặc switch dùng ngàm hộp (Kailh BOX); cố ép film vào switch đã quá khít sẽ làm cong chân ngàm hoặc kẹt stem.</li>
<li><strong>Chọn chất liệu film:</strong> Film <strong>Polycarbonate (PC)</strong> cứng cáp cho âm đanh sáng; film <strong>Deskeys / Poron</strong> mềm dẻo có độ nén tốt giúp làm ấm dải âm trầm và dễ đóng nắp hơn cho người mới.</li>
</ul>

<blockquote><p><strong>Mẹo thực chiến từ TYPEE Lab:</strong> Đừng vội mua cùng lúc 90–110 switch khi bạn chưa chắc chắn về độ nặng lò xo. Hãy đặt trước 1 pack nhỏ 10 switch hoặc thử trực tiếp bộ switch tester tại showroom để gõ thử trên cả cụm phím chữ lẫn phím dài (Spacebar/Shift) — thường phím Spacebar nên dùng lò xo nặng hơn các phím chữ khoảng 5g–10g để tránh bị đúp chữ khi đặt ngón cái nghỉ.</p></blockquote>
HTML
		),
		array(
			'slug'             => 'so-sanh-keycap-cherry-oem-sa-pbt-dyesub-va-abs-doubleshot',
			'title'            => 'So Sánh Profile Keycap Cherry, OEM, SA & Chất Liệu PBT Dyesub Với ABS Doubleshot Về Âm Học',
			'excerpt'          => 'Phân tích khác biệt về độ cao từng hàng phím của profile Cherry, OEM, SA, lỗi cấn mạch xuôi North-facing PCB và ảnh hưởng của độ dày keycap 1.5mm lên chất âm Thock/Clack.',
			'author'           => 'Phạm Thị Lệ Quyên',
			'date'             => '2026-11-23 10:30:00',
			'cat_slug'         => 'foam-sound-test',
			'cat_name'         => 'Foam & Sound Test',
			'tags'             => array( 'Keycap PBT', 'Âm Học Thock & Clack', 'Chọn Kit Custom', 'Starter Build' ),
			'read_time'        => 9,
			'difficulty'       => 'Trung cấp',
			'related_products' => '2532,4243,2578',
			'cover_asset'      => 'guides/so-sanh-keycap-cherry-oem-sa-pbt-abs-cover.jpg',
			'cover_alt'        => 'So sánh mặt cắt các profile keycap Cherry, OEM, SA và chất liệu PBT Dyesub trên bàn phím cơ CNC',
			'content'          => <<<'HTML'
<p>Nhiều người chơi mới thường tập trung toàn bộ ngân sách vào kit nhôm và switch mà quên mất rằng keycap chính là bề mặt tiếp xúc trực tiếp với đầu ngón tay và đóng vai trò như "hộp cộng hưởng" khuếch đại âm thanh cuối cùng trước khi lọt vào tai bạn. Việc chọn đúng profile độ cao và chất liệu nhựa phù hợp sẽ thay đổi hoàn toàn trải nghiệm công thái học lẫn âm sắc tổng thể của chiếc bàn phím.</p>

<h2>1. Phân biệt độ cao &amp; góc nghiêng của Cherry, OEM và SA</h2>
<p>Thuật ngữ <strong>Profile keycap</strong> dùng để chỉ chiều cao và độ dốc nghiêng mặt trên của từng hàng phím (từ hàng số R1 đến hàng Spacebar R4). Khi nhìn nghiêng cạnh hông bàn phím, mỗi profile tạo thành một đường cong lõm khác nhau giúp đầu ngón tay với tới hàng phím xa mà không cần nhấc cổ tay.</p>

<h3>Cherry Profile: Chuẩn mực công thái học của giới custom</h3>
<p>Cherry là profile thấp, mặt phím hơi ôm nhẹ và khoảng cách chuyển tiếp giữa các hàng phím rất tự nhiên. Nhờ chiều cao vừa phải, bạn có thể gõ thoải mái nhiều giờ mà hầu như không bắt buộc phải kê thêm đệm cổ tay (wrist rest). Về âm học, khoang rỗng bên trong keycap Cherry khá gọn nên cho ra dải âm cân bằng, đanh sắc hoặc trầm gọn tùy vào độ dày thành nhựa.</p>

<h3>OEM &amp; SA Profile: Từ phổ thông cao ráo đến cổ điển âm trầm sâu</h3>
<p>OEM có hình dáng khá tương đồng với Cherry nhưng cao hơn khoảng 1.5mm – 2mm ở mỗi hàng; đây là profile mặc định trên hầu hết bàn phím cơ dựng sẵn (prebuilt). Trong khi đó, <strong>SA Profile</strong> sở hữu chiều cao vượt trội (hàng R1 cao gần 16.5mm) với bề mặt lõm sâu dạng chén ôm lấy đầu ngón tay. Khoang cộng hưởng rộng lớn bên trong keycap SA hoạt động như một loa trầm tự nhiên, biến tiếng gõ trở nên sâu, dày và mang âm sắc "thock" rất đặc trưng, nhưng thường đòi hỏi người dùng phải trang bị thêm kê tay gỗ hoặc resin để giữ cổ tay thẳng.</p>

<table>
<thead>
<tr><th>Profile</th><th>Chiều cao tổng thể</th><th>Bề mặt tiếp xúc</th><th>Đặc trưng âm học &amp; Gợi ý sử dụng</th></tr>
</thead>
<tbody>
<tr><td><strong>Cherry</strong></td><td>Thấp (~9.4mm hàng R3)</td><td>Vát trụ nhẹ</td><td>Âm gọn, sắc nét; chuẩn quốc dân cho mọi layout 65% – TKL</td></tr>
<tr><td><strong>OEM</strong></td><td>Trung bình (~11.5mm)</td><td>Vát trụ cao hơn Cherry</td><td>Âm hơi vang hơn Cherry; dễ làm quen khi chuyển từ phím phổ thông</td></tr>
<tr><td><strong>SA</strong></td><td>Rất cao (~16.5mm hàng R1)</td><td>Lõm tròn sâu (Spherical)</td><td>Âm trầm sâu, dày; hợp phím gõ chậm thư giãn, nên dùng kèm kê tay</td></tr>
</tbody>
</table>

<h2>2. Lưu ý lỗi cấn switch mạch xuôi (North-facing PCB) ở Cherry Profile</h2>
<p>Nếu chiếc kit bạn chọn sử dụng mạch PCB có bóng LED quay lên phía trên (North-facing — phổ biến ở nhiều mẫu kit gaming hoặc kit tầm trung) và bạn lắp keycap <strong>Cherry profile</strong> dày 1.5mm, hàng phím thứ 3 (hàng ASDFGHJKL) có thể xảy ra hiện tượng <em>interference</em>: mép trong của keycap chạm vào thành vát của vỏ switch trước khi stem chạm đáy, gây ra âm thanh lạch cạch khô cứng.</p>

<figure class="typee-guide-figure"><img src="/wp-content/themes/typee-child/assets/images/guides/huong-dan-chon-kit-switch-keycap-cho-newbie-inline-2.jpg" alt="Cận cảnh độ dày thành keycap PBT Dyesub 1.5mm và cách bố trí các hàng phím trên bàn phím cơ custom" loading="lazy" decoding="async" /><figcaption>Kiểm tra độ dày thành keycap (1.5mm) và chiều hướng LED trên PCB để tránh hiện tượng cấn hàng R3 khi dùng Cherry profile.</figcaption></figure>

<h3>Ba cách khắc phục triệt để khi dùng mạch North-facing</h3>
<ul>
<li><strong>Chọn switch hành trình ngắn (Long-pole stem):</strong> Các dòng switch có chân trụ dài khiến điểm chạm đáy dừng ở 3.4mm – 3.7mm thay vì 4.0mm sẽ tự động dừng lại trước khi thành keycap kịp chạm vào housing.</li>
<li><strong>Ưu tiên mạch ngược (South-facing PCB):</strong> Trên các mẫu kit custom chuyên dụng từ 65% trở lên, bóng LED được đặt quay xuống phía người dùng, loại bỏ hoàn toàn vấn đề cấn keycap Cherry với mọi loại switch.</li>
<li><strong>Chuyển sang profile OEM hoặc XDA/MDA:</strong> Do khoang bên trong cao hoặc mặt phẳng rộng hơn, các profile này không bao giờ chạm vào thành switch kể cả trên mạch North-facing.</li>
</ul>

<h2>3. PBT Dyesub vs ABS Doubleshot: Chất liệu nào cho âm hay và bền màu?</h2>
<p>Hai loại nhựa thống trị thị trường keycap hiện nay là <strong>PBT</strong> và <strong>ABS</strong>. Nhựa PBT có độ cứng cao, bề mặt nhám nhẹ khô ráo và cực kỳ kháng dầu mồ hôi tay — sau 1–2 năm sử dụng phím vẫn giữ nguyên độ lì mà không bị bóng loáng. Kết hợp với công nghệ in nhiệt thẩm thấu (Dyesub), ký tự thấm sâu vào nhựa nên không thể bong tróc, mang lại chất âm trầm đục và dịu tai.</p>

<p>Ngược lại, nhựa ABS (đặc biệt là <strong>ABS Doubleshot</strong> đúc hai lớp nhựa lồng vào nhau) lại cho độ tương phản màu sắc rực rỡ, sắc nét tuyệt đối ở các bộ keycap phối màu nổi bật. Về mặt âm học, ABS có mật độ vật liệu dẻo và vang hơn PBT, tạo ra tiếng gõ "clack" sáng, giòn và tách bạch từng nhịp phím trên các bộ kit nhôm sử dụng plate Alu hoặc FR4.</p>

<blockquote><p><strong>Mẹo thực chiến từ TYPEE Lab:</strong> Trước khi đặt mua một bộ keycap mới, đừng chỉ nhìn phối màu ảnh render mà hãy kiểm tra kỹ bảng <em>Kitting Diagram</em> của bộ keycap đó: đảm bảo có đủ nút <code>Shift phải 1.75U</code>, <code>Alt/Fn/Ctrl 1U</code> (nếu bạn dùng layout 65% hoặc 75%) và đúng kích thước thanh <code>Spacebar 6.25U</code> hay <code>7U</code> cho chiếc kit của mình.</p></blockquote>
HTML
		),
	);

	kses_remove_filters();

	foreach ( $new_guides as $g ) {
		$existing_post = get_page_by_path( $g['slug'], OBJECT, 'post' );
		if ( $existing_post instanceof WP_Post ) {
			update_post_meta( $existing_post->ID, '_typee_author_name', $g['author'] );
			update_post_meta( $existing_post->ID, '_typee_author_role', 'Biên tập viên / TYPEE Lab' );
			delete_post_meta( $existing_post->ID, '_typee_author_avatar' );
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_title'    => $g['title'],
				'post_name'     => $g['slug'],
				'post_excerpt'  => $g['excerpt'],
				'post_content'  => $g['content'],
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_author'   => 0,
				'post_date'     => $g['date'],
				'post_date_gmt' => get_gmt_from_date( $g['date'] ),
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			continue;
		}

		$term = get_term_by( 'slug', $g['cat_slug'], 'category' );
		if ( ! $term || is_wp_error( $term ) ) {
			$created = wp_insert_term( $g['cat_name'], 'category', array( 'slug' => $g['cat_slug'] ) );
			if ( ! is_wp_error( $created ) && isset( $created['term_id'] ) ) {
				wp_set_post_categories( $post_id, array( (int) $created['term_id'] ), false );
			}
		} else {
			wp_set_post_categories( $post_id, array( (int) $term->term_id ), false );
		}

		if ( ! empty( $g['tags'] ) ) {
			wp_set_post_tags( $post_id, $g['tags'], false );
		}

		update_post_meta( $post_id, '_typee_read_time', (int) $g['read_time'] );
		update_post_meta( $post_id, '_typee_difficulty', $g['difficulty'] );
		update_post_meta( $post_id, '_typee_author_name', $g['author'] );
		update_post_meta( $post_id, '_typee_author_role', 'Biên tập viên / TYPEE Lab' );
		update_post_meta( $post_id, '_typee_related_products', $g['related_products'] );

		$att_id = typee_guides_seed_create_cover_attachment( $post_id, $g['cover_asset'], $g['cover_alt'] );
		if ( $att_id > 0 ) {
			set_post_thumbnail( $post_id, $att_id );
		}
	}

	kses_init_filters();

	update_option( 'typee_guides_7_members_v1', '1', true );
	delete_transient( 'typee_guides_seeding' );
	wp_cache_flush();
}
add_action( 'init', 'typee_seed_seven_guide_authors', 30 );

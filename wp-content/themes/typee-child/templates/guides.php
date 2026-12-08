<?php
/**
 * Cẩm nang Modding & Hướng dẫn Newbie (Màn 15 – `/modding-guides/`).
 * Tham chiếu Figma: Node 82:4463 (TYPEE - Cẩm Nang Modding & Hướng Dẫn Newbie).
 *
 * Mọi thao tác lọc chuyên mục/cấp độ, tìm kiếm, sắp xếp và phân trang đều giữ nguyên
 * bên trong route `/modding-guides/` (không bao giờ rơi về `archive.php` của Flatsome).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$guides_base_url = function_exists( 'typee_url' ) ? typee_url( 'guides' ) : home_url( '/modding-guides/' );
$builder_url     = function_exists( 'typee_url' ) ? typee_url( 'builder' ) : home_url( '/builder/' );
$rma_url         = function_exists( 'typee_url' ) ? typee_url( 'rma_new' ) : home_url( '/rma/new-ticket/' );
$hotline         = function_exists( 'typee_copy' ) ? typee_copy( 'hotline' ) : '1900 8899';

// Đọc tham số lọc, tìm kiếm, sắp xếp và phân trang.
$current_topic = isset( $_GET['topic'] ) ? sanitize_title( wp_unslash( $_GET['topic'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$current_q     = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$current_sort  = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification
if ( ! in_array( $current_sort, array( 'newest', 'oldest', 'discussed', 'title' ), true ) ) {
	$current_sort = 'newest';
}

$paged = max( 1, (int) get_query_var( 'typee_paged' ) );
if ( $paged <= 1 && isset( $_GET['pg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	$paged = max( 1, absint( $_GET['pg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

// Helper tạo URL giữ nguyên trang `/modding-guides/` khi chuyển tab / sắp xếp / phân trang.
$build_guides_url = function ( $overrides = array() ) use ( $guides_base_url, $current_topic, $current_q, $current_sort ) {
	$state = array_merge(
		array(
			'topic' => $current_topic,
			'q'     => $current_q,
			'sort'  => $current_sort,
			'page'  => 1,
		),
		$overrides
	);

	$url = trailingslashit( $guides_base_url );
	if ( (int) $state['page'] > 1 ) {
		$url .= 'page/' . (int) $state['page'] . '/';
	}

	$args = array();
	if ( '' !== (string) $state['topic'] ) {
		$args['topic'] = (string) $state['topic'];
	}
	if ( '' !== (string) $state['q'] ) {
		$args['q'] = (string) $state['q'];
	}
	if ( '' !== (string) $state['sort'] && 'newest' !== $state['sort'] ) {
		$args['sort'] = (string) $state['sort'];
	}

	return ! empty( $args ) ? add_query_arg( $args, $url ) : $url;
};

// Lấy tổng số bài viết và danh sách chuyên mục hiện có trong WordPress.
$counts_obj  = wp_count_posts( 'post' );
$total_posts = isset( $counts_obj->publish ) ? (int) $counts_obj->publish : 0;

$raw_cats   = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'hide_empty' => false,
	)
);
$topic_tabs = array();
foreach ( $raw_cats as $c ) {
	// Ẩn chuyên mục "Chưa phân loại" nếu đã có các chuyên mục cẩm nang khác.
	if ( count( $raw_cats ) > 1 && in_array( $c->slug, array( 'uncategorized', 'chua-phan-loai' ), true ) && 0 === (int) $c->count ) {
		continue;
	}
	$topic_tabs[] = array(
		'slug'  => $c->slug,
		'name'  => $c->name,
		'count' => (int) $c->count,
	);
}

// Bài viết nổi bật (Featured Guide): ưu tiên bài ghim (sticky) hoặc bài mới nhất ở trang 1 khi không lọc/tìm kiếm.
$featured_post = null;
$exclude_ids   = array();
if ( 1 === $paged && '' === $current_topic && '' === $current_q ) {
	$sticky = get_option( 'sticky_posts' );
	if ( is_array( $sticky ) && ! empty( $sticky ) ) {
		$feat_q = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => array_map( 'absint', $sticky ),
				'posts_per_page'      => 1,
				'ignore_sticky_posts' => true,
			)
		);
		if ( $feat_q->have_posts() ) {
			$featured_post = $feat_q->posts[0];
		}
	}
	if ( ! $featured_post ) {
		$feat_q = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 1,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
			)
		);
		if ( $feat_q->have_posts() ) {
			$featured_post = $feat_q->posts[0];
		}
	}
	// Chỉ loại bài nổi bật khỏi lưới bên dưới khi có nhiều hơn 1 bài viết để lưới không bị trống.
	if ( $featured_post && $total_posts > 1 ) {
		$exclude_ids[] = (int) $featured_post->ID;
	}
}

// Truy vấn lưới bài viết chính (6 bài / trang – lưới 3 cột x 2 hàng theo Figma 82:4576).
$query_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 6,
	'paged'               => $paged,
	'ignore_sticky_posts' => true,
);

if ( ! empty( $exclude_ids ) ) {
	$query_args['post__not_in'] = $exclude_ids;
}
if ( '' !== $current_topic ) {
	$query_args['category_name'] = $current_topic;
}
if ( '' !== $current_q ) {
	$query_args['s'] = $current_q;
}

switch ( $current_sort ) {
	case 'oldest':
		$query_args['orderby'] = 'date';
		$query_args['order']   = 'ASC';
		break;
	case 'discussed':
		$query_args['orderby'] = 'comment_count';
		$query_args['order']   = 'DESC';
		break;
	case 'title':
		$query_args['orderby'] = 'title';
		$query_args['order']   = 'ASC';
		break;
	default:
		$query_args['orderby'] = 'date';
		$query_args['order']   = 'DESC';
		break;
}

$guides_query = new WP_Query( $query_args );
$max_pages    = max( 1, (int) $guides_query->max_num_pages );

get_header();
?>

<div class="typee-guides-page" data-node="82:4463">

	<!-- PHẦN 1: TOP NAVIGATION & HEADER CONTEXT AREA (Figma 82:4466) -->
	<section class="typee-guides-hero">
		<div class="ty-container typee-guides-hero__inner">

			<nav class="typee-guides-breadcrumb" aria-label="Breadcrumb">
				<ol class="typee-guides-breadcrumb__list">
					<li class="typee-guides-breadcrumb__item">
						<a class="typee-guides-breadcrumb__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
							<?php typee_the_icon( 'home_pin', 14 ); ?>
							<span>Trang chủ</span>
						</a>
					</li>
					<li class="typee-guides-breadcrumb__sep" aria-hidden="true">
						<?php typee_the_icon( 'chevron_right', 14 ); ?>
					</li>
					<li class="typee-guides-breadcrumb__item">
						<span class="typee-guides-breadcrumb__current" aria-current="page">Cẩm nang Modding &amp; Hướng dẫn Newbie</span>
					</li>
				</ol>
			</nav>

			<div class="typee-guides-hero__grid">
				<div class="typee-guides-hero__copy">
					<span class="typee-guides-eyebrow">
						<?php typee_the_icon( 'menu_book', 14 ); ?>
						<span>TYPEE LAB WIKI &amp; KNOWLEDGE BASE</span>
					</span>
					<h1 class="typee-guides-hero__title">Cẩm Nang Modding &amp; Hướng Dẫn Newbie</h1>
					<p class="typee-guides-hero__desc">
						Tổng hợp cẩm nang kỹ thuật cơ khí phím cơ, kiến thức chọn switch, hướng dẫn cân stab, lube switch chuẩn e-Sports và các mẹo build phím độc quyền từ kỹ thuật viên TYPEE Studio.
					</p>
				</div>

				<form class="typee-guides-search" method="get" action="<?php echo esc_url( $guides_base_url ); ?>" role="search" aria-label="Tìm kiếm bài viết cẩm nang">
					<?php if ( '' !== $current_topic ) : ?>
						<input type="hidden" name="topic" value="<?php echo esc_attr( $current_topic ); ?>">
					<?php endif; ?>
					<?php if ( '' !== $current_sort && 'newest' !== $current_sort ) : ?>
						<input type="hidden" name="sort" value="<?php echo esc_attr( $current_sort ); ?>">
					<?php endif; ?>
					<span class="typee-guides-search__icon" aria-hidden="true">
						<?php typee_the_icon( 'search', 16 ); ?>
					</span>
					<input
						type="search"
						name="q"
						class="typee-guides-search__input"
						value="<?php echo esc_attr( $current_q ); ?>"
						placeholder="Tìm kiếm bài viết, hướng dẫn cân wire, lube switch..."
						aria-label="Từ khóa bài viết cẩm nang"
					>
					<button type="submit" class="typee-guides-search__btn">Tìm</button>
				</form>
			</div>

		</div>
	</section>

	<!-- PHẦN 2: MAIN BODY CONTENT (Figma 82:4497) -->
	<div class="ty-container typee-guides-body">

		<?php if ( $featured_post ) : ?>
			<?php
			$f_link    = get_permalink( $featured_post );
			$f_cats    = get_the_category( $featured_post->ID );
			$f_cat     = $f_cats ? $f_cats[0]->name : 'Cẩm nang Modding';
			$f_tags    = get_the_tags( $featured_post->ID );
			$f_kicker  = $f_tags ? $f_tags[0]->name : 'TYPEE MODDING LAB';
			$f_date    = get_the_date( 'd/m/Y', $featured_post );
			$f_author  = function_exists( 'typee_guide_author_name' ) ? typee_guide_author_name( $featured_post ) : get_the_author_meta( 'display_name', (int) $featured_post->post_author );
			$f_excerpt = has_excerpt( $featured_post ) ? get_the_excerpt( $featured_post ) : wp_strip_all_tags( $featured_post->post_content );
			$f_mins    = (int) get_post_meta( $featured_post->ID, '_typee_read_time', true );
			if ( $f_mins <= 0 ) {
				$f_mins = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( $featured_post->post_content ) ) / 200 ) );
			}
			$f_views    = (int) get_post_meta( $featured_post->ID, '_typee_views', true );
			$f_comments = (int) get_comments_number( $featured_post->ID );
			?>
			<!-- BÀI VIẾT NỔI BẬT: 2-Column Hero Article Card (Figma 82:4498) -->
			<article class="typee-guides-featured">
				<div class="typee-guides-featured__grid">
					<a class="typee-guides-featured__media" href="<?php echo esc_url( $f_link ); ?>">
						<?php if ( has_post_thumbnail( $featured_post ) ) : ?>
							<?php echo get_the_post_thumbnail( $featured_post, 'large', array( 'class' => 'typee-guides-featured__img', 'loading' => 'eager', 'decoding' => 'async' ) ); ?>
						<?php else : ?>
							<span class="typee-guides-featured__placeholder" aria-hidden="true">
								<?php typee_the_icon( 'handyman', 44 ); ?>
								<strong>TYPEE MODDING LAB</strong>
								<span>Hướng dẫn kỹ thuật chuyên sâu từ KTV Studio</span>
							</span>
						<?php endif; ?>
						<span class="typee-guides-featured__gradient" aria-hidden="true"></span>
						<div class="typee-guides-featured__overlays">
							<span class="typee-guides-featured__hot">
								<?php typee_the_icon( 'star', 13 ); ?>
								<span>BÀI VIẾT NỔI BẬT</span>
							</span>
							<span class="typee-guides-featured__time">
								<?php typee_the_icon( 'schedule', 13 ); ?>
								<span><?php echo esc_html( sprintf( '%d phút đọc', $f_mins ) ); ?></span>
							</span>
						</div>
					</a>

					<div class="typee-guides-featured__content">
						<div class="typee-guides-featured__head">
							<div class="typee-guides-featured__tax">
								<span class="typee-guides-featured__cat"><?php echo esc_html( mb_strtoupper( $f_cat ) ); ?></span>
								<span class="typee-guides-featured__kicker"><?php echo esc_html( mb_strtoupper( $f_kicker ) ); ?></span>
							</div>

							<div class="typee-guides-featured__meta">
								<span><?php echo esc_html( $f_date ); ?></span>
								<span aria-hidden="true">•</span>
								<strong><?php echo esc_html( $f_author ? $f_author : 'TYPEE Lab' ); ?></strong>
							</div>

							<h2 class="typee-guides-featured__title">
								<a href="<?php echo esc_url( $f_link ); ?>"><?php echo esc_html( get_the_title( $featured_post ) ); ?></a>
							</h2>

							<p class="typee-guides-featured__excerpt">
								<?php echo esc_html( wp_trim_words( $f_excerpt, 34 ) ); ?>
							</p>
						</div>

						<div class="typee-guides-featured__foot">
							<div class="typee-guides-featured__stats">
								<?php if ( $f_views > 0 ) : ?>
									<span>
										<?php typee_the_icon( 'article', 15 ); ?>
										<span><?php echo esc_html( number_format_i18n( $f_views ) ); ?> lượt đọc</span>
									</span>
								<?php else : ?>
									<span>
										<?php typee_the_icon( 'verified', 15 ); ?>
										<span>Kiểm duyệt bởi KTV TYPEE</span>
									</span>
								<?php endif; ?>
								<span>
									<?php typee_the_icon( 'support_agent', 15 ); ?>
									<span><?php echo esc_html( sprintf( '%d bình luận hỏi đáp', $f_comments ) ); ?></span>
								</span>
							</div>

							<div class="typee-guides-featured__actions">
								<a class="typee-guides-featured__cta" href="<?php echo esc_url( $f_link ); ?>">
									<span>Đọc tiếp bài viết</span>
									<?php typee_the_icon( 'arrow_forward', 14 ); ?>
								</a>
								<button
									type="button"
									class="typee-guides-bookmark-btn"
									data-typee-guide-bookmark="<?php echo (int) $featured_post->ID; ?>"
									aria-pressed="false"
									aria-label="Lưu bài viết đọc sau"
									title="Lưu bài viết đọc sau"
								>
									<?php typee_the_icon( 'bookmark_add', 18 ); ?>
								</button>
							</div>
						</div>
					</div>
				</div>
			</article>
		<?php endif; ?>

		<!-- THANH LỌC CHỦ ĐỀ / CẤP ĐỘ & SẮP XẾP (Figma 82:4553) -->
		<section class="typee-guides-controls" aria-label="Lọc và sắp xếp bài viết">
			<div class="typee-guides-pills" role="navigation" aria-label="Chủ đề bài viết">
				<a
					class="typee-guides-pill<?php echo '' === $current_topic ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $build_guides_url( array( 'topic' => '', 'page' => 1 ) ) ); ?>"
					<?php echo '' === $current_topic ? 'aria-current="page"' : ''; ?>
				>
					<span>Tất cả (<?php echo (int) $total_posts; ?> bài)</span>
				</a>

				<?php foreach ( $topic_tabs as $tab ) : ?>
					<?php $is_active = ( $current_topic === $tab['slug'] ); ?>
					<a
						class="typee-guides-pill<?php echo $is_active ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( $build_guides_url( array( 'topic' => $tab['slug'], 'page' => 1 ) ) ); ?>"
						<?php echo $is_active ? 'aria-current="page"' : ''; ?>
					>
						<span><?php echo esc_html( $tab['name'] ); ?> (<?php echo (int) $tab['count']; ?>)</span>
					</a>
				<?php endforeach; ?>
			</div>

			<form class="typee-guides-sort" method="get" action="<?php echo esc_url( $guides_base_url ); ?>">
				<?php if ( '' !== $current_topic ) : ?>
					<input type="hidden" name="topic" value="<?php echo esc_attr( $current_topic ); ?>">
				<?php endif; ?>
				<?php if ( '' !== $current_q ) : ?>
					<input type="hidden" name="q" value="<?php echo esc_attr( $current_q ); ?>">
				<?php endif; ?>
				<label class="typee-guides-sort__label" for="typee-guides-sort-select">
					<?php typee_the_icon( 'sort', 15 ); ?>
					<span>Sắp xếp:</span>
				</label>
				<select id="typee-guides-sort-select" name="sort" class="typee-guides-sort__select" data-typee-guides-autosubmit>
					<option value="newest" <?php selected( $current_sort, 'newest' ); ?>>Mới nhất</option>
					<option value="oldest" <?php selected( $current_sort, 'oldest' ); ?>>Cũ nhất</option>
					<option value="discussed" <?php selected( $current_sort, 'discussed' ); ?>>Nhiều thảo luận nhất</option>
					<option value="title" <?php selected( $current_sort, 'title' ); ?>>Tên bài viết (A → Z)</option>
				</select>
			</form>
		</section>

		<?php if ( '' !== $current_q || '' !== $current_topic ) : ?>
			<div class="typee-guides-active-bar">
				<span class="typee-guides-active-bar__text">
					Đang hiển thị <strong><?php echo (int) $guides_query->found_posts; ?></strong> bài viết
					<?php if ( '' !== $current_q ) : ?>
						cho từ khóa <strong>“<?php echo esc_html( $current_q ); ?>”</strong>
					<?php endif; ?>
				</span>
				<a class="typee-guides-active-bar__clear" href="<?php echo esc_url( $guides_base_url ); ?>">Xóa bộ lọc</a>
			</div>
		<?php endif; ?>

		<!-- LƯỚI BÀI VIẾT 3 CỘT (Figma 82:4576) – Tái sử dụng template-parts/guides/card.php -->
		<?php if ( $guides_query->have_posts() ) : ?>
			<section class="typee-guides-grid" aria-label="Danh sách bài viết cẩm nang">
				<?php
				while ( $guides_query->have_posts() ) :
					$guides_query->the_post();
					get_template_part(
						'template-parts/guides/card',
						null,
						array(
							'post'    => get_post(),
							'variant' => 'guides',
						)
					);
				endwhile;
				wp_reset_postdata();
				?>
			</section>
		<?php else : ?>
			<section class="typee-guides-empty" aria-label="Không có bài viết">
				<div class="typee-guides-empty__icon" aria-hidden="true">
					<?php typee_the_icon( 'menu_book', 32 ); ?>
				</div>
				<h2 class="typee-guides-empty__title">
					<?php echo ( '' !== $current_q || '' !== $current_topic ) ? 'Không tìm thấy bài viết phù hợp' : 'Cẩm nang Modding đang được cập nhật'; ?>
				</h2>
				<p class="typee-guides-empty__desc">
					<?php
					if ( '' !== $current_q || '' !== $current_topic ) {
						echo 'Thử đổi từ khóa tìm kiếm hoặc chuyển về mục Tất cả để khám phá toàn bộ hướng dẫn từ TYPEE Lab.';
					} else {
						echo 'Các bài viết hướng dẫn chọn switch, lube switch và mod stabilizer từ kỹ thuật viên TYPEE sẽ sớm xuất hiện tại đây.';
					}
					?>
				</p>
				<div class="typee-guides-empty__actions">
					<?php if ( '' !== $current_q || '' !== $current_topic ) : ?>
						<a class="ty-btn ty-btn--primary" href="<?php echo esc_url( $guides_base_url ); ?>">Xem tất cả bài viết</a>
					<?php endif; ?>
					<a class="ty-btn ty-btn--soft" href="<?php echo esc_url( $builder_url ); ?>">Mở Custom Keyboard Builder</a>
				</div>
			</section>
		<?php endif; ?>

		<!-- PHÂN TRANG BÀI VIẾT (Figma 82:4673) -->
		<?php if ( $max_pages > 1 ) : ?>
			<nav class="typee-guides-pagination" aria-label="Phân trang bài viết cẩm nang">
				<?php if ( $paged > 1 ) : ?>
					<a class="typee-guides-page-btn typee-guides-page-btn--nav" href="<?php echo esc_url( $build_guides_url( array( 'page' => $paged - 1 ) ) ); ?>">
						<?php typee_the_icon( 'chevron_left', 16 ); ?>
						<span>Trước</span>
					</a>
				<?php else : ?>
					<span class="typee-guides-page-btn typee-guides-page-btn--nav is-disabled" aria-disabled="true">
						<?php typee_the_icon( 'chevron_left', 16 ); ?>
						<span>Trước</span>
					</span>
				<?php endif; ?>

				<div class="typee-guides-pagination__nums">
					<?php for ( $i = 1; $i <= $max_pages; $i++ ) : ?>
						<?php if ( $i === $paged ) : ?>
							<span class="typee-guides-page-btn typee-guides-page-btn--num is-active" aria-current="page"><?php echo (int) $i; ?></span>
						<?php else : ?>
							<a class="typee-guides-page-btn typee-guides-page-btn--num" href="<?php echo esc_url( $build_guides_url( array( 'page' => $i ) ) ); ?>"><?php echo (int) $i; ?></a>
						<?php endif; ?>
					<?php endfor; ?>
				</div>

				<?php if ( $paged < $max_pages ) : ?>
					<a class="typee-guides-page-btn typee-guides-page-btn--nav" href="<?php echo esc_url( $build_guides_url( array( 'page' => $paged + 1 ) ) ); ?>">
						<span>Sau</span>
						<?php typee_the_icon( 'chevron_right', 16 ); ?>
					</a>
				<?php else : ?>
					<span class="typee-guides-page-btn typee-guides-page-btn--nav is-disabled" aria-disabled="true">
						<span>Sau</span>
						<?php typee_the_icon( 'chevron_right', 16 ); ?>
					</span>
				<?php endif; ?>
			</nav>
		<?php endif; ?>

		<!-- TECHNICAL SUPPORT BANNER – Bottom Dark CTA (Figma 82:4694) -->
		<aside class="typee-guides-cta-banner" aria-label="Hỗ trợ kỹ thuật TYPEE Lab">
			<div class="typee-guides-cta-banner__grid">
				<div class="typee-guides-cta-banner__copy">
					<span class="typee-guides-cta-banner__eyebrow">
						<span class="typee-guides-cta-banner__dot" aria-hidden="true"></span>
						<span>TYPEE LAB ONSITE &amp; REMOTE SUPPORT</span>
					</span>
					<h2 class="typee-guides-cta-banner__title">Bạn Cần Hướng Dẫn Chi Tiết Cho Một Cây Phím Cụ Thể?</h2>
					<p class="typee-guides-cta-banner__desc">
						Đội ngũ KTV TYPEE Lab luôn sẵn sàng hỗ trợ bạn qua Hotline/Zalo Kỹ thuật hoặc trực tiếp tại Lab Đồng Nai &amp; TP.HCM. Hỗ trợ test switch mẫu, cân wire trực tiếp và hướng dẫn cấu hình VIA / QMK chi tiết.
					</p>
				</div>

				<div class="typee-guides-cta-banner__actions">
					<a class="typee-guides-cta-banner__btn typee-guides-cta-banner__btn--primary" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $hotline ) ); ?>">
						<?php typee_the_icon( 'support_agent', 18 ); ?>
						<span>Chat với Kỹ Thuật Viên Lab</span>
					</a>
					<a class="typee-guides-cta-banner__btn typee-guides-cta-banner__btn--ghost" href="<?php echo esc_url( $builder_url ); ?>">
						<?php typee_the_icon( 'build_circle', 16 ); ?>
						<span>Mở Custom Keyboard Builder</span>
					</a>
				</div>
			</div>
		</aside>

	</div>

</div>

<?php
get_footer();

<?php
/**
 * Chi tiết bài viết Cẩm nang Modding & Hướng dẫn Newbie (Màn 16 – `/modding-guides/{slug}/`).
 * Tham chiếu Figma: Node 82:8962 (Bố cục 70/30 Sticky TOC + Lab Picks + Related Articles).
 *
 * Chỉ áp dụng cho `post` (sản phẩm WooCommerce dùng `woocommerce/single-product.php`).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$guides_url  = function_exists( 'typee_url' ) ? typee_url( 'guides' ) : home_url( '/modding-guides/' );
$builder_url = function_exists( 'typee_url' ) ? typee_url( 'builder' ) : home_url( '/builder/' );
$rma_url     = function_exists( 'typee_url' ) ? typee_url( 'rma_new' ) : home_url( '/rma/new-ticket/' );
$hotline     = function_exists( 'typee_copy' ) ? typee_copy( 'hotline' ) : '1900 8899';

get_header();

while ( have_posts() ) :
	the_post();

	$post_id     = get_the_ID();
	$post_url    = get_permalink( $post_id );
	$cats        = get_the_category( $post_id );
	$primary_cat = $cats ? $cats[0] : null;
	$tags        = get_the_tags( $post_id );
	$first_tag   = ( is_array( $tags ) && ! empty( $tags ) ) ? $tags[0] : null;

	$date_str    = get_the_date( 'd/m/Y', $post_id );
	$mod_str     = get_the_modified_date( 'd/m/Y', $post_id );
	$author_id   = (int) get_the_author_meta( 'ID' );
	$author_name = get_the_author_meta( 'display_name' );
	$author_role = trim( (string) get_post_meta( $post_id, '_typee_author_role', true ) );
	if ( '' === $author_role ) {
		$author_role = 'Master Modder / TYPEE Lab';
	}

	// Thời gian đọc ước tính từ custom meta hoặc tự tính theo số từ.
	$mins = (int) get_post_meta( $post_id, '_typee_read_time', true );
	if ( $mins <= 0 ) {
		$mins = (int) get_post_meta( $post_id, 'read_time', true );
	}
	if ( $mins <= 0 ) {
		$mins = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
	}

	// Độ khó từ custom meta (Newbie / Trung bình / Nâng cao).
	$difficulty = trim( (string) get_post_meta( $post_id, '_typee_difficulty', true ) );
	if ( '' === $difficulty ) {
		$difficulty = trim( (string) get_post_meta( $post_id, 'difficulty', true ) );
	}
	if ( '' === $difficulty ) {
		$difficulty = 'Newbie & Modder';
	}

	$views_count   = (int) get_post_meta( $post_id, '_typee_views', true );
	$helpful_base  = max( 12, (int) get_post_meta( $post_id, '_typee_helpful_count', true ) );
	$thumb_caption = get_the_post_thumbnail_caption( $post_id );

	// Linh kiện gợi ý trong bài (Lab Picks): ưu tiên meta `_typee_related_products`, fallback 3 sản phẩm WooCommerce sẵn hàng.
	$lab_products = array();
	if ( function_exists( 'wc_get_product' ) ) {
		$meta_pids = get_post_meta( $post_id, '_typee_related_products', true );
		if ( is_string( $meta_pids ) && '' !== trim( $meta_pids ) ) {
			$meta_pids = array_filter( array_map( 'absint', explode( ',', $meta_pids ) ) );
		}
		if ( is_array( $meta_pids ) && ! empty( $meta_pids ) ) {
			foreach ( array_slice( $meta_pids, 0, 3 ) as $pid ) {
				$prod = wc_get_product( $pid );
				if ( $prod && 'publish' === $prod->get_status() ) {
					$lab_products[] = $prod;
				}
			}
		}
		if ( empty( $lab_products ) && function_exists( 'wc_get_products' ) ) {
			$lab_products = wc_get_products(
				array(
					'status'       => 'publish',
					'stock_status' => 'instock',
					'limit'        => 3,
					'orderby'      => 'date',
					'order'        => 'DESC',
				)
			);
		}
	}

	// Bài viết liên quan (ưu tiên cùng chuyên mục, fallback mới nhất).
	$related_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $post_id ),
		'ignore_sticky_posts' => true,
	);
	if ( $primary_cat ) {
		$related_args['cat'] = (int) $primary_cat->term_id;
	}
	$related_q = new WP_Query( $related_args );
	if ( ! $related_q->have_posts() && $primary_cat ) {
		unset( $related_args['cat'] );
		$related_q = new WP_Query( $related_args );
	}
	?>

	<div class="typee-guide-detail-page" data-node="82:8962" data-typee-guide-detail-root>

		<!-- PHẦN 1: ARTICLE HEADER & HERO SECTION (Figma 82:8965) -->
		<header class="typee-guide-detail-hero">
			<div class="ty-container typee-guide-detail-hero__inner">

				<!-- Breadcrumb đầy đủ: Trang chủ > Cẩm nang Modding > Chuyên mục > Tên bài viết -->
				<nav class="typee-guide-detail-breadcrumb" aria-label="Breadcrumb">
					<ol class="typee-guide-detail-breadcrumb__list">
						<li class="typee-guide-detail-breadcrumb__item">
							<a class="typee-guide-detail-breadcrumb__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
								<?php typee_the_icon( 'home_pin', 14 ); ?>
								<span>Trang chủ</span>
							</a>
						</li>
						<li class="typee-guide-detail-breadcrumb__sep" aria-hidden="true">
							<?php typee_the_icon( 'chevron_right', 14 ); ?>
						</li>
						<li class="typee-guide-detail-breadcrumb__item">
							<a class="typee-guide-detail-breadcrumb__link" href="<?php echo esc_url( $guides_url ); ?>">Cẩm nang Modding</a>
						</li>
						<?php if ( $primary_cat ) : ?>
							<li class="typee-guide-detail-breadcrumb__sep" aria-hidden="true">
								<?php typee_the_icon( 'chevron_right', 14 ); ?>
							</li>
							<li class="typee-guide-detail-breadcrumb__item">
								<a class="typee-guide-detail-breadcrumb__link" href="<?php echo esc_url( add_query_arg( 'topic', $primary_cat->slug, $guides_url ) ); ?>">
									<?php echo esc_html( $primary_cat->name ); ?>
								</a>
							</li>
						<?php endif; ?>
						<li class="typee-guide-detail-breadcrumb__sep" aria-hidden="true">
							<?php typee_the_icon( 'chevron_right', 14 ); ?>
						</li>
						<li class="typee-guide-detail-breadcrumb__item">
							<span class="typee-guide-detail-breadcrumb__current" aria-current="page"><?php echo esc_html( wp_trim_words( get_the_title(), 9 ) ); ?></span>
						</li>
					</ol>
				</nav>

				<!-- Badges: Chuyên mục + Độ khó & Thời gian đọc + Tag -->
				<div class="typee-guide-detail-badges">
					<?php if ( $primary_cat ) : ?>
						<a class="typee-guide-detail-badge typee-guide-detail-badge--cat" href="<?php echo esc_url( add_query_arg( 'topic', $primary_cat->slug, $guides_url ) ); ?>">
							<span class="typee-guide-detail-badge__dot" aria-hidden="true"></span>
							<span><?php echo esc_html( mb_strtoupper( $primary_cat->name ) ); ?></span>
						</a>
					<?php endif; ?>

					<span class="typee-guide-detail-badge typee-guide-detail-badge--level">
						<?php typee_the_icon( 'tune', 14 ); ?>
						<span>ĐỘ KHÓ: <?php echo esc_html( mb_strtoupper( $difficulty ) ); ?> // <?php echo (int) $mins; ?> PHÚT ĐỌC</span>
					</span>

					<?php if ( $first_tag ) : ?>
						<a class="typee-guide-detail-badge typee-guide-detail-badge--tag" href="<?php echo esc_url( add_query_arg( 'q', $first_tag->name, $guides_url ) ); ?>">
							<?php typee_the_icon( 'keyboard', 13 ); ?>
							<span><?php echo esc_html( mb_strtoupper( $first_tag->name ) ); ?></span>
						</a>
					<?php endif; ?>
				</div>

				<!-- H1 Headline -->
				<h1 class="typee-guide-detail-title"><?php the_title(); ?></h1>

				<!-- Author Metadata & Social Interaction Bar (Figma 82:8998) -->
				<div class="typee-guide-detail-meta-bar">
					<div class="typee-guide-detail-author">
						<div class="typee-guide-detail-author__avatar">
							<?php
							echo get_avatar(
								$author_id,
								96,
								'',
								$author_name,
								array( 'class' => 'typee-guide-detail-author__img' )
							);
							?>
							<span class="typee-guide-detail-author__check" aria-hidden="true">✓</span>
						</div>
						<div class="typee-guide-detail-author__info">
							<div class="typee-guide-detail-author__top">
								<strong class="typee-guide-detail-author__name"><?php echo esc_html( $author_name ? $author_name : 'TYPEE Lab' ); ?></strong>
								<span class="typee-guide-detail-author__role"><?php echo esc_html( $author_role ); ?></span>
							</div>
							<div class="typee-guide-detail-author__sub">
								<span>
									<?php typee_the_icon( 'schedule', 13 ); ?>
									<span>Đăng: <?php echo esc_html( $date_str ); ?></span>
								</span>
								<?php if ( $mod_str !== $date_str ) : ?>
									<span aria-hidden="true">•</span>
									<span>Cập nhật: <?php echo esc_html( $mod_str ); ?></span>
								<?php endif; ?>
								<span aria-hidden="true">•</span>
								<span><?php echo esc_html( sprintf( '%d phút đọc', $mins ) ); ?></span>
								<?php if ( $views_count > 0 ) : ?>
									<span aria-hidden="true">•</span>
									<span><?php echo esc_html( number_format_i18n( $views_count ) ); ?> lượt xem</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="typee-guide-detail-actions">
						<button
							type="button"
							class="typee-guide-detail-action-btn"
							data-typee-guide-share="<?php echo esc_url( $post_url ); ?>"
							data-typee-guide-title="<?php echo esc_attr( get_the_title() ); ?>"
						>
							<?php typee_the_icon( 'share', 15 ); ?>
							<span data-typee-share-label>Chia sẻ</span>
						</button>

						<button
							type="button"
							class="typee-guide-detail-action-btn"
							data-typee-guide-copy="<?php echo esc_url( $post_url ); ?>"
						>
							<?php typee_the_icon( 'content_copy', 15 ); ?>
							<span data-typee-copy-label>Sao chép Link</span>
						</button>

						<button
							type="button"
							class="typee-guide-detail-action-btn typee-guide-detail-action-btn--icon"
							data-typee-guide-bookmark="<?php echo (int) $post_id; ?>"
							aria-pressed="false"
							aria-label="Lưu bài viết đọc sau"
							title="Lưu bài viết đọc sau"
						>
							<?php typee_the_icon( 'bookmark_add', 17 ); ?>
						</button>
					</div>
				</div>

				<!-- Hero Featured Image 16:9 (Figma 82:9042) -->
				<?php if ( has_post_thumbnail( $post_id ) ) : ?>
					<figure class="typee-guide-detail-cover">
						<?php the_post_thumbnail( 'full', array( 'class' => 'typee-guide-detail-cover__img', 'loading' => 'eager', 'decoding' => 'async' ) ); ?>
						<figcaption class="typee-guide-detail-cover__caption">
							<?php typee_the_icon( 'photo_camera', 15 ); ?>
							<span><?php echo esc_html( $thumb_caption ? $thumb_caption : get_the_title() ); ?></span>
						</figcaption>
					</figure>
				<?php endif; ?>

			</div>
		</header>

		<!-- PHẦN 2: MAIN 70/30 GRID CONTENT CONTAINER (Figma 82:9050) -->
		<section class="typee-guide-detail-body">
			<div class="ty-container typee-guide-detail-grid">

				<!-- CỘT TRÁI (70% – 8 Cols): Nội dung bài viết -->
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'typee-guide-detail-main' ); ?>>

					<?php if ( has_excerpt( $post_id ) ) : ?>
						<div class="typee-guide-detail-lead">
							<p><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>
						</div>
					<?php endif; ?>

					<div class="typee-guide-detail-prose" data-typee-guide-prose>
						<?php the_content(); ?>
					</div>

					<!-- End of Article Engagement Box (Figma 82:9230) -->
					<div class="typee-guide-detail-engage">
						<div class="typee-guide-detail-engage__copy">
							<h2>Bạn thấy hướng dẫn này hữu ích chứ?</h2>
							<p>Đánh giá giúp kỹ thuật viên TYPEE hoàn thiện các bài viết chuyên môn tiếp theo.</p>
						</div>
						<div class="typee-guide-detail-engage__btns">
							<button
								type="button"
								class="typee-guide-detail-engage__btn typee-guide-detail-engage__btn--primary"
								data-typee-guide-helpful="<?php echo (int) $post_id; ?>"
								data-base-count="<?php echo (int) $helpful_base; ?>"
								aria-pressed="false"
							>
								<?php typee_the_icon( 'verified', 16 ); ?>
								<span data-typee-helpful-label>Hữu ích (<?php echo (int) $helpful_base; ?>)</span>
							</button>
							<button
								type="button"
								class="typee-guide-detail-engage__btn typee-guide-detail-engage__btn--soft"
								data-typee-guide-bookmark="<?php echo (int) $post_id; ?>"
								aria-pressed="false"
							>
								<?php typee_the_icon( 'bookmark_add', 16 ); ?>
								<span data-typee-bookmark-label>Lưu lại</span>
							</button>
						</div>
					</div>

					<!-- Hashtags / Tags (Figma 82:9247) -->
					<?php if ( $tags ) : ?>
						<div class="typee-guide-detail-tags">
							<span class="typee-guide-detail-tags__label">CHỦ ĐỀ:</span>
							<div class="typee-guide-detail-tags__list">
								<?php foreach ( $tags as $tag ) : ?>
									<a class="typee-guide-detail-tag" href="<?php echo esc_url( add_query_arg( 'q', $tag->name, $guides_url ) ); ?>">
										#<?php echo esc_html( $tag->name ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<!-- Điều hướng Bài trước / Bài sau -->
					<nav class="typee-guide-detail-postnav" aria-label="Điều hướng bài viết">
						<a class="typee-guide-detail-postnav__back" href="<?php echo esc_url( $guides_url ); ?>">
							<?php typee_the_icon( 'arrow_back', 16 ); ?>
							<span>Quay lại danh sách Cẩm nang</span>
						</a>
						<div class="typee-guide-detail-postnav__grid">
							<?php
							$prev_post = get_previous_post();
							$next_post = get_next_post();
							if ( $prev_post ) :
								?>
								<a class="typee-guide-detail-postnav__card" href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>">
									<span class="typee-guide-detail-postnav__dir">← Bài trước</span>
									<strong><?php echo esc_html( wp_trim_words( get_the_title( $prev_post ), 9 ) ); ?></strong>
								</a>
							<?php endif; ?>
							<?php if ( $next_post ) : ?>
								<a class="typee-guide-detail-postnav__card typee-guide-detail-postnav__card--next" href="<?php echo esc_url( get_permalink( $next_post ) ); ?>">
									<span class="typee-guide-detail-postnav__dir">Bài tiếp theo →</span>
									<strong><?php echo esc_html( wp_trim_words( get_the_title( $next_post ), 9 ) ); ?></strong>
								</a>
							<?php endif; ?>
						</div>
					</nav>

					<?php if ( comments_open() || get_comments_number() ) : ?>
						<div class="typee-guide-detail-comments">
							<?php comments_template(); ?>
						</div>
					<?php endif; ?>

				</article>

				<!-- CỘT PHẢI (30% – 4 Cols): STICKY SIDEBAR (Figma 82:9260) -->
				<aside class="typee-guide-detail-sidebar" aria-label="Mục lục và linh kiện gợi ý">

					<!-- Box 1: Mục lục bài viết + Thanh tiến độ đọc (Figma 82:9261) -->
					<div class="typee-guide-detail-sidecard typee-guide-detail-toc" data-typee-guide-toc hidden>
						<div class="typee-guide-detail-sidecard__head">
							<span class="typee-guide-detail-sidecard__title-group">
								<?php typee_the_icon( 'toc', 17 ); ?>
								<h2>MỤC LỤC BÀI VIẾT</h2>
							</span>
							<span class="typee-guide-detail-toc__count" data-typee-guide-toc-count>0 Mục</span>
						</div>

						<div class="typee-guide-detail-progress" aria-hidden="true">
							<span class="typee-guide-detail-progress__fill" data-typee-guide-progress></span>
						</div>

						<nav class="typee-guide-detail-toc__nav" aria-label="Mục lục nội dung bài viết">
							<ol class="typee-guide-detail-toc__list" data-typee-guide-toc-list></ol>
						</nav>
					</div>

					<!-- Box 2: Linh kiện nhắc đến trong bài – Lab Picks (Figma 82:9292) -->
					<?php if ( ! empty( $lab_products ) ) : ?>
						<div class="typee-guide-detail-sidecard">
							<div class="typee-guide-detail-sidecard__head">
								<span class="typee-guide-detail-sidecard__title-group">
									<?php typee_the_icon( 'handyman', 16 ); ?>
									<h2>LINH KIỆN GỢI Ý</h2>
								</span>
								<span class="typee-guide-detail-lab-tag">Lab Picks</span>
							</div>

							<div class="typee-guide-detail-picks">
								<?php foreach ( $lab_products as $prod ) : ?>
									<?php
									$p_id    = $prod->get_id();
									$p_url   = get_permalink( $p_id );
									$p_img   = wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_thumbnail' );
									if ( ! $p_img && function_exists( 'wc_placeholder_img_src' ) ) {
										$p_img = wc_placeholder_img_src( 'woocommerce_thumbnail' );
									}
									$p_price = $prod->is_type( 'variable' ) ? (float) $prod->get_variation_price( 'min', true ) : (float) $prod->get_price();
									?>
									<div class="typee-guide-detail-pick">
										<a class="typee-guide-detail-pick__thumb" href="<?php echo esc_url( $p_url ); ?>">
											<img src="<?php echo esc_url( $p_img ); ?>" alt="<?php echo esc_attr( $prod->get_name() ); ?>" loading="lazy" decoding="async">
										</a>
										<div class="typee-guide-detail-pick__info">
											<a class="typee-guide-detail-pick__name" href="<?php echo esc_url( $p_url ); ?>">
												<?php echo esc_html( wp_trim_words( $prod->get_name(), 8 ) ); ?>
											</a>
											<div class="typee-guide-detail-pick__foot">
												<span class="typee-guide-detail-pick__price ty-mono">
													<?php echo esc_html( function_exists( 'typee_money' ) ? typee_money( $p_price ) : wp_strip_all_tags( wc_price( $p_price ) ) ); ?>
												</span>
												<a class="typee-guide-detail-pick__btn" href="<?php echo esc_url( $p_url ); ?>">Mua ngay</a>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<!-- Box 3: Workshop Support & Custom Builder Banner (Figma 82:9340) -->
					<div class="typee-guide-detail-sidecard typee-guide-detail-sidecard--tint">
						<div class="typee-guide-detail-workshop__head">
							<?php typee_the_icon( 'support_agent', 20 ); ?>
							<h3>Bạn cần hỗ trợ mod phím?</h3>
						</div>
						<p class="typee-guide-detail-workshop__desc">
							Gặp khó khăn khi nắn wire hoặc không có dụng cụ chuyên dụng? Hãy tự phối phím với Custom Builder hoặc đặt lịch kỹ thuật viên TYPEE Lab hỗ trợ tận tay.
						</p>
						<div class="typee-guide-detail-workshop__btns">
							<a class="typee-guide-detail-workshop__btn typee-guide-detail-workshop__btn--primary" href="<?php echo esc_url( $builder_url ); ?>">
								<?php typee_the_icon( 'build_circle', 16 ); ?>
								<span>Mở Custom Keyboard Builder</span>
							</a>
							<a class="typee-guide-detail-workshop__btn typee-guide-detail-workshop__btn--white" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $hotline ) ); ?>">
								<?php typee_the_icon( 'call', 15 ); ?>
								<span>Chat / Gọi KTV: <?php echo esc_html( $hotline ); ?></span>
							</a>
						</div>
					</div>

				</aside>
			</div>
		</section>

		<!-- PHẦN 3: BOTTOM SECTION – BÀI VIẾT LIÊN QUAN & LAB NEWSLETTER (Figma 82:9353) -->
		<section class="typee-guide-detail-bottom">
			<div class="ty-container typee-guide-detail-bottom__inner">

				<?php if ( $related_q->have_posts() ) : ?>
					<div class="typee-guide-detail-related">
						<div class="typee-guide-detail-related__head">
							<div>
								<span class="typee-guide-detail-related__eyebrow">KIẾN THỨC CHUYÊN SÂU</span>
								<h2 class="typee-guide-detail-related__title">Bài viết liên quan từ TYPEE Lab</h2>
							</div>
							<a class="typee-guide-detail-related__all" href="<?php echo esc_url( $guides_url ); ?>">
								<span>Xem tất cả cẩm nang</span>
								<?php typee_the_icon( 'arrow_forward', 14 ); ?>
							</a>
						</div>

						<div class="typee-guides-grid">
							<?php
							while ( $related_q->have_posts() ) :
								$related_q->the_post();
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
						</div>
					</div>
				<?php endif; ?>

				<!-- Newsletter Subscription Form (Figma 82:9416) -->
				<aside class="typee-guide-detail-newsletter" aria-label="Đăng ký nhận cẩm nang modding">
					<div class="typee-guide-detail-newsletter__copy">
						<span class="typee-guide-detail-newsletter__eyebrow">TYPEE LAB NEWSLETTER</span>
						<h3 class="typee-guide-detail-newsletter__title">Nhận cẩm nang modding độc quyền hàng tuần</h3>
						<p class="typee-guide-detail-newsletter__desc">
							Đăng ký để nhận các mẹo tinh chỉnh switch, phân tích âm học keycap và voucher ưu đãi phụ kiện lube sớm nhất từ đội ngũ kỹ thuật viên TYPEE.
						</p>
					</div>
					<form class="typee-guide-detail-newsletter__form" data-typee-guide-newsletter novalidate>
						<input
							type="email"
							class="typee-guide-detail-newsletter__input"
							placeholder="Nhập địa chỉ email của bạn..."
							aria-label="Địa chỉ email nhận bản tin"
							required
						>
						<button type="submit" class="typee-guide-detail-newsletter__btn">Đăng ký ngay</button>
						<span class="typee-guide-detail-newsletter__msg" data-typee-newsletter-msg hidden role="status" aria-live="polite"></span>
					</form>
				</aside>

			</div>
		</section>

	</div>

<?php
endwhile;

get_footer();

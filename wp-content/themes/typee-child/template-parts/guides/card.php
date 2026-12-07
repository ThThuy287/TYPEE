<?php
/**
 * Thẻ bài viết cẩm nang (dùng chung ở Trang chủ, /modding-guides/, Chi tiết bài viết & Tìm kiếm).
 * Tham chiếu Figma: Node 82:4577 (Article Card).
 *
 * @var array $args { post: WP_Post|int, variant?: string }
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$post_item = isset( $args['post'] ) ? get_post( $args['post'] ) : null;
if ( ! $post_item ) {
	return;
}

$variant = isset( $args['variant'] ) ? sanitize_key( (string) $args['variant'] ) : 'default';
$cats    = get_the_category( $post_item->ID );
$cat     = $cats ? $cats[0]->name : '';
$tags    = get_the_tags( $post_item->ID );
$kicker  = $tags ? $tags[0]->name : $cat;
$link    = get_permalink( $post_item );

// Hỗ trợ custom meta thời gian đọc (`_typee_read_time` / `read_time`) hoặc tự tính từ nội dung.
$meta_mins = (int) get_post_meta( $post_item->ID, '_typee_read_time', true );
if ( $meta_mins <= 0 ) {
	$meta_mins = (int) get_post_meta( $post_item->ID, 'read_time', true );
}
if ( $meta_mins <= 0 ) {
	$word_count = str_word_count( wp_strip_all_tags( $post_item->post_content ) );
	$meta_mins  = max( 1, (int) ceil( $word_count / 200 ) );
}

// Hỗ trợ custom meta cấp độ (`_typee_difficulty` / `difficulty`), vd: Newbie, Trung cấp, Nâng cao.
$difficulty = trim( (string) get_post_meta( $post_item->ID, '_typee_difficulty', true ) );
if ( '' === $difficulty ) {
	$difficulty = trim( (string) get_post_meta( $post_item->ID, 'difficulty', true ) );
}

$date_str    = get_the_date( 'd/m/Y', $post_item );
$author_name = function_exists( 'typee_guide_author_name' ) ? typee_guide_author_name( $post_item ) : get_the_author_meta( 'display_name', (int) $post_item->post_author );
$excerpt     = has_excerpt( $post_item ) ? get_the_excerpt( $post_item ) : wp_strip_all_tags( $post_item->post_content );
$card_cls    = 'ty-article' . ( 'guides' === $variant ? ' typee-guides-card' : '' );
?>
<article class="<?php echo esc_attr( $card_cls ); ?>">
	<a class="ty-article__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail( $post_item ) ) : ?>
			<?php echo get_the_post_thumbnail( $post_item, 'medium_large', array( 'class' => 'ty-article__img', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
		<?php else : ?>
			<span class="typee-guides-card__placeholder" aria-hidden="true">
				<?php typee_the_icon( 'menu_book', 32 ); ?>
				<span>TYPEE LAB WIKI</span>
			</span>
		<?php endif; ?>

		<?php if ( $cat ) : ?>
			<span class="ty-article__badge"><?php echo esc_html( $cat ); ?></span>
		<?php endif; ?>

		<?php if ( '' !== $difficulty ) : ?>
			<span class="typee-guides-card__level"><?php echo esc_html( $difficulty ); ?></span>
		<?php endif; ?>
	</a>

	<div class="ty-article__body">
		<?php if ( $kicker && 'guides' !== $variant ) : ?>
			<span class="ty-article__kicker"><?php echo esc_html( mb_strtoupper( $kicker ) ); ?></span>
		<?php endif; ?>
		<h3 class="ty-article__title">
			<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $post_item ) ); ?></a>
		</h3>
		<p class="ty-article__excerpt"><?php echo esc_html( wp_trim_words( $excerpt, 24 ) ); ?></p>
	</div>

	<div class="ty-article__foot">
		<?php if ( 'guides' === $variant ) : ?>
			<span class="ty-article__time typee-guides-card__meta">
				<?php echo esc_html( sprintf( '%s • %d phút đọc', $date_str, $meta_mins ) ); ?>
			</span>
			<span class="typee-guides-card__author">
				<?php echo esc_html( $author_name ? $author_name : 'TYPEE Lab' ); ?>
			</span>
		<?php else : ?>
			<a class="ty-article__link" href="<?php echo esc_url( $link ); ?>">Đọc hướng dẫn chi tiết <?php typee_the_icon( 'arrow_forward', 12 ); ?></a>
			<span class="ty-article__time"><?php echo esc_html( sprintf( '%s • %d phút đọc', $author_name ? $author_name : 'TYPEE Lab', $meta_mins ) ); ?></span>
		<?php endif; ?>
	</div>
</article>

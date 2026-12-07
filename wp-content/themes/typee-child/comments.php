<?php
/**
 * Khu vực Hỏi đáp & Bình luận kỹ thuật cho Cẩm nang Modding (`single.php`).
 * Đồng bộ ngôn ngữ thiết kế Kinetic Precision (tokens.css / content-single-product.php).
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}

if ( ! function_exists( 'typee_guide_comment_initials' ) ) {
	/**
	 * Lấy chữ cái viết tắt cho avatar bình luận (tái sử dụng typee_single_initials nếu đã nạp).
	 *
	 * @param string $name Tên tác giả.
	 * @return string
	 */
	function typee_guide_comment_initials( $name ) {
		if ( function_exists( 'typee_single_initials' ) ) {
			return typee_single_initials( $name );
		}
		$name  = trim( preg_replace( '/\(.*?\)/u', '', (string) $name ) );
		$parts = array_values( array_filter( preg_split( '/\s+/u', $name ) ) );
		if ( empty( $parts ) ) {
			return '?';
		}
		$first = mb_substr( $parts[0], 0, 1, 'UTF-8' );
		$last  = mb_substr( $parts[ count( $parts ) - 1 ], 0, 1, 'UTF-8' );
		return mb_strtoupper( $first . ( count( $parts ) > 1 ? $last : '' ), 'UTF-8' );
	}
}

if ( ! function_exists( 'typee_guide_comment_item' ) ) {
	/**
	 * Render một bình luận / phản hồi trong danh sách Hỏi đáp Cẩm nang.
	 *
	 * @param WP_Comment $comment Đối tượng bình luận.
	 * @param array      $args    Tham số wp_list_comments.
	 * @param int        $depth   Độ sâu phân cấp.
	 */
	function typee_guide_comment_item( $comment, $args, $depth ) {
		$cid      = (int) $comment->comment_ID;
		$author   = get_comment_author( $comment );
		$av_cls   = array( 'is-a', 'is-b', 'is-c' )[ $cid % 3 ];
		$is_staff = $comment->user_id && user_can( (int) $comment->user_id, 'edit_posts' );
		?>
		<li id="comment-<?php echo (int) $cid; ?>" <?php comment_class( 'typee-guide-comment__item' ); ?>>
			<article class="typee-guide-comment<?php echo $is_staff ? ' is-staff' : ''; ?>" id="div-comment-<?php echo (int) $cid; ?>">
				<header class="typee-guide-comment__head">
					<div class="typee-guide-comment__who">
						<span class="typee-guide-comment__avatar <?php echo esc_attr( $av_cls ); ?>" aria-hidden="true">
							<?php echo esc_html( typee_guide_comment_initials( $author ) ); ?>
						</span>
						<div class="typee-guide-comment__meta">
							<div class="typee-guide-comment__author-row">
								<strong class="typee-guide-comment__author"><?php echo esc_html( $author ); ?></strong>
								<?php if ( $is_staff ) : ?>
									<span class="typee-guide-comment__role">
										<?php typee_the_icon( 'verified', 12 ); ?>
										<span>KTV TYPEE Lab</span>
									</span>
								<?php endif; ?>
							</div>
							<time class="typee-guide-comment__date" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
								<?php echo esc_html( get_comment_date( 'd/m/Y', $comment ) . ' • ' . get_comment_time( 'H:i', false, true, $comment ) ); ?>
							</time>
						</div>
					</div>
					<?php
					comment_reply_link(
						array_merge(
							$args,
							array(
								'reply_text' => 'Trả lời',
								'depth'      => $depth,
								'max_depth'  => $args['max_depth'],
								'before'     => '<div class="typee-guide-comment__reply">',
								'after'      => '</div>',
							)
						),
						$comment
					);
					?>
				</header>

				<?php if ( '0' === (string) $comment->comment_approved ) : ?>
					<p class="typee-guide-comment__pending">Câu hỏi / bình luận của bạn đang chờ kiểm duyệt.</p>
				<?php endif; ?>

				<div class="typee-guide-comment__body">
					<?php echo wp_kses_post( wpautop( get_comment_text( $comment ) ) ); ?>
				</div>
			</article>
		<?php
	}
}

$comments_count = (int) get_comments_number();
?>

<div id="comments" class="typee-guide-comments">
	<div class="typee-guide-comments__head">
		<div class="typee-guide-comments__title-wrap">
			<span class="typee-guide-comments__eyebrow">THẢO LUẬN CÙNG KTV STUDIO</span>
			<h2 class="typee-guide-comments__title">Hỏi đáp &amp; Thảo luận kỹ thuật</h2>
			<p class="typee-guide-comments__desc">Gặp vướng mắc khi chọn linh kiện, lube switch hay cân chỉnh stab? Để lại câu hỏi để kỹ thuật viên TYPEE Lab giải đáp.</p>
		</div>
		<span class="typee-guide-comments__count">
			<?php echo esc_html( sprintf( '%d thảo luận', $comments_count ) ); ?>
		</span>
	</div>

	<?php if ( have_comments() ) : ?>
		<ol class="typee-guide-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'      => 'ol',
					'short_ping' => true,
					'max_depth'  => 3,
					'callback'   => 'typee_guide_comment_item',
				)
			);
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<nav class="typee-guide-comments__nav" aria-label="Phân trang bình luận">
				<?php
				the_comments_pagination(
					array(
						'prev_text' => '← Trước',
						'next_text' => 'Sau →',
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="typee-guide-comments__empty">
			<span class="typee-guide-comments__empty-icon" aria-hidden="true">
				<?php typee_the_icon( 'help', 20 ); ?>
			</span>
			<p>Chưa có câu hỏi thảo luận nào cho bài viết này. Hãy là người đầu tiên đặt câu hỏi bên dưới!</p>
		</div>
	<?php endif; ?>

	<?php if ( ! comments_open() && $comments_count > 0 ) : ?>
		<p class="typee-guide-comments__closed">Thảo luận cho bài viết này đã tạm đóng.</p>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<div class="typee-guide-comments__form-wrap">
			<?php
			$commenter    = wp_get_current_commenter();
			$req_attr     = get_option( 'require_name_email' ) ? ' required' : '';
			$req_mark     = get_option( 'require_name_email' ) ? ' <span class="required" aria-hidden="true">*</span>' : '';
			$current_user = wp_get_current_user();

			$fields = array(
				'author' => sprintf(
					'<div class="typee-guide-comments__field"><label for="author">Họ và tên%s</label><input id="author" name="author" type="text" class="ty-input" value="%s" size="30" maxlength="245" autocomplete="name" placeholder="Nhập họ và tên của bạn"%s /></div>',
					$req_mark,
					esc_attr( $commenter['comment_author'] ),
					$req_attr
				),
				'email'  => sprintf(
					'<div class="typee-guide-comments__field"><label for="email">Email%s <span class="typee-guide-comments__hint">(Bảo mật, không hiển thị công khai)</span></label><input id="email" name="email" type="email" class="ty-input" value="%s" size="30" maxlength="100" autocomplete="email" placeholder="email@domain.com"%s /></div>',
					$req_mark,
					esc_attr( $commenter['comment_author_email'] ),
					$req_attr
				),
			);

			if ( has_action( 'set_comment_cookies', 'wp_set_comment_cookies' ) && get_option( 'show_comments_cookies_opt_in' ) ) {
				$consent           = empty( $commenter['comment_author_email'] ) ? '' : ' checked="checked"';
				$fields['cookies'] = sprintf(
					'<div class="typee-guide-comments__cookies-wrap"><label class="ty-check typee-guide-comments__cookies" for="wp-comment-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"%s /><span>Lưu tên và email trong trình duyệt này cho lần bình luận kế tiếp.</span></label></div>',
					$consent
				);
			}

			$logged_in_as = '';
			if ( is_user_logged_in() ) {
				$logged_in_as = sprintf(
					'<p class="typee-guide-comments__logged-in">Đang đăng nhập với tài khoản <strong>%s</strong> · <a href="%s">Đăng xuất</a></p>',
					esc_html( $current_user->display_name ),
					esc_url( wp_logout_url( get_permalink() ) )
				);
			}

			comment_form(
				array(
					'class_container'      => 'comment-respond typee-guide-comments__respond',
					'class_form'           => 'comment-form typee-guide-comments__form',
					'title_reply'          => 'Đặt câu hỏi hoặc chia sẻ kinh nghiệm',
					'title_reply_before'   => '<h3 id="reply-title" class="typee-guide-comments__form-title">',
					'title_reply_after'    => '</h3>',
					'title_reply_to'       => 'Phản hồi cho %s',
					'cancel_reply_before'  => ' <span class="typee-guide-comments__cancel">',
					'cancel_reply_after'   => '</span>',
					'cancel_reply_link'    => 'Hủy trả lời',
					'comment_notes_before' => '',
					'comment_notes_after'  => '',
					'logged_in_as'         => $logged_in_as,
					'fields'               => $fields,
					'comment_field'        => '<div class="typee-guide-comments__field typee-guide-comments__field--full"><label for="comment">Nội dung câu hỏi / bình luận <span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" class="ty-textarea" rows="4" maxlength="65525" placeholder="Chia sẻ cấu hình bạn đang dùng hoặc vấn đề kỹ thuật cần KTV hỗ trợ..." required></textarea></div>',
					'submit_field'         => '<div class="typee-guide-comments__submit-row">%1$s %2$s</div>',
					'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="ty-btn ty-btn--primary typee-guide-comments__submit">%4$s</button>',
					'label_submit'         => 'Gửi bình luận',
				)
			);
			?>
		</div>
	<?php endif; ?>
</div>

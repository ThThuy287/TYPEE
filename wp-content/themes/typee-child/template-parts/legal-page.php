<?php
/**
 * Khung trang pháp lý dùng chung (Điều khoản dịch vụ, Chính sách bảo mật) – tái dùng bố cục `.typee-warranty-*`.
 *
 * @param array $args { title, docref, updated, desc, sections: array<{id,label,paragraphs:string[]}> }
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$hotline = typee_copy( 'hotline' );
$sections = isset( $args['sections'] ) ? $args['sections'] : array();
?>
<div class="typee-warranty-page" data-typee-warranty-root>

	<section class="typee-warranty-subbar">
		<div class="ty-container typee-warranty-subbar__inner">
			<nav class="typee-warranty-breadcrumb" aria-label="Breadcrumb">
				<ol class="typee-warranty-breadcrumb__list">
					<li class="typee-warranty-breadcrumb__item"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></li>
					<li class="typee-warranty-breadcrumb__item"><span class="typee-warranty-breadcrumb__current" aria-current="page"><?php echo esc_html( $args['title'] ); ?></span></li>
				</ol>
			</nav>
			<span class="typee-warranty-docref ty-mono"><span>Doc Ref: <?php echo esc_html( $args['docref'] ); ?></span></span>
		</div>
	</section>

	<section class="typee-warranty-hero">
		<div class="ty-container typee-warranty-hero__inner">
			<div class="typee-warranty-hero__copy">
				<div class="typee-warranty-hero__badges">
					<span class="typee-warranty-pill typee-warranty-pill--neutral"><span>Cập nhật lần cuối: <?php echo esc_html( $args['updated'] ); ?></span></span>
				</div>
				<h1 class="typee-warranty-hero__title"><?php echo esc_html( $args['title'] ); ?></h1>
				<p class="typee-warranty-hero__desc"><?php echo esc_html( $args['desc'] ); ?></p>
			</div>
		</div>
	</section>

	<div class="ty-container typee-warranty-body">
		<div class="typee-warranty-layout">
			<aside class="typee-warranty-sidebar" aria-label="Mục lục">
				<div class="typee-warranty-toc">
					<div class="typee-warranty-toc__head"><h2>Mục lục nhanh</h2><?php typee_the_icon( 'toc', 18 ); ?></div>
					<nav class="typee-warranty-toc__nav" aria-label="Điều hướng đề mục">
						<?php foreach ( $sections as $idx => $sec ) : ?>
							<a class="typee-warranty-toc__link<?php echo 0 === $idx ? ' is-active' : ''; ?>" href="#<?php echo esc_attr( $sec['id'] ); ?>" data-typee-warranty-toc-link="<?php echo esc_attr( $sec['id'] ); ?>">
								<span><?php echo esc_html( $sec['label'] ); ?></span>
								<?php typee_the_icon( 'chevron_right', 14, 'typee-warranty-toc__arrow' ); ?>
							</a>
						<?php endforeach; ?>
					</nav>
				</div>
				<div class="typee-warranty-helpdesk">
					<div class="typee-warranty-helpdesk__head"><?php typee_the_icon( 'support_agent', 20 ); ?><h3>Cần hỗ trợ?</h3></div>
					<div class="typee-warranty-helpdesk__box">
						<div>
							<span class="typee-warranty-helpdesk__label">HOTLINE</span>
							<strong class="typee-warranty-helpdesk__num ty-mono"><?php echo esc_html( $hotline ); ?></strong>
						</div>
					</div>
				</div>
			</aside>

			<div class="typee-warranty-content">
				<?php foreach ( $sections as $idx => $sec ) : ?>
					<article id="<?php echo esc_attr( $sec['id'] ); ?>" class="typee-warranty-section" data-typee-warranty-section="<?php echo esc_attr( $sec['id'] ); ?>">
						<div class="typee-warranty-section__head">
							<span class="typee-warranty-section__tag">MỤC <?php echo esc_html( sprintf( '%02d', $idx + 1 ) ); ?></span>
							<h2 class="typee-warranty-section__title"><?php echo esc_html( $sec['title'] ); ?></h2>
						</div>
						<?php foreach ( $sec['paragraphs'] as $para ) : ?>
							<p class="typee-warranty-section__lead"><?php echo esc_html( $para ); ?></p>
						<?php endforeach; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</div>

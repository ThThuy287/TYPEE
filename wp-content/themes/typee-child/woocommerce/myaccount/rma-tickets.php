<?php
/**
 * Yêu cầu bảo hành & e-RMA – Danh sách phiếu bảo hành và tiến trình xử lý.
 *
 * @package typee-child
 */

defined( 'ABSPATH' ) || exit;

$rma_new_url  = function_exists( 'typee_url' ) ? typee_url( 'rma_new' ) : home_url( '/rma/new-ticket/' );
$tracking_url = function_exists( 'typee_url' ) ? typee_url( 'tracking' ) : home_url( '/tra-cuu-don-hang/' );
$tickets      = function_exists( 'typee_account_get_user_rma_tickets' ) ? typee_account_get_user_rma_tickets() : array();

$rma_steps = array(
	1 => 'Đã tiếp nhận',
	2 => 'Kiểm định KCS',
	3 => 'Sửa chữa / Đổi mới',
	4 => 'Hoàn tất & Trả hàng',
);

$step_notes = array(
	'pending'    => 'Phiếu bảo hành đã được hệ thống tiếp nhận. Kỹ thuật viên TYPEE Lab sẽ liên hệ xác nhận trong vòng 2 giờ làm việc.',
	'inspecting' => 'Sản phẩm đang được kiểm định KCS (mạch PCB, socket hotswap, pin & switch) tại TYPEE Modding Lab.',
	'repairing'  => 'Kỹ thuật viên đang tiến hành sửa chữa, thay thế linh kiện hoặc chuẩn bị sản phẩm đổi mới cho bạn.',
	'completed'  => 'Yêu cầu bảo hành đã hoàn tất và bàn giao trả hàng thành công.',
	'rejected'   => 'Phiếu bảo hành chưa đáp ứng điều kiện áp dụng. Vui lòng xem ghi chú từ KTV Lab bên dưới.',
);
?>

<div class="typee-account-rma">
	<div class="typee-account-card">
		<div class="typee-account-section-head">
			<div>
				<span class="typee-account-eyebrow">TYPEE MODDING LAB • E-RMA</span>
				<div class="typee-account-title-row">
					<h1 class="typee-account-page-title">Yêu cầu bảo hành &amp; e-RMA</h1>
					<span class="typee-account-count-pill ty-mono"><?php echo (int) count( $tickets ); ?> phiếu</span>
				</div>
				<p class="typee-account-page-sub">Theo dõi trực tiếp tiến trình tiếp nhận, kiểm định KCS và sửa chữa PCB cho các phiếu bảo hành điện tử của bạn.</p>
			</div>

			<div class="typee-account-rma__head-actions">
				<a class="ty-btn ty-btn--primary" href="<?php echo esc_url( $rma_new_url ); ?>">
					<?php typee_the_icon( 'add_circle', 18 ); ?>
					<span>Gửi yêu cầu e-RMA mới</span>
				</a>
				<a class="ty-btn ty-btn--soft" href="<?php echo esc_url( $tracking_url ); ?>">
					<span>Tra cứu mã e-RMA</span>
				</a>
			</div>
		</div>
	</div>

	<?php if ( empty( $tickets ) ) : ?>
		<div class="typee-account-card typee-account-empty-state">
			<div class="typee-account-empty-state__icon" aria-hidden="true">
				<?php typee_the_icon( 'verified_user', 32 ); ?>
			</div>
			<h2 class="typee-account-empty-state__title">Bạn chưa có phiếu bảo hành e-RMA nào</h2>
			<p class="typee-account-empty-state__desc">Mọi sản phẩm bàn phím, Kit CNC và linh kiện mua tại TYPEE đều được kích hoạt bảo hành điện tử 12 tháng theo mã đơn hàng.</p>
			<div class="typee-account-empty-state__actions">
				<a class="ty-btn ty-btn--primary" href="<?php echo esc_url( $rma_new_url ); ?>">Gửi yêu cầu e-RMA mới</a>
				<a class="ty-btn ty-btn--soft" href="<?php echo esc_url( $tracking_url ); ?>">Tra cứu mã e-RMA</a>
			</div>
		</div>
	<?php else : ?>
		<div class="typee-account-rma-list">
			<?php foreach ( $tickets as $ticket ) : ?>
				<?php
				$cur_step    = (int) $ticket['step'];
				$is_rejected = 'rejected' === $ticket['status'];
				$order_url   = ( $ticket['order_id'] && function_exists( 'wc_get_endpoint_url' ) )
					? wc_get_endpoint_url( 'view-order', $ticket['order_id'], wc_get_page_permalink( 'myaccount' ) )
					: '';
				$note_text   = isset( $step_notes[ $ticket['status'] ] ) ? $step_notes[ $ticket['status'] ] : '';
				?>
				<article class="typee-account-card typee-account-rma-card">
					<div class="typee-account-rma-card__head">
						<div class="typee-account-rma-card__meta">
							<span class="typee-account-rma-card__code ty-mono"><?php echo esc_html( $ticket['code'] ); ?></span>
							<span class="typee-account-badge typee-account-badge--<?php echo esc_attr( $ticket['status_tone'] ); ?>">
								<?php echo esc_html( $ticket['status_label'] ); ?>
							</span>
						</div>
						<span class="typee-account-rma-card__date">Gửi lúc <?php echo esc_html( $ticket['created_at'] ); ?></span>
					</div>

					<div class="typee-account-rma-card__body">
						<div class="typee-account-rma-card__info">
							<h2 class="typee-account-rma-card__product"><?php echo esc_html( $ticket['product_name'] ? $ticket['product_name'] : 'Sản phẩm bảo hành' ); ?></h2>
							<div class="typee-account-rma-card__tags">
								<?php if ( '' !== $ticket['order_code'] ) : ?>
									<span>Đơn hàng:
										<?php if ( $order_url ) : ?>
											<a class="typee-account-text-link ty-mono" href="<?php echo esc_url( $order_url ); ?>"><?php echo esc_html( $ticket['order_code'] ); ?></a>
										<?php else : ?>
											<strong class="ty-mono"><?php echo esc_html( $ticket['order_code'] ); ?></strong>
										<?php endif; ?>
									</span>
								<?php endif; ?>
								<?php if ( '' !== $ticket['issue_type'] ) : ?>
									<span>Phân loại lỗi: <strong><?php echo esc_html( $ticket['issue_type'] ); ?></strong></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $ticket['description'] ) : ?>
								<p class="typee-account-rma-card__desc"><?php echo esc_html( $ticket['description'] ); ?></p>
							<?php endif; ?>
						</div>

						<!-- Tiến trình xử lý phiếu bảo hành (4 bước) -->
						<div class="typee-account-order-stepper">
							<div class="typee-account-order-stepper__top">
								<span class="typee-account-order-stepper__eyebrow">
									<?php typee_the_icon( $is_rejected ? 'warning' : 'verified_user', 14 ); ?>
									<span>Tiến trình xử lý e-RMA</span>
								</span>
								<?php if ( '' !== $note_text ) : ?>
									<span class="typee-account-order-stepper__note"><?php echo esc_html( $note_text ); ?></span>
								<?php endif; ?>
							</div>

							<?php if ( ! $is_rejected ) : ?>
								<ol class="typee-account-order-stepper__bars typee-account-order-stepper__bars--4">
									<?php foreach ( $rma_steps as $idx => $label ) : ?>
										<?php
										$cls = 'typee-account-order-stepper__step';
										if ( $cur_step > $idx || ( 4 === $cur_step && 4 === $idx ) ) {
											$cls .= ' is-done';
										} elseif ( $cur_step === $idx ) {
											$cls .= ' is-current';
										}
										?>
										<li class="<?php echo esc_attr( $cls ); ?>">
											<span class="typee-account-order-stepper__bar" aria-hidden="true"></span>
											<span class="typee-account-order-stepper__label"><?php echo esc_html( $idx . '. ' . $label ); ?></span>
										</li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $ticket['admin_note'] ) : ?>
							<div class="typee-account-rma-card__lab-note">
								<strong>Phản hồi từ KTV TYPEE Lab:</strong>
								<span><?php echo esc_html( $ticket['admin_note'] ); ?></span>
							</div>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

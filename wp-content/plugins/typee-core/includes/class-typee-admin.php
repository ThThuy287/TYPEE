<?php
/**
 * Trang quản trị TYPEE Studio: luật tương thích động (IF-THEN), thuộc tính EAV, kho 4 trạng thái.
 * (FR-006, UC-ADM-01, UC-ADM-02, UC-ADM-04)
 *
 * @package typee-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TYPEE_Admin {

	const NONCE = 'typee_admin_action';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_typee_admin_action', array( __CLASS__, 'handle' ) );
	}

	public static function menu() {
		add_menu_page( 'TYPEE Studio', 'TYPEE Studio', 'manage_options', 'typee-studio', array( __CLASS__, 'render' ), 'dashicons-keyboard', 55 );
	}

	private static function groups() {
		return array( 'kit' => 'Kit', 'switch' => 'Switch', 'keycap' => 'Keycap' );
	}

	private static function ops() {
		return array( 'contains' => 'chứa', 'not_contains' => 'không chứa', 'equals' => 'bằng', 'not_equals' => 'khác' );
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không đủ quyền.', 403 );
		}
		check_admin_referer( self::NONCE );
		global $wpdb;
		$rt = TYPEE_Addon_DB::table( 'compatibility_rule' );
		$ct = TYPEE_Addon_DB::table( 'compatibility_rule_condition' );
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$id = isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0;
		$msg = 'ok';

		if ( 'toggle_rule' === $op && $id ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $rt SET is_active = 1 - is_active WHERE rule_id = %d", $id ) ); // phpcs:ignore WordPress.DB
		} elseif ( 'update_rule' === $op && $id ) {
			$sev = ( isset( $_POST['severity'] ) && 'warning' === $_POST['severity'] ) ? 'warning' : 'error';
			$wpdb->update( $rt, array( 'severity' => $sev, 'error_message' => sanitize_textarea_field( wp_unslash( $_POST['error_message'] ?? '' ) ) ), array( 'rule_id' => $id ) ); // phpcs:ignore WordPress.DB
		} elseif ( 'delete_rule' === $op && $id ) {
			$code = (string) $wpdb->get_var( $wpdb->prepare( "SELECT rule_code FROM $rt WHERE rule_id = %d", $id ) ); // phpcs:ignore WordPress.DB
			if ( in_array( $code, TYPEE_Addon_DB::SYSTEM_RULES, true ) ) {
				$msg = 'system';
			} else {
				$wpdb->delete( $ct, array( 'rule_id' => $id ) ); // phpcs:ignore WordPress.DB
				$wpdb->delete( $rt, array( 'rule_id' => $id ) ); // phpcs:ignore WordPress.DB
			}
		} elseif ( 'add_rule' === $op ) {
			$name = sanitize_text_field( wp_unslash( $_POST['rule_name'] ?? '' ) );
			$text = sanitize_textarea_field( wp_unslash( $_POST['error_message'] ?? '' ) );
			$conds = array();
			foreach ( array( 1, 2 ) as $n ) {
				$grp = sanitize_key( $_POST[ "c{$n}_group" ] ?? '' );
				$attr = sanitize_text_field( wp_unslash( $_POST[ "c{$n}_attr" ] ?? '' ) );
				$opr = sanitize_key( $_POST[ "c{$n}_op" ] ?? '' );
				$val = sanitize_text_field( wp_unslash( $_POST[ "c{$n}_val" ] ?? '' ) );
				if ( isset( self::groups()[ $grp ] ) && '' !== $attr && isset( self::ops()[ $opr ] ) && '' !== $val ) {
					$conds[] = array( $grp, $attr, $opr, $val );
				}
			}
			if ( '' === $name || '' === $text || ! $conds ) {
				$msg = 'invalid';
			} else {
				$wpdb->insert( $rt, array( // phpcs:ignore WordPress.DB
					'rule_code'     => 'CUSTOM_' . strtoupper( wp_generate_password( 8, false, false ) ),
					'rule_name'     => $name,
					'severity'      => ( isset( $_POST['severity'] ) && 'warning' === $_POST['severity'] ) ? 'warning' : 'error',
					'error_message' => $text,
					'is_active'     => 1,
					'priority'      => 20,
				) );
				$rid = (int) $wpdb->insert_id;
				foreach ( $conds as $c ) {
					$wpdb->insert( $ct, array( 'rule_id' => $rid, 'source_group' => $c[0], 'attribute_code' => $c[1], 'operator' => $c[2], 'compare_value' => $c[3] ) ); // phpcs:ignore WordPress.DB
				}
			}
		} elseif ( 'add_attr' === $op ) {
			$code  = sanitize_key( $_POST['attr_code'] ?? '' );
			$label = sanitize_text_field( wp_unslash( $_POST['attr_label'] ?? '' ) );
			$grp   = sanitize_key( $_POST['attr_group'] ?? 'kit' );
			if ( '' === $code || '' === $label || ! isset( self::groups()[ $grp ] ) ) {
				$msg = 'invalid';
			} else {
				$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . TYPEE_Addon_DB::table( 'eav_attribute' ) . ' (attribute_code, attribute_label, entity_group, sort_order) VALUES (%s,%s,%s,99)', $code, $label, $grp ) ); // phpcs:ignore WordPress.DB
			}
		}

		TYPEE_Addon_DB::bump_cache();
		wp_safe_redirect( add_query_arg( array( 'page' => 'typee-studio', 'typee_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function post_form( $op, $fields, $label, $class = 'button' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="action" value="typee_admin_action"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">';
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '<button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form> ';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$rules = $wpdb->get_results( 'SELECT * FROM ' . TYPEE_Addon_DB::table( 'compatibility_rule' ) . ' ORDER BY priority, rule_id', ARRAY_A ); // phpcs:ignore WordPress.DB
		$attrs = $wpdb->get_results( 'SELECT * FROM ' . TYPEE_Addon_DB::table( 'eav_attribute' ) . ' ORDER BY entity_group, sort_order', ARRAY_A ); // phpcs:ignore WordPress.DB

		$available = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID WHERE p.post_type='product' AND p.post_status='publish' AND l.stock_status='instock'" ); // phpcs:ignore WordPress.DB
		$held      = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . TYPEE_Addon_DB::table( 'inventory_hold' ) . " WHERE status='ACTIVE' AND expires_at > UTC_TIMESTAMP()" ); // phpcs:ignore WordPress.DB
		$sold      = function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( 'completed' ) : 0;
		$rma       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_rma_status' WHERE p.post_type='typee_warranty' AND m.meta_value IN ('pending','inspecting','repairing')" ); // phpcs:ignore WordPress.DB

		$notice = isset( $_GET['typee_msg'] ) ? sanitize_key( wp_unslash( $_GET['typee_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap">
			<h1>TYPEE Studio – Luật tương thích &amp; Kho</h1>
			<?php if ( 'ok' === $notice ) : ?><div class="notice notice-success"><p>Đã lưu thay đổi.</p></div><?php endif; ?>
			<?php if ( 'invalid' === $notice ) : ?><div class="notice notice-error"><p>Dữ liệu chưa hợp lệ, vui lòng điền đủ các ô bắt buộc.</p></div><?php endif; ?>
			<?php if ( 'system' === $notice ) : ?><div class="notice notice-warning"><p>Luật hệ thống chỉ bật/tắt được, không xóa.</p></div><?php endif; ?>

			<h2>Trạng thái kho (4 mức)</h2>
			<table class="widefat striped" style="max-width:720px"><tbody>
				<tr><td>Available – sản phẩm còn hàng</td><td><strong><?php echo (int) $available; ?></strong></td></tr>
				<tr><td>Held – đang giữ chỗ 15 phút</td><td><strong><?php echo (int) $held; ?></strong></td></tr>
				<tr><td>Sold – đơn đã hoàn thành</td><td><strong><?php echo (int) $sold; ?></strong></td></tr>
				<tr><td>Quarantine – phiếu e-RMA đang xử lý</td><td><strong><?php echo (int) $rma; ?></strong></td></tr>
			</tbody></table>

			<h2>Luật tương thích</h2>
			<table class="widefat striped"><thead><tr><th>Mã</th><th>Tên luật</th><th>Mức</th><th>Thông báo</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
			<?php foreach ( $rules as $r ) : ?>
				<?php $is_sys = in_array( $r['rule_code'], TYPEE_Addon_DB::SYSTEM_RULES, true ); ?>
				<tr>
					<td><code><?php echo esc_html( $r['rule_code'] ); ?></code></td>
					<td><?php echo esc_html( $r['rule_name'] ); ?></td>
					<td colspan="2">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( self::NONCE ); ?>
							<input type="hidden" name="action" value="typee_admin_action"><input type="hidden" name="op" value="update_rule"><input type="hidden" name="rule_id" value="<?php echo (int) $r['rule_id']; ?>">
							<select name="severity"><option value="error" <?php selected( $r['severity'], 'error' ); ?>>Chặn cứng</option><option value="warning" <?php selected( $r['severity'], 'warning' ); ?>>Cảnh báo</option></select>
							<input type="text" name="error_message" value="<?php echo esc_attr( $r['error_message'] ); ?>" class="large-text" style="width:70%">
							<button class="button">Lưu</button>
						</form>
					</td>
					<td><?php echo $r['is_active'] ? '<span style="color:#1a7f37">Đang bật</span>' : '<span style="color:#b32d2e">Đã tắt</span>'; ?></td>
					<td>
						<?php self::post_form( 'toggle_rule', array( 'rule_id' => $r['rule_id'] ), $r['is_active'] ? 'Tắt' : 'Bật' ); ?>
						<?php if ( ! $is_sys ) { self::post_form( 'delete_rule', array( 'rule_id' => $r['rule_id'] ), 'Xóa', 'button button-link-delete' ); } ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>

			<h3>Thêm luật IF-THEN mới</h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::NONCE ); ?>
				<input type="hidden" name="action" value="typee_admin_action"><input type="hidden" name="op" value="add_rule">
				<p><input type="text" name="rule_name" placeholder="Tên luật" class="regular-text" required>
				<select name="severity"><option value="error">Chặn cứng</option><option value="warning">Cảnh báo</option></select></p>
				<?php foreach ( array( 1, 2 ) as $n ) : ?>
					<p>
						<?php echo 1 === $n ? 'NẾU' : 'VÀ (tùy chọn)'; ?>
						<select name="c<?php echo (int) $n; ?>_group"><?php foreach ( self::groups() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select>
						<input type="text" name="c<?php echo (int) $n; ?>_attr" placeholder="mã thuộc tính (vd: pcb)" list="typee-attr-codes">
						<select name="c<?php echo (int) $n; ?>_op"><?php foreach ( self::ops() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select>
						<input type="text" name="c<?php echo (int) $n; ?>_val" placeholder="giá trị">
					</p>
				<?php endforeach; ?>
				<datalist id="typee-attr-codes"><?php foreach ( $attrs as $a ) { echo '<option value="' . esc_attr( $a['attribute_code'] ) . '">'; } ?></datalist>
				<p>THÌ hiển thị: <input type="text" name="error_message" class="large-text" placeholder="Thông báo cho khách" required></p>
				<p><button class="button button-primary">Thêm luật</button></p>
			</form>

			<h2>Thuộc tính EAV</h2>
			<table class="widefat striped" style="max-width:720px"><thead><tr><th>Mã</th><th>Nhãn</th><th>Nhóm</th></tr></thead><tbody>
			<?php foreach ( $attrs as $a ) : ?>
				<tr><td><code><?php echo esc_html( $a['attribute_code'] ); ?></code></td><td><?php echo esc_html( $a['attribute_label'] ); ?></td><td><?php echo esc_html( $a['entity_group'] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<?php wp_nonce_field( self::NONCE ); ?>
				<input type="hidden" name="action" value="typee_admin_action"><input type="hidden" name="op" value="add_attr">
				<input type="text" name="attr_code" placeholder="mã (vd: stabilizer)" required>
				<input type="text" name="attr_label" placeholder="Nhãn hiển thị" required>
				<select name="attr_group"><?php foreach ( self::groups() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select>
				<button class="button">Thêm thuộc tính</button>
			</form>
		</div>
		<?php
	}
}

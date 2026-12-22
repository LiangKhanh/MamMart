<?php
// S4: khách gửi yêu cầu sửa ngày sinh; quản trị duyệt/từ chối. Mỗi bé tối đa 1 yêu cầu chờ duyệt.

function mm_cp_last_request( $child_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mm_cp_t( 'dob_change_request' ) . ' WHERE child_id=%d ORDER BY request_id DESC LIMIT 1', $child_id ), ARRAY_A );
}

/** Ô "Yêu cầu sửa" trong bảng hồ sơ (My Account). */
function mm_cp_render_request_cell( $child ) {
	$r = mm_cp_last_request( $child['child_id'] );
	if ( $r && 'pending' === $r['status'] ) {
		$ts  = strtotime( $r['new_birth_date'] );
		$fmt = $ts ? date( 'd/m/Y', $ts ) : $r['new_birth_date'];
		echo '<span class="mm-cp-badge is-pending">Chờ duyệt: ' . esc_html( $fmt ) . '</span>';
		return;
	}
	if ( $r ) {
		$cls = 'approved' === $r['status'] ? 'is-approved' : 'is-rejected';
		$txt = 'approved' === $r['status'] ? 'Lần gần nhất: Đã duyệt' : 'Lần gần nhất: Bị từ chối';
		echo '<span class="mm-cp-badge ' . esc_attr( $cls ) . '">' . esc_html( $txt ) . '</span>';
	}
	$cur_dob = (string) $child['birth_date'];
	?>
	<details class="mm-cp-dob-toggle">
		<summary class="mm-cp-dob-trigger">Đổi ngày sinh</summary>
		<form method="post" class="mm-cp-dob-popover">
			<?php wp_nonce_field( 'mm_req_dob', '_mm_nonce' ); ?>
			<input type="hidden" name="mm_cp_action" value="request_dob">
			<input type="hidden" name="child_id" value="<?php echo (int) $child['child_id']; ?>">
			<label class="mm-cp-dob-label">
				<span>Chọn ngày sinh mới</span>
				<input type="date" name="new_birth_date" class="mm-date-input" value="<?php echo esc_attr( $cur_dob ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" onclick="this.showPicker && this.showPicker()" required>
			</label>
			<div class="mm-cp-dob-popover__actions">
				<button type="submit" class="button">Gửi yêu cầu</button>
			</div>
		</form>
	</details>
	<?php
}

add_action( 'template_redirect', function () {
	if ( empty( $_POST['mm_cp_action'] ) || 'request_dob' !== $_POST['mm_cp_action'] || ! function_exists( 'wc_add_notice' ) || ! is_user_logged_in() ) { return; }
	if ( ! isset( $_POST['_mm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mm_nonce'] ) ), 'mm_req_dob' ) ) { wc_add_notice( 'Phiên làm việc đã hết hạn.', 'error' ); return; }
	global $wpdb;
	$uid = get_current_user_id();
	$cid = (int) ( $_POST['child_id'] ?? 0 );
	$new = sanitize_text_field( wp_unslash( $_POST['new_birth_date'] ?? '' ) );
	$child = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . mm_cp_t( 'child_profile' ) . ' WHERE child_id=%d AND customer_id=%d', $cid, $uid ), ARRAY_A ); // chỉ hồ sơ của chính mình
	$v = mm_cp_validate_dob( $new );
	$msg = null;
	if ( ! $child ) { $msg = 'Không tìm thấy hồ sơ bé.'; }
	elseif ( 'ok' !== $v ) { $msg = array( 'missing' => 'Vui lòng nhập ngày sinh mới.', 'invalid' => 'Ngày sinh không hợp lệ.', 'future' => 'Ngày sinh không được ở tương lai.' )[ $v ]; }
	elseif ( $new === $child['birth_date'] ) { $msg = 'Ngày sinh mới trùng ngày sinh hiện tại.'; }
	else {
		$last = mm_cp_last_request( $cid );
		if ( $last && 'pending' === $last['status'] ) { $msg = 'Đã có yêu cầu đang chờ duyệt.'; }
	}
	if ( $msg ) { wc_add_notice( $msg, 'error' ); return; }
	$wpdb->insert( mm_cp_t( 'dob_change_request' ), array( 'child_id' => $cid, 'old_birth_date' => $child['birth_date'], 'new_birth_date' => $new, 'status' => 'pending', 'requested_at' => current_time( 'mysql' ) ) );
	wc_add_notice( 'Đã gửi yêu cầu, vui lòng chờ quản trị viên duyệt.', 'success' );
	wp_safe_redirect( wc_get_account_endpoint_url( MM_CP_ENDPOINT ) ); exit;
} );

// ---- Quản trị ----
add_action( 'admin_menu', function () {
	add_menu_page( 'Yêu cầu sửa ngày sinh', 'Sửa ngày sinh bé', 'manage_woocommerce', 'mm-dob-requests', 'mm_cp_admin_page', 'dashicons-calendar-alt', 56 );
} );

function mm_cp_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT r.*, c.name, c.customer_id FROM ' . mm_cp_t( 'dob_change_request' ) . ' r JOIN ' . mm_cp_t( 'child_profile' ) . " c ON c.child_id=r.child_id WHERE r.status='pending' ORDER BY r.request_id", ARRAY_A );
	echo '<div class="wrap"><h1>Yêu cầu sửa ngày sinh</h1>';
	if ( ! empty( $_GET['mm_msg'] ) ) { echo '<div class="notice notice-info"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['mm_msg'] ) ) ) . '</p></div>'; }
	if ( ! $rows ) { echo '<p>Không có yêu cầu nào đang chờ.</p></div>'; return; }
	echo '<table class="widefat striped"><thead><tr><th>Bé</th><th>Tài khoản</th><th>Cũ</th><th>Mới</th><th>Gửi lúc</th><th>Xử lý</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( $r['name'] ) . '</td><td>#' . (int) $r['customer_id'] . '</td><td>' . esc_html( $r['old_birth_date'] ) . '</td><td>' . esc_html( $r['new_birth_date'] ) . '</td><td>' . esc_html( $r['requested_at'] ) . '</td><td>';
		foreach ( array( 'approve' => 'Duyệt', 'reject' => 'Từ chối' ) as $act => $label ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
			wp_nonce_field( 'mm_review_' . $r['request_id'] );
			echo '<input type="hidden" name="action" value="mm_cp_review"><input type="hidden" name="request_id" value="' . (int) $r['request_id'] . '"><input type="hidden" name="decision" value="' . $act . '">';
			echo '<button class="button' . ( 'approve' === $act ? ' button-primary' : '' ) . '">' . $label . '</button></form> ';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function mm_cp_review_dob_request( int $request_id, bool $approve, int $reviewer_id ): string {
	global $wpdb;
	$failed = 'Không lưu được kết quả duyệt. Vui lòng thử lại.';
	if ( false === $wpdb->query( 'START TRANSACTION' ) ) { return $failed; }

	$requests = mm_cp_t( 'dob_change_request' );
	$children = mm_cp_t( 'child_profile' );
	$committed = false;
	$event = null;
	try {
		$req = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$requests} WHERE request_id=%d AND status='pending' FOR UPDATE", $request_id ), ARRAY_A );
		if ( $wpdb->last_error ) { return $failed; }
		if ( ! $req ) { return 'Yêu cầu không còn ở trạng thái chờ.'; }
		$now = current_time( 'mysql' );
		if ( $approve ) {
			$child = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$children} WHERE child_id=%d FOR UPDATE", $req['child_id'] ), ARRAY_A );
			if ( $wpdb->last_error ) { return $failed; }
			if ( ! $child || $child['birth_date'] !== $req['old_birth_date'] || $child['birth_date'] === $req['new_birth_date'] ) {
				return 'Ngày sinh hiện tại không khớp yêu cầu thay đổi. Hãy từ chối yêu cầu cũ.';
			}
			$dup = $wpdb->get_var( $wpdb->prepare( "SELECT child_id FROM {$children} WHERE customer_id=%d AND name_norm=%s AND birth_date=%s AND child_id<>%d", $child['customer_id'], $child['name_norm'], $req['new_birth_date'], $child['child_id'] ) );
			if ( $wpdb->last_error ) { return $failed; }
			if ( $dup || 'ok' !== mm_cp_validate_dob( $req['new_birth_date'] ) ) {
				return 'Không duyệt được: ngày sinh không hợp lệ hoặc trùng hồ sơ khác. Hãy từ chối.';
			}
			if ( ! isset( $child['dob_version'] ) ) { return $failed; }
			$m = mm_cp_age_months( $req['new_birth_date'] );
			$changed = $wpdb->update( $children, array(
				'birth_date' => $req['new_birth_date'],
				'current_stage_id' => mm_cp_stage_for( (int) $m, mm_cp_stages() ),
				'dob_version' => (int) $child['dob_version'] + 1,
				'updated_at' => $now,
			), array( 'child_id' => $req['child_id'] ) );
			if ( 1 !== $changed ) { return $failed; }
			$event = mm_cp_dob_event( (int) $req['child_id'] );
			if ( ! $event ) { return $failed; }
		}
		$reviewed = $wpdb->update( $requests, array(
			'status' => $approve ? 'approved' : 'rejected',
			'reviewed_by' => $reviewer_id,
			'reviewed_at' => $now,
		), array( 'request_id' => $request_id, 'status' => 'pending' ) );
		if ( 1 !== $reviewed || false === $wpdb->query( 'COMMIT' ) ) { return $failed; }
		$committed = true;
	} finally {
		if ( ! $committed ) { $wpdb->query( 'ROLLBACK' ); }
	}
	if ( $event ) { do_action( 'mm_cp_dob_approved', $event ); }
	return $approve ? 'Đã duyệt: cập nhật ngày sinh và nhóm tuổi.' : 'Đã từ chối yêu cầu.';
}

add_action( 'admin_post_mm_cp_review', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Không có quyền.', 403 ); }
	$rid = (int) ( $_POST['request_id'] ?? 0 );
	check_admin_referer( 'mm_review_' . $rid );
	$approve = ( $_POST['decision'] ?? '' ) === 'approve';
	$msg = mm_cp_review_dob_request( $rid, $approve, get_current_user_id() );
	wp_safe_redirect( add_query_arg( array( 'page' => 'mm-dob-requests', 'mm_msg' => $msg ), admin_url( 'admin.php' ) ) ); exit;
} );

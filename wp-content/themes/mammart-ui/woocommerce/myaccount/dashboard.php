<?php
/** Tổng quan tài khoản (T2-AL). Danh sách đơn thuộc T2-LI. */
defined( 'ABSPATH' ) || exit;
$u       = wp_get_current_user();
$name    = $u->display_name ?: $u->user_login;
$initial = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : strtoupper( substr( $name, 0, 1 ) );
?>
<div class="mm-dash">
	<div class="mm-dash-hero">
		<div class="mm-dash-user">
			<div class="mm-dash-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></div>
			<div>
				<h2 class="mm-dash-title">Xin chào, <?php echo esc_html( $name ); ?>!</h2>
				<?php if ( ! empty( $u->user_email ) ) : ?>
					<p class="mm-dash-sub"><?php echo esc_html( $u->user_email ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<a class="mm-dash-logout" href="<?php echo esc_url( wc_logout_url() ); ?>">Đăng xuất</a>
	</div>

	<div class="mm-dash-grid">
		<a class="mm-dash-card" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">
			<span class="mm-dash-card__title">Đơn hàng của tôi</span>
			<span class="mm-dash-card__desc">Theo dõi trạng thái xử lý và lịch sử mua hàng.</span>
		</a>
		<a class="mm-dash-card" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>">
			<span class="mm-dash-card__title">Địa chỉ giao hàng</span>
			<span class="mm-dash-card__desc">Quản lý địa chỉ nhận hàng và thanh toán mặc định.</span>
		</a>
		<a class="mm-dash-card" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>">
			<span class="mm-dash-card__title">Thông tin tài khoản</span>
			<span class="mm-dash-card__desc">Cập nhật họ tên, email và đổi mật khẩu.</span>
		</a>
	</div>
</div>
<?php do_action( 'woocommerce_account_dashboard' ); ?>

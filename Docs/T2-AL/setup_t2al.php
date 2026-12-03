<?php
/**
 * T2-AL — Cấu hình nền sau khi clone: bật theme, đặt tên/slug trang, cấu hình giỏ.
 * Chạy: php Docs/T2-AL/setup_t2al.php   (từ thư mục gốc repo; WooCommerce đã bật, DB đã dựng)
 * Chỉ dùng cho site thử đã xác nhận qua MAMMART_TEST_DATABASE.
 */
require __DIR__ . '/require-test-cli.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) { activate_plugin( 'woocommerce/woocommerce.php' ); }
switch_theme( 'mammart-ui' );

// T3-AL: bản SQL tích hợp chỉ bật WooCommerce + plugin quảng cáo; các module của nhóm chưa được bật -> thẻ giai đoạn/hồ sơ bé/giao hàng không chạy.
foreach ( [ 'mammart-child-profile/mammart-child-profile.php', 'mammart-provinces/mammart-provinces.php', 'mammart-recurring/mammart-recurring.php', 'mammart-marketing/mammart-marketing.php' ] as $pl ) {
	if ( file_exists( WP_PLUGIN_DIR . '/' . $pl ) && ! is_plugin_active( $pl ) ) {
		$r = activate_plugin( $pl );
		echo ( is_wp_error( $r ) ? 'LỖI bật ' . $pl . ': ' . $r->get_error_message() : 'Đã bật ' . $pl ) . "\n";
	}
}

// Tiền tệ VND, giỏ, tài khoản
update_option( 'woocommerce_currency', 'VND' );
update_option( 'woocommerce_price_num_decimals', 0 );
update_option( 'woocommerce_price_thousand_sep', '.' );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_currency_pos', 'right_space' );
update_option( 'woocommerce_default_country', 'VN' );
update_option( 'woocommerce_manage_stock', 'yes' );
update_option( 'woocommerce_enable_guest_checkout', 'no' );          // BR-AL-07: đăng nhập khi thanh toán
update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
update_option( 'woocommerce_cart_redirect_after_add', 'no' );
update_option( 'woocommerce_notify_low_stock_amount', 5 );
update_option( 'woocommerce_stock_format', '' );

// T3-AL: bản SQL tích hợp T2 để WooCommerce ở chế độ "Sắp ra mắt" -> khách thường thấy màn hình chờ ở Cửa hàng/Giỏ/Thanh toán/Tài khoản. Bật Công khai (Live).
update_option( 'woocommerce_coming_soon', 'no' );

// Trang WooCommerce: tên + slug tiếng Việt
$pages = [ 'shop' => [ 'Cửa hàng', 'cua-hang' ], 'cart' => [ 'Giỏ hàng', 'gio-hang' ], 'checkout' => [ 'Thanh toán', 'thanh-toan' ], 'myaccount' => [ 'Tài khoản', 'tai-khoan' ] ];
foreach ( $pages as $key => [ $title, $slug ] ) {
	$id = wc_get_page_id( $key );
	if ( $id > 0 ) { wp_update_post( [ 'ID' => $id, 'post_title' => $title, 'post_name' => $slug ] ); }
}
// T3-AL: biểu mẫu đăng ký/thanh toán trỏ tới trang "Chính sách bảo mật" nhưng trang này đang ở dạng nháp -> 404. Đăng bản ngắn (bản trình diễn).
$pp = (int) get_option( 'wp_page_for_privacy_policy' );
if ( $pp && 'publish' !== get_post_status( $pp ) ) {
	wp_update_post( [ 'ID' => $pp, 'post_title' => 'Chính sách bảo mật', 'post_name' => 'chinh-sach-bao-mat', 'post_status' => 'publish',
		'post_content' => '<!-- wp:paragraph --><p>Mầm Mart là website trình diễn của học phần EC312, không bán hàng thật. Thông tin bạn nhập (tên, địa chỉ, số điện thoại, ngày sinh của bé) chỉ dùng để chạy thử các chức năng đặt hàng và không được chia sẻ cho bên thứ ba.</p><!-- /wp:paragraph -->' ] );
}
update_option( 'show_on_front', 'posts' );   // front-page.html của theme tự hiển thị trang chủ
update_option( 'blogdescription', 'Mẹ & bé — Mầm Mart' );
update_option( 'blogname', 'Mầm Mart' );
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );   // cập nhật cả đối tượng đang chạy để .htaccess có luật viết lại
update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
update_option( 'date_format', 'd/m/Y' );   // T3-AL: ngày hiển thị dd/mm/yyyy (không có gói ngôn ngữ nên tên tháng sẽ là tiếng Anh)
update_option( 'time_format', 'H:i' );
// Chạy bằng dòng lệnh PHP không nhận ra Apache mod_rewrite nên WordPress không tự ghi .htaccess -> permalink đẹp bị 404 trên Laragon. Ép ghi.
add_filter( 'got_rewrite', '__return_true' );
require_once ABSPATH . 'wp-admin/includes/misc.php';   // chứa save_mod_rewrite_rules()
require_once ABSPATH . 'wp-admin/includes/file.php';
flush_rewrite_rules( true );
echo file_exists( ABSPATH . '.htaccess' ) ? ".htaccess: có\n" : ".htaccess: CHƯA có (thư mục không ghi được?) -> vào Cài đặt > Đường dẫn tĩnh bấm Lưu\n";
echo "T2-AL setup xong. Theme: " . wp_get_theme()->get( 'Name' ) . "\n";

<?php
/**
 * T3-AL — Cấu hình thử theo T2-NL_README (mục 2 và 3) cho máy kiểm hành trình mua.
 * Lý do: bản SQL tích hợp Tuần 2 (SQL/mammart_T2_510_products.sql) CHƯA chứa vùng giao hàng 20.000/30.000 và COD đang tắt
 * (xem Docs/T3-AL/BAN_GIAO_T3-AL.docx, lỗi E-02/E-03, chủ NL/KH). Script này chỉ dựng lại đúng cấu hình README để thử tiếp;
 * không thay logic của NL. Chạy: php Docs/T3-AL/sandbox_nl_config.php (từ thư mục gốc repo). An toàn chạy lại.
 */
require dirname( __DIR__, 2 ) . '/wp-load.php';
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_shipping_zone_locations" );
$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_shipping_zone_methods" );
$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_shipping_zones" );
$mk = function ( $name, $order, $locs, $cost ) {
	$z = new WC_Shipping_Zone(); $z->set_zone_name( $name ); $z->set_zone_order( $order );
	foreach ( $locs as $l ) { $z->add_location( $l[0], $l[1] ); }
	$z->save(); $id = $z->add_shipping_method( 'flat_rate' );
	$opt = 'woocommerce_flat_rate_' . $id . '_settings'; $s = get_option( $opt, [] );
	$s['title'] = 'Phí giao hàng'; $s['cost'] = (string) $cost; $s['tax_status'] = 'none'; update_option( $opt, $s );
	echo "zone $name -> flat_rate $cost\n";
};
$mk( 'TP. Hồ Chí Minh', 0, [ [ 'VN:HCM', 'state' ] ], 20000 );
$mk( 'Các tỉnh thành khác', 1, [ [ 'VN', 'country' ] ], 30000 );
update_option( 'woocommerce_cod_settings', [ 'enabled' => 'yes', 'title' => 'Thanh toán khi nhận hàng (COD)', 'description' => 'Trả tiền mặt khi nhận hàng.', 'enable_for_methods' => [], 'enable_for_virtual' => 'yes' ] );
WC_Cache_Helper::get_transient_version( 'shipping', true );
echo "COD bật\n";

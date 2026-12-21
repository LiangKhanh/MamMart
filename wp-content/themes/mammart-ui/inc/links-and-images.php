<?php
defined( 'ABSPATH' ) || exit;

/**
 * T3-AL (sửa lỗi chạy trên Laragon, site ở http://localhost/mammart/ — thư mục con).
 *
 * 1) Liên kết: mẫu HTML của theme dùng ký hiệu mm://..., đổi sang địa chỉ thật lúc hiển thị
 *    (trước đây ghi cứng "/cua-hang/" nên sai khi site nằm trong thư mục con).
 */
add_filter( 'render_block', function ( $html ) {
	if ( false === strpos( $html, 'mm://' ) ) { return $html; }
	$map = [
		'mm://home'    => home_url( '/' ),
		'mm://shop'    => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
		'mm://cart'    => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'cart' ) : home_url( '/' ),
		'mm://account' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ),
		'mm://about'          => home_url( '/gioi-thieu/' ),
		'mm://contact'        => home_url( '/lien-he/' ),
		'mm://shipping-returns' => home_url( '/chinh-sach-giao-hang-doi-tra/' ),
		'mm://privacy'        => home_url( '/chinh-sach-bao-mat/' ),
	];
	return strtr( $html, array_map( 'esc_url', $map ) );
}, 20 );

/**
 * 2) Ảnh sản phẩm. File SQL chỉ chứa bản ghi ảnh (đường dẫn wp-content/uploads/2026/11/…); thư mục uploads KHÔNG nằm trong git
 *    nên trên máy khác ảnh bị vỡ. Mỗi ảnh nhập từ CSV có meta `_wc_attachment_source` (link CDN gốc). Khi file cục bộ không tồn tại:
 *      - có `_source_url` -> dùng link gốc (cần Internet, tải trực tiếp từ nguồn);
 *      - không có -> dùng ảnh giữ chỗ của WooCommerce (file nằm trong plugin, luôn có).
 *    Ảnh có file thật trong uploads vẫn dùng bình thường. Không sửa dữ liệu trong DB.
 */
function mammart_attachment_fallback( $id ) {
	static $cache = [];
	$id = (int) $id;
	if ( isset( $cache[ $id ] ) ) { return $cache[ $id ]; }
	$file = get_attached_file( $id );
	if ( $file && file_exists( $file ) ) { return $cache[ $id ] = false; }
	$src = get_post_meta( $id, '_wc_attachment_source', true );
	if ( ! $src || ! preg_match( '#^https?://#i', $src ) ) {
		$src = function_exists( 'WC' ) ? WC()->plugin_url() . '/assets/images/placeholder.webp' : '';
	}
	return $cache[ $id ] = $src ?: false;
}
add_filter( 'image_downsize', function ( $out, $id, $size ) {
	if ( $out ) { return $out; }
	$src = mammart_attachment_fallback( $id );
	return $src ? [ $src, 600, 600, false ] : $out;
}, 10, 3 );
add_filter( 'wp_get_attachment_url', function ( $url, $id ) {
	$src = mammart_attachment_fallback( $id );
	return $src ? $src : $url;
}, 10, 2 );
add_filter( 'wp_calculate_image_srcset', function ( $sources, $size, $src, $meta, $id ) {
	return mammart_attachment_fallback( $id ) ? false : $sources;
}, 10, 5 );
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $att ) {
	if ( $att && mammart_attachment_fallback( $att->ID ) ) {
		$attr['referrerpolicy'] = 'no-referrer'; // nhiều CDN chặn tải ảnh khi gửi Referer của site khác
		unset( $attr['srcset'], $attr['sizes'] );
	}
	return $attr;
}, 10, 2 );

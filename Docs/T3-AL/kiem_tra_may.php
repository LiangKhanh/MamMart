<?php
/**
 * T3-AL — Kiểm tra nhanh máy đang chạy Mầm Mart (Laragon hoặc nơi khác) và chỉ ra việc cần làm.
 * Chạy từ thư mục gốc site:  php Docs/T3-AL/kiem_tra_may.php
 * Chỉ ĐỌC, không sửa dữ liệu. In ra OK / LỖI / CẢNH BÁO và cách xử lý.
 */
require dirname( __DIR__, 2 ) . '/wp-load.php';
global $wpdb;
$bad = 0; $warn = 0;
function ok( $m ) { echo "  [OK]      $m\n"; }
function bad( $m, $fix = '' ) { global $bad; $bad++; echo "  [LỖI]     $m\n" . ( $fix ? "            -> $fix\n" : '' ); }
function warn( $m, $fix = '' ) { global $warn; $warn++; echo "  [CẢNH BÁO] $m\n" . ( $fix ? "            -> $fix\n" : '' ); }

echo "1. Môi trường\n";
echo '  PHP ' . PHP_VERSION . ' · WordPress ' . get_bloginfo( 'version' ) . ' · WooCommerce ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '(chưa bật)' ) . "\n";
echo '  siteurl = ' . get_option( 'siteurl' ) . "\n";
if ( ! defined( 'WC_VERSION' ) ) { bad( 'WooCommerce chưa bật', 'Bật plugin WooCommerce' ); }
echo "\n2. Mã hóa tiếng Việt (lỗi chữ kiểu \"Sá»¯a\", \"Äƒn\")\n";
$charset = $wpdb->get_row( "SELECT DEFAULT_CHARACTER_SET_NAME cs FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . esc_sql( DB_NAME ) . "'" );
( $charset && 0 === strpos( $charset->cs, 'utf8' ) ) ? ok( 'Database dùng ' . $charset->cs ) : warn( 'Database không phải utf8mb4 (' . ( $charset->cs ?? '?' ) . ')' );
// Tiếng Việt đúng không bao giờ chứa Ã/Ä/Æ hoặc "á»", "áº"; chuỗi hỏng (UTF-8 bị đọc như cp1252 rồi lưu lại) thì có.
$moji = function ( $s ) { return (bool) preg_match( '/[ÃÄÆ]|á[»º]|â€/u', (string) $s ); };
$n_terms = 0; foreach ( $wpdb->get_col( "SELECT name FROM {$wpdb->terms}" ) as $v ) { if ( $moji( $v ) ) { $n_terms++; } }
$n_prod = 0; foreach ( $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_type='product'" ) as $v ) { if ( $moji( $v ) ) { $n_prod++; } }
$n_all   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='product'" );
if ( $n_terms + $n_prod > 0 ) {
	bad( "Dữ liệu bị hỏng mã hóa (double-encoded): $n_prod/$n_all tên sản phẩm, $n_terms danh mục",
		'KHÔNG sửa tay. Nhập lại SQL đúng cách: chạy Docs/T3-AL/nhap_sql_laragon.bat (hoặc: mysql --default-character-set=utf8mb4 ... < file.sql trong cmd.exe, KHÔNG dùng PowerShell "Get-Content | mysql"). Nếu dùng HeidiSQL/phpMyAdmin: đặt mã hóa tệp = UTF-8.' );
} else { ok( 'Tên sản phẩm/danh mục đúng mã hóa' ); }

echo "\n3. Plugin và theme\n";
( 'mammart-ui' === get_stylesheet() ) ? ok( 'Theme Mầm Mart UI đang bật' ) : bad( 'Theme đang bật là ' . get_stylesheet(), 'Chạy: php Docs/T2-AL/setup_t2al.php' );
foreach ( [ 'mammart-child-profile' => 'YL lọc tuổi/hồ sơ bé', 'mammart-provinces' => 'NL giao hàng/COD/SePay', 'mammart-recurring' => 'LO nhắc mua', 'mammart-marketing' => 'PH ưu đãi' ] as $slug => $what ) {
	$f = "$slug/$slug.php";
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . $f ) ) { warn( "Thiếu thư mục plugin $slug ($what)" ); continue; }
	is_plugin_active( $f ) ? ok( "$slug đang bật ($what)" ) : warn( "$slug chưa bật ($what)", 'Chạy php Docs/T2-AL/setup_t2al.php (tự bật)' );
}
if ( file_exists( WP_CONTENT_DIR . '/mu-plugins/mammart-account-orders.php' ) ) { ok( 'mu-plugin xem đơn của LI có mặt' ); } else { warn( 'Thiếu wp-content/mu-plugins/mammart-account-orders.php (LI)' ); }

echo "\n4. Cửa hàng\n";
( 'no' === get_option( 'woocommerce_coming_soon' ) ) ? ok( 'WooCommerce ở chế độ Công khai' ) : bad( 'WooCommerce đang ở "Sắp ra mắt": khách thường chỉ thấy màn hình chờ', 'php Docs/T2-AL/setup_t2al.php' );
$perma = get_option( 'permalink_structure' );
$perma ? ok( "Permalink: $perma" ) : warn( 'Đang dùng permalink mặc định (?p=)', 'Chạy setup_t2al.php hoặc Cài đặt > Đường dẫn tĩnh' );
( $perma && ! file_exists( ABSPATH . '.htaccess' ) ) && warn( 'Chưa có tệp .htaccess: trang con (Cửa hàng, Giỏ…) sẽ báo 404 trên Apache', 'Cài đặt > Đường dẫn tĩnh > bấm Lưu thay đổi' );
foreach ( [ 'shop', 'cart', 'checkout', 'myaccount' ] as $k ) { $id = wc_get_page_id( $k ); ( $id > 0 && 'publish' === get_post_status( $id ) ) ? ok( "Trang $k: " . get_permalink( $id ) ) : bad( "Thiếu/ẩn trang $k" ); }
$cur = get_option( 'woocommerce_currency' ); ( 'VND' === $cur ) ? ok( 'Tiền tệ VND' ) : warn( "Tiền tệ là $cur" );
$zones = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_shipping_zones" );
$zones >= 2 ? ok( "Vùng giao hàng: $zones" ) : warn( 'Chưa có vùng giao hàng 20.000/30.000: phí giao sẽ là 0đ/Free shipping', 'php Docs/T3-AL/sandbox_nl_config.php (theo README của NL)' );
$cod = get_option( 'woocommerce_cod_settings', [] );
( isset( $cod['enabled'] ) && 'yes' === $cod['enabled'] ) ? ok( 'COD đang bật' ) : warn( 'COD đang tắt: thanh toán chỉ có SePay', 'php Docs/T3-AL/sandbox_nl_config.php' );

echo "\n5. Sản phẩm và ảnh\n";
$products = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='product' AND post_status='publish'" );
echo "  $products sản phẩm đang đăng\n";
$att = $wpdb->get_results( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} t ON t.meta_value = p.ID AND t.meta_key='_thumbnail_id' JOIN {$wpdb->posts} pr ON pr.ID=t.post_id AND pr.post_type='product' WHERE p.post_type='attachment' GROUP BY p.ID" );
$miss = 0; $remote = 0;
foreach ( $att as $a ) { $f = get_attached_file( $a->ID ); if ( ! $f || ! file_exists( $f ) ) { $miss++; if ( preg_match( '#^https?://#', (string) get_post_meta( $a->ID, '_wc_attachment_source', true ) ) ) { $remote++; } } }
if ( $miss ) { warn( "$miss/" . count( $att ) . " ảnh sản phẩm không có file trong wp-content/uploads (thư mục này không nằm trong git); $remote ảnh có link nguồn", 'Theme tự dùng link nguồn khi có Internet; muốn ảnh thật cục bộ thì copy thư mục uploads từ máy của Khánh.' ); } else { ok( 'Mọi ảnh sản phẩm có file cục bộ' ); }
$lab = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key='_mm_age_min'" );
$lab ? ok( "$lab sản phẩm có nhãn tuổi" ) : warn( 'Chưa sản phẩm nào có nhãn tuổi: lọc theo tuổi sẽ ra rỗng', 'Chủ: KH/YL. Thử nhanh: php Docs/T3-AL/sandbox_age_labels.php' );

echo "\n6. Liên kết trong theme\n";
foreach ( [ 'Trang chủ' => home_url( '/' ), 'Cửa hàng' => wc_get_page_permalink( 'shop' ), 'Giỏ hàng' => wc_get_page_permalink( 'cart' ), 'Tài khoản' => wc_get_page_permalink( 'myaccount' ) ] as $l => $u ) { echo "  $l -> $u\n"; }
echo "\nKết quả: $bad lỗi, $warn cảnh báo.\n";
exit( $bad ? 1 : 0 );

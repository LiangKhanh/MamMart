<?php
/**
 * Mầm Mart UI (T2-AL) — giao diện khách hàng + giỏ hàng.
 * Phạm vi AL: trang chủ, danh mục, chi tiết, giỏ, khung tài khoản.
 * KHÔNG làm: checkout/phí/thanh toán (T2-NL), xem danh sách đơn (T2-LI), hồ sơ bé/lọc tuổi (T2-YL),
 * nhắc mua (T2-LO), ưu đãi (T2-PH). Các chỗ nối ghi trong Docs/T2-AL/DIEM_NOI.md.
 */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/vi-strings.php';
require_once __DIR__ . '/inc/links-and-images.php';

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'mammart-google-fonts', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap', [], null );
	wp_enqueue_style( 'twentytwentyfive-style', get_template_directory_uri() . '/style.css', [], wp_get_theme( 'twentytwentyfive' )->get( 'Version' ) );
	wp_enqueue_style( 'mammart-ui', get_stylesheet_uri(), [ 'twentytwentyfive-style', 'mammart-google-fonts' ], wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_stylesheet_directory() . '/style.css' ) );
} );

/* ---------- Việt hóa chuỗi PHP (WooCommerce) và chuỗi khối JS (giỏ/mini-cart) ---------- */
add_filter( 'gettext', function ( $t, $orig, $domain ) {
	static $map = null;
	if ( null === $map ) { $map = mammart_vi_strings(); }
	// D-02: chỉ đổi mã đơn ở tiêu đề endpoint xem đơn, không đụng nội dung đơn.
	if ( 'Order #%s' === $orig && 'woocommerce' === $domain && function_exists( 'is_account_page' ) && is_account_page() && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' ) ) { return 'Đơn hàng #%s'; }
	return ( 'woocommerce' === $domain || 'default' === $domain ) && isset( $map[ $orig ] ) ? $map[ $orig ] : $t;
}, 20, 3 );
add_filter( 'gettext_with_context', function ( $t, $orig, $ctx, $domain ) {
	static $map = null;
	if ( null === $map ) { $map = mammart_vi_strings(); }
	$k = $ctx . "\x04" . $orig;
	return 'woocommerce' === $domain && isset( $map[ $k ] ) ? $map[ $k ] : $t;
}, 20, 4 );
add_filter( 'ngettext', function ( $t, $single, $plural, $n, $domain ) {
	$pm = mammart_vi_plurals();
	if ( 'woocommerce' !== $domain ) { return $t; }
	if ( isset( $pm[ $single ] ) ) { return $pm[ $single ]; }
	return isset( $pm[ $plural ] ) ? $pm[ $plural ] : $t;
}, 20, 5 );
add_filter( 'ngettext_with_context', function ( $t, $single, $plural, $n, $ctx, $domain ) {
	$pm = mammart_vi_plurals();
	if ( 'woocommerce' !== $domain ) { return $t; }
	if ( isset( $pm[ $single ] ) ) { return $pm[ $single ]; }
	return isset( $pm[ $plural ] ) ? $pm[ $plural ] : $t;
}, 20, 6 );
add_filter( 'woocommerce_get_privacy_policy_text', function ( $text, $type ) {
	// D-02: dịch phần mặc định lưu trong tùy chọn nhưng giữ nguyên placeholder/liên kết chính sách.
	if ( 'registration' === $type && is_string( $text ) ) {
		$text = str_replace(
			'Your personal data will be used to support your experience throughout this website, to manage access to your account, and for other purposes described in our',
			'Thông tin cá nhân được dùng để hỗ trợ trải nghiệm, quản lý quyền truy cập tài khoản và các mục đích khác được nêu trong',
			$text
		);
	}
	return $text;
}, 20, 2 );
add_action( 'wp_enqueue_scripts', function () {
	$data = [ '' => [ 'domain' => 'woocommerce', 'lang' => 'vi', 'plural-forms' => 'nplurals=1; plural=0;' ] ];
	foreach ( mammart_vi_strings() as $k => $v ) { $data[ $k ] = [ $v ]; }
	if ( ! is_user_logged_in() ) { $data['Proceed to Checkout'] = [ 'Đăng nhập để mua hàng' ]; $data['Proceed to checkout'] = [ 'Đăng nhập để mua hàng' ]; }
	foreach ( mammart_vi_plurals() as $k => $v ) { $data[ $k ] = [ $v ]; }
	// D-02: wp.i18n dùng khóa ghép msgid\0msgid_plural cho _n().
	$data[ 'Category:' . "\0" . 'Categories:' ] = [ 'Danh mục:' ];
	$data[ 'Tag:' . "\0" . 'Tags:' ] = [ 'Thẻ:' ];
	$data[ 'Showing all %1$d result' . "\0" . 'Showing all %1$d results' ] = [ 'Hiển thị tất cả %1$d kết quả' ];
	$data[ '%d product' . "\0" . '%d products' ] = [ '%d sản phẩm' ];
	wp_add_inline_script( 'wp-i18n', 'wp.i18n.setLocaleData(' . wp_json_encode( $data ) . ', "woocommerce");', 'after' );
}, 100 );
add_filter( 'woocommerce_blocks_mini_cart_footer_buttons_text', fn() => 1 ); // giữ hook cho T2-NL nếu cần

/* ---------- Shortcode: điều hướng danh mục, lối vào Stage, lưới danh mục, chính sách ---------- */
add_shortcode( 'mammart_cat_nav', function () {
	$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ], 'orderby' => 'count', 'order' => 'DESC', 'number' => 8 ] );
	$html  = '<nav class="alignwide" aria-label="Danh mục" style="max-width:1280px;margin:auto"><ul><li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Tất cả sản phẩm</a></li>';
	foreach ( (array) $terms as $t ) { $html .= '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>'; }
	return $html . '</ul></nav>';
} );
add_shortcode( 'mammart_stage_entry', function () {
	// Thẻ giai đoạn luôn là liên kết tới /cua-hang/?mm_age=<tháng>. Có module YL (mammart-child-profile) -> lọc thật; chưa bật YL -> tham số bị bỏ qua, hiện toàn bộ sản phẩm.
	$shop  = wc_get_page_permalink( 'shop' );
	$stage = [ [ '0–12 tháng', 'Bé sơ sinh & tập ăn dặm', 0 ], [ '12–24 tháng', 'Bé biết đi, biết nói', 12 ], [ 'Từ 24 tháng', 'Bé lớn hơn', 24 ] ];
	if ( function_exists( 'mm_cp_stages' ) ) {
		$stage = [];
		$desc  = [ 'Bé sơ sinh & tập ăn dặm', 'Bé biết đi, biết nói', 'Bé lớn hơn' ];
		foreach ( (array) mm_cp_stages() as $i => $s ) { $stage[] = [ $s['stage_name'], $desc[ $i ] ?? '', (int) $s['min_age_months'] ]; }
	}
	$h = '<div class="mm-stage-grid alignwide" data-connection="T2-YL">';
	foreach ( $stage as $s ) {
		$h .= '<a class="mm-card is-stage" href="' . esc_url( add_query_arg( 'mm_age', (int) $s[2], $shop ) ) . '"><strong>' . esc_html( $s[0] ) . '</strong><br><span>' . esc_html( $s[1] ) . '</span></a>';
	}
	return $h . '</div>';
} );
add_shortcode( 'mammart_categories', function () {
	$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [ (int) get_option( 'default_product_cat' ) ], 'orderby' => 'count', 'order' => 'DESC', 'number' => 6 ] );
	$h = '<div class="mm-cat-grid alignwide">';
	foreach ( (array) $terms as $t ) {
		$thumb = get_term_meta( $t->term_id, 'thumbnail_id', true );
		// D-09: tìm ảnh trong tối đa 10 sản phẩm rồi dùng chữ cái đầu làm phương án cuối.
		if ( ! $thumb ) {
			$products = wc_get_products( [ 'category' => [ $t->slug ], 'limit' => 10, 'return' => 'objects' ] );
			foreach ( $products as $product ) {
				if ( $product->get_image_id() ) { $thumb = $product->get_image_id(); break; }
			}
		}
		$initial = function_exists( 'mb_substr' ) ? mb_substr( $t->name, 0, 1 ) : substr( $t->name, 0, 1 );
		$img = $thumb ? wp_get_attachment_image( $thumb, 'woocommerce_thumbnail' ) : '<span class="mm-cat-ph" aria-hidden="true">' . esc_html( $initial ) . '</span>';
		$h  .= '<a class="mm-card mm-cat-card" href="' . esc_url( get_term_link( $t ) ) . '">' . $img . '<span class="mm-cat-name">' . esc_html( $t->name ) . '</span></a>';
	}
	return $h . '</div>';
} );
add_shortcode( 'mammart_policy', function () {
	$p = [ [ 'Giao hàng', 'TP.HCM 20.000đ · tỉnh khác 30.000đ' ], [ 'Thanh toán', 'COD hoặc chuyển khoản SePay' ], [ 'Hủy đơn', 'Tự hủy trước khi đóng gói, chọn lý do' ], [ 'Hỗ trợ', 'Hotline 1900 1234 (8:00–21:00)' ] ];
	$h = '<div class="mm-policy alignwide">';
	foreach ( $p as $x ) { $h .= '<div class="mm-card"><strong>' . esc_html( $x[0] ) . '</strong><br>' . esc_html( $x[1] ) . '</div>'; }
	return $h . '</div>';
} );

/* ---------- Giỏ: khách xem/sửa giỏ tự do, BẮT BUỘC đăng nhập khi thanh toán (BR-AL-07) ---------- */
function mammart_login_url_for_checkout() {
	return add_query_arg( 'redirect_to', rawurlencode( wc_get_page_permalink( 'checkout' ) ), wc_get_page_permalink( 'myaccount' ) );
}
// Khách chưa đăng nhập: nút thanh toán trong giỏ dẫn tới trang đăng nhập (giỏ được giữ), nhãn "Đăng nhập để mua hàng" (wireframe 6.4 mục 6).
add_filter( 'woocommerce_get_checkout_url', function ( $url ) {
	if ( is_user_logged_in() || is_admin() || wp_doing_cron() ) { return $url; }
	if ( function_exists( 'is_checkout' ) && is_checkout() ) { return $url; }
	return add_query_arg( 'redirect_to', rawurlencode( $url ), wc_get_page_permalink( 'myaccount' ) );
}, 20 );
add_filter( 'mammart_guest_label', fn() => 'Đăng nhập để mua hàng' );
add_filter( 'render_block_woocommerce/cart', function ( $html ) {
	$has_items = function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty();
	$notice = '';
	if ( ! is_user_logged_in() && $has_items ) {
		$notice = '<div class="mm-cart-notice" role="note">Bạn có thể xem và chỉnh giỏ hàng tự do. Bạn cần <a href="' . esc_url( mammart_login_url_for_checkout() ) . '">đăng nhập</a> khi thanh toán — giỏ hàng sẽ được giữ lại.</div>';
	}
	$continue = is_cart() && $has_items
		? '<p class="mm-continue-shopping"><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">← Tiếp tục mua sắm</a></p>'
		: '';
	return $notice . $html . $continue;
} );
// D-04: thêm lối mua tiếp cho giỏ shortcode cổ điển.
add_action( 'woocommerce_after_cart_table', function () {
	if ( WC()->cart && ! WC()->cart->is_empty() ) {
		echo '<p class="mm-continue-shopping"><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">← Tiếp tục mua sắm</a></p>';
	}
} );
// D-04: SKU của từng dòng shortcode, bao gồm cả SKU riêng của biến thể đã chọn.
add_action( 'woocommerce_after_cart_item_name', function ( $cart_item ) {
	$product = isset( $cart_item['data'] ) ? $cart_item['data'] : false;
	$sku = $product && is_callable( [ $product, 'get_sku' ] ) ? $product->get_sku() : '';
	if ( '' !== $sku ) {
		echo '<span class="mm-cart-item-sku">Mã SKU: ' . esc_html( $sku ) . '</span>';
	}
}, 10, 1 );
add_filter( 'woocommerce_cart_ready_to_calc_shipping', function ( $ready ) {
	// D-04: không tính phí giao tại giỏ; checkout vẫn dùng logic giao hàng hiện tại.
	return function_exists( 'is_cart' ) && is_cart() && ! is_checkout() ? false : $ready;
} );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) { return; }
	// D-04: chỉ nạp xử lý SKU Store API và xóa số lượng 0 trên trang giỏ.
	$path = get_stylesheet_directory() . '/assets/cart-page.js';
	wp_enqueue_script( 'mammart-cart-page', get_stylesheet_directory_uri() . '/assets/cart-page.js', [], filemtime( $path ), true );
} );
// Sau đăng nhập từ giỏ, quay lại trang thanh toán; giỏ khách được WooCommerce gộp vào giỏ tài khoản (xem TC-AL-09).
add_filter( 'woocommerce_login_redirect', function ( $redirect ) {
	$to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
	return $to && wp_validate_redirect( $to, false ) ? $to : $redirect;
} );
add_filter( 'woocommerce_registration_redirect', function ( $redirect ) {
	$to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
	return $to && wp_validate_redirect( $to, false ) ? $to : $redirect;
} );
// Truy cập thẳng trang thanh toán khi chưa đăng nhập -> chuyển sang đăng nhập, giữ giỏ (T2-NL sở hữu checkout, AL chỉ chặn đăng nhập).
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_user_logged_in() ) {
		wp_safe_redirect( mammart_login_url_for_checkout() );
		exit;
	}
} );

/* ---------- Tồn thấp: hiện "Chỉ còn X" ở chi tiết sản phẩm ---------- */
update_option( 'woocommerce_notify_low_stock_amount', 5 );
add_filter( 'woocommerce_get_availability_text', function ( $text, $product ) {
	if ( $product->managing_stock() && $product->is_in_stock() ) {
		$q = (int) $product->get_stock_quantity();
		if ( $q > 0 && $q <= 5 ) { return sprintf( 'Chỉ còn %d sản phẩm', $q ); }
		if ( $q > 5 ) { return 'Còn hàng'; }
	}
	return $product->is_in_stock() ? 'Còn hàng' : 'Hết hàng';
}, 20, 2 );

/* ---------- Khung tài khoản (T3-AL: ghép với module thật của YL/LI; không ghi đè menu của module khác) ---------- */
// Quy tắc: AL chỉ SẮP XẾP và gắn nhãn; mục nào module khác đã đăng ký (YL: mm-children, LI: orders) thì giữ nguyên, không tạo bản giả.
// Mục chưa có module thật (LO: mm-plans, PH: mm-offers) mới hiện giữ chỗ "Sắp có" (xem Docs/T3-AL/DIEM_NOI_T3.md).
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$placeholders = [ 'mm-plans' => 'Kế hoạch nhắc mua', 'mm-offers' => 'Ưu đãi của tôi' ];
	foreach ( $placeholders as $ep => $label ) {
		if ( ! isset( $items[ $ep ] ) ) { $items[ $ep ] = $label; }
	}
	unset( $items['downloads'] ); // cửa hàng bán hàng vật lý, không có tải xuống
	$items['dashboard'] = 'Tổng quan';
	$order  = [ 'dashboard', 'orders', 'mm-children', 'mm-plans', 'mm-offers', 'edit-address', 'edit-account' ];
	$sorted = [];
	foreach ( $order as $k ) { if ( isset( $items[ $k ] ) ) { $sorted[ $k ] = $items[ $k ]; } }
	foreach ( $items as $k => $v ) { if ( ! isset( $sorted[ $k ] ) && 'customer-logout' !== $k ) { $sorted[ $k ] = $v; } } // mục lạ của module khác: giữ
	if ( isset( $items['customer-logout'] ) ) { $sorted['customer-logout'] = 'Đăng xuất'; }
	if ( isset( $sorted['edit-address'] ) ) { $sorted['edit-address'] = 'Địa chỉ'; }
	if ( isset( $sorted['edit-account'] ) ) { $sorted['edit-account'] = 'Thông tin tài khoản'; }
	return $sorted;
}, 99 );
function mammart_ui_account_has_module( string $endpoint ): bool {
	global $wp_filter;
	$hook = $wp_filter[ "woocommerce_account_{$endpoint}_endpoint" ] ?? null;
	// The theme registers one fallback. Another callback supplies the module content.
	return $hook && array_sum( array_map( 'count', $hook->callbacks ) ) > 1;
}

foreach ( [ 'mm-plans', 'mm-offers' ] as $ep ) {
	add_action( 'init', fn() => add_rewrite_endpoint( $ep, EP_ROOT | EP_PAGES ) );
	add_action( "woocommerce_account_{$ep}_endpoint", function () use ( $ep ) {
		if ( mammart_ui_account_has_module( $ep ) ) {
			return;
		}
		$message = 'mm-offers' === $ep
			? 'Hiện chưa có ưu đãi khả dụng cho tài khoản của bạn.'
			: 'Tính năng kế hoạch nhắc mua hiện chưa khả dụng.';
		echo '<div class="mm-account-note">' . esc_html( $message ) . '</div>';
	} );
}
add_filter( 'woocommerce_get_query_vars', function ( $v ) { foreach ( [ 'mm-plans', 'mm-offers' ] as $e ) { $v[ $e ] = $e; } return $v; } );

/* Gợi ý "Tối đa N" trên dòng giỏ (BR-AL-03) — khối giỏ tự đưa số lượng về mức tồn, thêm chữ để khách hiểu vì sao. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) { return; }
	wp_enqueue_script( 'mammart-cart-hint', get_stylesheet_directory_uri() . '/assets/cart-hint.js', [], filemtime( get_stylesheet_directory() . '/assets/cart-hint.js' ), true );
} );
add_filter( 'ngettext', function ( $t, $s, $p, $n, $d ) { return $t; }, 1, 5 );

/* D-03 — taxonomy WooCommerce nếu có term, nếu không lập chỉ mục nhãn thương hiệu trong mô tả ngắn. */
function mammart_ui_brand_map() {
	$cached = get_transient( 'mammart_ui_brand_map' );
	if ( is_array( $cached ) ) { return $cached; }
	$map = [];
	$ids = get_posts( [ 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true ] );
	foreach ( $ids as $product_id ) {
		$description = wp_strip_all_tags( get_post_field( 'post_excerpt', $product_id ) );
		if ( ! preg_match( '/(?:^|[\r\n|;])\s*Thương hiệu\s*:\s*([^|;<\r\n]+)/iu', $description, $match ) ) { continue; }
		$name = trim( $match[1] );
		$key = sanitize_title( $name );
		if ( '' === $name || '' === $key ) { continue; }
		if ( ! isset( $map[ $key ] ) ) { $map[ $key ] = [ 'name' => $name, 'ids' => [] ]; }
		$map[ $key ]['ids'][] = (int) $product_id;
	}
	set_transient( 'mammart_ui_brand_map', $map, 6 * HOUR_IN_SECONDS );
	return $map;
}
add_action( 'save_post_product', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
	delete_transient( 'mammart_ui_brand_map' );
}, 20 );

/* Bộ lọc giá + còn hàng (wireframe 6.2 mục 2). Dùng tham số URL chuẩn của WooCommerce: min_price, max_price, filter_stock_status. Lọc theo độ tuổi (Stage) thuộc T2-YL. */
add_shortcode( 'mammart_filters', function () {
	$min = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : '';
	$max = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : '';
	$in  = isset( $_GET['filter_stock_status'] ) && 'instock' === $_GET['filter_stock_status'];
	$brand = isset( $_GET['mm_brand'] ) && is_scalar( $_GET['mm_brand'] ) ? sanitize_text_field( wp_unslash( $_GET['mm_brand'] ) ) : '';
	$act = esc_url( remove_query_arg( [ 'paged', 'min_price', 'max_price', 'filter_stock_status', 'mm_brand', 'mm_age', 'mm_child', 'orderby', 's', 'post_type' ] ) );
	$reset_url = esc_url( remove_query_arg( [ 'paged', 'min_price', 'max_price', 'filter_stock_status', 'mm_brand', 'mm_age', 'mm_child' ] ) );
	$keep = '';
	foreach ( [ 'mm_age', 'mm_child', 'orderby', 's', 'post_type' ] as $k ) { if ( isset( $_GET[ $k ] ) && is_scalar( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { $keep .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( wp_unslash( $_GET[ $k ] ) ) . '">'; } }
	// D-03: WooCommerce đăng ký product_brand, nên lọc theo taxonomy thay vì phân tích mô tả.
	$brand_terms = taxonomy_exists( 'product_brand' ) ? get_terms( [ 'taxonomy' => 'product_brand', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 15 ] ) : [];
	$brand_options = [];
	if ( is_wp_error( $brand_terms ) || ! $brand_terms ) {
		$brand_map = mammart_ui_brand_map();
		uasort( $brand_map, function ( $a, $b ) { return count( $b['ids'] ) <=> count( $a['ids'] ); } );
		foreach ( array_slice( $brand_map, 0, 15, true ) as $key => $data ) { $brand_options[] = (object) [ 'value' => $key, 'name' => $data['name'], 'count' => count( $data['ids'] ) ]; }
	} else {
		foreach ( $brand_terms as $term ) { $brand_options[] = (object) [ 'value' => (string) $term->term_id, 'name' => $term->name, 'count' => $term->count ]; }
	}
	ob_start(); ?>
	<form class="mm-filter" method="get" action="<?php echo $act; ?>">
		<?php echo $keep; // phpcs:ignore ?>
		<button class="mm-filter-toggle wp-element-button" type="button" aria-expanded="false" aria-controls="mm-filter-drawer">Lọc sản phẩm</button>
		<div class="mm-filter-drawer" id="mm-filter-drawer">
		<strong>Khoảng giá (đ)</strong>
		<div class="mm-filter-row"><input type="number" name="min_price" min="0" step="1000" placeholder="Từ" value="<?php echo esc_attr( $min ); ?>"><span>–</span><input type="number" name="max_price" min="0" step="1000" placeholder="Đến" value="<?php echo esc_attr( $max ); ?>"></div>
		<label class="mm-check"><input type="checkbox" name="filter_stock_status" value="instock" <?php checked( $in ); ?>> Chỉ hiện sản phẩm còn hàng</label>
		<?php if ( $brand_options ) : ?><label for="mm-brand-filter">Thương hiệu</label><select id="mm-brand-filter" name="mm_brand"><option value="">Tất cả thương hiệu</option><?php foreach ( $brand_options as $brand_option ) : ?><option value="<?php echo esc_attr( $brand_option->value ); ?>" <?php selected( $brand, $brand_option->value ); ?>><?php echo esc_html( $brand_option->name . ' (' . $brand_option->count . ')' ); ?></option><?php endforeach; ?></select><?php endif; ?>
		<button class="wp-element-button" type="submit">Áp dụng</button>
		<?php if ( $min || $max || $in || $brand || isset( $_GET['mm_age'] ) || isset( $_GET['mm_child'] ) ) : ?><a class="mm-filter-reset" href="<?php echo $reset_url; ?>">Xóa bộ lọc</a><?php endif; ?>
		</div>
	</form>
	<?php return ob_get_clean();
} );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() ) ) { return; }
	// D-05: chỉ nạp thao tác mở/đóng ngăn kéo ở trang cửa hàng và danh mục.
	$path = get_stylesheet_directory() . '/assets/filter-drawer.js';
	wp_enqueue_script( 'mammart-filter-drawer', get_stylesheet_directory_uri() . '/assets/filter-drawer.js', [], filemtime( $path ), true );
} );
// D-03: nối thương hiệu theo taxonomy hoặc chỉ số mô tả, không thay các bộ lọc hiện có.
add_action( 'woocommerce_product_query', function ( $query ) {
	if ( empty( $_GET['mm_brand'] ) || ! is_scalar( $_GET['mm_brand'] ) ) { return; }
	$selection = sanitize_text_field( wp_unslash( $_GET['mm_brand'] ) );
	if ( taxonomy_exists( 'product_brand' ) && ctype_digit( $selection ) && term_exists( (int) $selection, 'product_brand' ) ) {
		$tax_query = (array) $query->get( 'tax_query' );
		$brand_clause = [ 'taxonomy' => 'product_brand', 'field' => 'term_id', 'terms' => [ (int) $selection ] ];
		$query->set( 'tax_query', $tax_query ? [ 'relation' => 'AND', $tax_query, $brand_clause ] : [ $brand_clause ] );
		return;
	}
	$brand_map = mammart_ui_brand_map();
	$key = sanitize_title( $selection );
	if ( ! isset( $brand_map[ $key ] ) ) { return; }
	$product_ids = $brand_map[ $key ]['ids'];
	$existing = (array) $query->get( 'post__in' );
	if ( $existing ) { $product_ids = array_values( array_intersect( $product_ids, $existing ) ); }
	$query->set( 'post__in', $product_ids ?: [ 0 ] );
} );
add_action( 'init', function () { // đổi tên danh mục mặc định cho khỏi hiện "Uncategorized"
	$id = (int) get_option( 'default_product_cat' );
	if ( $id && ( $t = get_term( $id, 'product_cat' ) ) && ! is_wp_error( $t ) && 'Uncategorized' === $t->name ) { wp_update_term( $id, 'product_cat', [ 'name' => 'Khác', 'slug' => 'khac' ] ); }
} );

/* BR-AL-05: giá đổi sau khi thêm -> giỏ hiển thị giá mới VÀ báo cho khách (WooCommerce mặc định không báo). */
add_filter( 'woocommerce_add_cart_item_data', function ( $data, $pid, $vid ) {
	$p = wc_get_product( $vid ? $vid : $pid );
	if ( $p ) { $data['mm_price_seen'] = (float) $p->get_price(); }
	return $data;
}, 10, 3 );
add_action( 'woocommerce_cart_loaded_from_session', function ( $cart ) {
	foreach ( $cart->get_cart() as $key => $item ) {
		if ( ! isset( $item['mm_price_seen'], $item['data'] ) ) { continue; }
		$now = (float) $item['data']->get_price();
		if ( abs( $now - $item['mm_price_seen'] ) > 0.001 ) {
			$cart->cart_contents[ $key ]['mm_price_seen'] = $now;
			wc_add_notice( sprintf( 'Giá của “%s” đã được cập nhật: %s → %s.', $item['data']->get_name(), wc_price( $item['mm_price_seen'] ), wc_price( $now ) ), 'notice' );
		}
	}
} );

/* T3-AL: lưới 3 cột trong cột lọc -> 12 sản phẩm/trang (mặc định WooCommerce 16 làm hàng cuối lẻ). */
add_filter( 'loop_shop_per_page', fn() => 12, 20 );

/* D-03 — hiển thị nhãn tuổi YL trực tiếp dưới tên ở thẻ sản phẩm, nếu có metadata. */
function mammart_ui_age_chip( $html, $block ) {
	$post_id = 0;
	if ( is_object( $block ) && isset( $block->context['postId'] ) ) { $post_id = absint( $block->context['postId'] ); }
	if ( ! $post_id ) { $post_id = get_the_ID(); }
	if ( ! $post_id || 'product' !== get_post_type( $post_id ) ) { return $html; }
	$min = get_post_meta( $post_id, '_mm_age_min', true );
	$max = get_post_meta( $post_id, '_mm_age_max_excl', true );
	if ( '' === $min || ! is_numeric( $min ) ) { return $html; }
	$label = '' !== $max && is_numeric( $max ) ? ( (int) $min . '–' . (int) $max . ' tháng' ) : ( 'Từ ' . (int) $min . ' tháng' );
	return $html . '<span class="mm-age-chip">' . esc_html( $label ) . '</span>';
}
add_filter( 'render_block_core/post-title', 'mammart_ui_age_chip', 20, 2 );

/* D-03 — thay nút ở thẻ danh mục khi sản phẩm hết hàng, không đổi luồng thêm giỏ. */
add_filter( 'render_block_woocommerce/product-button', function ( $html, $block ) {
	$post_id = is_object( $block ) && isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
	$product = $post_id ? wc_get_product( $post_id ) : false;
	if ( ! $product || $product->is_in_stock() ) { return $html; }
	return preg_replace_callback( '/<a\b([^>]*)>.*?<\/a>/is', function ( $match ) {
		$attrs = preg_replace( '/\s+href=(["\']).*?\1/i', '', $match[1] );
		if ( preg_match( '/\bclass=(["\'])(.*?)\1/i', $attrs ) ) {
			$attrs = preg_replace_callback( '/\bclass=(["\'])(.*?)\1/i', function ( $class ) {
				return 'class=' . $class[1] . trim( $class[2] . ' mm-btn-disabled' ) . $class[1];
			}, $attrs, 1 );
		} else {
			$attrs .= ' class="mm-btn-disabled"';
		}
		return '<span' . $attrs . ' aria-disabled="true">Hết hàng</span>';
	}, $html, 1 );
}, 20, 2 );

/* D-03 — vô hiệu hóa từng lựa chọn biến thể không còn tổ hợp hàng phù hợp. */
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', function ( $html, $args ) {
	$product = isset( $args['product'] ) ? $args['product'] : false;
	if ( ! $product || ! $product->is_type( 'variable' ) || empty( $args['attribute'] ) ) { return $html; }
	$attribute_key = 'attribute_' . sanitize_title( $args['attribute'] );
	$available = $product->get_available_variations();
	$selected = [];
	foreach ( $product->get_variation_default_attributes() as $key => $value ) { $selected[ 'attribute_' . sanitize_title( $key ) ] = (string) $value; }
	foreach ( $_REQUEST as $key => $value ) {
		if ( 0 === strpos( (string) $key, 'attribute_' ) && is_scalar( $value ) && '' !== (string) $value ) {
			$selected[ sanitize_key( $key ) ] = wc_clean( wp_unslash( $value ) );
		}
	}
	return preg_replace_callback( '/<option\b([^>]*)>(.*?)<\/option>/is', function ( $option ) use ( $attribute_key, $available, $selected ) {
		if ( ! preg_match( '/\bvalue=(["\'])(.*?)\1/i', $option[1], $value_match ) || '' === $value_match[2] ) { return $option[0]; }
		$value = html_entity_decode( $value_match[2], ENT_QUOTES, get_bloginfo( 'charset' ) );
		$has_stock = false;
		foreach ( $available as $variation ) {
			if ( empty( $variation['is_in_stock'] ) || ! isset( $variation['attributes'][ $attribute_key ] ) || '' === $variation['attributes'][ $attribute_key ] ) { continue; }
			if ( $variation['attributes'][ $attribute_key ] !== $value && sanitize_title( $variation['attributes'][ $attribute_key ] ) !== sanitize_title( $value ) ) { continue; }
			$matches = true;
			foreach ( $selected as $key => $selection ) {
				if ( $key === $attribute_key || empty( $selection ) ) { continue; }
				if ( isset( $variation['attributes'][ $key ] ) && $variation['attributes'][ $key ] !== $selection && sanitize_title( $variation['attributes'][ $key ] ) !== sanitize_title( $selection ) ) { $matches = false; break; }
			}
			if ( $matches ) { $has_stock = true; break; }
		}
		if ( $has_stock ) { return $option[0]; }
		$attrs = preg_replace( '/\s+disabled(?:=(["\']).*?\1)?/i', '', $option[1] ) . ' disabled="disabled"';
		$label = preg_replace( '/\s*—\s*Hết hàng$/u', '', $option[2] ) . ' — Hết hàng';
		return '<option' . $attrs . '>' . $label . '</option>';
	}, $html );
}, 20, 2 );

/* D-03 — thông báo thêm giỏ có lối đến giỏ và nơi tiếp tục mua sắm. */
add_filter( 'wc_add_to_cart_message_html', function ( $message, $products ) {
	$product_id = $products ? absint( key( $products ) ) : 0;
	$product = $product_id ? wc_get_product( $product_id ) : false;
	$continue_url = wc_get_page_permalink( 'shop' );
	if ( $product ) {
		$categories = get_the_terms( $product_id, 'product_cat' );
		if ( $categories && ! is_wp_error( $categories ) ) {
			$category_url = get_term_link( reset( $categories ) );
			if ( ! is_wp_error( $category_url ) ) { $continue_url = $category_url; }
		}
	}
	return '<div class="woocommerce-message" role="alert">Đã thêm sản phẩm vào giỏ. <a href="' . esc_url( wc_get_page_permalink( 'cart' ) ) . '">Xem giỏ hàng</a> · <a href="' . esc_url( $continue_url ) . '">Tiếp tục mua sắm</a></div>';
}, 20, 2 );

/* D-03 — nhắc chọn thuộc tính biến thể ngay khi khách bấm nút chưa mở khóa. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_product() ) { return; }
	wp_enqueue_script( 'mammart-product-page', get_stylesheet_directory_uri() . '/assets/product-page.js', [], filemtime( get_stylesheet_directory() . '/assets/product-page.js' ), true );
} );

/* D-02 — không có đánh giá trong thiết kế AL: bỏ tab và các block review còn sót. */
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['reviews'] );
	return $tabs;
}, 99 );
add_filter( 'render_block', function ( $html, $block ) {
	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';
	return in_array( $name, [ 'woocommerce/product-reviews', 'woocommerce/product-review-form', 'woocommerce/product-rating' ], true ) ? '' : $html;
}, 20, 2 );

/* D-09 — bỏ riêng nhãn Quy cách rỗng cả ở mô tả block và dữ liệu Store API. */
function mammart_ui_clean_empty_packaging( $description ) {
	return preg_replace( '/\s*\|\s*Quy cách\s*:\s*(?=(?:<\/[^>]+>\s*)*$)/iu', '', $description );
}
add_filter( 'woocommerce_short_description', 'mammart_ui_clean_empty_packaging', 20 );
add_filter( 'woocommerce_product_get_short_description', 'mammart_ui_clean_empty_packaging', 20 );
add_filter( 'render_block_core/post-excerpt', 'mammart_ui_clean_empty_packaging', 20 );

/* Tự động trình bày gọn gàng mô tả sản phẩm từ CSV (tách tiểu mục, làm nổi tiêu đề, tách câu khuyến cáo). */
function mammart_format_product_description( $html ) {
	if ( ! is_string( $html ) || '' === trim( $html ) || ! is_singular( 'product' ) ) {
		return $html;
	}
	$headings = 'GIỚI THIỆU CHUNG|ĐẶC ĐIỂM NỔI BẬT|CÔNG DỤNG|THÀNH PHẦN|ĐỐI TƯỢNG SỬ DỤNG|HƯỚNG DẪN SỬ DỤNG|HƯỚNG DẪN BẢO QUẢN|BẢO QUẢN|THÔNG TIN SẢN PHẨM|QUY CÁCH|LƯU Ý';
	if ( ! preg_match( '/(' . $headings . ')/u', $html ) ) {
		return $html;
	}
	// Tách khoảng trắng sau dấu chấm bị dính chữ (vd: "mua lẻ.Sữa" -> "mua lẻ. Sữa")
	$out = preg_replace( '/([a-zà-ỹ0-9])\.([A-ZÀ-Ỹ])/u', '$1. $2', $html );
	// Tách dấu " / " trước tiêu đề mục và chuyển tiêu đề thành thẻ heading riêng
	$out = preg_replace( '/\s*\/\s*(?=(' . $headings . ')\b)/u', "\n", $out );
	$out = preg_replace( '/\s*\b(' . $headings . ')\b\s*:?\s*/u', '</p><h4 class="mm-desc-heading">$1</h4><p class="mm-desc-body">', $out );
	// Tách câu khuyến cáo sữa mẹ thành dòng ghi chú dịu nhẹ
	$out = preg_replace( '/(Sữa mẹ là thức ăn tốt nhất[^.<]*\.)/u', '</p><p class="mm-desc-disclaimer">$1</p><p class="mm-desc-body">', $out );
	// Dọn thẻ <p> rỗng sinh ra do tách đoạn
	$out = preg_replace( '/<p[^>]*>\s*<\/p>/u', '', $out );
	$out = preg_replace( '/^\s*<\/p>/u', '', $out );
	return '<div class="mm-desc-formatted">' . $out . '</div>';
}
add_filter( 'the_content', 'mammart_format_product_description', 25 );

/* Khi đã đăng nhập, đổi nút "Đăng nhập / Đăng ký" ở Hero trang chủ thành "Đơn hàng của tôi". */
add_filter( 'render_block_core/button', function ( $html ) {
	if ( ! is_user_logged_in() || false === strpos( $html, 'Đăng nhập / Đăng ký' ) ) {
		return $html;
	}
	$orders_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url( '/tai-khoan/orders/' );
	$html       = str_replace( 'Đăng nhập / Đăng ký', 'Đơn hàng của tôi', $html );
	return preg_replace( '/href="[^"]*"/', 'href="' . esc_url( $orders_url ) . '"', $html, 1 );
}, 20 );

/* Nút "Mua ngay" trên trang Chi tiết sản phẩm: submit form kèm mm_buy_now=1 -> chuyển thẳng sang Thanh toán. */
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;

	if ( $product instanceof WC_Product && $product->is_type( 'simple' ) ) {
		// The simple-product form sends the product ID through the clicked submit button.
		$form_action = apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() );
		printf(
			'<button type="submit" name="add-to-cart" value="%d" formaction="%s" class="button mm-buy-now-single">Mua ngay</button>',
			$product->get_id(),
			esc_url( add_query_arg( 'mm_buy_now', '1', $form_action ) )
		);
		return;
	}

	echo '<button type="submit" name="mm_buy_now" value="1" class="button mm-buy-now-single">Mua ngay</button>';
} );
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	if ( ! empty( $_REQUEST['mm_buy_now'] ) ) {
		return wc_get_checkout_url();
	}
	return $url;
}, 99 );

/* Luôn hiển thị trang danh sách kết quả tìm kiếm (không tự chuyển thẳng vào 1 sản phẩm khi chỉ có 1 kết quả). */
add_filter( 'woocommerce_redirect_single_search_result', '__return_false' );

/* AJAX tăng/giảm số lượng (+/-) trực tiếp trên thẻ sản phẩm ở danh sách / tìm kiếm. */
function mammart_ajax_card_qty() {
	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( [ 'message' => 'WooCommerce chưa sẵn sàng.' ] );
	}
	if ( function_exists( 'wc_load_cart' ) && null === WC()->cart ) {
		wc_load_cart();
	}
	if ( ! WC()->cart ) {
		wp_send_json_error( [ 'message' => 'Không khởi tạo được giỏ hàng.' ] );
	}
	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$delta      = isset( $_POST['delta'] ) ? intval( $_POST['delta'] ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : false;
	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( [ 'message' => 'Sản phẩm không hợp lệ.' ] );
	}

	$cart_key    = '';
	$current_qty = 0;
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( (int) $item['product_id'] === $product_id && empty( $item['variation_id'] ) ) {
			$cart_key    = $key;
			$current_qty = (int) $item['quantity'];
			break;
		}
	}

	$new_qty = $current_qty + $delta;
	if ( $delta > 0 ) {
		$max_qty = $product->get_max_purchase_quantity();
		if ( $max_qty > 0 && $new_qty > $max_qty ) {
			wp_send_json_error( [
				'message'    => 'Chỉ còn tối đa ' . $max_qty . ' sản phẩm trong kho.',
				'qty'        => $current_qty,
				'cart_count' => (int) WC()->cart->get_cart_contents_count(),
			] );
		}
	}

	if ( $cart_key ) {
		if ( $new_qty <= 0 ) {
			WC()->cart->remove_cart_item( $cart_key );
			$new_qty = 0;
		} else {
			WC()->cart->set_quantity( $cart_key, $new_qty, true );
		}
	} elseif ( $new_qty > 0 ) {
		WC()->cart->add_to_cart( $product_id, $new_qty );
	} else {
		$new_qty = 0;
	}

	WC()->cart->calculate_totals();
	wp_send_json_success( [
		'qty'        => $new_qty,
		'cart_count' => (int) WC()->cart->get_cart_contents_count(),
	] );
}
add_action( 'wp_ajax_mammart_card_qty', 'mammart_ajax_card_qty' );
add_action( 'wp_ajax_nopriv_mammart_card_qty', 'mammart_ajax_card_qty' );

/* Việt hóa chuỗi động WooCommerce Blocks + biến nút "N trong giỏ" thành bộ chọn (- N +). */
add_action( 'wp_footer', function () {
	$cart_map = [];
	if ( function_exists( 'WC' ) && WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item['variation_id'] ) ) {
				$pid = (int) $item['product_id'];
				$cart_map[ $pid ] = ( $cart_map[ $pid ] ?? 0 ) + (int) $item['quantity'];
			}
		}
	}
	?>
	<script>
	(function(){
	  var mmAjax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	  var mmCheckoutUrl = <?php echo wp_json_encode( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/thanh-toan/' ) ); ?>;
	  var mmCartMap = <?php echo wp_json_encode( (object) $cart_map ); ?>;

	  function syncHeaderBadge(count){
	    document.querySelectorAll('.wc-block-mini-cart__badge').forEach(function(b){
	      b.textContent = count > 0 ? String(count) : '';
	    });
	  }

	  function showAddButton(wrap, btn){
	    var st = wrap.querySelector('.mm-qty-stepper');
	    if(st) st.remove();
	    btn.classList.remove('mm-hidden-btn');
	    btn.style.display = '';
	    btn.dataset.mmReset = '1';
	    var sp = btn.querySelector('span');
	    if(sp) sp.textContent = 'Thêm vào giỏ';
	    var vc = wrap.querySelector('.added_to_cart');
	    if(vc && vc.parentElement) vc.parentElement.hidden = true;
	  }

	  function updateQty(wrap, btn, pid, delta){
	    var st = wrap.querySelector('.mm-qty-stepper');
	    if(st) st.classList.add('is-busy');
	    var body = new URLSearchParams({ action: 'mammart_card_qty', product_id: String(pid), delta: String(delta) });
	    fetch(mmAjax, { method: 'POST', credentials: 'same-origin', body: body })
	      .then(function(r){ return r.json(); })
	      .then(function(res){
	        if(st) st.classList.remove('is-busy');
	        if(!res || !res.success){
	          if(res && res.data && res.data.message) alert(res.data.message);
	          return;
	        }
	        var qty = parseInt(res.data.qty, 10) || 0;
	        mmCartMap[pid] = qty;
	        syncHeaderBadge(res.data.cart_count || 0);
	        if(qty <= 0){
	          showAddButton(wrap, btn);
	        } else {
	          ensureStepper(wrap, btn, pid, qty);
	        }
	      })
	      .catch(function(){ if(st) st.classList.remove('is-busy'); });
	  }

	  function ensureStepper(wrap, btn, pid, qty){
	    btn.classList.add('mm-hidden-btn');
	    btn.style.display = 'none';
	    var vc = wrap.querySelector('.added_to_cart');
	    if(vc && vc.parentElement) vc.parentElement.hidden = false;
	    var st = wrap.querySelector('.mm-qty-stepper');
	    if(!st){
	      st = document.createElement('div');
	      st.className = 'mm-qty-stepper';
	      st.innerHTML = '<button type="button" class="mm-qty-stepper__btn" data-delta="-1" aria-label="Giảm số lượng">−</button>'
	        + '<span class="mm-qty-stepper__val"></span>'
	        + '<button type="button" class="mm-qty-stepper__btn" data-delta="1" aria-label="Tăng số lượng">+</button>';
	      st.querySelector('[data-delta="-1"]').addEventListener('click', function(e){
	        e.preventDefault(); e.stopPropagation();
	        updateQty(wrap, btn, pid, -1);
	      });
	      st.querySelector('[data-delta="1"]').addEventListener('click', function(e){
	        e.preventDefault(); e.stopPropagation();
	        updateQty(wrap, btn, pid, 1);
	      });
	      wrap.insertBefore(st, btn);
	    }
	    st.querySelector('.mm-qty-stepper__val').textContent = String(qty);
	  }

	  function patchSteppers(root){
	    if(!root) return;
	    root.querySelectorAll('.wp-block-woocommerce-product-button').forEach(function(wrap){
	      var btn = wrap.querySelector('button.product_type_simple[data-product_id]');
	      if(!btn) return;
	      var pid = parseInt(btn.getAttribute('data-product_id'), 10);
	      if(!pid) return;
	      if(!btn.dataset.mmBound){
	        btn.dataset.mmBound = '1';
	        btn.addEventListener('click', function(e){
	          if(btn.dataset.mmReset === '1'){
	            e.preventDefault(); e.stopImmediatePropagation();
	            btn.dataset.mmReset = '0';
	            updateQty(wrap, btn, pid, 1);
	          }
	        }, true);
	      }
	      if(!wrap.querySelector('.mm-buy-now-card')){
	        var buyBtn = document.createElement('button');
	        buyBtn.type = 'button';
	        buyBtn.className = 'mm-buy-now-card';
	        buyBtn.textContent = 'Mua ngay';
	        buyBtn.addEventListener('click', function(e){
	          e.preventDefault(); e.stopPropagation();
	          buyBtn.disabled = true;
	          if((parseInt(mmCartMap[pid], 10) || 0) > 0){
	            window.location.href = mmCheckoutUrl;
	            return;
	          }
	          var body = new URLSearchParams({ action: 'mammart_card_qty', product_id: String(pid), delta: '1' });
	          fetch(mmAjax, { method: 'POST', credentials: 'same-origin', body: body })
	            .then(function(r){ return r.json(); })
	            .then(function(res){
	              if(res && res.success){
	                window.location.href = mmCheckoutUrl;
	              } else {
	                buyBtn.disabled = false;
	                if(res && res.data && res.data.message) alert(res.data.message);
	              }
	            })
	            .catch(function(){ buyBtn.disabled = false; });
	        });
	        wrap.appendChild(buyBtn);
	      }
	      if(wrap.querySelector('.mm-qty-stepper')) return;
	      var m = (btn.textContent || '').trim().match(/^(\d+)\s+(?:in\s+cart|trong\s+giỏ)$/i);
	      var qty = m ? parseInt(m[1], 10) : (parseInt(mmCartMap[pid], 10) || 0);
	      if(qty > 0 && btn.dataset.mmReset !== '1'){
	        mmCartMap[pid] = qty;
	        ensureStepper(wrap, btn, pid, qty);
	      }
	    });
	  }

	  function viPatch(root){
	    if(!root) return;
	    root.querySelectorAll('button, a, span, p, div.woocommerce-result-count').forEach(function(el){
	      if(el.children.length > 0) return;
	      var t = el.textContent;
	      if(!t) return;
	      var n = t;
	      if(/^\s*\d+\s+in\s+cart\s*$/i.test(n)){
	        n = n.replace(/(\d+)\s+in\s+cart/i, '$1 trong giỏ');
	      } else if(/Showing\s+\d+[–-]\d+\s+of\s+\d+\s+results/i.test(n)){
	        n = n.replace(/Showing\s+(\d+)[–-](\d+)\s+of\s+(\d+)\s+results/i, 'Hiển thị $1–$2 / $3 sản phẩm');
	      } else if(/Showing\s+all\s+\d+\s+results/i.test(n)){
	        n = n.replace(/Showing\s+all\s+(\d+)\s+results/i, 'Hiển thị tất cả $1 sản phẩm');
	      } else if(/^Edit\s+(Địa chỉ)/i.test(n.trim())){
	        n = n.replace(/Edit\s+(Địa chỉ)/i, 'Sửa $1');
	      } else if(/Confirm your email address to check for past orders/i.test(n)){
	        n = 'Xác nhận địa chỉ email để kiểm tra và liên kết các đơn hàng cũ vào tài khoản của bạn.';
	      } else if(/^\s*Confirm email address\s*$/i.test(n)){
	        n = 'Xác nhận email';
	      } else if(/^\s*Free\s+shipping\s*$/i.test(n)){
	        n = 'Miễn phí giao hàng';
	      } else if(/^\s*\+?\s*Add\s+apartment,\s*suite,\s*etc\.?\s*$/i.test(n)){
	        n = '+ Thêm số nhà, tòa nhà…';
	      } else if(/^\s*Apartment,\s*suite,\s*etc\.?\s*(\(optional\))?\s*$/i.test(n)){
	        n = 'Số nhà, tòa nhà (không bắt buộc)';
	      }
	      if(n !== t) el.textContent = n;
	    });
	    patchSteppers(root);
	  }
	  viPatch(document.body);
	  document.querySelectorAll('.wp-block-search__input').forEach(function(inp){
	    inp.addEventListener('invalid', function(){
	      if(inp.validity.valueMissing){ inp.setCustomValidity('Vui lòng nhập tên sản phẩm cần tìm.'); }
	    });
	    inp.addEventListener('input', function(){ inp.setCustomValidity(''); });
	  });
	  new MutationObserver(function(){ viPatch(document.body); }).observe(document.body, {childList:true, subtree:true, characterData:true});
	})();
	</script>
	<?php
}, 99 );

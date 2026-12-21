<?php
/**
 * Kiểm fixture NB hoặc tạo thông tin đăng nhập chỉ cho site thử.
 *
 * php 04-Ma-nguon-du-lieu/al-qa.php kiem-nb
 * php 04-Ma-nguon-du-lieu/al-qa.php tai-khoan
 */
require dirname( __DIR__ ) . '/Docs/T2-AL/require-test-cli.php';

if ( 'mammart_db' === DB_NAME ) {
	fwrite( STDERR, "Không thao tác với database gốc.\n" );
	exit( 1 );
}

if ( 'kiem-nb' === ( $argv[1] ?? '' ) ) {
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		fwrite( STDERR, "WooCommerce chưa bật.\n" );
		exit( 1 );
	}
	$parent    = wc_get_product( wc_get_product_id_by_sku( 'MM-TA-DAN' ) );
	$variation = wc_get_product( wc_get_product_id_by_sku( 'MM-TA-DAN-1' ) );
	if ( ! $parent || ! $variation instanceof WC_Product_Variation ||
		$variation->get_parent_id() !== $parent->get_id() || 'NB (dưới 5kg)' !== $variation->get_attribute( 'size' ) ||
		! $variation->is_in_stock() || ! $variation->has_enough_stock( 2 ) ) {
		fwrite( STDERR, "Chưa đủ fixture MM-TA-DAN và biến thể MM-TA-DAN-1 cỡ NB với tồn tối thiểu 2.\n" );
		exit( 1 );
	}
	echo wp_json_encode(
		[
			'sku' => $variation->get_sku(), 'parent_id' => $parent->get_id(), 'variation_id' => $variation->get_id(),
			'size' => $variation->get_attribute( 'size' ), 'stock' => $variation->get_stock_quantity(), 'url' => get_permalink( $parent->get_id() ),
		],
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	) . PHP_EOL;
	exit;
}

if ( 'tai-khoan' !== ( $argv[1] ?? '' ) ) {
	fwrite( STDERR, "Chọn kiem-nb hoặc tai-khoan.\n" );
	exit( 1 );
}

$admin = get_user_by( 'login', 'admin' );
if ( ! $admin || ! in_array( 'administrator', $admin->roles, true ) || ! get_role( 'customer' ) ) {
	fwrite( STDERR, "Cần admin từ SQL bàn giao và role customer của WooCommerce.\n" );
	exit( 1 );
}

$clients = [];
foreach ( [ 'khach_a', 'khach_b' ] as $login ) {
	$email = $login . '@example.invalid';
	$user  = get_user_by( 'login', $login );
	if ( $user && ( ! in_array( 'customer', $user->roles, true ) || $user->roles !== [ 'customer' ] || $user->user_email !== $email ) ) {
		fwrite( STDERR, "Tên khách trùng tài khoản không thuộc bộ thử AL.\n" );
		exit( 1 );
	}
	$clients[ $login ] = [ 'email' => $email, 'user' => $user ];
}

$secret = wp_generate_password( 22, false );
wp_set_password( $secret, $admin->ID );
printf( "admin\t%s\n", $secret );

foreach ( $clients as $login => $data ) {
	$secret = wp_generate_password( 22, false );
	if ( $data['user'] ) {
		wp_set_password( $secret, $data['user']->ID );
	} else {
		$result = wp_insert_user( [ 'user_login' => $login, 'user_pass' => $secret, 'user_email' => $data['email'], 'role' => 'customer' ] );
		if ( is_wp_error( $result ) ) {
			fwrite( STDERR, "Không tạo được khách thử.\n" );
			exit( 1 );
		}
	}
	printf( "%s\t%s\n", $login, $secret );
}

<?php
/**
 * Khởi động WordPress cho các công cụ ghi dữ liệu thử của AL.
 */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 404 );
	exit;
}

$mammart_test_database = getenv( 'MAMMART_TEST_DATABASE' );
if ( false === $mammart_test_database || '' === $mammart_test_database ) {
	fwrite( STDERR, "Hãy đặt MAMMART_TEST_DATABASE thành tên database thử đã tạo riêng.\n" );
	exit( 1 );
}

require_once dirname( __DIR__, 2 ) . '/wp-load.php';

if ( ! in_array( wp_get_environment_type(), [ 'local', 'development' ], true ) || DB_NAME !== $mammart_test_database ) {
	fwrite( STDERR, "Công cụ chỉ chạy trên site local/development có DB_NAME khớp MAMMART_TEST_DATABASE.\n" );
	exit( 1 );
}

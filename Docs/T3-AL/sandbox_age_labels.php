<?php
/**
 * T3-AL — Nhãn tuổi THỬ cho vài sản phẩm của bản SQL tích hợp (bản SQL chưa có nhãn tuổi: 0/510 sản phẩm có _mm_age_min).
 * Chỉ để thử bộ lọc tuổi (T2-YL) trên giao diện. KHÔNG phải dữ liệu thật của T2-KH/T2-YL. Chạy lại an toàn.
 * Quy ước nửa khoảng [min, max) theo meta của YL: _mm_age_min, _mm_age_max_excl (không có = không giới hạn trên).
 */
require dirname( __DIR__ ) . '/T2-AL/require-test-cli.php';
$labels = [ // [id hoặc sku] => [min, max|null]
	893 => [ 0, 12 ], 735 => [ 0, null ], 793 => [ 12, 24 ], 797 => [ 24, null ],
	'MM-TA-DAN' => [ 0, 12 ], 'MM-QA-COTTON' => [ 12, 36 ],
];
foreach ( $labels as $k => [ $min, $max ] ) {
	$id = is_int( $k ) ? $k : wc_get_product_id_by_sku( $k );
	if ( ! $id ) { echo "bỏ qua $k\n"; continue; }
	update_post_meta( $id, '_mm_age_min', $min );
	if ( null === $max ) { delete_post_meta( $id, '_mm_age_max_excl' ); } else { update_post_meta( $id, '_mm_age_max_excl', $max ); }
	echo "gắn nhãn #$id [$min," . ( $max ?? '∞' ) . ")\n";
}

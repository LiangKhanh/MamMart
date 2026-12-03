# T2-AL — Giao diện và giỏ hàng (Mầm Mart)

Theme con `wp-content/themes/mammart-ui` (cha: Twenty Twenty-Five).

## Dựng lại (máy đã có WP + WooCommerce chạy)
1. Dùng site và database thử riêng. Đặt `WP_ENVIRONMENT_TYPE` là `local` hoặc `development` trong cấu hình của site thử, rồi đặt biến môi trường `MAMMART_TEST_DATABASE` đúng bằng `DB_NAME` của site đó.
2. Từ thư mục gốc repo, chạy `php Docs/T2-AL/setup_t2al.php` qua CLI để bật theme, đặt tiền VND, cấu hình các trang WooCommerce, yêu cầu đăng nhập khi thanh toán và dùng permalink `/%postname%/`.
3. Chạy `php Docs/T2-AL/seed_test_products.php` nếu cần 13 sản phẩm giả để thử giỏ, biến thể và tồn kho.
4. Trên Laragon, bật `mod_rewrite` cho Apache. Nếu trang con trả 404, vào **Cài đặt → Đường dẫn tĩnh** và bấm **Lưu thay đổi**.

## Không đưa vào repo
`wp-config.php` thật, mật khẩu, khóa. Tài khoản thử `khach_a`, `khach_b` chỉ tạo cục bộ khi chạy kiểm thử.

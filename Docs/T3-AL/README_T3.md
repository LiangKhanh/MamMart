# T3-AL — Ghép và sửa hành trình mua trên các bản Tuần 2

## Chạy trên Laragon (site `http://localhost/mammart/`)
1. Lấy nhánh này về thư mục `C:\laragon\www\mammart`.
2. Chạy `Docs\T3-AL\nhap_sql_laragon.bat` (xóa và nhập lại database `mammart_db` đúng UTF-8). KHÔNG nhập bằng PowerShell.
3. Laragon > Terminal, tại thư mục `mammart`: `php Docs\T2-AL\setup_t2al.php`
4. Cần phí giao và COD để thử đặt hàng: `php Docs\T3-AL\sandbox_nl_config.php`
5. `php Docs\T3-AL\kiem_tra_may.php` — in OK/LỖI/CẢNH BÁO và cách xử lý.
6. Ảnh: cần Internet (theme dùng link gốc khi thiếu file). Muốn ảnh cục bộ: copy `wp-content\uploads` từ máy Khánh.

## Cách dựng máy kiểm khác (máy đã có PHP + MySQL + WordPress)
1. Lấy `main` (đã tích hợp Tuần 2), tạo nhánh từ đó; áp nhánh này.
2. Import `SQL/mammart_T2_510_products.sql` vào database `mammart_db` (đổi siteurl/home cho đúng máy).
3. Bật plugin: `mammart-child-profile`, `mammart-provinces`, `mammart-recurring`, `mammart-marketing` (mu-plugin của LI tự nạp). Tắt các plugin quảng cáo/kênh bán (Jetpack, Klaviyo, Pinterest, Reddit, Snapchat, PayPal, Google Listings) khi thử: chúng gọi mạng ngoài.
4. `php Docs/T2-AL/setup_t2al.php`
5. `php Docs/T3-AL/sandbox_nl_config.php` (vùng giao hàng + COD theo README của NL; chỉ dùng cho máy thử)
6. (tùy chọn) `php Docs/T2-AL/seed_test_products.php` và `php Docs/T3-AL/sandbox_age_labels.php` — dữ liệu GIẢ để thử biến thể/tồn và lọc tuổi
7. Kịch bản kiểm thử: `Docs/T3-AL/tests/` (Python + Playwright; đặt `MM_TEST_PASS` là mật khẩu hai tài khoản thử `khach_a`, `khach_b` do bạn tự tạo vai trò Customer; sửa đường dẫn trong `t3lib.py`)

Kết quả: `Docs/T3-AL/evidence/ket_qua_ca_thu.json` + ảnh. Điểm nối: `DIEM_NOI_T3.md`. Lỗi theo chủ: `LOI_THEO_CHU.md`.

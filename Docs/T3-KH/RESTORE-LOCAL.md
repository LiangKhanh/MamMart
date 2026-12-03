# Dựng lại môi trường thử T3-KH

## Chuẩn bị

- Dựng WordPress và WooCommerce từ repo ở một site thử. Tạo database riêng với tài khoản chỉ có quyền trên database đó. Cấu hình đúng `home`, `siteurl` và tiền tố `wp_` cho SQL bên dưới. Khi dùng tiền tố khác, nhập theo cách WooCommerce CSV.
- Tạo tài khoản quản trị và khách giả mới trên site thử. Tắt email gửi ra ngoài, webhook, tác vụ marketing và kết nối dịch vụ thật. Giữ COD demo hoặc SePay mô phỏng khi thử đặt hàng.
- Bật WooCommerce, `mammart-provinces`, `mammart-child-profile`, `mammart-recurring` và `mammart-marketing`. WordPress nạp `mammart-account-orders.php` từ `mu-plugins`. Chạy `php Docs/T2-AL/setup_t2al.php` từ bản thử để bật theme, đặt slug và cấu hình giỏ. Lưu lại permalink trên site đích. Block Apache trong repo dùng rewrite tương đối và chỉ áp dụng khi máy chủ bật `mod_rewrite` và cho phép `.htaccess`.
- Đặt vùng TP.HCM trước vùng Việt Nam còn lại. Kiểm Woo trả lần lượt 20.000 ₫ và 30.000 ₫. Tắt vùng miễn phí trùng phạm vi trên site thử nếu nó đã được thêm trước đó. [Tài liệu RewriteBase của Apache](https://httpd.apache.org/docs/2.4/mod/mod_rewrite.html#rewritebase)

## Nạp dữ liệu cho Long

**Qua WooCommerce CSV.** File `Data/mammart_woocommerce_FINAL_READY.csv` của nhánh này gồm 510 SKU nền và một SKU khăn ướt demo. Với site đã có danh mục, chọn cập nhật sản phẩm hiện có theo SKU. Map `Meta: _recurring_eligible` và kiểm ngay hai SKU sau khi nạp. Nếu ảnh từ xa bị chặn hoặc lỗi WebP, bỏ cột `Images` khỏi bản CSV dùng thử để tách lỗi mạng/ảnh khỏi ca dữ liệu sản phẩm. Giữ file CSV nguồn trong repo.

**Qua SQL riêng cho hai SKU.** Site thử phải có sẵn WooCommerce, sản phẩm nền và danh mục dùng slug `bim` hoặc `ta-khan-uot`. Dừng tiến trình ghi khác khi chạy patch. Dùng client MySQL hoặc MariaDB đã chọn đúng server thử và database mặc định. Ví dụ với DB `mammart_kh_review_test`, chạy hai câu dưới trong cùng phiên client, từ thư mục gốc repo.

```sql
SET @mammart_kh_test_db = 'mammart_kh_review_test';
SOURCE SQL/T3-KH_recurring_eligible_patch.sql;
```

Kiểm `t3_kh_patch_status` là `APPLIED`. Sau đó kiểm trong WooCommerce rằng `MM-DEMO-KU-100` xuất hiện một lần, có thể thêm giỏ, thuộc nhóm tã/khăn ướt, giá 45.000 ₫, tồn khởi tạo 100, `_recurring_eligible=1`. SKU `7321000000002` phải có `_recurring_eligible=0`. Chạy lại patch không tạo lại SKU. Patch giữ giá và tồn hiện tại khi SKU demo đã tồn tại.

## Sao lưu và khôi phục

1. Tạo backup mới từ site thử sạch, sau khi nạp danh mục và chỉ tạo tài khoản hoặc đơn giả phục vụ kiểm. Dùng `mysqldump` hoặc `mariadb-dump` với `--single-transaction --skip-add-drop-table`, chọn đúng database thử và ghi ra ngoài Git. Tránh `--databases` để dump không chọn database đích khi khôi phục.
2. Soát file trước khi nạp. Nếu đầu vào có tài khoản, phiên, thông tin đơn, hồ sơ bé hoặc cấu hình chưa xác minh, dựng DB mới và chỉ lấy các trường danh mục đã duyệt. Dump gốc của T3-KH chứa các bảng này, nên gói review dùng cách dựng sạch để tạo backup thử riêng.
3. Tạo một database thử thứ hai còn trống với tên khác. Chọn database đó từ client khi import backup. Trỏ bản `wp-config.php` thử vào DB mới, đặt URL theo site đích và lưu lại permalink nếu đổi vị trí cài đặt.
4. Đăng nhập WP Admin. Kiểm danh mục, số sản phẩm công khai và biến thể, hai cờ recurring, khả năng thêm SKU khăn ướt vào giỏ và phí giao ở hai vùng. So số lượng với chính site đã tạo backup và ghi riêng dữ liệu khởi tạo từ CSV, dữ liệu mẫu và SKU demo.

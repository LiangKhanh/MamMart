# Hướng dẫn Dựng chéo Hệ thống Mầm Mart trên Laragon (`T4-KH` / `KH-02`)

Tài liệu này giúp các thành viên (như Ái Linh `AL` hoặc người kiểm thử chéo) dựng lại từ đầu website **Mầm Mart** đúng phiên bản ứng viên **`feat/T4-KH-rc`** (nền Tuần 3 `4ef81def`) trên máy Windows cài Laragon.

---

## 1. Yêu cầu môi trường
- **Laragon Full** (Apache `2.4` bật `mod_rewrite`, PHP `8.1+` — đã kiểm thử trên PHP `8.3.30`, MySQL `8.4.x` hoặc MariaDB tương đương).
- **Database:** tạo database thử riêng có tên **khác `mammart_db`** (ví dụ **`mammart_kh_review_test`**), collation `utf8mb4_unicode_520_ci` (hoặc `utf8mb4_unicode_ci`), **tiền tố bảng `wp_`**. *(Lưu ý: script `SQL/T3-KH_recurring_eligible_patch.sql` cố ý **chặn `DATABASE() = 'mammart_db'`** để bảo vệ DB gốc, nên phải dùng tên DB thử khác khi chạy patch SQL.)*

---

## 2. Giải nén mã nguồn & cấu hình `wp-config.php`
1. Giải nén `04-Ma-nguon-du-lieu/MamMart-source.zip` vào thư mục `www` của Laragon (ví dụ: `C:\laragon\www\MamMart` hoặc `D:\ProgramFiles\laragon\www\MamMart`).
   *(Hoặc clone từ GitHub và checkout nhánh `feat/T4-KH-rc`.)*
2. Tạo file `wp-config.php` tại thư mục gốc (sao chép từ `wp-config-sample.php`), kiểm tra đúng thông số kết nối tới DB thử (ví dụ `mammart_kh_review_test`) và tiền tố bảng:
   ```php
   define( 'DB_NAME', 'mammart_kh_review_test' );
   define( 'DB_USER', 'root' );
   define( 'DB_PASSWORD', '' );
   define( 'DB_HOST', 'localhost' );
   $table_prefix = 'wp_';
   ```
3. Kiểm tra `.htaccess` tại thư mục gốc có khối `mod_rewrite` cho `/mammart/`:
   ```apache
   <IfModule mod_rewrite.c>
   RewriteEngine On
   RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
   RewriteBase /mammart/
   RewriteRule ^index\.php$ - [L]
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule . /mammart/index.php [L]
   </IfModule>
   ```

---

## 3. Khởi tạo cơ sở dữ liệu thử
1. Mở **HeidiSQL** (nút **Database** trên Laragon) → tạo database mới tên **`mammart_kh_review_test`** (tránh đặt `mammart_db` nếu bạn muốn chạy patch SQL ở bước dưới).
2. Nạp file backup SQL sạch `SQL/mammart_T4_rc_backup.sql` (đã rà sạch email thật, session và đơn rác) bằng **File → Run SQL file...** để có ngay 547 sản phẩm, bảng `wp_mm_*` và cấu hình vùng giao hàng.
3. *(Trường hợp dựng từ bản DB cũ/trống đã cài WooCommerce):*
   - Import danh mục 511 sản phẩm từ `04-Ma-nguon-du-lieu/catalog-demo.csv` qua **WP Admin → Products → All Products → Import**.
   - Trong client MySQL/HeidiSQL đã chọn DB **`mammart_kh_review_test`** (`DATABASE() <> 'mammart_db'`), chạy đúng 2 lệnh sau trong **cùng 1 phiên** để đồng bộ cờ nhắc mua (`_recurring_eligible`):
     ```sql
     SET @mammart_kh_test_db = 'mammart_kh_review_test';
     SOURCE SQL/T3-KH_recurring_eligible_patch.sql;
     ```
     Kiểm tra cột `t3_kh_patch_status` trả về **`APPLIED`** (`7321000000002 = 0`, `MM-DEMO-KU-100 = 1`). *(Nếu chạy trên `mammart_db` hoặc thiếu `@mammart_kh_test_db`, patch sẽ tự chặn và trả **`SKIPPED`**.)*

---

## 4. Kích hoạt cấu hình giao diện, plugin & dữ liệu thử
1. Chạy script cấu hình nền của `T2-AL` bằng PHP CLI:
   ```powershell
   php Docs\T2-AL\setup_t2al.php
   ```
   *(Tự động bật theme `mammart-ui`, tiền tệ VND, slug `/cua-hang/`, `/gio-hang/`, `/thanh-toan/`, `/tai-khoan/`, bắt buộc đăng nhập khi thanh toán.)*
2. Đăng nhập **WP Admin** (`http://localhost/mammart/wp-admin`):
   - **Plugins → Installed Plugins:** đảm bảo 5 plugin đang bật: `WooCommerce`, `Mầm Mart - Tỉnh/Thành Việt Nam` (`mammart-provinces`), `MamMart Child Profile` (`mammart-child-profile`), `Mầm Mart Recurring Reminder Sandbox` (`mammart-recurring`), `Mầm Mart Marketing Sandbox` (`mammart-marketing`). *(Mu-plugin `wp-content/mu-plugins/mammart-account-orders.php` tự nạp.)*
   - **Cài đặt → Đường dẫn tĩnh:** chọn `/%postname%/` và bấm **Lưu thay đổi**.
   - **Công cụ → MM nhập nhãn tuổi:** bấm **Nhập nhãn** để nạp `Data/sample_age_labels.csv`.
   - **WooCommerce → Cài đặt → Giao hàng:** đảm bảo chỉ có 2 vùng theo thứ tự: `TP. Hồ Chí Minh` (`20.000đ`) nằm trên `Các tỉnh thành khác (Việt Nam)` (`30.000đ`).
   - **WooCommerce → Cài đặt → Thanh toán:** bật `COD` và `SePay (mammart_sepay)`.

---

## 5. Kiểm tra nhanh sau khi dựng
1. Mở `http://localhost/mammart/` → kiểm tra Trang chủ, Cửa hàng (`/cua-hang/`), Lọc tuổi (`/cua-hang/?mm_age=8`).
2. Đăng nhập thử bằng tài khoản Customer (`khach_a` / `khach_b`, nếu dựng mới cần tạo 2 tài khoản role `Customer`), kiểm tra **Hồ sơ bé**, **Giỏ hàng → Thanh toán → Đơn hàng của tôi**.
3. Chạy kiểm thử CLI nhanh:
   ```powershell
   php wp-content/plugins/mammart-child-profile/tests/verify_calendar.php
   php wp-content/plugins/mammart-recurring/bin/test-t37-reminder.php
   php wp-content/plugins/mammart-marketing/tests/t3/run.php
   ```

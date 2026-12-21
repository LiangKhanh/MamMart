# Dựng chéo Mầm Mart trên Windows

Dùng cho Laragon hoặc WampServer với Apache 2.4 và PHP 8.3. Chọn một thư mục mới có URL dạng `http://localhost/mammart/` và một database thử trống. Thư mục và DB của lượt dựng chéo tách riêng khỏi mọi site đang dùng.

## 1. Chọn ZIP và SQL

Mở [manifest gói](GOI-DUNG-CHEO-AL.md) để đối chiếu SHA và checksum. Giải nén `MamMart-source.zip` sao cho `wp-load.php` nằm ngay trong `<DocumentRoot>\mammart`. Lấy riêng `SQL/mammart_T4_rc_backup.sql` từ repo tại mốc ghi trong manifest. Đặt tệp SQL bên ngoài thư mục được Apache phục vụ.

## 2. Tạo và chọn database trước khi nhập

Trong HeidiSQL, tạo database mới, mở database đó và chạy `SELECT DATABASE();` để thấy tên đúng. Sau đó vào **File → Run SQL file**. Dump bàn giao không tự chọn DB.

Hoặc chạy hai lệnh sau trong **Command Prompt (CMD)**. Thay tên DB, cổng và đường dẫn cho máy của bạn. `-p` giữ mật khẩu kết nối ngoài lệnh và lịch sử.

```cmd
mariadb --host=127.0.0.1 --port=3306 --user=root -p --execute="CREATE DATABASE mammart_kh_review_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb --host=127.0.0.1 --port=3306 --user=root -p --default-character-set=utf8mb4 --database=mammart_kh_review_test < "C:\du-lieu-thu\mammart_T4_rc_backup.sql"
```

Có thể thay `mariadb` bằng `mysql` đi kèm Laragon. Nếu CMD trả lỗi 1046, kiểm tra lại tham số `--database` hoặc ô database đang chọn trong HeidiSQL. Dùng tiền tố bảng `wp_` của dump. Ví dụ DB thử trong tài liệu là `mammart_kh_review_test`. [MariaDB CLI](https://mariadb.com/docs/server/clients-and-utilities/mariadb-client/mariadb-command-line-client)

## 3. Cấu hình WordPress và Apache

Tạo `wp-config.php` từ `wp-config-sample.php` trong thư mục WordPress. Điền DB thử, thông tin kết nối của máy và salt mới. Đặt các dòng sau trước dòng nạp `wp-settings.php`. Dùng URL local thực tế, gồm cả cổng nếu có.

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_HOME', 'http://localhost/mammart' );
define( 'WP_SITEURL', 'http://localhost/mammart' );
$table_prefix = 'wp_';
```

Các hằng URL ghi đè URL cũ của dump trong môi trường dựng. Đặt `DB_NAME` đúng tên DB thử đã chọn. Các tập tin chứa tài khoản và cấu hình kết nối giữ ngoài Git. [WordPress wp-config](https://developer.wordpress.org/advanced-administration/wordpress/wp-config/)

Bật `mod_rewrite` và cho Apache đọc `.htaccess` trong thư mục site. Trong Laragon có thể bật module trong menu Apache. Cấu hình thư mục tương đương như sau, với đường dẫn thực của bạn.

```apache
<Directory "C:/laragon/www/mammart">
    Options FollowSymLinks
    AllowOverride FileInfo
    Require local
</Directory>
```

Trong thư mục WordPress, dùng khối WordPress từ [mammart-subfolder.htaccess](mammart-subfolder.htaccess) cho URL `/mammart/`. Nếu `.htaccess` đã có quy tắc riêng, thay đúng khối giữa hai marker WordPress. Kiểm hai dòng `RewriteBase /mammart/` và `RewriteRule . /mammart/index.php [L]`. Sau khi chạy bước 4, vào **Cài đặt → Đường dẫn tĩnh**, lưu `/%postname%/` và mở một URL sản phẩm thật để kiểm rewrite. Trang chủ HTTP 200 mới xác nhận truy cập được site, cần thêm ca permalink sản phẩm. [Apache .htaccess](https://httpd.apache.org/docs/current/en/rewrite/htaccess.html)

## 4. Chuẩn bị fixture và tài khoản local

Mở PowerShell trong thư mục có `wp-load.php`. Đặt biến theo DB thử đã dựng, trong chính cửa sổ chạy các lệnh. Guard của các script kiểm cả `MAMMART_TEST_DATABASE = DB_NAME` và môi trường local/development.

```powershell
$env:MAMMART_TEST_DATABASE = 'mammart_kh_review_test'
php Docs/T2-AL/setup_t2al.php
php 04-Ma-nguon-du-lieu/al-qa.php kiem-nb
```

Nếu thiếu SKU/biến thể trên DB vừa nạp từ dump, chạy seed rồi kiểm lại.

```powershell
php Docs/T2-AL/seed_test_products.php
php 04-Ma-nguon-du-lieu/al-qa.php kiem-nb
```

Đầu ra cần có SKU con `MM-TA-DAN-1`, thuộc tính **NB (dưới 5kg)**, liên kết sản phẩm cha `MM-TA-DAN` và tồn ít nhất 2. Seed bỏ qua SKU cha đã tồn tại. Nếu fixture cha từng được sửa dở và thiếu riêng NB, tạo lại DB thử sạch từ dump và seed lại, tránh tạo SKU trùng.

Đặt lại mật khẩu admin và tạo hai khách thử tại chỗ bằng lệnh sau. Terminal hiện mật khẩu mới cho lượt dựng này. Giữ chúng riêng, tắt thu log khi chạy lệnh, tránh chụp màn hình terminal và đưa giá trị vào Git hoặc hồ sơ QA.

```powershell
php 04-Ma-nguon-du-lieu/al-qa.php tai-khoan
```

Dùng `admin` ở `/mammart/wp-admin/` và `khach_a`, `khach_b` tại `/mammart/tai-khoan/`. Script dùng địa chỉ mẫu `example.invalid`. Trên môi trường khác, có thể đổi admin qua công cụ quản trị đang có quyền và tạo người dùng role **Customer** trong **Users → Add New**. Dùng dữ liệu demo, không phát email hoặc thanh toán thật.

## 5. Kiểm nhanh và hai ca AL

- Mở trang chủ, `/cua-hang/`, permalink sản phẩm NB, `/gio-hang/` và checkout ở phiên riêng. Xem trạng thái các plugin WooCommerce, Tỉnh/Thành, Child Profile, Recurring, Marketing và theme Mầm Mart UI.
- **AL-C01** ở 1366 và 390 px. Chọn NB ×2, mở giỏ, đăng nhập từ giỏ và xác nhận tự quay về checkout với cùng ID biến thể và số lượng.
- **AL-C02** ở phiên chưa đăng nhập có giỏ NB. Mở thẳng `/mammart/thanh-toan/`, xác nhận chuyển đến tài khoản rồi quay lại checkout sau đăng nhập. Tách bằng chứng Playwright riêng với biên bản người dùng thật.
- Với ca kiểm toàn bộ nhóm ở DB thử, kiểm thêm lọc tuổi, hai vùng giao hàng HCM và Việt Nam, COD và SePay mô phỏng. Khi tạo catalog qua CSV thay vì khôi phục dump, chạy patch SQL KH bằng tên DB thử đã xác nhận và kiểm kết quả `APPLIED`. Chạy ba phép thử plugin theo hồ sơ tích hợp nếu phạm vi yêu cầu. Giữ log của các ca này riêng với AL-C01 và AL-C02.

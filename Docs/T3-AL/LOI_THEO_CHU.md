# T3-AL — Lỗi theo chủ (phát hiện khi ghép hành trình mua)

## Đã sửa trong phần AL (nhánh `t3-al/ghep-hanh-trinh-mua`)
| Mã | Lỗi | Sửa |
|---|---|---|
| A-01 | Menu tài khoản của AL (T2) ghi đè danh sách, tạo mục giả `mm-baby` bên cạnh mục thật `mm-children` của YL | Menu chỉ sắp xếp/gắn nhãn, giữ mục của module khác; bỏ `mm-baby` |
| A-02 | Thẻ giai đoạn ở trang chủ vô hiệu | Nối với `mm_cp_stages()` của YL → `?mm_age=` |
| A-03 | Ô lọc tuổi của YL không có kiểu (thô, chữ nhỏ) | Tạo kiểu bằng CSS; bỏ bản ô lọc trùng do AL tự vẽ |
| A-04 | Trang thanh toán, trang đặt hàng thành công, thông báo hết hàng còn tiếng Anh | Thêm ~50 chuỗi vào `inc/vi-strings.php` (không đụng logic NL) |
| A-05 | Menu tài khoản có mục "Downloads" | Ẩn mục |
| A-06 | Danh mục hiện 16 thẻ/trang (hàng cuối lẻ); ảnh 510 SP khác tỉ lệ | 12 thẻ/trang; khung ảnh vuông |
| A-07 | Ngày hiển thị tiếng Anh (November 28, 2026) | Định dạng dd/mm/yyyy trong `setup_t2al.php` |
| A-08 | Bản SQL tích hợp để WooCommerce ở "Sắp ra mắt": khách thường chỉ thấy màn hình chờ ở Cửa hàng/Giỏ/Thanh toán/Tài khoản | `setup_t2al.php` bật Công khai |

| A-09 | Liên kết trong theme ghi cứng `/cua-hang/`, `/gio-hang/`, `/tai-khoan/`, `/`: sai khi site ở thư mục con (Laragon `localhost/mammart/`) → 404 | Dùng ký hiệu `mm://shop` … đổi thành địa chỉ thật lúc hiển thị (`inc/links-and-images.php`) |
| A-10 | Ảnh sản phẩm vỡ trên máy khác: SQL chỉ có bản ghi ảnh, thư mục `wp-content/uploads` không nằm trong git | Khi file cục bộ thiếu: dùng link gốc (`_wc_attachment_source`, CDN concung) hoặc ảnh giữ chỗ của WooCommerce |
| A-11 | Thẻ giai đoạn trang chủ không bấm được trên Laragon: DB chưa bật plugin của nhóm nên chỉ hiện thẻ "Sắp có" | Thẻ luôn là liên kết; `setup_t2al.php` tự bật các plugin `mammart-*` |
| A-12 | `.htaccess` trong repo rỗng và `setup_t2al.php` đặt permalink đẹp nhưng không ghi luật → các trang con 404 | `setup_t2al.php` ghi luật viết lại; thêm bước kiểm tra |
| A-13 | Trang "Chính sách bảo mật" (đích liên kết của form đăng ký/thanh toán) ở dạng nháp → 404 | `setup_t2al.php` đăng bản ngắn |
| A-14 | Thanh danh mục/trang chủ liệt kê cả 16 danh mục kể cả demo (Clothing, Decor, Music) | Chỉ hiện 8 (thanh) / 6 (trang chủ) danh mục nhiều sản phẩm nhất |
| A-15 | Điện thoại: lưới danh mục tràn ngang khi ảnh chưa tải | Lưới không bị ảnh giãn |

## Ngoài phần AL — chỉ ghi ca, chuyển leader tổng kết
| Mã | Chủ | Lỗi / ca | Bằng chứng |
|---|---|---|---|
| E-01 | KH / leader | `SQL/mammart_T2_510_products.sql` để "Sắp ra mắt" (cùng A-08) | Khảo sát đầu, trước khi chạy setup (màn hình chờ) |
| E-02 | NL / KH | SQL không chứa vùng giao hàng 20.000/30.000: thanh toán chỉ có "Free shipping", phí 0đ | khảo sát trước cấu hình |
| E-03 | NL / KH | SQL để COD tắt: thanh toán chỉ có SePay | khảo sát trước cấu hình |
| E-04 | KH | 0/510 sản phẩm có `_mm_age_min` (`Data/sample_age_labels.csv` dùng SKU `MM-YL-*` không có trong 510); còn 18 mục demo WooCommerce (Clothing, Accessories, Hoodies, Tshirts, Decor, Music) trong danh mục; thuộc tính "Quy cách" rỗng vẫn hiện ("Quy cách:" trống) | TC3-07, ảnh giỏ/thanh toán |
| E-05 | NL | README của NL còn `[ĐIỀN]` ở các ca thử tiền/tồn và SePay thật; ca duyệt COD → trừ tồn, hủy đơn đủ luồng, SePay quá 24 giờ **AL chưa chạy lại** | T2-NL_README.md |
| E-06 | LO, PH | Chỉ có bản thử độc lập, chưa có endpoint/giao diện trong WooCommerce → không ghép được | `README` của hai module |
| E-07 | NL | Thông báo hết hàng ở bước thanh toán hiện lặp 2 lần (cùng nội dung) | TC3-25 |
| E-08 | Người nhập SQL | **Chữ vỡ font trên Laragon** ("Sá»¯a", "Äƒn"): dữ liệu bị nhập sai mã hóa (UTF-8 bị đọc như Windows-1252). File SQL trong repo đúng UTF-8; lỗi do cách nhập (PowerShell `Get-Content \| mysql`, hoặc HeidiSQL/phpMyAdmin đặt sai mã hóa tệp). Không sửa tay được (dữ liệu serialized sẽ hỏng) | `Docs/T3-AL/nhap_sql_laragon.bat`; `kiem_tra_may.php` phát hiện lỗi này |
| E-09 | KH / leader | `.htaccess` trong repo rỗng (không có RewriteRule) | A-12 |
| E-10 | KH | `wp-content/uploads` không được đưa vào git nên ảnh/ảnh giữ chỗ mặc định thiếu trên mọi máy; ảnh thật phải copy từ máy Khánh hoặc tải từ link nguồn | A-10 |
| E-11 | chưa rõ | Yêu cầu `…/gio-hang/undefinedwc/store/v1/cart` trả 404 trên trang giỏ (cả khi dùng theme mặc định Twenty Twenty-Five); không thấy ảnh hưởng chức năng giỏ | chưa xác định nguồn |

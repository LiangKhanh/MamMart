# T3-AL — Sửa sau review của trưởng nhóm

| Mốc | SHA |
|---|---|
| Nền Tuần 2 đã chốt | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Bài nộp gốc của Ái Linh, PR #8 | `9aafda4029e1c111f022343ae5c718823f2ff615` |
| Bản mã sau xử lý đã chạy QA | `7a85f85f6bf7c9de04676b9f4f4198ad72db34ac` |

Nhánh local `review/t3-al-fix`. Commit sau SHA đã kiểm chỉ bổ sung biên bản này. Các yêu cầu nghiệm thu lấy từ [dòng 16 của Sheet](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A16:N16) và [PR #8](https://github.com/LiangKhanh/MamMart/pull/8).

## Ái Linh đã làm

- Ghép giao diện với checkout và trạng thái từ NL, thẻ tuổi/lọc/hồ sơ bé từ YL và khung xem đơn của LI. Giỏ Woo, biến thể, chuyển qua đăng nhập và logic lưu đơn đến từ nền Tuần 2. Hai mục kế hoạch và ưu đãi vẫn hiển thị “Sắp có”.
- Bổ sung Việt hóa, đường dẫn theo địa chỉ WordPress khi chạy ở thư mục con, xử lý ảnh tải lên thiếu, bố cục danh mục và thiết lập cho máy thử.
- Bàn giao ca Playwright, ảnh, log, tài liệu điểm nối và lỗi theo chủ. Các tệp trong `evidence/` là bằng chứng của bài gốc.

## Leader sửa sau review

| File hoặc phạm vi | Bài gốc làm gì | Leader sửa thêm gì | Lý do | Kiểm lại bằng gì và kết quả |
|---|---|---|---|---|
| `Docs/T2-AL/setup_t2al.php` và bảy tệp theme xung đột | PR thêm lại theme và script setup từ nhánh có tổ tiên chung `a6cf003`. | Áp phần chênh lệch AL tại `9aafda4` so với nền `bf4e8c0` lên worktree bắt đầu tại chính SHA nền. Giải quyết tám tệp `add/add` bằng diff theo nền. | Giữ cửa hàng, điểm nối YL/NL/LI và dữ liệu đã tích hợp Tuần 2. | Xác nhận quan hệ tổ tiên Git, soát diff theo phạm vi. Diff không có tệp trong `wp-content/plugins/`, `wp-content/mu-plugins/`, SQL hoặc cấu hình WordPress. |
| `Docs/T2-AL/require-test-cli.php`, `setup_t2al.php`, `seed_test_products.php`, `Docs/T3-AL/sandbox_nl_config.php`, `sandbox_age_labels.php` | Thiết lập theme/plugin, nạp hàng, thay vùng phí/COD hoặc ghi nhãn thử sau khi nạp WordPress. | Dùng một chốt trước bootstrap cho PHP CLI. Tiến trình phải xác nhận database qua `MAMMART_TEST_DATABASE`, khớp `DB_NAME` của site và có môi trường WordPress `local` hoặc `development`. README ghi script phí thay toàn bộ vùng giao trong database thử. | Ngăn thực thi từ web và ngăn dùng nhầm công cụ ghi trên cấu hình ngoài môi trường thử đã xác nhận. | HTTP trả 404 với body rỗng cho bốn script và tệp chốt trên site QA. Bốn script từ chối cả ba cấu hình CLI thiếu xác nhận, sai tên DB và `production` (12 ca). CLI hợp lệ đã dùng để thiết lập site, nạp hàng và cấu hình COD/phí. |
| `wp-content/themes/mammart-ui/style.css` | Đặt lại padding và chiều rộng ô ở mobile, nhưng tên sản phẩm và thành tiền vẫn có thể nằm trên cùng vùng lưới. | Ở màn hình tối đa 600 px, đặt ảnh/thông tin vào hai cột, đặt thành tiền ở hàng riêng phía dưới và cho tên xuống dòng. | Sửa lỗi chồng giá lên tên ở 390 px. | Playwright đo hộp chữ và giá, đồng thời đo độ rộng trang. Không chồng hoặc tràn ngang ở 1366 px và 390 px với giỏ biến thể. Kiểm lại riêng `MM-KU-100`, đúng sản phẩm trong ảnh lỗi gốc, ở 390 px cũng đạt. Ảnh desktop cho thấy thành tiền vẫn ở cột phải. |
| `wp-content/themes/mammart-ui/inc/vi-strings.php` | Việt hóa nhiều nhãn. Ảnh checkout và đặt hàng còn vài chuỗi WooCommerce tiếng Anh. | Thêm chuỗi điều khoản/chính sách, câu thông báo lỗi checkout dạng số ít và hướng dẫn COD mặc định. Giữ tham số thay thế của hai liên kết. | Hoàn tất các nhãn AL thấy trong review. | Desktop và mobile hiện câu điều khoản tiếng Việt và liên kết Chính sách bảo mật. Trang thành công không còn câu hướng dẫn COD mặc định bằng tiếng Anh. Chưa chạy lại nhánh lỗi checkout chỉ để kiểm tiêu đề mới. |
| Hai README AL và năm tệp `tests/t3a.py`, `t3b.py`, `t3e.py`, `t3f.py`, `t3g.py` | Hướng dẫn dựng lại và ca tự động của Ái Linh. | Cập nhật cách chọn site/database thử trong README. Chỉ bỏ khoảng trắng cuối dòng ở năm tệp ca thử khi soát diff. Ca kiểm lại của leader chạy riêng. | Giúp chạy đúng môi trường, giữ truy vết kết quả gốc. | PHP lint các tệp PHP đã đọc/sửa và `git diff --check` đạt. |

Tám tệp xung đột gồm `Docs/T2-AL/setup_t2al.php`, và dưới `wp-content/themes/mammart-ui/` có `functions.php`, `inc/vi-strings.php`, `parts/header.html`, `parts/footer.html`, `style.css`, `templates/archive-product.html`, `templates/front-page.html`.

## Kiểm lại tại SHA 7a85f85f

WordPress/WooCommerce dựng mới và chạy tại `127.0.0.1:18756/mammart` với database `mammart_t3_al_review` trên một tiến trình MariaDB riêng chỉ nghe cổng 23367. Dữ liệu gồm hàng mẫu Tuần 2 và tài khoản giả. PHP 8.3.28, Chrome 158.0.8127.89 headless qua Playwright. So khớp 45 tệp AL với SHA chạy, chặn email và truy cập mạng ngoài. Không chạy tệp `nhap_sql_laragon.bat`. Bản chạy và nhật ký thuộc môi trường thử riêng.

| Chặng đã chạy | Desktop 1366 × 900 | Mobile 390 × 844 |
|---|---|---|
| Vào danh mục với phiên khách | Mở “Tã dán Mầm Mart Natural” từ danh mục. | Cùng thao tác. |
| Chọn biến thể và thêm giỏ | Chọn NB, SKU `MM-TA-DAN-1`, biến thể ID 17, số lượng 2 qua nút Thêm vào giỏ. | Cùng biến thể/SKU/số lượng. |
| Kiểm giỏ trước đăng nhập | API giỏ trả đúng một dòng. Tên và thành tiền 378.000đ ở cùng hàng, không chồng hoặc tràn ngang. | API giỏ trả đúng một dòng. Giá ở hàng riêng, không chồng hoặc tràn ngang. |
| Bấm thanh toán và đăng nhập | Giỏ mở form đăng nhập. Sau khi gửi form, trình duyệt tự đến `/mammart/thanh-toan/`. | Tự chuyển hướng theo cùng luồng. |
| Đối chiếu giỏ trên checkout | API giỏ trả cùng SKU, biến thể và số lượng 2. | Đủ cùng SKU, biến thể và số lượng. |
| Đặt COD demo | Tạo đơn **#55**. WooCommerce lưu đúng chủ, SKU, số lượng 2, phí TP.HCM 20.000đ, tổng 398.000đ và `cod-awaiting`. | Tạo đơn **#56** với cùng dữ liệu và đúng chủ tài khoản mobile. |
| Bấm xem đúng đơn vừa đặt | Từ trang thành công vào Tài khoản → Đơn hàng của tôi → Xem chi tiết **#55**. Xác nhận URL, sản phẩm và trạng thái chờ xác nhận. Mã đơn hiện ở danh sách. | Cùng thao tác mở đúng **#56**. Nút Xem chi tiết hoạt động. Mã đơn trên dòng danh sách vẫn ẩn theo nền LI Tuần 2. |

Bằng chứng cục bộ trong thư mục QA gồm `final-results.json`, `final-desktop-cart.png`, `final-mobile-cart.png` và `final-mobile-original-product-cart.png`. Hai ca Playwright toàn luồng đã đạt. **Chưa thử với người dùng thật.**

## Phụ thuộc ngoài AL và việc còn mở

- **LI:** [PR #6](https://github.com/LiangKhanh/MamMart/pull/6) ở `7a2c81cdf84239c18e4cc5d0c4038e1738b0a0a1` có bản sửa hiện mã đơn ở 390 px và bỏ tiêu đề lặp. PR #6 còn mở tại thời điểm đối chiếu. Nhánh AL dùng MU-plugin từ nền Tuần 2. Cần kiểm lại giao diện danh sách mobile khi tích hợp LI.
- **NL/KH:** Cấu hình chính thức hai vùng phí và bật COD trên nền chung vẫn thuộc NL/KH. Giữ ca thông báo hết hàng lặp cho NL. Lượt này kiểm COD demo ở TP.HCM, chưa chạy lại toàn bộ nghiệp vụ SePay, hủy, tồn và hoàn.
- **KH/YL:** Cần nhãn tuổi có nguồn theo SKU thật, dữ liệu danh mục/quy cách và ảnh tải lên cho máy dựng lại. QA dùng bộ sản phẩm giả, chưa kiểm toàn bộ 510 SKU hoặc ảnh CDN.
- **LO/PH:** Kế hoạch nhắc mua và ưu đãi tiếp tục là mục giữ chỗ theo đầu vào Tuần 2.
- **AL/leader:** Ca người dùng thật theo dòng 16 còn thiếu. Chưa chạy trên điện thoại thật hoặc kiểm lại tệp nhập SQL Laragon.

**Đủ để review lại nhánh AL.** Tám điểm xung đột đã được xử lý trên nhánh local có mốc đúng, các chặng COD đã kiểm và có dữ liệu đối chiếu. PR #8 gốc vẫn ở SHA cũ. Trước khi duyệt merge theo dòng 16, cần đưa nhánh sửa vào quy trình review và hoàn tất ca người dùng thật. Việc hiện mã đơn ở danh sách mobile phụ thuộc PR #6.

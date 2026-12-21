# Kết quả dựng chéo và hồi quy AL

Dùng mục 4 của `Dung-cheo.md` và bảng hồi quy trong hồ sơ bàn giao của Ái Linh. Dữ liệu và bằng chứng `22fa7f1` dùng để xác định ca cần chạy. Bốn lượt bên dưới được chạy mới từ ZIP + SQL.

| Mục | Giá trị |
| --- | --- |
| Nền ứng viên | `f7a69153c9b2e70e776e2afd23fe9de526a9af82` |
| SHA code trong ZIP và trong log Playwright | `90daf33aa8a37898647c6313041870d4986d14f8` |
| Môi trường | Windows, Apache 2.4.65, PHP 8.3.28, MariaDB 11.4.9, WordPress 7.1.4, WooCommerce 11.2.1 |
| Site và database mới | `http://127.0.0.1:18835/mammart/` và `mm_audit_al_dung_cheo` |
| Nạp SQL | 62 bảng, 547 sản phẩm công khai trước khi seed AL |
| Fixture | `MM-TA-DAN-1`, biến thể 1625, cha 1624, cỡ NB, tồn 40 |
| Bảo vệ khi chạy thử | Chặn HTTP ra ngoài và ngăn email trên bản test, test dừng tại checkout. |

## Năm điểm đã xử lý

| Điểm Ái Linh báo | Sửa trong bàn giao | Kiểm trên DB mới |
| --- | --- | --- |
| Rewrite /mammart/ thiếu trong ZIP cũ | Mẫu `mammart-subfolder.htaccess`, hướng dẫn Apache và permalink | Trang chủ, cửa hàng, trang sản phẩm NB, giỏ đều HTTP 200 trên Apache. Checkout khách chưa đăng nhập chuyển 302 đến tài khoản. |
| SQL báo 1046 khi chưa chọn DB | Ghi tạo/chọn tên database đích và lệnh CMD có `--database` | Nạp nguyên SQL vào DB mới, 62 bảng. Dump không có lệnh đổi DB. |
| Thiếu tên database thử và chế độ local | Ghi `MAMMART_TEST_DATABASE` cùng `WP_ENVIRONMENT_TYPE=local` | Fixture và tài khoản chạy đúng DB. Kiểm tên DB khác bị guard từ chối trước khi ghi tài khoản. |
| SQL thiếu biến thể NB | Ghi cách kiểm SKU, seed thử và kiểm sau seed | SKU NB vắng trước seed, sau seed ID 1625 xuất hiện và đủ tồn. |
| Thiếu mật khẩu admin và khách | Thêm công cụ thiết lập cục bộ, mật khẩu sinh tại chỗ | Đặt lại admin và tạo hai khách Customer. Hai khách đăng nhập trong AL-C01 và AL-C02. |

## Kết quả chạy

| Ca | 1366 px | 390 px | Kết quả |
| --- | --- | --- | --- |
| AL-C01 | Đạt | Đạt | Chọn NB ×2, vào giỏ, đăng nhập qua nút checkout. Trở về checkout với cùng SKU, ID 1625, số lượng 2 và tiền hàng 378.000 ₫. |
| AL-C02 | Đạt | Đạt | Khách có NB ×1 mở thẳng checkout. Được đưa đến trang tài khoản với đích quay lại checkout. Đăng nhập xong về checkout, ID 1625 và số lượng 1 giữ nguyên. |

[Log Playwright](AL-regression.json) · [HTTP và kiểm permalink](HTTP-kiem-dung.txt) · [Fixture NB](fixture-nb.json) · [Quy chiếu ZIP/SQL](../../../04-Ma-nguon-du-lieu/GOI-DUNG-CHEO-AL.md)

Ảnh theo tên ca và chiều rộng trong cùng thư mục, ví dụ [C01 desktop](AL-C01-1366-3-checkout.png), [C01 mobile](AL-C01-390-3-checkout.png), [C02 desktop](AL-C02-1366-2-ve-checkout.png) và [C02 mobile](AL-C02-390-2-ve-checkout.png). Đây là kiểm tự động bằng tài khoản giả. Không ghi kết quả UAT người thật, không đặt đơn thử qua cổng và không nghiệm thu phí giao HCM từ ca chưa điền địa chỉ.

## Phát sinh khi dựng

- Lần giải nén đầu ở thư mục QA quá sâu trên Windows lỗi tại một đường dẫn Jetpack. Dựng lại tại thư mục web có đường dẫn ngắn, giữ nguyên ZIP. Đã ghi vào manifest để người sau tránh lỗi.
- Dùng Apache riêng ở cổng 18835 và MariaDB loopback sẵn có với schema mới. Kiểm HTTP sau khi Apache nạp worker. Bản dựng có lớp chặn HTTP ngoài và email riêng của môi trường QA, giữ ngoài Git.
- Khởi tạo định danh và mật khẩu ngay trong site thử. Mật khẩu không đi cùng ảnh, log, ZIP hoặc PR.

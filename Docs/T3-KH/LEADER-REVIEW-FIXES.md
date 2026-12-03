# T3-KH · Kiểm và sửa sau review

## Mốc và phạm vi

| Mốc | SHA |
| --- | --- |
| Nền Tuần 2, PR #5 | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Head bài gốc Khánh, `feat/T3-KH-integration` | `49ae1e61ab23e62cafd5626688c881bf11d5ddc9` |
| Commit dữ liệu bổ sung của Khánh | `435a55d9` |

Nhánh `review/t3-kh-fix` lấy đúng nền Tuần 2. Đã xác nhận nhánh gốc có ba commit trên nền, chưa thấy PR GitHub của nhánh. Phạm vi sửa gồm dữ liệu SQL, cấu hình rewrite và tài liệu bàn giao KH. [Nhánh gốc KH](https://github.com/LiangKhanh/MamMart/tree/feat/T3-KH-integration) · [Sheet dòng 21, gồm phần bổ sung E–G](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A21:N21)

## Khánh đã làm

- Dựng lại nền Tuần 2 trên Laragon với theme, slug tiếng Việt, gateway mô phỏng, vùng giao và hai tài khoản thử. Báo cáo ghi lint, ca độc lập, ca Woo/HTTP, NFR, kết quả restore và lỗi theo chủ module. Bản bàn giao giữ trạng thái chưa đạt toàn luồng ở Tuần 2. [Báo cáo gốc T3-KH](T3-KH_Integration_Test_and_Defect_Report.md)
- Cập nhật CSV và SQL để tắt `_recurring_eligible` cho kem hăm `7321000000002`, thêm khăn ướt demo `MM-DEMO-KU-100`. Nhánh có 511 SKU CSV `simple` duy nhất gồm 510 SKU nền và một demo. Hai bản CSV chỉ khác SKU cũ ở cờ recurring và dòng mới của demo. [CSV KH](../../Data/mammart_woocommerce_FINAL_READY.csv)
- Kèm dump SQL đầy đủ trên nhánh gốc. Báo cáo Khánh ghi đã phục hồi sang DB tạm ở máy Khánh, 547 sản phẩm công khai và bốn bảng YL. Soát tĩnh dump xác nhận có 547 sản phẩm công khai, 7 biến thể công khai, đúng hai cờ recurring và tiền tố `wp_`.

## Leader sửa sau review

| File hoặc phạm vi | Bài gốc | Leader sửa và lý do | Kết quả kiểm |
| --- | --- | --- | --- |
| `SQL/T3-KH_recurring_eligible_patch.sql` | Tự chọn `mammart_db`, gắn URL GUID cố định, tắt cờ rộng theo tên giống kem hăm, chọn một bản ghi bằng `LIMIT 1` nếu trùng SKU demo. | Dùng database thử do client chọn và xác nhận trong phiên, bỏ tự chuyển DB. Giới hạn sửa trên đúng SKU mục tiêu, dùng URL của WordPress, khóa các lượt chạy patch và bỏ qua khi SKU demo hiện có mơ hồ. | Không xác nhận tên DB thì `SKIPPED`, dữ liệu giữ nguyên. Hai lượt hợp lệ trên source QA giữ một SKU và hai cờ đúng. SKU kem hăm canary khác vẫn có cờ `1`. Sau restore chạy lại vẫn cùng ID và số SKU. |
| `.htaccess` | Rewrite cố định `/mammart/` và chuyển thẳng về `/mammart/index.php`. | Dùng đích `index.php` tương đối để chạy cho đường dẫn cài đặt tại gốc hoặc thư mục con. | Xem ca Apache bên dưới. |
| `.gitignore` và dump gốc | Dump SQL đầy đủ 5.998.346 byte nằm trong nhánh gốc. | Loại dump thô khỏi gói local và thêm mẫu ignore đúng tên. Báo cáo lịch sử ghi rõ phạm vi của dump. | Diff từ nền đến gói sửa không chứa dump này. Dump đã soát có 3 hàng `wp_users`, 61 `wp_usermeta`, dữ liệu địa chỉ đơn, hồ sơ bé, phiên và `wp_options`. 62 lệnh `DROP TABLE`, không có `USE` hoặc `DROP DATABASE` cấp DB. Bảng API keys, payment tokens và webhooks có schema và không có bản ghi. Giá trị nhạy cảm được giữ ngoài log review. |
| `Docs/T3-KH/RESTORE-LOCAL.md` | Các bước sửa vùng ship, permalink và restore gắn với máy Khánh. | Ghi hai cách nạp SKU, xác nhận đúng DB/tiền tố, dựng backup thử sạch và các điểm cần đối chiếu khi restore. | Thực hiện nạp SQL và restore hai DB loopback riêng như dưới. |

## Kiểm lại trên máy review

- Soát dump gốc ở chế độ chỉ đọc. Tách các trường danh mục cho phép và dựng site WordPress/WooCommerce sạch với tài khoản QA mới. Dữ liệu tài khoản, đơn, phiên, cấu hình và hồ sơ bé từ dump gốc không được đưa vào site này. Tạo snapshot từ site sạch rồi import vào DB thử trống thứ hai. Bản dump QA nằm ngoài Git. Dump gốc chưa được restore trên máy này.
- DB `mammart_t3_kh_source` có 546 sản phẩm công khai trước patch do bỏ riêng SKU khăn ướt để kiểm ca tạo mới. Sau patch và khi chuyển sang `mammart_t3_kh_restore`, WooCommerce đọc 547 sản phẩm công khai và 7 biến thể công khai. SKU `MM-DEMO-KU-100` `#568` thuộc `bim` và `ta-khan-uot`, `publish`, `instock`, mua được, giá 45.000 ₫, tồn 100 và `_recurring_eligible=1`. Kem hăm `7321000000002` có cờ `0`. Chạy lại patch trên hai DB giữ đúng một SKU và không đổi giá/tồn.
- Đăng nhập WP Admin thành công trên site đã restore. `/cua-hang/` và trang sản phẩm trả HTTP 200. Thao tác thêm giỏ qua trình duyệt trả một dòng `MM-DEMO-KU-100`, số lượng 1, giá hàng 45.000 ₫ trong WooCommerce Store API. API vùng giao của Woo chọn đúng 20.000 ₫ cho HCM và 30.000 ₫ cho Hà Nội trên DB restore.
- Apache 2.4.65 định tuyến `/cua-hang/` và `/mammart/cua-hang/` đến đúng `index.php` của mỗi điểm cài đặt trong một phép thử cấu hình độc lập. Smoke test WordPress ở trên chạy qua máy chủ PHP local.
- Ca này xác minh bản restore sạch trên một bộ cài và hai DB loopback tách riêng. Bản sao lưu chỉ chuyển các trường danh mục đã lọc, giữ tài khoản QA của site thử. Chưa kiểm chuyển database giữa hai máy vật lý hoặc import toàn bộ CSV kèm ảnh từ xa.
- SKU đã đủ làm đầu vào kiểm mua lại của LO. Nhánh local `review/t3-lo-fix` có kết quả dùng chính SKU này trên site ghép từ kế hoạch tạo sẵn, ghi trong `Docs/T3-LO/LEADER-REVIEW-FIXES.md`. Khách tự tạo kế hoạch là ca ghép LO riêng.

## Đối chiếu đủ bảy phần T2 và NFR

| Gói | Bằng chứng Khánh nộp | Giới hạn và chủ xử lý |
| --- | --- | --- |
| AL | Theme đã bật và khách vào checkout bị chuyển về đăng nhập. | Chưa có hành trình đầy đủ desktop/mobile qua giỏ, đăng nhập, giữ SKU/số lượng và đặt đơn. Placeholder theo báo cáo thuộc AL. |
| NL | Hai phí giao và vòng COD tạo → duyệt → hủy với tồn `100 → 100 → 99 → 100`. | Báo cáo có đơn SePay `on-hold/Unpaid`; thiếu ca mock thanh toán đến trạng thái cuối và chứng cứ hoàn tiền/lặp trong chính bản KH. |
| LO | Test sandbox Plan/Reminder/Management/Event và có dữ liệu SKU cho Long. | Nền dùng sandbox T2. Woo Order, nhắc và mua lại phải thể hiện ở bài ghép LO. |
| PH | Sandbox 29 đạt, 1 `BLOCKED`. Site thử có kiểm vai trò cho màn hình sandbox. | Cổng vai trò là một phần T30. Thiếu bằng chứng nonce hoặc trọn luồng PH cấp, dùng và hoàn lượt coupon. |
| YL | Hồ sơ không tự opt-in, chặn lọc chéo và lọc 8 tháng có kết quả trên HTTP. | Nhãn từ mẫu T2-YL, chưa áp cho 510 SKU catalogue tại mốc này. |
| KH | 547 sản phẩm công khai, hai cờ recurring và log restore ở Laragon. | Lượt này xác nhận thêm restore bản sạch trên MariaDB và tính lặp của patch. Dump thô gốc tách khỏi gói hợp nhất. |
| LI | Báo cáo có hai chiều chặn xem đơn khác chủ và hai trạng thái giao diện khớp dữ liệu NL. | Đây là bằng chứng Khánh ghi lại. Chưa chạy lại ma trận LI trong lượt restore KH. |

BT2 `NFR-001` yêu cầu tìm kiếm/lọc ≤2 giây ở ít nhất 95% yêu cầu với tối đa 200 người dùng đồng thời, và xử lý thanh toán ≤5 giây ở ít nhất 95% lượt, ngoài thời gian cổng thanh toán. Báo cáo KH có 3 lượt HTTP mỗi URL localhost. Với lọc tuổi, giá trị lớn nhất 1.855,5 ms. Cửa hàng có trung bình 2.554,8 ms và lớn nhất 2.852,9 ms. Chưa có p95 đại diện, tải đồng thời hoặc thời gian xử lý thanh toán. Không đủ bằng chứng nghiệm thu NFR-001. [BT2 · NFR-001](https://docs.google.com/document/d/1R58J6XEawvIx0fAuOi5bS-dTnNjyHwSuP2-ffToxY0Y/edit?tab=t.qvkmzqfyyckp) · [NFR trong báo cáo KH](T3-KH_Integration_Test_and_Defect_Report.md#3-kết-quả-đo-nfr-http-trên-httplocalhostmammart-3-lượt-đo-mỗi-route)

## Kết luận merge

Dữ liệu SKU và bản sửa KH đủ review. Bản restore sạch đã được xác minh trong phạm vi danh mục trên MariaDB/WooCommerce thử. Nhánh gốc còn dump thô đã xuất hiện trên GitHub và không nên merge trực tiếp. Gói local có thể review để hợp nhất riêng dữ liệu/cấu hình. Nghiệm thu toàn hệ thống còn thiếu NFR, bằng chứng liên module và kiểm ở máy đích. Các lỗi riêng AL, NL, LO, PH, YL và LI vẫn theo chủ module tương ứng.

Bằng chứng local trong `.qa-t3-kh-fix` gồm `audit-results.json`, `restore-results.json`, `browser-results.json` và `rewrite-results.json`. Bản backup QA chỉ lưu ở thư mục đó.

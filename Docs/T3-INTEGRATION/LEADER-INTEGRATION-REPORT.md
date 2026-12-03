# Kiểm tích hợp Tuần 3 · Mầm Mart

Ngày kiểm 03/12/2026. Nhánh local `review/t3-integration`, nền Tuần 2 `bf4e8c0db5903edae87b085d7968f8df96f09afd`. Lượt kiểm chung ban đầu dùng `4739206ca414e4970ba0ebfd9cd43565dc9c0745`, với báo cáo tại `c9d2c7e6d9c510f779fd970b9cbde7c7ce18006d`. Lượt hoàn tất LO dùng mã `f0f7f33dda9d6bfedd2cb7ea29178f2deca79e1c`. [Phân công Tuần 3, dòng 16–22](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A16:N22) · [Nền Tuần 2](https://github.com/LiangKhanh/MamMart/commit/bf4e8c0db5903edae87b085d7968f8df96f09afd)

## Đầu vào và thứ tự ghép

Đã đối chiếu từng head của nhánh review với SHA yêu cầu và kiểm lịch sử có commit ghi chú. Ghép tuần tự từ trên xuống bằng merge local giữ hai cha. Cả bảy lượt dùng Git ort và tự ghép thành công, không có tệp cần giải quyết xung đột. Các nhánh cá nhân tiếp tục trỏ về đúng các SHA dưới đây.

| Phần | Nhánh local | Toàn bộ SHA đầu vào, gồm ghi chú | Merge local |
| --- | --- | --- | --- |
| KH | `review/t3-kh-fix` | `e0c8e1f732dcb79945e915efc619cf4d0dbff0ef` | `70c2eb06` |
| NL | `review/t3-nl-fix` | `1183b43479f898be6e9e5373a420cfb6601b01fc` | `205bc93b` |
| YL | `review/t3-yl-fix` | `b4cd6163a667d0fd0a595d26f210cc39d2760032` | `6215a8d7` |
| AL | `review/t3-al-fix` | `24239d23fe795326d14144307db620b1ebb6e53e` | `98795eb9` |
| LI | `review/t3-li-fix` | `6b196370294b486f7d6a811a4777a4cb3293bd96` | `50e909e0` |
| LO | `review/t3-lo-fix` | `3d6a582f952cba909a9e1fbe2668e1e6a4d2ed52` | `dac3d442` |
| PH | `review/t3-ph-fix` | `78210106387c8a85adb47ee48432334dc3a26e61` | `a3749b50` |

## Đóng góp gốc và các bản sửa cá nhân

| Phần | Thành viên bàn giao | Leader đã sửa trên nhánh cá nhân |
| --- | --- | --- |
| KH · Lương Lâm Khánh | Danh mục và SKU khăn ướt bổ sung, patch cờ nhắc mua, hướng dẫn phục hồi. | Giới hạn SQL vào DB thử được xác nhận và đúng SKU, kiểm chạy lặp, sửa rewrite theo thư mục cài, bỏ dump Tuần 3 khỏi gói và ghi quy trình dựng sạch. [Ghi chú KH](../T3-KH/LEADER-REVIEW-FIXES.md) |
| NL · Trần Hoàng Ngọc Lan | Vòng đời COD và SePay, tồn kho, hủy và hoàn, hợp đồng sự kiện. | Giữ một cơ chế 24 giờ, tách xác nhận tiền khỏi đóng gói, giữ idempotency thanh toán/tồn, xác thực hoàn thủ công và khóa đường lưu sửa đơn. [Ghi chú NL](../T3-NL/LEADER-REVIEW-FIXES.md) |
| YL · Hà Yến Linh | Nhãn tuổi có nguồn và danh sách chờ duyệt, nhập theo SKU và hồ sơ bé. | Giới hạn cập nhật SKU hiện có, nâng schema `dob_version`, khóa giao dịch duyệt, chỉ tăng version/phát sự kiện khi có thay đổi được duyệt. [Ghi chú YL](../T3-YL/LEADER-REVIEW-FIXES.md) |
| AL · Phạm Phương Ái Linh | Luồng mua, quay về checkout sau đăng nhập, cửa hàng và khung tài khoản. | Giải tám xung đột ở nhánh cá nhân dựa trên nền Tuần 2, chặn script ghi dữ liệu qua web, sửa giỏ 390 px và các chuỗi WooCommerce nhìn thấy trong luồng. [Ghi chú AL](../T3-AL/LEADER-REVIEW-FIXES.md) |
| LI · Lê Đình Liêm | Danh sách/chi tiết đơn, quyền xem, trạng thái và số tiền, mã đơn trên mobile. | Xác định nhãn hoàn toàn bộ bằng chứng cứ hoàn của NL/WooCommerce, giữ riêng chờ hoàn, hoàn một phần và hủy. [Ghi chú LI](../T3-LI/LEADER-REVIEW-FIXES.md) |
| LO · Nguyễn Thành Long | Kế hoạch/kỳ, đơn đầu và mua lại, adapter sự kiện và nhắc T−2. | Chỉ ghi liên kết khi Woo chấp nhận checkout, cho mua từ SKU hợp lệ trong kế hoạch lưu sẵn, sửa runner tương ứng. [Ghi chú LO](../T3-LO/LEADER-REVIEW-FIXES.md) |
| PH · Ngụy Trọng Phúc | Bộ điều kiện/ma trận ưu đãi, QA và chế độ kết nối chỉ đọc với YL/WooCommerce. | Đọc ID lịch sử của dòng coupon và trả lỗi kho có cấu trúc, giữ mặc định chờ chính sách trước khi đi vào đường ghi/cấp. [Ghi chú PH](../T3-PH/LEADER-REVIEW-FIXES.md) |

## Gói bàn giao `handover/tuan-3`

- Nhánh bàn giao lấy cây đã soát ở `1b6260374d2a4abc1a387336f7ee1e62ddd1cd6d` và tạo một commit mới có cha trực tiếp là nền Tuần 2. Bảy đầu nhánh review được ghi ở trên để giữ nguồn đóng góp.
- Bỏ `wp-config.php` và hai dump cũ `SQL/mammart_backup_t1.sql`, `SQL/mammart_T2_510_products.sql` khỏi cây bàn giao. Các tệp này vẫn có trong lịch sử nền. `wp-config-sample.php` dùng để tạo cấu hình tại chỗ. Dựng dữ liệu thử bằng CSV và patch hai SKU theo [hướng dẫn KH](../T3-KH/RESTORE-LOCAL.md).
- Loại batch nhập DB, runner AL gắn cứng máy thử, ảnh có dữ liệu hồ sơ/liên hệ và chuỗi truy cập đơn trong log. Giữ kết quả 37 ca gốc đã che dữ liệu, các ảnh bố cục đã soát và kết quả tích hợp ghi dưới đây. Runner PH dùng PHP từ PATH hoặc tham số `-PhpBinary`.
- Mã chạy theme, MU-plugin và các plugin trùng với `f0f7f33d`. Tiện ích đọc AL chạy lại trên site QA riêng với 0 lỗi, 0 cảnh báo. Runner PH trong bản sao QA ghi T2 29 PASS, 0 FAIL, 1 BLOCKED và T3 26 PASS, 0 FAIL, 4 BLOCKED. Ca CLI không bootstrap WordPress dừng với mã 2 như dự kiến. Site QA xác nhận PH chỉ đọc và khóa ghi coupon.

## Leader sửa thêm khi ghép

| File | Nguyên nhân và phần sửa | Kiểm trước/sau |
| --- | --- | --- |
| `wp-content/themes/mammart-ui/functions.php` | AL luôn in khối giữ chỗ dù LO đã đăng ký callback thật cho `mm-plans`. Dùng cùng phép nhận biết module cho nhãn menu và quyết định render giữ chỗ. | Playwright trước sửa thấy 1 tiêu đề LO và 1 khối giữ chỗ AL. Sau sửa thấy 1 tiêu đề LO, 0 khối giữ chỗ LO và 1 khối giữ chỗ ở `mm-offers` cho PH chỉ đọc. PHP lint đạt. Bằng chứng `plans-before.json`, `plans-after.json`. |
| `wp-content/plugins/mammart-recurring/src/RecurringAccount.php` | Form tạo kế hoạch cũ khóa vào ID 247, SKU và nhãn demo riêng của LO. Thay bằng danh sách lựa chọn catalog công khai và kiểm lại khả dụng/cờ LO ở máy chủ, dùng cờ của sản phẩm cha khi chọn biến thể. Giữ lựa chọn chu kỳ cũ, thêm xác nhận đăng ký bắt buộc, tạo Plan ở `PendingActivation` và Period đầu. | Trình duyệt thấy đúng một giao diện `mm-plans`. Tài khoản mới từ chối đăng ký thiếu xác nhận hoặc chọn SKU bị KH tắt cờ, sau đó tạo kế hoạch cho `MM-DEMO-KU-100`. |
| `wp-content/plugins/mammart-recurring/bin/test-t34.php`, `bin/test-t35.php` | Runner kiểm ID biến thể thật trong test double, sản phẩm đủ điều kiện từ catalog, từ chối SKU lạ/không đủ điều kiện và ghi riêng ID cha, ID biến thể. | CLI LO trả 35 đạt (T3.4), 33 đạt (T3.5), 22 đạt (T3.7). PHP lint và `git diff --check` đạt. |
| `Docs/T3-INTEGRATION/LEADER-INTEGRATION-REPORT.md` | Lưu SHA, thay đổi, kết quả thực tế và đầu việc còn mở của bản ghép. | Soát diff và đối chiếu các đầu nhánh. |
| Hồ sơ hợp nhất và kịch bản người dùng AL | Bổ sung [ERD](ERD.md), [Class](CLASS-DIAGRAM.md), [từ điển](DATA-DICTIONARY.md), [truy vết](TRACEABILITY.md) và [kịch bản AL](AL-USER-TEST-SCRIPT.md). | Đối chiếu BT3, quyết định Tuần 1–2, đặc tả KH, bàn giao LI, YL và schema/code. Quy tắc thiếu căn cứ có ghi ở từng phần. |

## Môi trường và dữ liệu

- WordPress riêng trên loopback, PHP 8.3.28, WooCommerce HPOS, MariaDB 11.4.9 cổng 23374 và database mới `mammart_t3_integration_qa`. Dùng bộ catalog JSON đã lọc chỉ gồm trường sản phẩm công khai của KH, dựng bằng Woo CRUD, sau đó chạy patch SQL có xác nhận tên DB. Giữ riêng fixture bán hàng AL và tài khoản giả. Hai dump Tuần 2 đã có từ nền được bỏ khỏi bản sao phục vụ QA. Dump Tuần 3 thô, tài khoản thật và `wp-config.php` thử nằm ngoài diff tích hợp. Không nạp dump gốc hoặc kết nối vào DB đang dùng.
- SePay chạy simulator local. PH giữ cấu hình chỉ đọc. WordPress chặn HTTP ra ngoài và ghi mail vào log QA. Coupon `int-qa-15000` được tạo thủ công trong WooCommerce QA.
- Các tên tệp bằng chứng dưới đây nằm trong thư mục QA cùng cấp worktree `.worktrees/.qa-t3-integration`. Các fixture, log và ảnh là dữ liệu làm việc local.

## AL → NL → LI

| Ca | Kết quả | Bằng chứng | Người xử lý |
| --- | --- | --- | --- |
| Danh mục → chọn NB → giỏ → đăng nhập → tự về checkout → đặt → mở đúng đơn | **Đạt** cả hai cổng trên hai kích thước. Desktop 1366 px có COD `#620` và SePay mock `#624`. Màn hình 390 px có SePay mock `#621` và COD `#625`. Cả bốn giữ biến thể ID 572, SKU `MM-TA-DAN-1`, số lượng 2. Giá dòng giỏ 378.000 ₫, không chồng chữ hoặc tràn ngang. | `checkout-results.json`, `checkout-swapped-results.json` và ảnh giỏ. HCM phí 20.000 ₫, tổng 398.000 ₫. Hà Nội phí 30.000 ₫, tổng 408.000 ₫. COD chờ xác nhận, SePay chờ thanh toán. LI hiện mã danh sách và mở đúng chi tiết. | AL, NL, LI |
| Duyệt COD, mock SePay, hủy và tồn kho | **Đạt** trên đơn thật của hai lượt browser, gọi các hàm/hook Woo và NL từ CLI QA. Tồn biến thể 40 trước duyệt, 38 sau mỗi lần xác nhận và về 40 sau hủy. Gọi lại không cộng/trừ lần nữa. Mỗi đơn có một sự kiện hủy, SePay có một sự kiện xác nhận. | `nl-pending.json`, `#620` hủy, `#621` chờ hoàn 408.000 ₫. | NL |
| Hạn SePay, giao dịch đến muộn, ghi hoàn thủ công | **Đạt** trên MariaDB QA với đồng hồ kiểm soát. `#622` đủ 24 giờ bị hủy một lần, `#623` còn thiếu một giây giữ `on-hold`. Tiền về muộn giữ đơn đã hủy, tạo cờ chờ đối soát và không đổi tồn. Với `#621`, NL từ chối sai số tiền và lần ghi lặp, ghi nhận đủ 408.000 ₫. | `nl-full.json`, log QA SePay có `IGNORED_DUPLICATE` và `LATE_AFTER_CANCEL -> REFUND_PENDING`. Trạng thái Woo của `#621` còn `refund-pending`, meta NL `Refunded` và dấu thời gian xác nhận làm căn cứ cho LI. | NL, LI |
| LI hiển thị hoàn tiền, mã/tổng đơn và quyền truy cập | **Đạt** ở 1366 và 390 px. Danh sách và chi tiết ghi “Chờ hoàn tiền” cho `#624`, “Đã hoàn tiền” cho `#621`. Đơn mua lại `#617` và đơn coupon `#619` mở đúng, từng khoản trong phần tổng kết khớp Woo. Tài khoản thử chưa có đơn thấy danh sách trống. Tài khoản khác và khách chưa đăng nhập không thấy chi tiết, tiêu đề và H1 không lộ mã của đơn có thật hoặc mã không tồn tại. | `orders-pending.json` và `orders-full.json` ghi quyền và các giá trị tiền trên danh sách/chi tiết. | LI |
| Ca với người dùng thật | **Chưa kiểm**. | Hai kích thước màn hình sử dụng Playwright và tài khoản giả. [Kịch bản mời người dùng thử AL](AL-USER-TEST-SCRIPT.md). | AL, leader |

## KH → LO → NL → LI

| Ca | Kết quả | Bằng chứng | Người xử lý |
| --- | --- | --- | --- |
| Khách tự tạo kế hoạch cho SKU KH | **Đạt** ở 390 px trên mã `f0f7f33dda9d6bfedd2cb7ea29178f2deca79e1c`. Tài khoản giả mới có 0 kế hoạch và 0 đơn. Khách chọn `MM-DEMO-KU-100`, số lượng 1, chu kỳ 28 ngày và xác nhận trên form. Kế hoạch `#626`, kỳ `#627`, `PendingActivation`. Sau khi tạo, giỏ vẫn trống, 0 đơn và tồn 98. | `reviewa-lo-e2e.json`, `reviewa-lo-created.png`. Quy tắc UC-LO01/04 dùng cờ catalog, chu kỳ đã chốt và xác nhận chủ động của khách. [Bàn giao Tuần 1](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.crclfxplre5l) · [LO tại nền T2](https://github.com/LiangKhanh/MamMart/blob/bf4e8c0db5903edae87b085d7968f8df96f09afd/wp-content/plugins/mammart-recurring/README.md#chốt-từ-tuần-1) | LO, KH |
| Đơn đầu và kích hoạt | **Đạt**. Khách bấm mua đưa đúng SKU vào giỏ rồi tự đặt đơn `#628` ở Checkout Block. Adapter đọc Plan `#626`, Period `#627`, `is_first_order=true`. SePay mock chỉ xác nhận thanh toán. Sau thao tác giả lập hoàn tất giao hàng, Plan mới Active, tồn 98 → 97 và mở kỳ `#629`. | `reviewa-lo-e2e.json` mục `first` và `reminder`. Mock thanh toán và hoàn tất do runner QA gọi trên cùng Woo/MariaDB. | LO, NL |
| T−2, đơn mua lại và LI | **Đạt**. Kỳ `#629` dự kiến 31/12/2026. Quét T−3 không gửi. Hai lượt quét T−2 ngày 29/12 ghi đúng một email mô phỏng. Hai lần mở link vẫn giỏ trống và chỉ có đơn đầu. Khách bấm mua, tự đặt đơn `#630` và mở đúng chi tiết tại LI. Giá 45.000 ₫, phí 20.000 ₫, tổng 65.000 ₫, “Chờ thanh toán”. Adapter trả `is_first_order=false`, còn ba trường raw NL vẫn `null`. Tồn vẫn 97 khi đơn mua lại chưa trả tiền. | `reviewa-lo-e2e.json`, `reviewa-lo-reminder.png`, `reviewa-lo-reorder-li.png` và log mail mô phỏng. | LO, NL, LI |
| Chẩn đoán lịch sử từ kế hoạch tạo qua fixture | **Đạt trong phạm vi fixture** tại `4739206c`. Đơn thường `#612` không gắn kỳ. Kế hoạch thử `#613`, đơn đầu `#615`/kỳ `#614` và đơn mua lại `#617`/kỳ `#616`. Dữ liệu này dùng cho chẩn đoán trước khi có form catalog. | `lo-ph-results.json`, `mail.jsonl`, `orders-full.json` có đơn mua lại mở từ LI trên desktop/mobile. | LO, NL, LI |

## KH → YL → PH

| Ca | Kết quả | Bằng chứng | Người xử lý |
| --- | --- | --- | --- |
| Schema và quyền hồ sơ, hồ sơ cũ/mới | **Đạt**. Cài YL Tuần 2 trước, có hồ sơ cũ và chưa có cột `dob_version`. Nạp YL bản ghép, bảng InnoDB nâng schema, hồ sơ cũ và hồ sơ tạo qua web đều v1. Chủ hồ sơ xem và gửi yêu cầu, tài khoản khác không thấy, khách chưa đăng nhập thấy form login. | `install.log`, `catalog-yl.json`, `profiles-browser.json`. | YL |
| Duyệt đồng thời, từ chối, version và sự kiện | **Đạt** trong hai tiến trình PHP cùng DB MariaDB, chạy hàm duyệt thật sau khi có khóa hàng. Hồ sơ cũ `#1` duyệt yêu cầu `#1`, DOB 20/06 → 19/06, v1 → v2, có đúng một sự kiện `EV-YL-1-v2`. Từ chối rồi duyệt lại yêu cầu `#3` giữ hồ sơ `#2` tại v1, không có sự kiện thêm. Lượt lặp với yêu cầu `#4` ghi một tiến trình duyệt thành công, tiến trình kia nhận yêu cầu đã hết chờ. Cả hai chờ khóa và hồ sơ `#2` lên v2 đúng một lần trong lượt này. | `request-ids.json`, `dob-events.jsonl`, `dob-verify.json` và `dob-race-verified.json`. Sự kiện v1 của hồ sơ mới được ghi riêng lúc tạo. | YL |
| Nhập nhãn và lọc trên Woo | **Đạt** cho import và ca biên storefront đã chạy. 214 SKU duy nhất có URL nguồn, 214 cập nhật, 0 tạo, 0 thiếu. CSV 23 SKU chờ duyệt nằm ngoài import. SKU `2452000000002` có nhãn [6,12), trên danh mục Sữa bột công thức vắng ở 5 tháng, hiện ở 6, vắng ở 12. | `catalog-yl.json`, `profiles-browser.json`. Đối chiếu 273 SKU để nguyên thuộc tài liệu review YL. | YL, KH |
| Mốc đủ tháng, DOB 29–31 | **Đạt với hành vi hiện tại của YL**. Ngày sinh 29, 30, 31/01/2026 cho 0 tháng vào 28/02 và 1 tháng vào 01/03. Ngày thường 15/02 chuyển 0 → 1 vào 15/03. Quy tắc ngày biên chung YL–PH giữ **chờ quyết định**. | `catalog-yl.json`, hàm tuổi của YL gọi từ WordPress. | YL, PH, leader |
| PH đọc hồ sơ và coupon Woo tạo sẵn | **Đạt ở chế độ chỉ đọc**. Trước duyệt đọc DOB đang có và không gán yêu cầu pending. Sau duyệt đọc DOB mới, ID yêu cầu và consent. Khách khác trả `WRONG_OWNER`. PH dùng `CURRENT_DOB:2026-06-19` từ hồ sơ. Đơn `#619` dùng coupon Woo có sẵn, giảm 15.000 ₫, phí 20.000 ₫, tổng 95.000 ₫. | `request-ids.json`, `dob-verify.json`, `lo-ph-results.json`. | PH, YL, LI |
| PH tự cấp, gửi email thật, giữ/trừ/hoàn lượt | **Chờ quyết định**. Cấu hình chỉ đọc, `usage_decision=PENDING_POLICY`. | Đã quan sát coupon thử và consent. Ca tự cấp và email thật chưa chạy. Xem [nhóm chính sách PH](../T3-PH/LEADER-REVIEW-FIXES.md#bảy-nhóm-cần-xác-nhận). | PH, leader |
| ERD, Class, từ điển dữ liệu và truy vết hợp nhất có phần LI | **Đã bổ sung**. Hồ sơ phân biệt mô hình thiết kế BT3, nền Tuần 2 và cách lưu/đọc sau T3. Truy vết quyền, mã đơn, tổng tiền và trạng thái LI về Woo/NL và ca kiểm. | [ERD](ERD.md) · [Class](CLASS-DIAGRAM.md) · [Từ điển](DATA-DICTIONARY.md) · [Truy vết](TRACEABILITY.md). | YL, LI, leader |

## KH · Dựng sạch và NFR

| Ca | Kết quả | Bằng chứng | Người xử lý |
| --- | --- | --- | --- |
| Dựng từ dữ liệu sạch | **Đạt**. Danh mục an toàn có 554 dòng nguồn. Trước patch đã dựng 546 sản phẩm công khai và 7 biến thể. Patch bổ sung SKU demo còn thiếu, đạt 547 sản phẩm trước fixture AL. Chạy patch hai lần cùng ID 569, một SKU `MM-DEMO-KU-100` giá 45.000 ₫, tồn gốc 100 và bật eligibility. SKU kem hăm `7321000000002` giữ cờ 0 sau chạy lại. | `catalog-run.log`, `kh-patch.log`, `catalog-yl.json`. | KH |
| NFR-001 p95 | **Chưa nghiệm thu**. Không chạy tải và đo p95 trên môi trường có mẫu/điều kiện đạt chuẩn. Ngưỡng tham chiếu là 95% tìm/lọc trong 2 giây dưới tải tối đa 200 người và thanh toán trong 5 giây, loại thời gian qua cổng thanh toán. | [BT2 NFR-001](https://docs.google.com/document/d/1R58J6XEawvIx0fAuOi5bS-dTnNjyHwSuP2-ffToxY0Y/edit?tab=t.qvkmzqfyyckp) · [Ghi chú KH](../T3-KH/LEADER-REVIEW-FIXES.md). | KH, leader |

## Đủ để demo phần nào

Dựng cửa hàng từ dữ liệu sạch, mua biến thể qua giỏ và đăng nhập, đặt COD/SePay mô phỏng, xem đơn LI, duyệt và kiểm tồn/hủy, hồ sơ bé và lọc tuổi trên WooCommerce, cùng PH đọc hồ sơ/đơn có coupon thử. Luồng LO cho SKU KH có thể demo từ tự đăng ký qua UI, đơn đầu hoàn tất, nhận nhắc T−2 mô phỏng, chủ động đặt lại và mở đúng đơn ở LI.

## Còn gì chặn merge

- YL/PH cần leader chốt ngày biên 29–31 và chuẩn dùng chung cho DOB/consent/event. Giới hạn hồ sơ và cách hiển thị SKU thiếu nhãn còn cần xác nhận theo review YL.
- PH còn các quyết định về nguồn nghiệm thu, SKU/ngưỡng/trần, sale/thuế/làm tròn, đăng ký muộn/bật lại consent, hạn mã sau sửa DOB, tự cấp coupon, giữ–trừ–hoàn lượt và email thật. Chế độ đã kiểm là chỉ đọc.
- Ca người dùng thật của AL **chưa chạy**, đã có kịch bản. KH **chưa nghiệm thu p95 NFR-001**. Đây là hai khoảng trống bằng chứng nếu merge đòi nghiệm thu đầy đủ.
- Các mục mở ngoài luồng SePay LO đã chạy còn COD định kỳ, retry email, thời điểm áp dụng chu kỳ mới và resume khi lịch cũ quá hạn. Quyết định các mục này dành cho phạm vi mở rộng, luồng LO của lượt này không cần thêm quyết định để chạy.

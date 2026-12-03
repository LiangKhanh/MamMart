# T3-PH · Kiểm và sửa sau review

## Mốc mã và nguồn

| Mốc | SHA |
| --- | --- |
| Nền Tuần 2 dùng cho lượt review | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Head PR #10 đã xác nhận qua GitHub và ref `refs/pull/10/head` | `e0a81a339162f8590a00f15e1c6ca38d8f0f66ea` |
| Commit nhập bài gốc vào nhánh local, cây Git trùng head PR | `d2efa924d6c35141d1b5bdbe0dc0aff9fd89dba0` |
| Commit mã sau sửa đã chạy QA | `99e5c312febe724e400abe7d1d903bca81626176` |

Nhánh `review/t3-ph-fix` xuất phát từ nền trên. PR #10 báo có thể hợp nhất về mặt Git tại thời điểm đọc. Đánh giá nghiệm thu bên dưới dựa trên các ca đã chạy và phạm vi chính sách. [PR #10 và bảy câu hỏi của Phúc](https://github.com/LiangKhanh/MamMart/pull/10) · [Sheet dòng 19](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A19:N19)

Đã đối chiếu [T3-CONDITIONS](../../wp-content/plugins/mammart-marketing/docs/T3-CONDITIONS.md), [T3-MATRIX](../../wp-content/plugins/mammart-marketing/docs/T3-MATRIX.md), [T3-QA-UPDATE](../../wp-content/plugins/mammart-marketing/docs/T3-QA-UPDATE.md) và [T3-QA-MANUAL](../../wp-content/plugins/mammart-marketing/docs/T3-QA-MANUAL.md). Kết quả trong note này là lượt kiểm riêng. Các báo cáo đã nộp của Phúc được giữ theo thời điểm thực thi của chúng.

## Phúc đã làm

- Tích hợp adapter đọc chủ hồ sơ, DOB đã duyệt và consent hiện tại từ YL. Đọc SKU, giá, biến thể, coupon, giỏ và đơn qua WooCommerce CRUD. Thêm trang kiểm tra chỉ đọc dành cho admin.
- Xây kho quyền lợi theo `campaign_id + baby_id`, giữ một mã khi thử lại, phục hồi sau lỗi cấp/link trong mô phỏng, xác thực chủ mã và hạn qua API, ghi audit và mô phỏng retry email bằng mã cũ.
- Mặc định là `integration-readonly`. Đường cấp WooCommerce có chốt cấu hình, môi trường và callback checkout. Các test gốc tách mô phỏng, Woo QA với coupon tạo sẵn và bằng chứng kiểm tay. [Bàn giao của Phúc](../../wp-content/plugins/mammart-marketing/docs/T3-HANDOFF.md)

## Bảy nhóm cần xác nhận

| Nhóm | Trạng thái và căn cứ | Việc cần leader quyết |
| --- | --- | --- |
| 1. Nguồn nghiệm thu | **Chốt cho lượt review này** là `bf4e8c0` theo chỉ định hiện tại. Dòng 19 yêu cầu đồ giao T2 chốt 16/11. Dòng tổng kết của T2-PH chưa có kết luận hoặc manifest riêng. Bàn giao ghi sáu quyết định NL ngày 18/11 là quy tắc đơn, tồn, hoàn tiền và phí giao. [Sheet dòng 19](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A19:N19) · [Bàn giao nhóm](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.byqolfytatm9) | Xác nhận bộ SHA để nghiệm thu cuối, gồm YL, NL, KH và LI. Xác định các bản bổ sung ngoài nền sẽ đi vào lượt tích hợp nào. |
| 2. SKU, ngưỡng mua và trần giảm | **Chốt một phần.** Giảm 15% cho đồ dùng ăn dặm đủ điều kiện, loại thực phẩm và hàng ngoài phạm vi. Không giảm phí giao. Chưa có whitelist SKU/biến thể, ngưỡng, cơ sở tính ngưỡng và trần VND. Bộ QA dùng SKU ăn dặm giả riêng. [Thẻ chốt Phúc, mục 5–6](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) | Duyệt SKU/biến thể và nhóm loại trừ chính thức, ngưỡng và cơ sở tính ngưỡng, trần hoặc quy định không đặt trần. |
| 3. Hàng sale, thuế và làm tròn | **Chưa chốt.** `CURRENT_WOO_PRICE`, `NO_TAX`, `HALF_UP_VND` thuộc cấu hình mô phỏng. Mức 15% và phạm vi tiền hàng đã chốt. [Thẻ chốt Phúc, mục 5–6 và việc còn thiếu](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) · [Cấu hình tích hợp](../../wp-content/plugins/mammart-marketing/config/integration.php) | Xác định có áp cho hàng sale không, dùng giá nào, tính giảm trước hay sau thuế và làm tròn theo dòng hay toàn đơn. |
| 4. DOB 29–31, đăng ký muộn và bật lại consent | **Chốt một phần.** Mốc đủ 6 tháng, đăng ký muộn trong tháng xét sau một ngày và không cấp bù sang tháng sau. Consent riêng và opt-out dừng cấp/gửi mới. `MAX_PROFILE_CREATED_AND_GRANT` là cách thử. Quy tắc tính tuổi của YL chưa thay thế quy tắc phát mã PH. [Thẻ chốt Phúc, mục 3–4, 8–10, 12](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) · [T3-CONDITIONS](../../wp-content/plugins/mammart-marketing/docs/T3-CONDITIONS.md) | Chốt cách xử lý tháng đích thiếu ngày 29–31, mốc bắt đầu tính một ngày khi thời điểm tạo hồ sơ và opt-in khác nhau, hành vi bật lại consent và múi giờ của dữ liệu nghiệm thu. |
| 5. Hạn mã khi sửa DOB | **Chốt một phần.** DOB đã duyệt dùng để xét nếu bé chưa có mã. Sửa sau khi đã cấp không phát mã mới. Mặc định chương trình hết hạn cuối tháng bé đủ 6 tháng và mã cũ vẫn còn hiệu lực khi khách opt-out. Bài gốc giữ hạn đang lưu và báo `PENDING_POLICY` cho trường hợp sửa DOB sau cấp. [Thẻ chốt Phúc, mục 8, 11–12](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) · [T3-CONDITIONS](../../wp-content/plugins/mammart-marketing/docs/T3-CONDITIONS.md) | Xác nhận giữ hạn gốc hay cách điều chỉnh hạn sau khi DOB mới được duyệt, bao gồm coupon đã hết hạn. |
| 6. Giữ, trừ và hoàn lượt | **Chốt một phần.** Mỗi bé một quyền lợi, mã đúng chủ, mỗi đơn một mã và mỗi mã dùng thành công một lần. Sáu quyết định NL ngày 18/11 quy định tiền, tồn và phí giao. Chưa có ánh xạ trạng thái đơn sang lượt mã. [Thẻ chốt Phúc, mục 7 và việc còn thiếu](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) · [Bàn giao nhóm](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.byqolfytatm9) | Chốt sự kiện giữ và tính một lượt dùng thành công cho COD/SePay, khi nào nhả lượt do hủy hoặc hết TTL và có hoàn lượt khi hoàn một phần/toàn bộ hay không. |
| 7. Email thật | **Chốt một phần.** Email nội dung + mã là thiết kế nhóm. Trước gửi và gửi lại phải có consent hiện tại, gửi lại dùng mã cũ. Gửi thật và chính sách vận hành chưa được duyệt trong lần review này. [Thẻ chốt Phúc, mục 2–4, 12–13](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.18f2wjbjwpml) | Quyết định email thật có thuộc nghiệm thu không. Nếu có, chốt môi trường, người nhận được phép, dịch vụ gửi, lịch và cơ chế retry. |

## Leader sửa sau review

Đường dẫn trong bảng tính từ `wp-content/plugins/mammart-marketing/`.

| File | Bài gốc | Leader sửa và lý do | Kết quả kiểm lại |
| --- | --- | --- | --- |
| `src/Integration/WooReadAdapters.php` | Lấy ID coupon của đơn bằng cách tra chuỗi mã trong kho coupon hiện tại. | Đọc ID lịch sử trong `coupon_info` hoặc `coupon_data` của dòng coupon trên đơn. Khi dòng đơn không lưu ID hợp lệ, trả `null`. Mã coupon có thể được xóa và tạo lại với một ID khác. | Bài gốc đọc nhầm coupon `#16` cho đơn thử `#13` vốn dùng coupon `#12`. Bản sửa đọc đúng coupon gốc `#26` của đơn `#27` dù mã đã được tạo lại ở coupon `#32`. Inspector web cũng trả ID `#26`. |
| `src/Integration/IssueStores.php` | Lỗi truy vấn hoặc ghi bảng PH có thể thoát ra ngoài dưới dạng exception khi luồng đang giữ khóa. | Dùng lỗi riêng cho lưu trữ PH và trả `BLOCKED / ISSUE_STORAGE_UNAVAILABLE` trong phiên giữ khóa. Nhánh `finally` vẫn nhả khóa. | Trên MariaDB thử, gọi đường cấp với prefix `ph_fail_*` chưa cài bảng. Bài gốc ném `RuntimeException`. Bản sửa trả trạng thái có cấu trúc. Cấu hình mặc định vẫn trả `PENDING_POLICY` trước khi vào kho hay gọi writer. |
| `tests/t3/run.php`, `tests/t3/support.php` | Mock đơn kiểm tổng và quyền. | Bổ sung kiểm snapshot Woo, snapshot cũ và thiếu snapshot, với ID coupon sống khác ID lịch sử. | `I22` đạt. Toàn bộ runner T3 giữ số lượng và phân loại như bảng bên dưới. |

## Kiểm lại theo loại bằng chứng

| Phạm vi | Kết quả quan sát |
| --- | --- |
| Mock / stub | T2 có 29 `PASS`, 1 `BLOCKED`, 0 lỗi. T3 có 26 `PASS`, 4 `BLOCKED`, 7 `PENDING_POLICY`, 0 lỗi. Mock cấp lặp giữ một quyền lợi và một mã. Lỗi mô phỏng sau lưu coupon phục hồi cùng mã. Opt-out dừng cấp mới và gửi lại. 29 file qua kiểm cú pháp, 10 guard stub đạt. |
| Nguồn YL trên WordPress và DB QA | Hồ sơ `#5` của tài khoản `#10` còn DOB `2026-06-01` khi sửa đang chờ. Sau khi nạp bản ghi duyệt giả `#3`, PH đọc `2026-06-02`. Kiểm khách khác, khách vãng lai và opt-out mới nhất. Ca duyệt bằng giao diện YL chưa chạy trong lượt này. |
| WooCommerce QA, coupon tạo sẵn `#26` | PHP chạy giỏ Woo và tạo đơn `#27` qua `WC_Checkout::create_order()` trong DB dùng HPOS. Bát đủ điều kiện 400.000 ₫ + thực phẩm 120.000 ₫, giảm 60.000 ₫. HCM ship 20.000 ₫, tổng 480.000 ₫. Hà Nội ship 30.000 ₫, tổng 490.000 ₫. Woo từ chối người khác theo giới hạn email của fixture. API PH kiểm riêng đúng chủ, hết hạn và một mã. Preview PH chạy với tham số thử trong bộ nhớ. |
| Hủy và hoàn Woo QA | Đơn chưa trả `#27` chuyển sang hủy trong CLI QA, PH đọc đúng người hủy. Đơn riêng `#29` xác nhận trả qua SePay mô phỏng, fixture chuyển sang `refund-pending` với 480.000 ₫ gồm ship. PH đọc đúng số chờ hoàn, bản ghi Woo hoàn một phần 100.000 ₫ và lũy kế toàn bộ 480.000 ₫. `usage_decision` vẫn là `PENDING_POLICY` và phép đọc của PH không đổi lượt. Các bước hủy trên giao diện và hoàn qua cổng thanh toán chưa chạy. |
| MariaDB của PH | Hai tiến trình thử cùng khóa nhận `RESERVED` và `EXISTS` với cùng quyền lợi và mã đã giữ. Mục này kiểm kho PH thật trên DB QA, không tạo coupon Woo. Ca thiếu bảng đã được tái hiện và kiểm lại sau sửa. |
| Inspector trên Chromium | Guest `302` về đăng nhập, customer `403`, admin thiếu hoặc sai nonce đều `403`. Admin hợp lệ `200`, đọc đúng DOB và ID coupon lịch sử. Sai chủ trả `WRONG_OWNER` cho hồ sơ và đơn. |
| Luồng PH tự cấp coupon rồi dùng ở checkout | `PENDING_POLICY` cho cấu hình chiến dịch. `BLOCKED` cho ca tự cấp qua Woo và phục hồi sau khi Woo lưu coupon vì chốt ghi và callback checkout native chưa sẵn sàng. Chưa kiểm luồng tự cấp, dùng và thử lại trên checkout Classic/Block từ mã PH tự phát. |

Môi trường QA dùng WordPress/WooCommerce riêng với MariaDB loopback, dữ liệu giả và cổng thử độc lập. Marketing tại plugin vẫn `integration-readonly`, `allow_coupon_writes=false`. Bộ chặn QA trả `false` cho `wp_mail` và từ chối HTTP ra ngoài. Chưa thử với người dùng thật. Bằng chứng local gồm `native-original.json`, `native-fixed.json`, `reservation-summary.json`, `inspector-results.json` và `public/wp-content/plugins/mammart-marketing/reports/t3/verification.json` trong thư mục `.qa-t3-ph-fix`.

## Kết luận merge

Hai sửa lỗi PH, adapter chỉ đọc và cấu hình marketing tắt đã đủ để review như một gói tích hợp chỉ đọc. Có thể cân nhắc merge với phạm vi đó sau khi leader duyệt diff. Hạng mục tự cấp coupon chính thức, kiểm tại checkout, vòng đời lượt mã và email thật chưa đủ điều kiện nghiệm thu hoặc bật trên bản chung. Phạm vi kiểm hiện tại dùng YL/NL/LI của nền Tuần 2. Bằng chứng Phúc ghi về mã đơn trong tiêu đề LI và thay đổi `dob_version` của YL thuộc các PR phụ thuộc, chưa được kiểm lại trong lượt PH này. [PR #6 LI](https://github.com/LiangKhanh/MamMart/pull/6) · [PR #9 YL](https://github.com/LiangKhanh/MamMart/pull/9)

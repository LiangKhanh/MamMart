# T3-LO · Kiểm và sửa sau review

## Mốc mã và đầu vào

| Đầu vào | SHA |
| --- | --- |
| Nền Tuần 2, PR #5 | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Bài gốc Nguyễn Thành Long, `feat/T3-LO-integration` | `42c5db27b42ea5c3dcd9ea7129c33a8202c49cc1` |
| Commit đưa nguyên bài gốc vào nhánh local | `143d01f295bf374f734fcd3f22f5c78eee3dc12e` |
| Mã LO đã sửa và dùng cho cả hai lượt QA | `51661c1b35bbdc297c606d9c8f55e4ea77822603` |
| NL ghép riêng trong site QA thứ hai | `d48a9db573f03e95917933acfa0509ab86a3b55c` |
| CSV nguồn của KH cho đúng một SKU trong site QA thứ hai | `49ae1e61ab23e62cafd5626688c881bf11d5ddc9` |

Nhánh local `review/t3-lo-fix` xuất phát từ nền Tuần 2. Phần plugin LO trong commit nhập bài có cùng cây Git với bài gốc. Lượt ghép QA dùng ba file `contract-events-and-samples.php`, `order-workflow.php`, `sepay-simulator.php` của NL và một dòng hàng của KH. Commit sửa LO gồm mã module và các ca kiểm của LO.

Nguồn đối chiếu [dòng 18 của Sheet](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A18:N18), [nhánh gốc của Long](https://github.com/LiangKhanh/MamMart/tree/feat/T3-LO-integration), [bàn giao T3-LO](../../wp-content/plugins/mammart-recurring/docs/T3-LO_HANDOVER.md) và [dữ liệu KH](https://github.com/LiangKhanh/MamMart/tree/49ae1e61ab23e62cafd5626688c881bf11d5ddc9).

## Long đã làm

- Nối Plan và Period với WooCommerce Order, lưu context của giỏ và ghi ba meta LO khi checkout. Adapter dùng stream sự kiện NL của nền Tuần 2 và đọc context thật từ Woo Order. `PaymentConfirmed` có trong stream. LO mở kỳ kế tiếp khi nhận `OrderCompleted`.
- Thêm trang kế hoạch, nút mua do khách bấm, quét nhắc T−2, biên nhận gửi mail và chống lặp. Kỳ bỏ lỡ hoặc đơn mua lại bị hủy dẫn đến `Paused`. Mỗi đơn hỗ trợ một context Plan/Period.
- Bằng chứng trong bàn giao dùng `T3-LO-DEMO-DIAPER-M-01` với nhãn `T3-LO DEMO DATA`. Kế hoạch `#254`, kỳ `#255` và `#257`, đơn đầu `#256` đã hoàn thành qua SePay mô phỏng. Đơn mua lại `#258` ở `on-hold/Unpaid` và xuất hiện trên T2-LI. Giá hàng 89.000 ₫. Tồn kho giảm từ 20 xuống 19 lúc xác nhận đơn đầu. SKU demo riêng đã được leader cho phép vì dữ liệu KH ở nền Tuần 2 chưa dùng được cho ca này. [Bàn giao T3-LO](../../wp-content/plugins/mammart-recurring/docs/T3-LO_HANDOVER.md)

## Leader sửa sau review

Các đường dẫn trong bảng tính từ `wp-content/plugins/mammart-recurring/`.

| File hoặc phạm vi | Bài gốc làm gì | Leader sửa thêm gì | Lý do | Kiểm lại và kết quả |
| --- | --- | --- | --- | --- |
| `src/RecurringCheckout.php` | Ở Checkout Block, ghi meta và gắn kỳ ngay tại bước đồng bộ request với đơn nháp. | Ghi nhận ID từ `POST /wc/store/v1/checkout`. Chờ Woo xác thực và chạy hook `woocommerce_store_api_checkout_order_processed` rồi mới ghi, đọc lại meta và gắn kỳ ở priority 20. NL phát `OrderPlaced` ở priority 25. | Bài gốc để kỳ `#252` bị gắn vào `checkout-draft #253` dù request bị từ chối trước validation. Stream chưa có `OrderPlaced`. | Cùng lỗi 400 được mô phỏng trên hai site sau sửa. Kỳ vẫn `open`, đơn nháp chưa có meta LO. Gửi lại request hợp lệ tạo đúng liên kết, tiếp tục được cả hai luồng. |
| `src/RecurringAccount.php` | Trang tài khoản chỉ hiện và xử lý nút mua cho sản phẩm demo của Long. | Nút và thao tác mua dùng sản phẩm hoặc biến thể đã lưu của kế hoạch, kiểm tra trạng thái công khai, quan hệ cha–biến thể và cờ đủ điều kiện hiện hành. Giữ luồng tạo kế hoạch demo hiện có. | Trên site ghép, bài gốc liệt kê kế hoạch `#11` cho SKU KH nhưng không hiện nút mua. | Kế hoạch demo của Long và kế hoạch đã lưu dùng SKU KH đều mua được. Bấm lại giữ một dòng giỏ. Hết hàng bị chặn. Giá mới được Woo sử dụng ở đơn mua lại. |
| `bin/test-t34.php` | Fixture kiểm meta được ghi ở hook đồng bộ request. | Kiểm hai bước checkout và quy định kỳ vẫn mở ở giai đoạn đơn nháp. Giữ các ca sai route, sai phương thức và lỗi đọc lại meta. | Bắt hồi quy liên kết kỳ quá sớm. | 35 ca đạt. |
| `bin/test-t35.php`, `bin/test-t37-reminder.php` | Fixture T3.5 và T3.7 gọi trực tiếp bước ghi context cũ. | Cho fixture chạy đủ hai bước hook. | Giữ cách kiểm luồng sự kiện và scheduler theo lifecycle mới. | 32 và 22 ca đạt. |
| Adapter, xử lý sự kiện, lịch nhắc, mã NL và giao diện LI | Đã có ranh giới dữ liệu và luồng xử lý riêng. | Kiểm hành vi hiện tại. | Cả hai site xác nhận đúng cách LO lấy context, chống lặp và mở đơn qua T2-LI. | Kết quả theo từng site ở dưới. |

## Bằng chứng QA

Hai site WordPress/WooCommerce dùng hai database tách riêng trên MariaDB loopback. Cả hai lượt dùng tài khoản QA, thao tác qua trang tài khoản, giỏ và LI trên Chromium, với một `POST` Checkout Store API có chủ đích trong phiên của khách. Mở trang, mở link email và bấm mua chỉ dẫn đến kỳ hoặc giỏ. Các phép đếm Woo xác nhận lúc đó chưa có đơn mới. SePay và email chạy mô phỏng. Mốc T−2, mốc hoàn thành kỳ mua lại KH và ca bỏ lỡ dùng thời gian kiểm soát. Chưa thử với người dùng thật.

### LO trên nền Tuần 2 · SKU demo riêng của Long

| Chặng | Kết quả quan sát |
| --- | --- |
| Tạo kế hoạch và đặt đơn đầu | Tạo qua UI kế hoạch `#259`, kỳ đầu `#260`, đặt đơn `#261` với SKU `T3-LO-DEMO-DIAPER-M-01`, số lượng 1, giá hàng 89.000 ₫. SePay mô phỏng và hoàn tất đơn đưa tồn từ 20 xuống 19. |
| Sự kiện lặp, nhắc T−2 và link | Phát lại `OrderCompleted` cho `#261` hai lần. Kỳ mua lại `#262` chỉ xuất hiện một lần. Quét T−3 chưa gửi, quét T−2 hai lần gửi một email mô phỏng. Mở link hai lần vẫn chỉ có đơn đầu và giỏ trống. |
| Giá, tồn và LI | Tồn 0 chặn thêm giỏ. Khôi phục tồn 19, đặt đơn `#263` với giá mới 93.000 ₫. T2-LI hiển thị “Chưa thanh toán / Chờ thanh toán” và mở đúng `/my-account/view-order/263/`. |
| Hủy và đơn thường | Hủy `#263` đưa kế hoạch sang `Paused`. Phát lại `OrderCancelled` hai lần giữ đúng hai kỳ. Đơn thường `#264` đặt với cùng SKU từ giỏ thường, Woo không có meta LO và adapter trả `null`. |

### LO ghép NL và SKU khăn ướt của KH

SKU `MM-DEMO-KU-100` được lấy từ dòng tương ứng trong `Data/mammart_woocommerce_FINAL_READY.csv` của KH bằng Woo CRUD, với tên, mô tả, danh mục, tag, giá 45.000 ₫, tồn 100 và `_recurring_eligible=1`. Kế hoạch ban đầu của khách QA được tạo bằng `RecurringRecords` cho SKU đã nạp. Màn hình tạo kế hoạch demo chưa có chức năng để khách tự chọn SKU KH.

| Chặng | Kết quả quan sát |
| --- | --- |
| Kế hoạch đã lưu và đơn đầu | Kế hoạch `#20`, kỳ đầu `#21`, đơn `#22` với SKU `MM-DEMO-KU-100`, số lượng 1, giá hàng 45.000 ₫. SePay mô phỏng và hoàn tất Woo đưa tồn 100 xuống 99. |
| T−2 và mua lại | Kỳ `#23` dự kiến 30/12/2026. T−3 chưa gửi, quét T−2 hai lần ghi đúng một email. Mở link hai lần giữ giỏ trống. Hết hàng chặn thêm giỏ. Sau khi khôi phục tồn 99 và cập nhật giá, khách đặt đơn `#24` với giá hàng 49.000 ₫. |
| LI và hoàn tất mua lại | T2-LI hiển thị “Chưa thanh toán / Chờ thanh toán” và mở đúng `/my-account/view-order/24/`. Sau SePay mô phỏng và hoàn tất đơn, tồn còn 98. Mốc hoàn tất kiểm soát là `2026-12-30T17:00:00+07:00` trên Woo và sự kiện NL, adapter đưa đúng mốc vào chu kỳ. Phát lại sự kiện hai lần giữ đúng một kỳ sau mua lại `#25`. |
| Email lỗi, bỏ kỳ và đơn thường | Kỳ `#25` ghi `FAILED/WP_MAIL_FAILED` đúng một lần, `sent_at=null`. Đến ngày dự kiến kỳ vẫn mở. Quá ngày chuyển sang `missed`, kế hoạch sang `Paused` và không tạo đơn. Đơn thường `#26` với cùng SKU không gắn kỳ. |

### Ba lớp dữ liệu

| Lớp | Kết quả |
| --- | --- |
| WooCommerce Order | Đơn đầu lưu `_mammart_lo_plan_id`, `_mammart_lo_period_id`, `_mammart_lo_order_role=initial`. Đơn mua lại lưu cùng plan, đúng kỳ mới và role `reorder`. Đơn thường ở cả hai DB không có các meta này. |
| Payload NL lưu thật | T2-NL không có ba trường `plan_id`, `period_id`, `is_first_order` trong sự kiện thử. NL `d48a9db` có các khóa với giá trị `null` ở cả đơn đầu, mua lại và đơn thường. Ba meta riêng của NL `_mammart_plan_id`, `_mammart_period_id`, `_mammart_is_first_order` đều vắng trên các Woo Order đã kiểm. |
| Adapter LO | Từ meta Woo của LO, chuẩn hóa đúng `plan_id`, `period_id` và `is_first_order=true` cho đơn đầu, `false` cho mua lại. `is_first_order` được suy ra từ role. Adapter trả `null` cho đơn thường. |

Các script PHP của Long chạy lại trên bản mã đã sửa đạt 163 kiểm tra gồm 19 Plan, 25 quản lý, 15 hợp đồng sự kiện, 15 nhắc, 35 T3.4, 32 T3.5, 22 T3.7. Đây là các ca fixture có kiểm soát. Các mã đơn trong hai bảng QA đến từ WooCommerce và MariaDB thật ở hai site thử riêng.

## Việc còn mở và kết luận merge

- **AL** còn placeholder `mm-plans` của theme trên nền Tuần 2. Trình duyệt xác nhận cùng trang có giao diện LO và câu “Mục này do T2-LO phụ trách”. AL cần xử lý phần khung tài khoản ở bản tích hợp. [Theme nền Tuần 2](https://github.com/LiangKhanh/MamMart/blob/bf4e8c0db5903edae87b085d7968f8df96f09afd/wp-content/themes/mammart-ui/functions.php#L136-L145)
- **KH và LO** cần chốt cách đưa SKU đủ điều kiện lên môi trường tích hợp và cách khách tạo kế hoạch cho SKU đó. Ca KH trong note chứng minh mua từ kế hoạch đã lưu bằng dữ liệu đúng SKU. Danh mục đầy đủ và luồng khách tự tạo kế hoạch KH chưa được kiểm trong lượt này.
- **NL và LI** cần thống nhất điểm nối nếu module khác đòi ba trường recurring xuất hiện ngay trong payload NL. Nhãn hoàn tiền LI nằm ngoài phạm vi sửa và chưa được kiểm lại. Kết quả LI trong lượt này giới hạn ở danh sách và chi tiết đơn mua lại đang chờ thanh toán.
- Nhóm còn các quy tắc mở về COD định kỳ, retry email, đổi chu kỳ sau nhắc và Resume khi ngày dự kiến đã qua. Ca lỗi mail xác nhận hành vi hiện tại chỉ ghi nhận `FAILED` một lần. [Giới hạn và tiêu chí mở trong bàn giao](../../wp-content/plugins/mammart-recurring/docs/T3-LO_HANDOVER.md)

Mã LO đã đủ để review lại. Chưa đề nghị merge để công bố luồng KH cho khách trước khi xử lý placeholder, chốt dữ liệu và có một lượt tích hợp với luồng tạo kế hoạch KH qua UI. Hai nhánh sửa AL/NL và nhánh gốc được giữ ở mốc đã đọc.

# T3-NL — Sửa sau review của trưởng nhóm

| Mốc | SHA |
|---|---|
| Nền Tuần 2 đã chốt | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Bài nộp Ngọc Lan và head PR #7 tại lúc đối chiếu | `2cc7c0d9ecaaa54b7b0133e375a0bfeed3f52e05` |
| Bản mã sau xử lý đã kiểm | `d48a9db573f03e95917933acfa0509ab86a3b55c` |

Nhánh local `review/t3-nl-fix`. Commit sau SHA đã kiểm chỉ bổ sung biên bản. Căn cứ là [dòng 17 của Sheet](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A17:N17), [quyết định ngày 18/11](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.byqolfytatm9#heading=h.usw7eade6dzt) và [PR #7](https://github.com/LiangKhanh/MamMart/pull/7). PR xuất phát từ đúng SHA nền. Áp tám tệp của bài nộp vào worktree riêng.

## Ngọc Lan đã làm

- Thêm tác vụ quét SePay quá hạn, giữ chặn tự hủy COD, thêm các mốc đóng gói, hoàn thành và hủy.
- Mở rộng JSON giao ước và tám đơn mẫu O-1001–O-1008. Thêm dữ liệu theo dõi hoàn tiền thủ công và hiển thị mốc xử lý ở trang chi tiết đơn.
- Khóa khả năng sửa dòng hàng qua giao diện quản trị và ẩn nút sửa địa chỉ. Bàn giao bảng trường, sơ đồ và báo cáo trước/sau. `T3-NL_README.md` và `T3-NL_LOI_CUA_NGUOI_KHAC.md` rỗng trong bài gốc. Hai báo cáo kiểm gốc vẫn giữ nguyên.

Chạy đối chiếu bài gốc trên QA cho thấy đồng thời có hai hook hủy. Hook riêng từ Tuần 2 vẫn hủy được đơn mock đúng hạn. Bài gốc ghi `packing_started_at` cho đơn SePay còn ở `confirmed`, chấp nhận ghi hoàn tiền trên đơn COD chưa thu và xuất `is_first_order=true` cho đơn không có kế hoạch.

## Leader sửa sau review

| File hoặc phạm vi | Bài gốc làm gì | Leader sửa thêm gì | Lý do | Kiểm lại bằng gì và kết quả |
|---|---|---|---|---|
| `order-workflow.php`, đối chiếu `sepay-expiry.php` | Thêm một lượt quét vào `woocommerce_cancel_unpaid_orders`. Bộ lọc của Core có thể coi đơn SePay chưa Paid là hủy được theo thời hạn giữ tồn. | Bỏ lượt quét trùng và giữ điều kiện loại COD ở hook Core. Dùng nguyên `mammart_expire_sepay_orders` từ nền, lịch mỗi giờ, đúng gateway `mammart_sepay` và bảo vệ ngày trả, meta tiền, đơn mẫu. | Quyết định 18/11 tách 24 giờ khỏi giữ tồn và loại COD. Slug JSON `mammart-sepay` không phải ID gateway. | Chạy cả hook Core và hai lượt hook riêng. Đủ 24 giờ và trả thiếu quá hạn bị hủy một lần, mỗi đơn có một sự kiện và không cộng tồn. Bảy ca ngoài điều kiện giữ trạng thái. |
| `sepay-simulator.php` và `order-workflow.php` | Bài T3 kế thừa simulator dùng `processing` làm bước trung gian khi nhận tiền và coi trả dư là đủ. T3 gắn mốc đóng gói vào chính bước trung gian. | Chỉ nhận đơn của cổng mock. Đúng số tiền thì vào `confirmed` nếu đủ tồn hoặc `refund-pending` nếu hết tồn. Sai số tiền, giao dịch mới sau khi đã ghi nhận tiền và tiền về sau hủy đi đối soát theo tình trạng đơn. Tiền đủ về sau hủy giữ `cancelled` và ghi khoản chờ hoàn. | Giữ riêng nhận tiền, đóng gói và đối soát. Tránh sửa nhầm COD hoặc ghi lại tiền/hoàn trên đơn đã xử lý. | Exact mock, hết tồn, thiếu/dư, sai tiền đến muộn, giao dịch lặp, COD và tiền đến sau ghi hoàn đều đã chạy. |
| `order-workflow.php` | Có mốc và metabox hoàn tiền nhưng cho ghi trên đơn chưa đủ điều kiện, nhận số tiền tự nhập. Hoàn tồn đặt cờ kể cả khi chưa trừ. | Chỉ ghi nhận hoàn thủ công cho đơn SePay có khoản chờ hoàn đã biết và khớp toàn bộ số tiền đã xác định. Đọc lại dưới khóa, giữ dấu vết lần đầu. Chỉ đặt cờ hoàn tồn nếu trước đó đã trừ. | Hoàn 100% gồm phí giao cho trường hợp nhóm đã chốt. Đơn, tiền và tồn phải nhất quán khi xử lý lại. | Hủy COD bởi khách và admin, hủy SePay đã trả, xác nhận sai và đúng số tiền, gửi lại xác nhận. Tồn và sự kiện chỉ thay đổi một lần. Ghi nhận hoàn không tạo giao dịch ngân hàng hoặc bản ghi refund của WooCommerce. |
| `order-workflow.php` | Khóa UI dòng hàng và ẩn nút sửa địa chỉ. | Khóa cả phía lưu ở hai đường của trình quản trị WooCommerce. Giữ địa chỉ, chủ đơn, cổng thanh toán, mã giao dịch và ngày đặt của đơn đã tạo. Giữ quyền cập nhật trạng thái hợp lệ. | Ngăn lưu thay đổi từ form hoặc AJAX sau khi đặt. | Gọi callback WooCommerce với form quản trị. Địa chỉ, phương thức thanh toán, số lượng, phí và ngày đặt giữ nguyên, còn duyệt COD vẫn thành công. Callback AJAX sửa dòng hàng trả lỗi. |
| `contract-events-and-samples.php` | Thêm alias sự kiện, mốc giờ, `plan_id`, `period_id` và cờ đơn đầu. Tự tính cờ từ lịch sử khách và gán cờ trong đơn mẫu dù thiếu kế hoạch. | Giữ alias của bài gốc. Thêm `woo_payment_method` và `items[].variation_id`. Cờ đơn đầu chỉ đọc meta có liên kết kế hoạch/kỳ. Tách thời điểm hủy và hoàn thành khỏi bước xuất payload. Đặt mốc trong đơn mẫu theo đúng sự kiện giả. | LO cần cờ đơn đầu của kế hoạch. LI cần biết trạng thái tiền và xử lý thực trên đơn. | Đơn thường và O-1006 có bộ ba `null`. Fixture có meta kế hoạch/kỳ ghi đủ giá trị đã nạp. JSON bằng JSONL, có tám đơn mẫu. Mốc Completed thực trùng mốc Woo lưu. |
| `T3-NL_FIELDS_TRANGTHAI.md`, `T3-NL_DIAGRAMS.md` | Mô tả trạng thái và dữ liệu giao ước. Sơ đồ phát sự kiện dừng giữa một nút. | Cập nhật schema, điều kiện hủy, cách đọc cờ định kỳ và phần cuối sơ đồ. | Truy vết được khác biệt giữa dữ liệu mẫu và đơn thật. | Đối chiếu trường với payload và file xuất từ QA. |

## Kết quả QA tại SHA d48a9db5

Chạy WordPress 7.1.4, WooCommerce 11.2.1, HPOS và PHP 8.3.28 trong site QA riêng, database `mammart_t3_nl_review` trên MariaDB loopback cổng 23368. Chặn HTTP ra ngoài và gửi email. Dùng WooCommerce CRUD, callback thật và form/nonce của tài khoản giả. Đối chiếu mã của ba tệp PHP trong bản chạy với worktree. Chạy thủ công hook cron trên đồng hồ thử. Kết quả thô ở `.qa-t3-nl-fix/results.json`, cạnh worktree.

| Nhóm ca đã chạy | Kết quả quan sát |
|---|---|
| S05, lịch hủy 24 giờ | **Đạt.** Lịch đăng ký hourly. Đơn `#81` đủ hạn và `#82` trả thiếu quá hạn đều hủy với `system`. Mỗi đơn chỉ có một `OrderCancelled`. Bảy ca được bảo vệ giữ trạng thái, tồn giữ 12. Ca bổ sung cố định đồng hồ xác nhận `#122` hủy đúng mốc 24 giờ, `#123` trước mốc một giây giữ `on-hold`. Lượt lặp không đổi sự kiện và tồn. Kết quả ở `boundary-results.json`. |
| S07/S08, COD | **Đạt.** Duyệt đủ hàng trừ 3 → 1, duyệt lại giữ 1. Đơn `#92` thiếu hàng bị giữ ở chờ xác nhận. Đơn `#91` ghi mốc đóng gói và chặn khách hủy khi xử lý. Khi hoàn thành mới ghi Paid và xuất `PaymentConfirmed` rồi `OrderCompleted`. |
| S09, hủy COD | **Đạt.** Khách hủy `#94`, tồn 5 → 3 → 5. Admin hủy `#96`, tồn 3 → 1 → 3. Lặp thao tác giữ nguyên tồn và một sự kiện hủy. Lý do đầu của admin được giữ. |
| S03/S11/X4, SePay đủ tiền và hoàn thủ công | **Đạt.** Đơn `#98` Paid và chờ đóng gói, mốc đóng gói trống. Khách hủy trước khi đóng gói, tồn 6 → 4 → 6. Khoản chờ hoàn 220.000đ đã gồm phí. Số tiền sai bị từ chối, xác nhận đúng ghi mã QA-REFUND-01, lặp không đổi. |
| S06, đủ tiền nhưng hết tồn | **Đạt.** Đơn `#100` chuyển chờ hoàn 120.000đ, tồn vẫn 0, không có mốc đóng gói hoặc cờ hoàn tồn. |
| S13/S14, tiền muộn hoặc bất thường | **Đạt.** Đơn `#102` đủ tiền sau hủy giữ `cancelled` và ghi khoản hoàn thử. Đơn `#103` sai số tiền chỉ chuyển đối soát. Có log bỏ giao dịch trùng. Giao dịch thiếu/dư không xác nhận Paid, callback mock không đổi COD `#106`. |
| X5, khóa sửa khi đặt | **Đạt trong trình quản trị đã kiểm.** Với đơn `#108`, WooCommerce vẫn duyệt COD nhưng giữ địa chỉ, payment method, ngày đặt, số lượng và phí ban đầu. Callback AJAX sửa dòng hàng bị từ chối. |
| X2/X3, giao dữ liệu | **Đạt ở phạm vi NL.** `#111` chưa nối lịch, ba trường định kỳ đều `null`. `#112` được seed meta QA và xuất đúng cờ `false`. Tám đơn mẫu và JSON/JSONL khớp. O-1006 COD đã thu, O-1008 chưa thu. |
| Kiểm mã | PHP lint ba tệp đã sửa và `git diff --check` đạt. |

## Ngoài phạm vi đã kiểm và điều kiện duyệt

- **LO:** Bộ điều hợp Tuần 2 yêu cầu kỳ và cờ boolean hợp lệ. Checkout hiện chưa ghi liên kết kế hoạch/kỳ, nên không có căn cứ tính kỳ từ đơn thường hoặc tám đơn mẫu này. Ca `#112` chỉ chứng minh NL xuất được meta có sẵn. Chưa kiểm adapter LO thật.
- **LI:** NL lưu `Refunded` sau ghi hoàn. Khi đọc đúng đơn QA `#98`, màn hình LI Tuần 2 ánh xạ giá trị này thành “Chưa xác định”. Cần LI thêm nhãn “Đã hoàn tiền” khi ghép giao diện. Không sửa MU-plugin của LI. Mã runtime SePay vẫn là `mammart_sepay`.
- **PH/KH:** Chưa kiểm checkout ghép ưu đãi, cấu hình phí qua trình duyệt hoặc bộ 510 SKU. Phí trong các fixture kiểm hoàn là dòng giao hàng của chính đơn thử.
- Chưa chạy SePay thật, hoàn tiền thật, trình duyệt, chế độ lưu đơn CPT hoặc kiểm tải đồng thời. Không dùng các ca tĩnh trong tài liệu gốc làm kết quả chạy lại.

**Nhánh đủ để review lại ở phạm vi NL.** Các nhóm ca đã chạy đều đạt. Hai việc còn thiếu để nghiệm thu tích hợp là nguồn liên kết kế hoạch/kỳ từ LO và nhãn “Đã hoàn tiền” trên LI. Các việc này thuộc phần tích hợp chung theo dòng 17. PR #7 và nhánh AL được giữ tại các SHA ban đầu của lượt này.

# T3-NL — Chuẩn trường dữ liệu & Ánh xạ trạng thái Đơn – Tiền – Tồn

## 1. Bảng ánh xạ trạng thái đơn hàng & giao vận

| Slug WooCommerce | Nhãn hiển thị | `delivery_status` (JSON) | Cho phép khách tự hủy | Quy tắc tồn kho & thanh toán |
| :--- | :--- | :--- | :--- | :--- |
| `pending` | Chờ thanh toán | `pending_payment` | Có | Chưa trừ tồn; SePay quá 24h tự hủy (`system`) |
| `on-hold` | SePay chờ chuyển khoản / COD cũ chờ xác nhận | `pending_payment` cho SePay, `awaiting_confirmation` cho COD | Có | Cron riêng chỉ hủy SePay mock chưa trả quá 24 giờ |
| `cod-awaiting` | Chờ xác nhận (COD mới đặt) | `awaiting_confirmation` | Có | Chưa trừ tồn (`Unpaid`); không tự hủy theo cron 24h |
| `confirmed` | Đã xác nhận / Chờ đóng gói | `confirmed_awaiting_pack` | Có | Đã trừ tồn 1 lần (`_mammart_stock_deducted = yes`) |
| `processing` | Đang đóng gói | `packing` | **Khóa** | Lưu `_mammart_packing_started_at`; khách không thể hủy |
| `shipping` | Đang giao hàng | `shipping` | **Khóa** | Đang vận chuyển; COD vẫn `Unpaid` cho tới khi giao xong |
| `completed` | Hoàn thành | `delivered` | **Khóa** | Lưu `_mammart_completed_at`; COD tự ghi `Paid` (`cod_collected = true`) |
| `cancelled` | Đã hủy | `cancelled` | — | Lưu `_mammart_cancelled_at`; hoàn tồn 1 lần nếu trước đó đã trừ tồn |
| `refund-pending` | Chờ hoàn tiền | `cancelled_refund_pending` | — | Đơn đã `Paid` bị hủy hoặc hết hàng lúc tiền về; ghi hoàn 100% tổng đơn |

## 2. Quy tắc phương thức & trạng thái thanh toán

- `payment_method` là nhãn trong JSON của T3-NL. Các slug SePay cũ và mới xuất là `mammart-sepay`. `woo_payment_method` giữ giá trị lưu trên đơn. Cổng SePay mô phỏng và lịch hủy dùng đúng `mammart_sepay`.
- Lịch `mammart_expire_sepay_orders` đăng ký chạy mỗi giờ. Chỉ áp dụng cho đơn mock `pending` hoặc `on-hold` đã đủ 24 giờ, có meta `Unpaid`/`Unpaid_Partial` và chưa có ngày thanh toán.
- Trạng thái tiền tách khỏi trạng thái đơn. Hủy đủ điều kiện có thể chuyển từ `Paid` sang `Refund_Pending`. Admin ghi nhận `Refunded` qua metabox sau khi đã hoàn ngoài hệ thống. Giao dịch sai số tiền đi đối soát.

## 3. Đặc tả các trường trong JSON sự kiện (`mammart-contract-events.json` / `.jsonl`)

Bốn sự kiện được phát theo cơ chế idempotent với khóa chống trùng `<event_type>:<order_id>`: `OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled`.

| Nhóm | Tên trường | Kiểu dữ liệu | Mô tả |
| :--- | :--- | :--- | :--- |
| **Sự kiện** | `event_id` | `string` | Mã định danh duy nhất của sự kiện (`EVT-XXXXXXXXXXXX`) |
| | `event_type` | `string` | `OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled` (giữ kèm `event_name` tương thích ngược) |
| | `event_time` | `string` | Thời điểm sự kiện theo ISO-8601, có độ lệch múi giờ của site. Giữ kèm `occurred_at`. |
| | `idempotency_key` | `string` | Khóa chống phát lặp `<event_type>:<order_id>` |
| **Đơn & Khách** | `order_id` | `string` | Mã đơn giao ước (`O-1001..O-1008` cho đơn mẫu hoặc `ORD-<ID>` cho đơn thật; giữ kèm `order_code`) |
| | `woo_order_id` | `int` | ID gốc của đơn trong WooCommerce |
| | `customer_id` | `int` | ID tài khoản khách hàng (`0` nếu khách vãng lai) |
| | `plan_id` | `string \| null` | Mã kế hoạch do luồng nhắc mua ghi vào `_mammart_plan_id`. |
| | `period_id` | `string \| null` | Mã kỳ do luồng nhắc mua ghi vào `_mammart_period_id`. |
| | `is_first_order` | `bool \| null` | Cờ đơn đầu **của kế hoạch**. Chỉ đọc từ meta khi đơn có khách, kế hoạch và kỳ. Đơn không có liên kết trả `null`. |
| **Tiền & Vận chuyển** | `shipping_province` | `string` | Tỉnh/Thành nhận hàng (`20.000đ` tại TP. Hồ Chí Minh, `30.000đ` tỉnh khác) |
| | `payment_method` | `string` | `cod` hoặc `mammart-sepay` |
| | `woo_payment_method` | `string` | Giá trị gốc trên WooCommerce. SePay mock lưu `mammart_sepay`. |
| | `payment_status` | `string` | `Unpaid`, `Unpaid_Partial`, `Paid`, `Refund_Pending`, `Refunded` |
| | `cod_collected` | `bool` | `true` khi `payment_method = cod` và `payment_status = Paid` |
| | `sepay_reference` | `string \| null` | Mã tham chiếu giao dịch ngân hàng từ SePay |
| | `shipping_fee` | `float` | Phí vận chuyển (VND) |
| | `total_amount` | `float` | Tổng giá trị thanh toán của đơn (VND) |
| **Mốc thời gian & Hủy** | `packing_started_at` | `string \| null` | Mốc ISO-8601 khi đơn chuyển sang `Đang đóng gói (Processing)` |
| | `completed_at` | `string \| null` | Mốc ISO-8601 khi đơn hoàn thành giao hàng (`Completed`) |
| | `cancelled_at` | `string \| null` | Mốc ISO-8601 khi đơn chuyển sang `Cancelled` hoặc `Refund_Pending` |
| | `cancel_reason` | `string \| null` | Lý do hủy đơn |
| | `cancelled_by` | `string \| null` | `customer`, `admin`, hoặc `system` |
| | `refund_amount` | `float \| null` | Số tiền hoàn lại (100% tổng đơn bao gồm phí ship) |
| | `refunded_at` | `string \| null` | Mốc ISO-8601 khi Admin xác nhận đã hoàn tiền thủ công |
| | `refund_reference` | `string \| null` | Mã giao dịch chuyển khoản hoàn tiền thủ công |

`items[].variation_id` lấy từ dòng hàng WooCommerce, trả `null` với sản phẩm đơn. `packing_started_at` là mốc bắt đầu đóng gói, tiền về đủ chỉ đưa đơn còn hàng tới `confirmed`. Với order cũ chưa có mốc đóng gói hoặc hủy, các trường tương ứng có thể là `null`.

Bộ O-1001–O-1008 là fixture. Các sự kiện mẫu dùng mốc giả theo thời gian của site và trạng thái chụp từ bộ đơn mẫu. Các trường liên kết định kỳ của fixture này trả `null`. Checkout ở mốc hiện tại chưa ghi liên kết kế hoạch/kỳ. LO cần nối nguồn dữ liệu đó trước khi chuyển sự kiện sang adapter.

Mỗi sự kiện thật ghi ảnh chụp tại thời điểm phát. Ví dụ sự kiện hủy giữ trạng thái tiền lúc hủy, còn đơn WooCommerce có thể về sau ghi `Refunded`. LI đọc trạng thái hiện tại từ đơn. Export có thể chứa sự kiện lịch sử từ Tuần 2 với các trường cũ.

# T3-NL — Chuẩn trường dữ liệu & Ánh xạ trạng thái Đơn – Tiền – Tồn

## 1. Bảng ánh xạ trạng thái đơn hàng & giao vận

| Slug WooCommerce | Nhãn hiển thị | `delivery_status` (JSON) | Cho phép khách tự hủy | Quy tắc tồn kho & thanh toán |
| :--- | :--- | :--- | :--- | :--- |
| `pending` | Chờ thanh toán | `pending_payment` | Có | Chưa trừ tồn; SePay quá 24h tự hủy (`system`) |
| `on-hold` | Tạm giữ (SePay chờ CK / đơn cũ) | `awaiting_confirmation` | Có | Chưa trừ tồn; SePay quá 24h tự hủy (`system`) |
| `cod-awaiting` | Chờ xác nhận (COD mới đặt) | `awaiting_confirmation` | Có | Chưa trừ tồn (`Unpaid`); không tự hủy theo cron 24h |
| `confirmed` | Đã xác nhận / Chờ đóng gói | `confirmed_awaiting_pack` | Có | Đã trừ tồn 1 lần (`_mammart_stock_deducted = yes`) |
| `processing` | Đang đóng gói | `packing` | **Khóa** | Lưu `_mammart_packing_started_at`; khách không thể hủy |
| `shipping` | Đang giao hàng | `shipping` | **Khóa** | Đang vận chuyển; COD vẫn `Unpaid` cho tới khi giao xong |
| `completed` | Hoàn thành | `delivered` | **Khóa** | Lưu `_mammart_completed_at`; COD tự ghi `Paid` (`cod_collected = true`) |
| `cancelled` | Đã hủy | `cancelled` | — | Lưu `_mammart_cancelled_at`; hoàn tồn 1 lần nếu trước đó đã trừ tồn |
| `refund-pending` | Chờ hoàn tiền | `cancelled_refund_pending` | — | Đơn đã `Paid` bị hủy hoặc hết hàng lúc tiền về; ghi hoàn 100% tổng đơn |

## 2. Quy tắc phương thức & trạng thái thanh toán

- **`payment_method` chuẩn hóa:**
  - `cod`: Thanh toán khi nhận hàng.
  - `mammart-sepay`: Chuyển khoản ngân hàng qua SePay QR (tự động quy đổi từ slug cũ `sepay` / `mammart_sepay`).
- **`payment_status` (`_mammart_payment_status`):**
  - `Unpaid` → `Paid` → `Refund_Pending` → `Refunded` (sau khi Admin xác nhận hoàn tiền thủ công trên metabox đơn hàng).

## 3. Đặc tả các trường trong JSON sự kiện (`mammart-contract-events.json` / `.jsonl`)

Bốn sự kiện được phát theo cơ chế idempotent với khóa chống trùng `<event_type>:<order_id>`: `OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled`.

| Nhóm | Tên trường | Kiểu dữ liệu | Mô tả |
| :--- | :--- | :--- | :--- |
| **Sự kiện** | `event_id` | `string` | Mã định danh duy nhất của sự kiện (`EVT-XXXXXXXXXXXX`) |
| | `event_type` | `string` | `OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled` (giữ kèm `event_name` tương thích ngược) |
| | `event_time` | `string` | Thời điểm phát sự kiện chuẩn ISO-8601 `+07:00` (giữ kèm `occurred_at` tương thích ngược) |
| | `idempotency_key` | `string` | Khóa chống phát lặp `<event_type>:<order_id>` |
| **Đơn & Khách** | `order_id` | `string` | Mã đơn giao ước (`O-1001..O-1008` cho đơn mẫu hoặc `ORD-<ID>` cho đơn thật; giữ kèm `order_code`) |
| | `woo_order_id` | `int` | ID gốc của đơn trong WooCommerce |
| | `customer_id` | `int` | ID tài khoản khách hàng (`0` nếu khách vãng lai) |
| | `plan_id` | `string \| null` | Mã gói định kỳ (nếu đơn thuộc luồng định kỳ) |
| | `period_id` | `string \| null` | Mã kỳ giao định kỳ |
| | `is_first_order` | `bool` | `true` nếu là đơn hợp lệ đầu tiên của khách hàng, ngược lại `false` |
| **Tiền & Vận chuyển** | `shipping_province` | `string` | Tỉnh/Thành nhận hàng (`20.000đ` tại TP. Hồ Chí Minh, `30.000đ` tỉnh khác) |
| | `payment_method` | `string` | `cod` hoặc `mammart-sepay` |
| | `payment_status` | `string` | `Unpaid`, `Paid`, `Refund_Pending`, `Refunded` |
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
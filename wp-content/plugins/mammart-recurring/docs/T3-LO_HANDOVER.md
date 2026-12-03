# Bàn giao T3-LO

## A. Phạm vi T3-LO

**Task:** Nối nhắc mua với đơn thật tuần 2 và sửa module.

Tích hợp sự kiện thật T2-NL, kiểm đơn mua lại qua T2-LI, nhắc T-2, lấy giá và tồn kho hiện tại, xử lý Pause khi hủy đơn mua lại hoặc bỏ kỳ. Khách chủ động checkout. LO không tự tạo đơn hay thu tiền.

## B. Kiến trúc

- LO lưu Plan trong private CPT `mammart_lo_plan` và Period trong private CPT `mammart_lo_period`. Period dùng `post_parent` để tham chiếu Plan.
- LO ghi `_mammart_lo_plan_id`, `_mammart_lo_period_id` và `_mammart_lo_order_role` (`initial` hoặc `reorder`) lên Woo Order từ context của cart/checkout, trước khi xử lý `OrderPlaced`.
- `NlOrderEventAdapter` đọc event thật từ T2-NL, đối chiếu Woo Order và chuyển role thành `is_first_order` cho LO. Payload T2-NL giữ nguyên.
- LO dùng WP-Cron để quét kỳ và dùng `wp_mail()` để gửi email. T2-LI đọc trạng thái trực tiếp từ Woo Order.

## C. Luồng thật đã kiểm

- **Đơn đầu.** Plan `254` → Period `255` → Woo Order `256` → `OrderPlaced` → `PaymentConfirmed` qua SePay simulator → `OrderCompleted` → Plan `Active` → tạo đúng một Period `257`.
- **Đơn mua lại.** Period `257` → khách chủ động checkout → Woo Order `258` → `OrderPlaced` → T2-LI hiển thị **Chưa thanh toán / Chờ thanh toán** trong **Đơn hàng của tôi**.
- **Trạng thái bàn giao.** Order `256` là `completed / Paid`, Order `258` là `on-hold / Unpaid`. Plan `254` là `Active`, chu kỳ 28 ngày, `source_order_id=256`. Hai kỳ `255` và `257` lần lượt liên kết Order `256` và `258`.
- **Dữ liệu.** `T3-LO-DEMO-DIAPER-M-01` thuộc **T3-LO DEMO DATA**. Giá lúc checkout là 89.000 ₫. Tồn giảm từ 20 xuống 19 khi xác nhận thanh toán đơn `256` và vẫn là 19 sau khi đặt đơn `258`.

## D. Bằng chứng event

| Order | Event T2-NL | Event ID | Dedupe key |
|---|---|---|---|
| `256` | `OrderPlaced` | `EVT-383FF69C841F` | `OrderPlaced:ORD-256` |
| `256` | `PaymentConfirmed` | `EVT-DCB14F955263` | `PaymentConfirmed:ORD-256` |
| `256` | `OrderCompleted` | `EVT-D4E00E188785` | `OrderCompleted:ORD-256` |
| `258` | `OrderPlaced` | `EVT-6C056AEB9934` | `OrderPlaced:ORD-258` |

Đối chiếu stream `mammart_contract_events_stream` và index `mammart_emitted_contract_events` của T2-NL. Event `OrderPlaced` của `258` xuất hiện đúng một lần và LO ghi nhận `plan_id=254`, `period_id=257`, `is_first_order=false`.

## E. Reminder

- `OrderCompleted` thật của đơn `256` đặt `next_expected_date` là **29/12/2026**. Ngày T-2 tương ứng là **27/12/2026**.
- WP-Cron chạy hook `mammart_lo_scan_recurring_periods` mỗi giờ. Scan chỉ nhắc kỳ đủ điều kiện, còn mở và chưa liên kết đơn. Period `257` đã liên kết Order `258` tại thời điểm bàn giao.
- Mỗi Period có tối đa một reminder thành công. Khi `wp_mail()` lỗi, LO ghi `FAILED` và log theo kỳ. Receipt `SENT` chỉ được ghi khi gửi thành công. Chính sách retry vẫn **OPEN**.

## F. Business rules đã chứng minh

- `OrderPlaced` ghi liên kết đơn. `PaymentConfirmed` xác nhận thanh toán. Trong luồng event đơn hàng, chỉ `OrderCompleted` mở kỳ kế tiếp.
- Mở email hoặc link chỉ dẫn khách tới kỳ. Bấm mua lặp lại không nhân đôi cart item. Woo Order chỉ được tạo khi khách chủ động đặt hàng. LO không tự tạo đơn hay thu tiền.
- Khi khách mua, WooCommerce dùng giá và tồn kho hiện tại. Hết hàng hoặc yêu cầu số lượng vượt tồn bị chặn.
- Kỳ quá ngày dự kiến mà chưa có đơn chuyển Plan sang `Paused`. Đơn mua lại bị hủy cũng chuyển Plan sang `Paused`. Plan đã `Cancelled` không được Resume.

## G. Kiểm thử có kiểm soát

Batch reminder/Pause dùng **CONTROLLED TEST TIME**. Đã kiểm T-2, chống nhắc trùng, link và thao tác lặp, giá/tồn hiện tại, hết hàng/vượt tồn, lỗi email, bỏ kỳ, Pause và hủy đơn mua lại. Mốc T-2 được kiểm bằng đồng hồ kiểm thử. Email được chặn trong test để kiểm kết quả `wp_mail()` thành công và thất bại mà không gửi ra ngoài.

## H. Lỗi liên module

- **T2-KH DATA — INTERMODULE / DATA IMPORT ISSUE – T2-KH.** Woo importer nhập `117/510` sản phẩm và dừng tại dòng `118` do WebP. SKU `7321000000002` bật recurring nhưng là kem hăm tã, ngoài phạm vi tã/khăn ướt. Leader cho phép dùng SKU **T3-LO DEMO DATA** riêng trong khi KH xử lý dữ liệu.
- **T2-AL — INTERMODULE INTEGRATION ISSUE.** Placeholder `mm-plans` có thể trùng giao diện của LO khi theme `mammart-ui` được bật.

## I. Giới hạn triển khai

**T3 IMPLEMENTATION LIMITATION.** Một Woo Order hiện hỗ trợ tối đa một recurring Plan/Period context. Giới hạn này thuộc phạm vi triển khai T3.

## J. OPEN RULES

- Recurring COD.
- Email retry.
- Đổi cycle sau khi đã gửi reminder.
- Chi tiết Resume khi expected date đã hết.

## Class / Data diagram

`RecurringPeriod` là bản ghi CPT do `RecurringRecords` quản lý.

```mermaid
classDiagram
    class RecurringPlan
    class RecurringPeriod
    class WooOrder["Woo Order"]
    class NLContractEvent["NL Contract Event"]
    class NlOrderEventAdapter
    class RecurringOrderEvents
    class RecurringReminderScan
    class WooReminderMailer
    class T2LI["T2-LI"]

    RecurringPlan "1" --> "0..*" RecurringPeriod : post_parent
    RecurringPeriod --> "0..1" WooOrder : order_id
    WooOrder --> "0..*" NLContractEvent : woo_order_id
    NLContractEvent --> NlOrderEventAdapter : stored event
    NlOrderEventAdapter ..> WooOrder : reads LO metadata
    NlOrderEventAdapter --> RecurringOrderEvents : normalized event
    RecurringOrderEvents ..> RecurringPlan : applies transition
    RecurringReminderScan ..> RecurringPeriod : scans
    RecurringReminderScan ..> WooReminderMailer : sends reminder
    T2LI ..> WooOrder : renders status
```

## Final test summary

| Test group | Result |
|---|---|
| T2 regression | 74/74 PASS |
| T3.4 integration | 34/34 PASS |
| T3.5 account/order | 32/32 PASS |
| Reminder/Pause | 22/22 PASS |
| PHP lint | 29/29 PASS |
| Real initial order | PASS |
| Real reorder OrderPlaced | PASS |
| Homepage local | HTTP 200 |

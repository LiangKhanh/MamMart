# T3-NL — Kết quả kiểm thử SAU KHI SỬA

- **Ngày chạy:** 29/11/2026
- **Nhánh / Commits:** `feature/t3-nl-kiem-sua` (base `bf4e8c0d`, bản vá `cbb71a6e` & `e5968b49`)
- **Môi trường:** Laragon (`http://localhost/mammart`), WooCommerce + `mammart-provinces`

## 1. Tổng hợp các điểm đã vá và kiểm thử lại

| Ca | Vấn đề trước khi sửa | Nội dung đã sửa | Kết quả thực tế (Sau khi sửa) | Trạng thái |
| :--- | :--- | :--- | :--- | :--- |
| `S05` | Cron mặc định chỉ quét `pending`, bỏ sót đơn SePay `on-hold` quá 24h | Bổ sung `mammart_cancel_expired_unpaid_sepay_orders()` vào hook `woocommerce_cancel_unpaid_orders` để quét cả `pending` lẫn `on-hold` quá 24h chưa `Paid`; chặn tự hủy với `cod` | Chạy cron xong, đơn SePay quá 24h (`#82`) tự chuyển sang `Cancelled`, metabox hiển thị `Người hủy: Hệ thống`, `Đã hoàn tồn: — Chưa`; đơn COD (`#80`) giữ nguyên | Đạt |
| `X2` | File JSON thiếu các trường chuẩn Tuần 1 và dùng slug `sepay` | Bổ sung `event_type`, `event_time`, `order_id`, `customer_id`, `plan_id`, `period_id`, `is_first_order`, `completed_at`; chuẩn hóa `payment_method = "mammart-sepay"` | Reset 8 đơn mẫu (`O-1001..O-1008`) xuất đầy đủ trường chuẩn trong `mammart-contract-events.json`, `.jsonl` và REST API | Đạt |
| `X3` | Thiếu trường `cancelled_at` và khóa chuẩn trên sự kiện hủy | Ghi nhận `_mammart_cancelled_at` theo ISO-8601 và đính kèm vào payload `OrderCancelled` | Sự kiện `OrderCancelled` của `O-1007` và đơn hủy thật có đủ `event_type`, `event_time`, `cancelled_at`, `cancel_reason`, `cancelled_by` | Đạt |
| `X4` | Chưa lưu/hiển thị mốc `packing_started_at` phía khách và khung hoàn tiền thủ công ở Admin | Tự lưu `_mammart_packing_started_at` khi chuyển sang `Processing`; hiển thị khung thông tin xử lý trên `/my-account/orders/` và ô nhập hoàn tiền thủ công ở Admin | Khách xem chi tiết đơn `#84`, `#69` thấy rõ trạng thái, `payment_method` và mốc giờ `packing_started_at`; Admin có khung nhập số tiền, mã GD và xác nhận hoàn tiền thủ công | Đạt |
| `X5` | Phía Admin vẫn chỉnh sửa được sản phẩm/số lượng/địa chỉ trên đơn đã đặt | Khóa chỉnh sửa qua filter `wc_order_is_editable` và ẩn nút sửa địa chỉ trên đơn đã đặt ở Admin | Mở đơn mới đặt (`Chờ xác nhận`) trong Admin hiển thị `This order is no longer editable.` và ẩn nút sửa địa chỉ/sản phẩm | Đạt |

## 2. Bảng đối chiếu toàn bộ 17 ca kiểm thử (Hồi quy sau vá)

| Ca | Nội dung kiểm thử | Kết quả sau khi sửa | Trạng thái |
| :--- | :--- | :--- | :--- |
| `S01` | COD tại TP.HCM | Phí ship `20.000đ`, trạng thái `Chờ xác nhận`, chưa trừ tồn kho | Đạt |
| `S02` | Đơn tỉnh khác (Hà Nội) | Phí ship `30.000đ` | Đạt |
| `S03` | SePay đủ tiền (mô phỏng) | `Paid`, chuyển `Confirmed`, trừ tồn đúng 1 lần | Đạt |
| `S05` | SePay quá 24h chưa trả + COD không tự hủy | SePay `#82` tự chuyển `Cancelled` (`cancelled_by: system`), không cộng hoàn tồn; COD `#80` giữ nguyên | Đạt |
| `S06` | SePay trả tiền nhưng hết hàng | Chuyển thẳng `Refund_Pending`, hoàn 100% tổng đơn, không trừ âm tồn | Đạt |
| `S07` | Admin duyệt COD (còn hàng & hết hàng) | Còn hàng trừ 1 lần; hết hàng chặn duyệt và báo lỗi | Đạt |
| `S08` | COD giao xong | Chuyển `Completed`, tự ghi nhận `Paid`, phát đủ `PaymentConfirmed` + `OrderCompleted` | Đạt |
| `S09` | Khách hủy khi chưa đóng gói | Chuyển `Cancelled`, lưu lý do + `cancelled_at`, hoàn tồn 1 lần nếu đã trừ | Đạt |
| `S10` | Đơn đang đóng gói (`Processing`) | Khách không thấy nút hủy, hiển thị thông báo khóa hủy | Đạt |
| `S11` | Khách hủy đơn SePay đã trả | Chuyển `Refund_Pending`, ghi nhận hoàn 100% tổng đơn | Đạt |
| `S13` | Tiền về sau khi đơn đã hủy | Giữ `Cancelled`, bật cờ đối soát thủ công + mức hoàn 100% | Đạt |
| `S14` | Thiếu tiền / trùng mã GD | Thiếu tiền gắn cờ đối soát; trùng mã ghi `IGNORED_DUPLICATE` | Đạt |
| `X1` | Đơn có mã giảm 15% đồ ăn dặm | Module Phúc (`T2-PH`) đang ở dạng sandbox độc lập, chưa nối vào checkout WooCommerce (giữ nguyên giới hạn liên module) | Giới hạn liên module |
| `X2` | Sự kiện đơn hoàn thành / định kỳ | JSON đủ `event_type`, `event_time`, `order_id`, `customer_id`, `plan_id`, `period_id`, `is_first_order`, `completed_at`, `payment_method = "mammart-sepay"` | Đạt |
| `X3` | Sự kiện đơn bị hủy | `OrderCancelled` có đủ `cancelled_at`, `cancel_reason`, `cancelled_by` | Đạt |
| `X4` | Trang "Đơn hàng của tôi" & hoàn tiền thủ công | Hiển thị đầy đủ trạng thái, `payment_method`, `packing_started_at`; Admin có khung hoàn tiền thủ công | Đạt |
| `X5` | Chặn sửa đơn đã đặt (Khách + Admin) | Khóa chỉnh sửa cả phía khách lẫn trang quản trị Admin | Đạt |
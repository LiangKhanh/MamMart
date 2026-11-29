# T3-NL — Kết quả kiểm thử TRƯỚC KHI SỬA

- **Ngày chạy:** 29/11/2026
- **Nhánh / Base commit:** `feature/t3-nl-kiem-sua` (`bf4e8c0d` — bản gộp 24/11)
- **Môi trường:** Laragon (`http://localhost/mammart`), bật WooCommerce + `mammart-provinces`
- **Tồn kho ban đầu:** `T-Shirt with Logo` = `9` (17 sản phẩm còn lại không bật đếm số lượng tồn)

| Ca | Nội dung kiểm thử | Mã đơn | Kết quả mong đợi | Kết quả thực tế (Trước khi sửa) | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `S01` | COD tại TP.HCM | `#80` | Phí 20.000đ, tổng = hàng + 20.000đ, `On hold`, chưa trừ tồn | Phí ship `20.000đ`, tổng `20.018đ`, trạng thái `Chờ xác nhận (On hold)`, tồn kho giữ nguyên `9` | Đạt |
| `S02` | Đơn tỉnh khác (Điện Biên) | `#81` | Phí 30.000đ | Phí ship `30.000đ`, tổng `30.018đ` | Đạt |
| `S03` | SePay đủ tiền (mô phỏng) | `#81` | `Paid`, `Confirmed`, trừ tồn đúng 1 lần | Log `[PAID_CONFIRMED]` (`30.018đ`, ref `FT26112902`), chuyển `Confirmed`, tồn giảm `9 -> 8` | Đạt |
| `S05` | SePay quá 24h chưa trả + COD không tự hủy | `#82`, `#80` | SePay -> `Cancelled` (`system`), không hoàn tồn; COD giữ nguyên | Chạy `woocommerce_cancel_unpaid_orders` (`ID: 140`) nhưng đơn SePay `#82` vẫn giữ `On hold` (cron mặc định chỉ quét `pending`, trong khi SePay đưa đơn vào `on-hold`); COD `#80` giữ nguyên | Không đạt |
| `S06` | SePay trả tiền nhưng hết hàng | `#83` | Chuyển thẳng `Refund_Pending`, không trừ tồn | Tồn kho = `0`, log `[PAID_CONFIRMED]` (`20.018đ`, ref `FT26112904`), đơn `#83` chuyển thẳng `Chờ hoàn tiền (Refund_Pending)`, không trừ âm tồn | Đạt |
| `S07` | Admin duyệt COD (còn hàng & hết hàng) | `#80`, `#84` | Còn hàng: trừ 1 lần; hết hàng: chặn duyệt + cảnh báo | Chuyển `On hold -> Confirmed`, ghi chú `[TỒN KHO – TRỪ 1 LẦN]`, giảm kho đúng 1 lần | Đạt |
| `S08` | COD giao xong | `#84` | `Completed`, ghi nhận COD đã thu | Đi tuần tự `Confirmed -> Processing -> Shipping -> Completed`, tự ghi nhận `Paid: 20.018đ via COD`, phát đủ `PaymentConfirmed` + `OrderCompleted` | Đạt |
| `S09` | Khách hủy khi chưa đóng gói | `#80` | `Cancelled`, có lý do, hoàn tồn nếu đã trừ | Khách chọn lý do và bấm Hủy đơn -> chuyển `Cancelled`, tự động hoàn tồn `+1` | Đạt |
| `S10` | Đơn đang đóng gói (`Processing`) | `#69` | Khách không thấy nút Hủy | Trang chi tiết đơn `#69` phía khách không hiển thị form/nút Hủy đơn | Đạt |
| `S11` | Khách hủy đơn SePay đã trả | `#81` | `Refund_Pending`, ghi hoàn 100% tổng đơn | Khách bấm Hủy đơn khi đang `Confirmed` -> chuyển `Chờ hoàn tiền (Refund_Pending)`, ghi nhận hoàn 100% (`30.018đ`) | Đạt |
| `S13` | Tiền về sau khi đơn đã hủy | `#82` | Giữ `Cancelled`, gắn cờ đối soát + tiền hoàn 100% | Log `[LATE_AFTER_CANCEL -> REFUND_PENDING]` (`20.018đ`, ref `FT26112903`), giữ `Cancelled`, gắn cờ hoàn tiền 100% | Đạt |
| `S14` | Thiếu tiền / trùng mã GD | `#81` | Thiếu tiền: cờ đối soát; Trùng mã: `IGNORED_DUPLICATE` | Thiếu `10.000đ` ghi `[ANOMALY_UNDERPAID]`, giữ trạng thái; gửi trùng ref `FT26112901` ghi `[IGNORED_DUPLICATE]` | Đạt |
| `X1` | Đơn có mã giảm 15% đồ ăn dặm | — | Tổng đúng, phí ship không giảm, hoàn 100% tổng | Module Phúc (`T2-PH`) đang ở mức sandbox độc lập, chưa nối vào đơn WooCommerce thật (chỉ kiểm ở mức hợp đồng dữ liệu) | Giới hạn liên module |
| `X2` | Sự kiện đơn hoàn thành / định kỳ | `O-1006`, `#84` | JSON có `event_type`, `event_time`, `order_id`, `customer_id`, `plan_id`, `period_id`, `is_first_order`, `completed_at` | File `mammart-contract-events.json` thiếu các trường chuẩn mới (`event_type`, `event_time`, `completed_at`, `plan_id`, `period_id`, `is_first_order`) | Không đạt |
| `X3` | Sự kiện đơn bị hủy | `O-1007`, `#80` | `OrderCancelled` có `cancelled_at`, `cancel_reason`, `cancelled_by` | Thiếu trường `cancelled_at` và tên khóa sự kiện chưa theo chuẩn Tuần 1 | Không đạt |
| `X4` | Trang "Đơn hàng của tôi" (khách) | `#81`, `#84` | Thấy trạng thái, `payment_method` và mốc bắt đầu đóng gói | Có trạng thái và `payment_method`, báo "chưa bắt đầu đóng gói" lúc mới đặt nhưng chưa lưu/hiển thị mốc giờ `packing_started_at` khi chuyển sang `Processing` | Không đạt |
| `X5` | Chặn sửa đơn đã đặt | `#81`, `#84` | Không cho sửa sản phẩm/số lượng/địa chỉ/PT thanh toán | Phía khách đã khóa (không có nút/ô sửa); phía admin vẫn còn mở chỉnh sửa item/địa chỉ trên đơn chưa hoàn thành | Không đạt (cần khóa thêm admin) |
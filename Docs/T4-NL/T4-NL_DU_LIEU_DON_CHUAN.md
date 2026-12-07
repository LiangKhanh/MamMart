# T4-NL — Đặc tả dữ liệu đơn chuẩn & Phạm vi hiển thị cho khách hàng

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh / Commit SHA:** `feature/t4-nl-kiem-chot` @ `4ef81def`
- **Ngày cập nhật:** 07/12/2026

## 1. Cấu trúc dữ liệu đơn hàng chuẩn (HPOS & Meta kiểm soát)

Dữ liệu mẫu thực tế của các đơn đã kiểm chốt được lưu tại `Docs/T4-NL/data/don_chuan_t4.json` (đã ẩn danh thông tin cá nhân). Một bản ghi đơn hàng chuẩn gồm 3 nhóm trường:

1. **Thông tin định danh & trạng thái:**
   - `order_id`: Mã đơn hàng WooCommerce HPOS (ví dụ `#1544` – `#1554`).
   - `status`: Trạng thái xử lý nghiệp vụ (`pending` / `on-hold` / `confirmed` / `processing` / `shipping` / `completed` / `cancelled`).
   - `payment_method`: Mã cổng thanh toán (`cod` hoặc `mammart-sepay`).
   - `payment_status`: Trạng thái đối soát tiền (`Unpaid`, `Paid`, `Thanh toán thiếu`, `Chờ hoàn tiền`).
2. **Cấu trúc tiền tệ (VND):**
   - `subtotal`: Tổng tiền hàng trước giảm giá.
   - `discount_total`: Tiền giảm từ mã khuyến mãi (chỉ trừ vào tiền hàng, không trừ vào phí giao).
   - `shipping_total`: Phí vận chuyển cố định theo vùng (`20000` tại TP. Hồ Chí Minh, `30000` tại tỉnh/thành khác).
   - `total`: Công thức bắt buộc `subtotal - discount_total + shipping_total`.
3. **Cờ kiểm soát tồn kho, đóng gói & hủy đơn (Metadata nội bộ):**
   - `stock_deducted`: Cờ chống trừ tồn đúp (`true` chỉ bật 1 lần duy nhất khi đơn sang `Confirmed`).
   - `stock_restored`: Cờ chống hoàn tồn đúp/hoàn tồn khống (`true` chỉ bật 1 lần khi hủy đơn đã từng trừ tồn).
   - `packing_started_at`: Mốc thời gian ISO-8601 ghi nhận lần đầu chuyển sang `Đang đóng gói`, khóa ghi đè ở các lần `Update` sau.
   - `cancelled_by` & `cancel_reason`: Ghi nhận tác nhân hủy (`Hệ thống` khi cron chạy quá hạn 24h) và lý do hủy.

## 2. Phân tách dữ liệu hiển thị giữa Admin và Khách hàng (`My Account`)

| Nhóm dữ liệu | WP Admin (Nội bộ) | Khách hàng (`My Account`) | Kết quả kiểm chốt (`T4-E1` → `T4-E3`) |
| :--- | :---: | :---: | :--- |
| Mã đơn, ngày đặt, danh sách sản phẩm | Hiển thị | Hiển thị | Khớp 100% |
| Tiền hàng, giảm giá, phí ship, tổng tiền | Hiển thị | Hiển thị | Khớp 100% |
| Trạng thái xử lý & trạng thái thanh toán | Hiển thị | Hiển thị | Hiển thị rõ (`Đã thanh toán`, `Thanh toán thiếu`, `Chờ hoàn tiền`) |
| Thông tin chuyển khoản SePay (`MM{ID}`) | Hiển thị | Hiển thị khi đơn chưa thanh toán | Đúng số tiền và cú pháp mã đơn |
| Mốc bắt đầu đóng gói (`packing_started_at`) | Hiển thị | Hiển thị để minh bạch tiến độ | Khớp mốc thời gian đóng gói |
| Ghi chú nội bộ (Private Order Notes) & Log Webhook | Hiển thị | **Ẩn hoàn toàn** | Không rò rỉ ra giao diện khách |
| Cờ kỹ thuật `stock_deducted` / `stock_restored` | Hiển thị | **Ẩn hoàn toàn** | Không rò rỉ ra giao diện khách |
| Nút hủy đơn trực tuyến | Theo quyền vận hành | Chỉ mở trước khi đóng gói | Tự khóa khi đơn sang `Đang đóng gói` / `Đang giao` |
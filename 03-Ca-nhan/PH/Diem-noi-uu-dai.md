# Điểm nối tích hợp phân hệ Ưu đãi (PH) — Mầm Mart (EC312)

- **Sinh viên:** Ngụy Trọng Phúc (`24521383`) · **Phân hệ:** PH (`wp-content/plugins/mammart-marketing/`)
- **Nền mã nguồn:** Commit `4ef81de` (`feat/T4-PH-marketing-validation`, PR #11)
- **Nguyên tắc tích hợp:** **Chỉ đọc (Read-Only) qua Adapter & CRUD chuẩn**, tuyệt đối không sửa mã nguồn, bảng dữ liệu hay meta của module khác (YL, NL, KH, LI) và WordPress/WooCommerce core.

---

## 1. Bảng tổng hợp điểm nối giữa PH và các phân hệ khác

| Phân hệ đối tác | Thành phần / API / Contract mà PH đọc | Lớp Adapter phía PH | Mục đích & quy tắc đối chiếu | Chế độ truy cập |
|---|---|---|---|---|
| **YL** (Hồ sơ bé & tuổi) | `mm_cp_children($customerId)`<br>`mm_cp_marketing_granted($customerId)`<br>`mm_cp_get_marketing_audience($now)`<br>`mm_cp_last_request($babyId)` | `YlProfileAdapter` (`src/Integration/YlProfileAdapter.php`) | Đọc hồ sơ bé thuộc đúng chủ (`customer_id` + `child_id`), lấy ngày sinh hiện hành (`CURRENT_DOB:<birth_date>`), kiểm tra trạng thái duyệt DOB (`approved` / `pending` / `rejected`) và đọc consent trực tiếp không cache để opt-out có hiệu lực ngay. | **Chỉ đọc** (không sửa bảng hồ sơ YL, không tự tạo `dob_version` hay event YL) |
| **NL** (Đơn hàng, thanh toán, hủy/hoàn) | `WC_Order` qua `wc_get_order($orderId)` (tương thích HPOS)<br>Meta NL: `_mammart_payment_status`, `_mammart_cancelled_by`, `_mammart_refund_amount`<br>Sự kiện contract: `OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled` | `WooOrderAdapter` (`src/Integration/WooReadAdapters.php`) | Xác thực chủ đơn (`get_customer_id() === $customerId`), đọc dòng hàng, dòng coupon & ID coupon lịch sử (`coupon_info` / `coupon_data`), tổng giảm giá, phí ship, tổng đã hoàn và quan sát 4 sự kiện đơn. Luôn trả `usage_decision => 'PENDING_POLICY'` khi chưa chốt vòng đời lượt dùng. | **Chỉ đọc** (không ghi đè meta NL, không suy diễn thanh toán từ trạng thái đơn, không sửa đơn) |
| **KH** (Nền & danh mục sản phẩm) | Bộ danh mục nền **510 SKU** gốc (bản dựng sạch T3 có 546–547 sản phẩm công khai / 7 biến thể), chủ yếu **Simple Products**<br>WooCommerce CRUD: `wc_get_product_id_by_sku()`, `wc_get_product()`, `get_price()`, `get_category_ids()`, `is_on_sale()` | `WooProductAdapter` (`src/Integration/WooReadAdapters.php`) | Đọc giá bán từ máy chủ, danh mục và SKU hợp lệ. Sản phẩm biến thể (`variable`) bị chặn ở sản phẩm cha (`BLOCKED / EXPLICIT_VARIATION_REQUIRED`) và bắt buộc có SKU riêng từng biến thể. **Không sử dụng cờ `_recurring_eligible`** (cờ này dành riêng cho luồng nhắc mua của LO). | **Chỉ đọc** (không sửa catalog/SKU/meta sản phẩm của KH) |
| **LI** (Khách hàng xem đơn) | `mammart-account-orders.php` (đọc cùng nguồn `WC_Order` / WooCommerce CRUD) | `WooOrderAdapter` (đối chiếu gián tiếp qua `WC_Order` và `ReadOnlyPage`) | Đối chiếu tính nhất quán giữa tiền hàng, tiền giảm coupon (`discount_total`), phí giao hàng (20.000 ₫ TP.HCM / 30.000 ₫ tỉnh khác), tổng thanh toán và ID coupon lịch sử hiển thị cho khách ở trang xem đơn. | **Chỉ đọc / Đối chiếu** (không sửa `mammart-account-orders.php` hay giao diện tài khoản AL/LI) |

---

## 2. Chi tiết kỹ thuật các điểm nối chính

### 2.1. Điểm nối PH ↔ YL (`YlProfileAdapter`)
- Kiểm tra sự tồn tại của đủ 4 hàm API (`mm_cp_children`, `mm_cp_marketing_granted`, `mm_cp_get_marketing_audience`, `mm_cp_last_request`); nếu thiếu trả `BLOCKED / YL_API_UNAVAILABLE`.
- Nếu `customer_id < 1`, `baby_id < 1` hoặc không khớp chủ hồ sơ → trả `WRONG_OWNER`.
- Yêu cầu đổi DOB ở trạng thái `pending` hoặc `rejected` **không bao giờ** thay thế DOB hiện hành. Nếu yêu cầu ở trạng thái `approved` nhưng lệch `birth_date` hoặc thiếu `reviewed_at` → trả `BLOCKED / YL_APPROVAL_SOURCE_MISMATCH`.
- Quyền lợi tiếp thị gọi trực tiếp `mm_cp_marketing_granted($customerId)` trên mỗi lượt kiểm tra (không lưu cache snapshot).

### 2.2. Điểm nối PH ↔ NL (`WooOrderAdapter`)
- Đọc đơn hàng bằng `wc_get_order($orderId)` tương thích HPOS; kiểm tra quyền sở hữu đơn (`WRONG_OWNER` nếu khác `customer_id`).
- Đọc ID coupon lịch sử từ metadata `coupon_info` hoặc `coupon_data` trên từng `WC_Order_Item_Coupon` (đảm bảo đọc đúng coupon gốc ngay cả khi mã chuỗi bị xóa và tạo lại với ID mới — đã được leader sửa và xác nhận ở `Docs/T3-PH/LEADER-REVIEW-FIXES.md`).
- Hàm `observeEvent()` chỉ chấp nhận đúng 4 tên sự kiện trong contract (`OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled`) kèm `event_id`, `woo_order_id`, `customer_id`; sau khi đọc đơn thành công trả `PENDING_POLICY / ORDER_USAGE_MAPPING_UNCONFIRMED`.

### 2.3. Điểm nối PH ↔ KH (`WooProductAdapter`)
- Dùng chuẩn WooCommerce CRUD, không truy vấn SQL trực tiếp bảng sản phẩm.
- Xét đủ điều kiện (`eligible`) chỉ dựa trên cấu hình máy chủ (`approved_skus`, `approved_gear_category_ids`, `excluded_food_category_ids`); nhóm thực phẩm bị loại trừ tuyệt đối kể cả khi SKU bị đưa nhầm vào danh sách cho phép.
- Không đọc và không phụ thuộc cờ `_recurring_eligible` của KH/LO.

### 2.4. Điểm nối PH ↔ LI & giao diện (`mammart-account-orders.php`, `ReadOnlyPage`)
- Giao diện người dùng `mm-offers` vẫn giữ khối giữ chỗ cho PH chỉ đọc (theo `Docs/T3-INTEGRATION/LEADER-INTEGRATION-REPORT.md`).
- Quản trị viên tra cứu đối chiếu dữ liệu qua trang chỉ đọc **Công cụ → Mầm Mart T3 — chỉ đọc** (`ReadOnlyPage`, slug `mammart-marketing-t3`), không làm ảnh hưởng đến trang xem đơn `mammart-account-orders.php` của LI.

---

## 3. Ranh giới chỉ đọc & cam kết không sửa module khác

1. **Không sửa code của module khác:** Không chỉnh sửa `mammart-child-profile` (YL), checkout/order/SePay (NL), catalog/SKU/patch DB (KH), `mammart-account-orders.php` (LI), theme `mammart-ui` (AL) hoặc lõi WordPress/WooCommerce.
2. **Không ghi dữ liệu ngoài phạm vi PH:** Trong chế độ `integration-readonly` (`allow_coupon_writes = false`), PH không tạo/sửa coupon WooCommerce, không sửa giỏ hàng/đơn hàng, không ghi đè meta `_mammart_*` của NL và không gửi email thật.
3. **Báo lỗi cấu trúc, không che giấu rào cản:** Khi thiếu API đối tác, thiếu quyền hoặc thiếu chính sách chốt, các adapter trả trạng thái có cấu trúc (`BLOCKED`, `WRONG_OWNER`, `PENDING_POLICY`) và trang chỉ đọc không làm lộ chi tiết lỗi DB hay đường dẫn hệ thống ra HTML.

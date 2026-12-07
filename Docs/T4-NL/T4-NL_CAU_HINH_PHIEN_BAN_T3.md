# T4-NL — Cấu hình & Sơ đồ vận hành phiên bản T3 được kiểm chốt

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh làm việc:** `feature/t4-nl-kiem-chot`
- **Phiên bản mã nguồn (Commit SHA):** `4ef81def` (`Merge pull request #11 from LiangKhanh/handover/tuan-3`)
- **Ngày cập nhật:** 07/12/2026

---

## 1. Tổng quan kiến trúc & Môi trường phiên bản T3

- **Nền tảng lõi:** WordPress + WooCommerce kích hoạt chế độ lưu trữ đơn hàng hiệu năng cao **HPOS** (`wp_wc_orders`).
- **Cổng thanh toán hỗ trợ:**
  - `cod`: Thanh toán tiền mặt khi nhận hàng (mặc định trạng thái `Chờ xác nhận` / `Unpaid`).
  - `mammart-sepay`: Chuyển khoản ngân hàng qua mã QR SePay (mặc định `On hold` / `Unpaid`, cú pháp nội dung chuyển khoản `MM{order_id}`).
- **Cấu hình vận chuyển (Flat Rate theo khu vực):**
  - Khu vực TP. Hồ Chí Minh: **`20.000 ₫`**.
  - Khu vực tỉnh / thành phố khác: **`30.000 ₫`**.
- **Tác vụ tự động (WP-Cron):** Hook `mammart_expire_sepay_orders` tự động quét và hủy các đơn thanh toán qua `mammart-sepay` quá hạn **24 giờ** kể từ thời điểm tạo đơn (`date_created_gmt`).

---

## 2. Ma trận cấu hình nghiệp vụ & Quy tắc đóng băng từ T3

| Phân hệ nghiệp vụ | Cấu hình thực tế trên bản `4ef81def` | Ràng buộc kiểm soát đã xác minh | Ca kiểm chốt |
| :--- | :--- | :--- | :--- |
| **Tính tiền & Phí ship** | `Tổng đơn = Tiền hàng - Giảm giá + Phí ship khu vực` | Phí ship cố định (`20.000₫` / `30.000₫`), không bị giảm trừ hoặc làm sai lệch khi áp dụng mã coupon | `T4-A1`, `T4-A2`, `T4-F1`, `T4-F2` |
| **Đối soát SePay** | Webhook kiểm tra mã tham chiếu GD (`FT...`) và số tiền thực nhận | Đủ tiền → `Paid` + `Confirmed`; thiếu tiền (`ANOMALY_UNDERPAID`) → giữ `Unpaid`, chuyển đối soát thủ công | `T4-A3`, `T4-A4` |
| **Tồn kho 1 chiều** | Trừ tồn khi đơn vào `Confirmed`; hoàn tồn khi hủy đơn đã trừ tồn | Dùng cờ `Đã trừ tồn (1 lần)` và `Đã hoàn tồn (1 lần)` chống trừ/hoàn đúp; cấm hoàn tồn khống cho đơn chưa trừ tồn; chặn đặt vượt tồn trên Storefront | `T4-B1` → `T4-B4` |
| **Đóng gói & Khóa sửa** | Ghi nhận mốc `packing_started_at` (ISO-8601) khi chuyển `Đang đóng gói` | Chỉ ghi mốc 1 lần đầu, cấm ghi đè khi bấm `Update` nhiều lần; khóa chỉnh sửa sản phẩm/ship/địa chỉ sau khi đóng gói (`This order is no longer editable.`) | `T4-C1`, `T4-C2` |
| **Chuyển trạng thái** | Luồng tuần tự: `Chờ xác nhận` → `Confirmed` → `Đang đóng gói` → `Đang giao hàng` → `Hoàn thành` | Chặn thao tác nhảy cóc trạng thái trên WP Admin | `T4-C3` |
| **Quá hạn & Tiền trễ** | Cron `mammart_expire_sepay_orders` quét đơn SePay quá 24 giờ | Tự hủy sang `Cancelled` (`Người hủy: Hệ thống`, `Lý do: Quá hạn thanh toán SePay 24 giờ`), không hoàn tồn khống; tiền về trễ sau hủy giữ nguyên `Cancelled` | `T4-D1`, `T4-D2` |
| **Dữ liệu & Quyền khách** | Trang `My Account → Đơn hàng` (`/my-account/view-order/{id}/`) | Khớp 100% số liệu với Admin; ẩn toàn bộ private notes và cờ kỹ thuật; khóa nút hủy sau khi đóng gói; trả về `Page not found` nếu truy cập trái phép | `T4-E1` → `T4-E3` |
| **Mã giảm giá (Coupon)** | Kiểm tra tính hợp lệ và điều kiện áp dụng tại Cart / Checkout | Từ chối mã không tồn tại/không đủ điều kiện và giữ nguyên tổng tiền | `T4-F3` |

---

## 3. Sơ đồ luồng trạng thái đơn hàng & Kiểm soát tồn kho

```mermaid
flowchart TD
    A[Khách đặt hàng trên Storefront] --> B{Phương thức thanh toán?}
    B -- COD --> C[Chờ xác nhận / Unpaid]
    B -- SePay QR --> D[On hold - Chờ thanh toán / Unpaid]

    D -- Webhook đủ tiền --> E[Confirmed / Paid]
    D -- Webhook thiếu tiền --> D1[Giữ Unpaid - Cờ ANOMALY_UNDERPAID]
    D -- Quá hạn 24h - Cron chạy --> X1[Cancelled - Hệ thống hủy - Không hoàn tồn]
    X1 -- Tiền về trễ sau hủy --> X2[Giữ nguyên Cancelled - Log đối soát hoàn tiền]

    C -- Admin duyệt đơn --> E
    C -- Hủy trước khi duyệt --> X1

    E -->|Bật cờ Đã trừ tồn 1 lần| F[Đang đóng gói - Ghi packing_started_at 1 lần]
    E -- Hủy sau khi đã trừ tồn --> X3[Cancelled - Bật cờ Đã hoàn tồn 1 lần]

    F -->|Khóa sửa Admin & Khóa khách hủy| G[Đang giao hàng]
    G --> H[Hoàn thành]
```

---

## 4. Sơ đồ tuần tự đối soát SePay & Bảo mật dữ liệu khách hàng

```mermaid
sequenceDiagram
    actor Khach as Khách hàng (khach_t4)
    actor La as Người dùng chưa đăng nhập
    participant Web as Storefront / My Account
    participant Core as WooCommerce HPOS & Hooks
    participant SePay as SePay Webhook / Mô phỏng

    Khach->>Web: Đặt đơn SePay (tổng 94.000đ)
    Web->>Core: Tạo đơn Unpaid (cú pháp MM{ID})
    SePay->>Core: Gửi giao dịch (số tiền + mã tham chiếu FT...)

    alt Đủ tiền và đơn còn hiệu lực
        Core->>Core: Đánh dấu Paid -> Confirmed -> Trừ tồn 1 lần
    else Thiếu tiền hoặc đơn đã Cancelled
        Core->>Core: Ghi log cảnh báo đối soát, giữ nguyên trạng thái đơn
    end

    Khach->>Web: Mở /my-account/view-order/{ID}/
    Web->>Core: Xác thực chủ sở hữu đơn hàng
    Core-->>Web: Trả dữ liệu đơn chuẩn (ẩn private notes & cờ nội bộ)

    La->>Web: Truy cập trực tiếp /my-account/view-order/{ID}/
    Web->>Core: Kiểm tra phiên đăng nhập & quyền sở hữu
    Core-->>Web: Chặn truy cập -> Trả về Page not found
```

---

## 5. Danh mục thành phần kỹ thuật đã xác minh (Không chỉnh sửa code)

- **Hook Cron:** `mammart_expire_sepay_orders` (kiểm tra điều kiện `payment_method = mammart-sepay`, chưa thanh toán và `date_created_gmt` quá 24 giờ).
- **Metabox quản trị đơn (`Mầm Mart: Kiểm Soát Tồn Kho, Hủy & Đối Soát`):**
  - Cờ tồn kho: `Đã trừ tồn (1 lần)`, `Đã hoàn tồn (1 lần)`.
  - Mốc thời gian xử lý: `Bắt đầu đóng gói` (`packing_started_at`), `Thời điểm hủy`.
  - Thông tin hủy tự động: `Người hủy: Hệ thống`, `Lý do hủy: Quá hạn thanh toán SePay 24 giờ`.
- **Log đối soát SePay:** `[PAID_CONFIRMED]` (thanh toán hợp lệ), `[ANOMALY_UNDERPAID]` (thanh toán thiếu), cảnh báo tiền về trễ trên đơn `Cancelled`.
# T4-NL — Nhật ký chạy kiểm chốt (Test Log)

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh:** `feature/t4-nl-kiem-chot`
- **Commit SHA gốc kiểm thử:** `4ef81def` (`Merge pull request #11 from LiangKhanh/handover/tuan-3`)
- **Ngày thực hiện:** 07/12/2026

---

## Nhóm A — Tiền (T4-A1 → T4-A4)

- **T4-A1** | Đơn `#1544` | `07/12/2026 17:16` | COD giao TP.HCM: Tiền hàng `74.000đ` + Phí ship `20.000đ` = `94.000đ`, trạng thái `Chờ xác nhận` (chưa `Paid`), ghi chú `T4-NL – T4-A1`. Kết quả: `Đạt` (đối chiếu trực tiếp đơn `#1544`).
- **T4-A2** | Đơn `#1545` | `07/12/2026` | COD giao tỉnh khác: Tiền hàng `74.000đ` + Phí ship `30.000đ` = `104.000đ`, trạng thái `Chờ xác nhận` (chưa `Paid`), ghi chú `T4-NL - T4-A2`. Kết quả: `Đạt` (đối chiếu trực tiếp đơn `#1545`).
- **T4-A3** | Đơn `#1546` | `07/12/2026 17:30` | Mô phỏng SePay `Test 1` (`94.000đ / 94.000đ`, ref `FT263180001`): Log `[PAID_CONFIRMED]`, đánh dấu `Paid`, đơn lên `Confirmed`, mốc bắt đầu đóng gói trống. Kết quả: `Đạt` (đối chiếu đơn `#1546`).
- **T4-A4** | Đơn `#1547` | `07/12/2026 17:32` | Mô phỏng SePay `Test 2` bắn thiếu (`84.000đ / 94.000đ`, ref `FT263180002`): Log `[ANOMALY_UNDERPAID]`, không xác nhận `Paid`, không lên `Confirmed`, chuyển đối soát thủ công. Ghi chú: Công cụ mô phỏng `T2-NL` chỉ có nút thiếu tiền, chưa có nút/ô nhập dư tiền (không sửa code). Kết quả: `Đạt (thiếu tiền) / Chưa mô phỏng được dư tiền trên UI` (đối chiếu đơn `#1547`).

## Nhóm B — Tồn kho (T4-B1 → T4-B4)

- **T4-B1** | Đơn `#1554` | `07/12/2026` | Chuyển đơn sang `Confirmed` & bấm `Update` 2 lần: Tồn kho giảm `632 -> 631` đúng 1 lần, cờ `Đã trừ tồn (1 lần)` bật, không trừ đúp. Kết quả: `Đạt` (đối chiếu đơn `#1554`).
- **T4-B2** | Đơn `#1554` | `07/12/2026` | Hủy đơn đã trừ tồn & bấm `Update` 2 lần: Tồn kho hoàn `631 -> 632` đúng 1 lần, cờ `Đã hoàn tồn (1 lần)` bật, không hoàn đúp. Kết quả: `Đạt` (đối chiếu đơn `#1554`).
- **T4-B3** | Đơn `#1548` | `07/12/2026` | Hủy đơn COD mới tạo khi chưa trừ tồn: Tồn kho giữ nguyên `632`, cờ `Đã hoàn tồn` không bật (không hoàn tồn khống). Kết quả: `Đạt` (đối chiếu đơn `#1548`).
- **T4-B4** | Sản phẩm `SKU 29120000029-2` | `07/12/2026 21:29` | Nhập số lượng `633` khi tồn kho bằng `632`: Giao diện chặn và báo `Value must be less than or equal to 632.`. Kết quả: `Đạt` (kiểm tra trực tiếp trên storefront).

## Nhóm C — Vận hành & Khóa sửa đơn (T4-C1 → T4-C3)

- **T4-C1** | Đơn `#1546` | `07/12/2026 21:49` | Chuyển `Confirmed -> Đang đóng gói (Processing)` & bấm `Update` 2 lần: Ghi nhận mốc `Bắt đầu đóng gói: 2026-12-07T14:38:34+00:00` đúng 1 lần không bị ghi đè, sau đó chuyển tiếp qua `Đang giao -> Hoàn thành`. Kết quả: `Đạt` (đối chiếu đơn `#1546`).
- **T4-C2** | Đơn `#1546` | `07/12/2026 21:49` | Kiểm tra khóa chỉnh sửa sau khi đóng gói & hoàn thành: Vùng sản phẩm báo `This order is no longer editable.`, đồng thời chặn sửa thông tin giao nhận/địa chỉ. Kết quả: `Đạt` (đối chiếu đơn `#1546`).
- **T4-C3** | Đơn `#1549` | `07/12/2026 21:49` | Thử chuyển nhảy cóc từ `Chờ xác nhận` thẳng sang `Đang giao / Hoàn thành`: Hệ thống cấm nhảy cóc và giữ nguyên trạng thái cũ. Kết quả: `Đạt` (đối chiếu đơn `#1549`).

## Nhóm D — Cron tự hủy đơn SePay quá hạn & Tiền về trễ (T4-D1 → T4-D2)

- **T4-D1** | Đơn `#1550` | `07/12/2026 22:04` | Lùi `Date created` về `2026-12-05 10:00:00` và kích hoạt `mammart_expire_sepay_orders`: Đơn tự hủy sang `Cancelled` lúc `2026-12-07T15:04:54+00:00`, ghi nhận `Người hủy: Hệ thống`, `Lý do hủy: Quá hạn thanh toán SePay 24 giờ`, tồn kho giữ nguyên `632` (không hoàn tồn khống), không hủy nhầm đơn COD/đơn mới. Kết quả: `Đạt` (đối chiếu đơn `#1550`).
- **T4-D2** | Đơn `#1550` | `07/12/2026 22:06` | Chạy mô phỏng `Test 4: Tiền về TRỄ (đơn đã Hủy)` (ref `FT263180003`) trên đơn đã hủy: Hệ thống không mở lại đơn, giữ nguyên `Cancelled` (không `Paid`), ghi log cảnh báo tiền về trễ để đối soát thủ công. Kết quả: `Đạt` (đối chiếu đơn `#1550`).

## Nhóm E — Dữ liệu cho khách xem & Bảo mật quyền xem đơn (T4-E1 → T4-E3)

- **T4-E1** | Đơn `#1544` → `#1550` | `07/12/2026 22:13` | Kiểm tra danh sách và chi tiết đơn trên `My Account` của `khach_t4`: Hiển thị khớp 100% tiền hàng, phí ship, trạng thái thanh toán (`Đã thanh toán`, `Thanh toán thiếu`, `Chờ hoàn tiền`) và trạng thái xử lý với WP Admin, không lộ private note. Kết quả: `Đạt` (kiểm tra trực tiếp storefront).
- **T4-E2** | URL `/my-account/view-order/1546/` | `07/12/2026 22:13` | Truy cập trực tiếp link chi tiết đơn khi chưa đăng nhập: Hệ thống chặn xem trộm và trả về `Page not found`, không lộ thông tin chủ đơn. Kết quả: `Đạt` (kiểm tra trực tiếp storefront).
- **T4-E3** | Đơn `#1546`, `#1551` | `07/12/2026 22:13` | Kiểm tra quyền thao tác phía khách: Đơn `#1546` (`Đang giao hàng`) khóa hủy trực tuyến kèm thông báo liên hệ Mầm Mart; đơn SePay mới `#1551` (`74.400đ`, `Unpaid`, `Chưa bắt đầu đóng gói`) hiển thị đúng thông tin chuyển khoản và cho phép hủy trước khi đóng gói. Kết quả: `Đạt` (kiểm tra trực tiếp storefront).

## Nhóm F — Kiểm thử Mã giảm giá / Coupon (T4-F1 → T4-F3)

- **T4-F1 & T4-F2** | Đơn `#1553` | `07/12/2026 22:24` | Áp dụng mã giảm giá hợp lệ (`-10.000đ`) cho sản phẩm `74.000đ`, giao TP.HCM (`20.000đ`), thanh toán COD: Phí ship giữ nguyên `20.000đ`, tổng đơn tính đúng `84.000đ`, đơn lưu thành công ở trạng thái `Chờ xác nhận`. Kết quả: `Đạt` (đối chiếu đơn `#1553`).
- **T4-F3** | Mã `SAIMA999` | `07/12/2026 22:24` | Nhập mã giảm giá không tồn tại trên trang Checkout: Hệ thống từ chối áp dụng, báo `Coupon "saima999" cannot be applied because it does not exist.` và giữ nguyên tổng tiền. Kết quả: `Đạt` (kiểm tra trực tiếp storefront).

---

**Tổng kết nhật ký:** Đã hoàn tất chạy và đối chiếu toàn bộ `19/19` ca kiểm thử (`T4-A1` → `T4-F3`) trên dữ liệu thực tế mà không chỉnh sửa mã nguồn từ commit `4ef81def`.
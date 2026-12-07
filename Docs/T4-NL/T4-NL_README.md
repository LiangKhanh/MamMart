# T4-NL — Báo cáo tổng quan kiểm chốt nghiệp vụ đơn & dữ liệu khách xem

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh làm việc:** `feature/t4-nl-kiem-chot`
- **Phiên bản mã nguồn kiểm chốt (SHA):** `4ef81def` (`Merge pull request #11 from LiangKhanh/handover/tuan-3`)
- **Ngày thực hiện:** 07/12/2026

## 1. Phạm vi kiểm chốt

Kiểm thử hộp đen và đối chiếu dữ liệu HPOS/Storefront trên bản đóng băng Tuần 3 (`4ef81def`) mà không chỉnh sửa mã nguồn hay tài liệu của thành viên khác, bao gồm 6 nhóm nghiệp vụ:

1. **Nhóm A — Tiền & Thanh toán (`T4-A1` → `T4-A4`):** Phí vận chuyển theo khu vực (TP.HCM / tỉnh khác), đối soát thanh toán SePay đủ tiền và xử lý bất thường thiếu tiền.
2. **Nhóm B — Tồn kho (`T4-B1` → `T4-B4`):** Trừ tồn 1 lần khi `Confirmed`, hoàn tồn 1 lần khi hủy đơn đã trừ tồn, chống hoàn tồn khống và chặn đặt vượt tồn trên giao diện.
3. **Nhóm C — Vận hành & Khóa sửa đơn (`T4-C1` → `T4-C3`):** Ghi nhận mốc `packing_started_at` không ghi đè, khóa chỉnh sửa sau khi đóng gói và chặn chuyển trạng thái nhảy cóc.
4. **Nhóm D — Cron quá hạn & Tiền về trễ (`T4-D1` → `T4-D2`):** Tự hủy đơn SePay quá hạn 24 giờ qua `mammart_expire_sepay_orders` và giữ nguyên `Cancelled` khi tiền về trễ.
5. **Nhóm E — Dữ liệu khách xem & Bảo mật (`T4-E1` → `T4-E3`):** Đối chiếu số liệu trên `My Account`, chặn truy cập trái phép URL đơn hàng người khác và khóa hủy sau đóng gói.
6. **Nhóm F — Mã giảm giá / Coupon (`T4-F1` → `T4-F3`):** Giảm trừ đúng tiền hàng, giữ nguyên phí ship và chặn mã không hợp lệ.

## 2. Tóm tắt kết quả kiểm thử

| Nhóm kiểm thử | Tổng số ca | Đạt | Không đạt | Chưa kiểm | Ghi chú |
| :--- | :---: | :---: | :---: | :---: | :--- |
| A. Tiền & Thanh toán | 4 | 4 | 0 | 0 | `T4-A4` đạt kịch bản thiếu tiền; ghi nhận giới hạn UI test chưa có nút dư tiền (`NOTE-01`) |
| B. Tồn kho | 4 | 4 | 0 | 0 | Đối chiếu trực tiếp trên `SKU 29120000029-2` (tồn gốc `632`) |
| C. Vận hành & Khóa sửa | 3 | 3 | 0 | 0 | Khóa chỉnh sửa và chặn nhảy cóc hoạt động đúng |
| D. Cron & Tiền về trễ | 2 | 2 | 0 | 0 | Đã kiểm chứng qua cron `mammart_expire_sepay_orders` và `Test 4` |
| E. Dữ liệu khách & Bảo mật | 3 | 3 | 0 | 0 | Không lộ ghi chú nội bộ admin; chặn truy cập chéo đơn |
| F. Mã giảm giá (Coupon) | 3 | 3 | 0 | 0 | Giữ nguyên phí ship khu vực sau khi áp mã |
| **Tổng cộng** | **19** | **19** | **0** | **0** | **Đủ điều kiện nghiệm thu phiên bản T3** |

## 3. Giới hạn & Quy ước bằng chứng

- **Quy ước bằng chứng:** Toàn bộ kết quả được đối chiếu trực tiếp qua mã đơn hàng thực tế trên database HPOS (`#1544` → `#1554`), nhật ký webhook SePay và giao diện `My Account` (không đính kèm ảnh chụp màn hình rời; chi tiết từng ca xem tại `T4-NL_TEST_LOG.md` và `T4-NL_KET_QUA_KIEM_CHOT.md`).
- **Giới hạn công cụ mô phỏng (`NOTE-01`):** Màn hình nội bộ `Bước 3 - T2-NL` hiện chỉ cung cấp 4 nút kịch bản cố định (đủ tiền, thiếu tiền `-10.000đ`, trùng mã GD, tiền về trễ), chưa có nút/ô nhập số tiền cho tình huống chuyển **dư tiền**. Do tuân thủ quy tắc đóng băng code Tuần 4, vấn đề này được ghi nhận vào `T4-NL_LOI_CON_LAI.md` ở trạng thái `Chờ leader`.

## 4. Cách chạy lại nhanh

1. Checkout đúng nhánh `feature/t4-nl-kiem-chot` (dựa trên commit `4ef81def`) trên môi trường Laragon (`http://localhost/mammart`).
2. Đăng nhập tài khoản test `khach_t4` ở cửa sổ ẩn danh để tạo đơn mới và kiểm tra giao diện `My Account`.
3. Vào **WP Admin → WooCommerce → Mô phỏng SePay** để bắn các kịch bản `Test 1` – `Test 4`, và chạy lệnh PHP CLI trong `T4-NL_HUONG_DAN_KY_THUAT.md` để kiểm tra cron 24h.
# T4-NL — Kết quả kiểm chốt nghiệp vụ đơn hàng

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh / Commit SHA:** `feature/t4-nl-kiem-chot` @ `4ef81def`
- **Ngày kiểm chốt:** 07/12/2026

| Mã ca | Nhóm | Mã đơn | Ngày giờ chạy | Các bước thực hiện | Kết quả mong đợi | Kết quả thực tế | Bằng chứng | Đạt / Không đạt | Ảnh hưởng (nếu lỗi) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| T4-A1 | Tiền | `#1544` | `07/12/2026 17:16` | Đặt COD giao TP.HCM (`74.000đ`) | Ship `20.000đ`, tổng `94.000đ`, chưa `Paid` | Ship `20.000đ`, tổng `94.000đ`, `Chờ xác nhận` | Không chụp (đối chiếu đơn `#1544`) | `Đạt` | `Không` |
| T4-A2 | Tiền | `#1545` | `07/12/2026` | Đặt COD giao tỉnh khác (`74.000đ`) | Ship `30.000đ`, tổng `104.000đ`, chưa `Paid` | Ship `30.000đ`, tổng `104.000đ`, `Chờ xác nhận` | Không chụp (đối chiếu đơn `#1545`) | `Đạt` | `Không` |
| T4-A3 | Tiền | `#1546` | `07/12/2026 17:30` | Đặt SePay `94.000đ`, chạy `Test 1` đủ tiền (`FT263180001`) | `Paid`, đơn `Confirmed`, mốc đóng gói trống | Log `[PAID_CONFIRMED]`, `Paid`, `Confirmed`, mốc đóng gói trống | Không chụp (đối chiếu đơn `#1546`) | `Đạt` | `Không` |
| T4-A4 | Tiền | `#1547` | `07/12/2026 17:32` | Chạy `Test 2` bắn thiếu `84.000đ / 94.000đ` (`FT263180002`); kiểm tra khả năng test dư tiền trên UI `T2-NL` | Không `Paid`, không lên `Confirmed`, chuyển đối soát | Log `[ANOMALY_UNDERPAID]`, chặn `Paid`, chuyển đối soát. Dư tiền: UI `T2-NL` không có nút/ô nhập dư | Không chụp (đối chiếu đơn `#1547`) | `Đạt (một phần do giới hạn UI test)` | `Không` |
| T4-B1 | Tồn kho | `#1554` | `07/12/2026` | Chuyển đơn sang `Confirmed` và bấm `Update` 2 lần | Tồn giảm `632 -> 631` đúng 1 lần, cờ `Đã trừ tồn (1 lần)` bật | Tồn giảm `632 -> 631` đúng 1 lần, không trừ đúp | Không chụp (đối chiếu đơn `#1554`) | `Đạt` | `Không` |
| T4-B2 | Tồn kho | `#1554` | `07/12/2026` | Hủy đơn đã trừ tồn (`Cancelled`) và bấm `Update` 2 lần | Tồn hoàn `631 -> 632` đúng 1 lần, cờ `Đã hoàn tồn (1 lần)` bật | Tồn hoàn `631 -> 632` đúng 1 lần, không hoàn đúp | Không chụp (đối chiếu đơn `#1554`) | `Đạt` | `Không` |
| T4-B3 | Tồn kho | `#1548` | `07/12/2026` | Hủy đơn COD mới tạo khi chưa trừ tồn | Tồn giữ nguyên `632`, không hoàn tồn khống | Tồn giữ nguyên `632`, cờ `Đã hoàn tồn` không bật | Không chụp (đối chiếu đơn `#1548`) | `Đạt` | `Không` |
| T4-B4 | Tồn kho | `SKU 29120000029-2` | `07/12/2026 21:29` | Nhập số lượng `633` khi tồn kho bằng `632` | Chặn đặt vượt tồn và báo lỗi | Chặn tại storefront (`Value must be less than or equal to 632.`) | Không chụp (kiểm tra storefront) | `Đạt` | `Không` |
| T4-C1 | Vận hành | `#1546` | `07/12/2026 21:49` | Chuyển `Confirmed -> Đang đóng gói` (bấm `Update` 2 lần), sau đó `Đang giao -> Hoàn thành` | Ghi mốc `packing_started_at` 1 lần không ghi đè, đi trọn luồng tới `Hoàn thành` | Ghi mốc `2026-12-07T14:38:34+00:00` không ghi đè, lên `Hoàn thành` | Không chụp (đối chiếu đơn `#1546`) | `Đạt` | `Không` |
| T4-C2 | Khóa sửa | `#1546` | `07/12/2026 21:49` | Thử chỉnh sửa sản phẩm, phí giao và địa chỉ khi đơn đã đóng gói / hoàn thành | Khóa chỉnh sửa đơn hàng sau khi đóng gói | Vùng item báo `This order is no longer editable.` và chặn sửa địa chỉ | Không chụp (đối chiếu đơn `#1546`) | `Đạt` | `Không` |
| T4-C3 | Vận hành | `#1549` | `07/12/2026 21:49` | Chuyển trạng thái nhảy cóc `Chờ xác nhận -> Đang giao / Hoàn thành` | Chặn chuyển trạng thái sai luồng, giữ trạng thái cũ | Cấm nhảy cóc, giữ nguyên trạng thái `Chờ xác nhận` | Không chụp (đối chiếu đơn `#1549`) | `Đạt` | `Không` |
| T4-D1 | Cron/Quá hạn | `#1550` | `07/12/2026 22:04` | Lùi ngày tạo đơn SePay về `2026-12-05 10:00:00` và chạy cron `mammart_expire_sepay_orders` | Tự hủy đơn SePay quá hạn 24h, không hoàn tồn khống, không hủy nhầm đơn COD | Tự chuyển `Cancelled`, `Người hủy: Hệ thống`, `Lý do: Quá hạn thanh toán SePay 24 giờ`, tồn giữ nguyên `632` | Không chụp (đối chiếu đơn `#1550`) | `Đạt` | `Không` |
| T4-D2 | Tiền về trễ | `#1550` | `07/12/2026 22:06` | Chạy `Test 4: Tiền về TRỄ (đơn đã Hủy)` cho đơn SePay đã bị cron hủy | Giữ nguyên `Cancelled`, không tự `Paid`/`Confirmed`, ghi log đối soát | Giữ nguyên `Cancelled`, log cảnh báo tiền về trễ cần đối soát | Không chụp (đối chiếu đơn `#1550`) | `Đạt` | `Không` |
| T4-E1 | Dữ liệu khách | `#1544`–`#1550` | `07/12/2026 22:13` | Đăng nhập `khach_t4` xem danh sách và chi tiết các đơn trên `My Account` | Hiển thị khớp số liệu admin, không lộ dữ liệu nội bộ | Hiển thị đúng tiền, ship, trạng thái thanh toán/xử lý; không lộ private note | Không chụp (kiểm tra storefront) | `Đạt` | `Không` |
| T4-E2 | Bảo mật quyền | `#1546` | `07/12/2026 22:13` | Truy cập trực tiếp URL chi tiết đơn khi chưa đăng nhập | Chặn xem trộm đơn hàng người khác | Trả về `Page not found`, không lộ dữ liệu khách | Không chụp (kiểm tra storefront) | `Đạt` | `Không` |
| T4-E3 | Thao tác & QR | `#1546`, `#1551` | `07/12/2026 22:13` | Kiểm tra khóa hủy sau đóng gói và hiển thị đơn SePay mới đặt | Khóa hủy đơn đã đóng gói/giao; hiện đủ thông tin thanh toán đơn mới | `#1546` khóa hủy & hiện thông báo; `#1551` hiện đủ thông tin `74.400đ` | Không chụp (kiểm tra storefront) | `Đạt` | `Không` |
| T4-F1 | Khuyến mãi | `#1553` | `07/12/2026 22:24` | Nhập mã giảm giá hợp lệ (`-10.000đ`) cho đơn `74.000đ` | Giảm đúng `10.000đ` vào tiền hàng | Giảm đúng `10.000đ` | Không chụp (đối chiếu đơn `#1553`) | `Đạt` | `Không` |
| T4-F2 | Khuyến mãi | `#1553` | `07/12/2026 22:24` | Chốt đơn COD giao TP.HCM sau khi áp dụng mã giảm giá | Giữ nguyên phí ship `20.000đ`, tổng đơn `84.000đ` | Ship `20.000đ`, tổng đơn `84.000đ` (`Chờ xác nhận`) | Không chụp (đối chiếu đơn `#1553`) | `Đạt` | `Không` |
| T4-F3 | Khuyến mãi | `SAIMA999` | `07/12/2026 22:24` | Nhập mã giảm giá sai / không tồn tại `SAIMA999` | Chặn áp dụng và hiển thị thông báo lỗi | Báo `Coupon "saima999" cannot be applied because it does not exist.` | Không chụp (kiểm tra storefront) | `Đạt` | `Không` |

## Kết luận kiểm chốt Tuần 4 (T4-NL)

- **Tổng số ca kiểm thử:** 19/19 ca thuộc 6 nhóm nghiệp vụ (Tiền, Tồn kho, Vận hành & Khóa sửa, Cron tự hủy & Tiền về trễ, Dữ liệu & Quyền xem phía khách hàng, Mã giảm giá) đều **Đạt** đúng quy tắc đóng băng từ Tuần 3.
- **Trạng thái mã nguồn:** Giữ nguyên 100% từ commit gốc `4ef81def`, không chỉnh sửa code trong quá trình kiểm chốt.
- **Đề xuất bàn giao:** Đủ điều kiện đóng gói Pull Request nhánh `feature/t4-nl-kiem-chot` để leader nghiệm thu.
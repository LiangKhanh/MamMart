# Phạm vi ưu đãi PH và kết quả kiểm chốt (Mầm Mart · EC312)

- **Sinh viên:** Ngụy Trọng Phúc (`24521383`) · **Phân hệ:** PH (Marketing / Ưu đãi mốc 6 tháng — `mammart-marketing`)
- **Nền đối chiếu:** Commit `4ef81de` (`4ef81deff9fd880db6b968da44b518856d4ba317`, PR #11)
- **Nguồn cấu hình:** `wp-content/plugins/mammart-marketing/config/integration.php` (`mode => 'integration-readonly'`, `allow_coupon_writes => false`, `baseline_approved => false`)

---

## 1. Ma trận phạm vi tích hợp YL–PH (3 mức rõ ràng)

| Mức | Phạm vi chức năng | Trạng thái hiện tại trên `4ef81de` | Căn cứ & bằng chứng |
|---|---|---|---|
| **Mức 1** | **Đọc hồ sơ bé & consent từ YL (chỉ đọc)** | **ĐÃ NỐI & ĐẠT (Read-Only)** | `YlProfileAdapter` gọi trực tiếp API chỉ đọc của YL (`mm_cp_children`, `mm_cp_marketing_granted`, `mm_cp_get_marketing_audience`, `mm_cp_last_request`). Đọc đúng DOB hiện hành (`CURRENT_DOB:<birth_date>`), không để yêu cầu `pending`/`rejected` ghi đè DOB, không cache consent để opt-out có hiệu lực tức thời, và chặn sai chủ bằng `WRONG_OWNER`. |
| **Mức 2** | **Coupon WooCommerce tạo sẵn & đối chiếu tổng tiền (NL/LI)** | **ĐÃ KIỂM KỊCH BẢN MẪU (T3 QA) · CHƯA CHẠY LẠI LIVE TRÊN `4ef81de`** | Ở lượt review T3 của leader (`Docs/T3-PH/LEADER-REVIEW-FIXES.md`, `LEADER-INTEGRATION-REPORT.md`), coupon tạo sẵn trên Woo QA (`#26`, `int-qa-15000`) đã kiểm đọc đúng ID coupon lịch sử (`coupon_info`/`coupon_data`), tổng tiền đơn (ví dụ: bát 400.000 ₫ + thực phẩm 120.000 ₫, giảm 60.000 ₫, phí giao TP.HCM 20.000 ₫ → 480.000 ₫; Hà Nội 30.000 ₫ → 490.000 ₫) và hiển thị LI. Trên lượt T4 (`4ef81de`), các ca live `L01`–`L03` và `T30` đang ở trạng thái **`BLOCKED`** do lệch mã trên site QA cũ và lỗi TCP `10013` cục bộ. |
| **Mức 3** | **Tự động cấp mã coupon WooCommerce & gửi email thật** | **ĐANG KHÓA (`allow_coupon_writes = false`)** | Cấu hình giữ `mode => 'integration-readonly'`, `allow_coupon_writes => false`, `baseline_approved => false`. Đường ghi coupon native và gửi email thật bị chặn ngay từ tầng cấu hình (`live_coupon_created: false`, `real_email_sent: false`), trả về `PENDING_POLICY` cho tới khi leader chốt đủ 7 nhóm chính sách. |

---

## 2. Kết quả kiểm chốt T4-PH trên nền `4ef81de`

| Nhóm kiểm tra | PASS | FAIL | BLOCKED | PENDING_POLICY |
|---|---:|---:|---:|---:|
| T3 · Stub / Contract | 26 | 0 | 4 (`L01`–`L04`) | 7 |
| T2 · Hồi quy Sandbox | 29 | 0 | 1 (`T30` kiểm tay) | 0 |
| Source Contract (YL/NL/LI & ngày biên) | 6 | 0 | 0 | — |
| Guard trang chỉ đọc (`ReadOnlyPage` stub) | 5 | 0 | 0 | — |
| Kiểm cú pháp PHP (PHP lint) | 29 | 0 | 0 | — |

- **Kết luận:** Không phát hiện lỗi chức năng mới của PH. Các ca `PENDING_POLICY` xác nhận hệ thống dừng an toàn đúng thiết kế ở các điểm thiếu quyết định nghiệp vụ; các ca `BLOCKED` phản ánh đúng rào cản môi trường QA và cấu hình chưa mở khóa.

---

## 3. Danh sách chính sách còn chờ leader chốt (`PENDING_POLICY`)

Theo `config/integration.php` và 7 nhóm cần xác nhận trong `Docs/T3-PH/LEADER-REVIEW-FIXES.md`:

| STT | Nhóm chính sách | Cờ / Tham số đang khóa trong `integration.php` | Nội dung cụ thể cần leader chốt |
|---:|---|---|---|
| 1 | **Ngày biên DOB 29–31 & năm nhuận** | `date_boundary_confirmed => false`, `source_timezone => null` | Chốt quy tắc chung YL–PH khi tháng đích đủ 6 tháng không có ngày 29–31 (ví dụ DOB `31/08/2026` tại `01/03/2027 00:00 UTC+7`: hàm tuổi YL trả 6 tháng, PH đang trả `PENDING_POLICY / DOB_DAY_29_31`) và chốt múi giờ nguồn dữ liệu nghiệm thu. |
| 2 | **Đăng ký muộn & bật lại consent** | `late_registration_confirmed => false`, `late_anchor => null`, `late_registration_policy => null` | Chốt mốc tính 1 ngày khi thời điểm tạo hồ sơ (`registered_at`) và thời điểm đồng ý nhận ưu đãi (`marketing_granted_at`) khác nhau, và hành vi khi khách opt-out rồi bật lại consent. |
| 3 | **Sửa DOB sau khi đã cấp mã** | `dob_after_issue_confirmed => false` | Sửa DOB sau khi đã cấp không tạo mã mới, nhưng cần chốt có giữ hạn mã cũ hay điều chỉnh hạn theo DOB mới được duyệt (kể cả trường hợp mã đã hết hạn). |
| 4 | **Danh sách SKU đồ dùng ăn dặm & danh mục loại trừ** | `approved_skus => []`, `approved_gear_category_ids => []`, `excluded_food_category_ids => []` | Chốt whitelist SKU/biến thể đồ dùng ăn dặm hợp lệ và danh mục thực phẩm loại trừ chính thức trên bộ catalog KH. |
| 5 | **Hàng sale, thuế, làm tròn, ngưỡng và trần giảm** | `pricing_confirmed => false`, `minimum_vnd => null`, `cap_vnd => null`, `sale_policy => null`, `tax_policy => null`, `rounding_policy => null` | Chốt có áp dụng cho hàng đang giảm giá không, dùng giá nào, tính giảm trước hay sau thuế, làm tròn theo dòng hay theo đơn, ngưỡng tối thiểu và trần giảm tối đa (VND). |
| 6 | **Vòng đời lượt dùng (giữ / trừ / hoàn lượt)** | `usage_confirmed => false`, `usage_policy => null` (`usage_decision => 'PENDING_POLICY'`) | Chốt ánh xạ sự kiện đơn COD/SePay (`OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled`) sang thời điểm giữ lượt, tính 1 lượt dùng thành công, nhả lượt khi hủy/hết hạn 24h và hoàn lượt khi hoàn tiền một phần/toàn bộ. |
| 7 | **Email thật & nguồn nghiệm thu** | `baseline_approved => false`, `allow_coupon_writes => false` | Chốt bộ SHA nghiệm thu cuối giữa các module và quyết định gửi email thật có thuộc phạm vi nghiệm thu không (nếu có: môi trường, dịch vụ gửi, người nhận hợp lệ, lịch và cơ chế retry). |

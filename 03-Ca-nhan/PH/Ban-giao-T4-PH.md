# Bàn giao PH-01 · Tổng hợp kiểm chốt T4-PH (Mầm Mart · EC312)

## 1. Thông tin chung

| Hạng mục | Nội dung |
|---|---|
| **Sinh viên thực hiện** | Ngụy Trọng Phúc |
| **MSSV** | `24521383` |
| **Phân hệ phụ trách** | **PH** — Marketing / Ưu đãi mốc 6 tháng (`mammart-marketing`, chiến dịch `PH-SIX-MONTHS`) |
| **Nền mã nguồn kiểm chốt** | Branch `feat/T4-PH-marketing-validation`, commit `4ef81de` (`4ef81deff9fd880db6b968da44b518856d4ba317`, PR #11) |
| **Trạng thái cấu hình** | `mode => 'integration-readonly'`, `allow_coupon_writes => false`, `baseline_approved => false` |
| **Múi giờ cấu hình** | `Asia/Ho_Chi_Minh` (`source_timezone => null`) |
| **Cờ chính sách (`PENDING_POLICY`)** | `pricing_confirmed`, `date_boundary_confirmed`, `late_registration_confirmed`, `dob_after_issue_confirmed`, `usage_confirmed` đều là `false` |
| **Trạng thái nghiệm thu luồng thật** | Chưa nghiệm thu luồng tự cấp coupon WooCommerce thật / gửi email thật (`live_coupon_created: false`, `real_email_sent: false`) |

- **Link gói bàn giao T4-PH gốc trên Google Drive:** https://drive.google.com/file/d/1GezrMvaYNNXexfmFRoHp4sJuKM6eRbMW/view?usp=sharing (`24521383_NguyTrongPhuc_T4-PH.zip`, 18,937 bytes — đã cập nhật tại Sheet phân công dòng 26).
- **Tài liệu tham chiếu trong repo:**
  - `wp-content/plugins/mammart-marketing/config/integration.php`
  - `Docs/T3-PH/LEADER-REVIEW-FIXES.md`

---

## 2. Tóm tắt kết quả kiểm chốt T4-PH

| Phạm vi kiểm tra | PASS | FAIL | BLOCKED | PENDING_POLICY | Ghi chú |
|---|---:|---:|---:|---:|---|
| **T3 · Stub / Contract** | 26 | 0 | 4 | 7 | `live_coupon_created: false`, `real_email_sent: false` |
| **T2 · Hồi quy Sandbox** | 29 | 0 | 1 | 0 | 1 ca `BLOCKED` là `T30` (kiểm tay trình duyệt) |
| **Source Contract (YL/NL/LI & đối chiếu ngày)** | 6 | 0 | 0 | — | Xác nhận giao ước nguồn và khác biệt ngày biên 29–31 |
| **Guard Read-Only (Stub)** | 5 | 0 | 0 | — | Xác nhận chặn truy cập trái phép ở lớp stub |
| **PHP Lint (Kiểm cú pháp)** | 29 | 0 | 0 | — | Toàn bộ 29 file PHP hợp lệ cú pháp |

---

## 3. Danh sách 5 ca `BLOCKED` và đánh giá lỗi

| Mã ca | Nội dung kiểm tra | Trạng thái | Nguyên nhân bị chặn |
|---|---|---|---|
| **`L01`** | Hồ sơ, nguồn DOB và hai phiên khách | `BLOCKED` | Site QA cũ bị lệch mã nguồn so với bản T4 trên commit `4ef81de` (lệch 16/29 file PHP PH, 6/8 file YL và 3/6 file NL). |
| **`L02`** | Khóa DB, phục hồi sau khi Woo lưu coupon | `BLOCKED` | Môi trường kiểm cục bộ từ chối kết nối TCP loopback (lỗi Windows socket `10013`) và không tạo được named pipe tới MariaDB thử riêng (`I24` chỉ xác nhận trong kho mô phỏng). |
| **`L03`** | Checkout Classic/Block, HPOS và tổng tiền hiển thị LI | `BLOCKED` | Chưa có môi trường WordPress/WooCommerce chạy trực tiếp trên đúng commit `4ef81de` để kiểm lại live luồng giỏ hàng/checkout và đối chiếu giao diện LI. |
| **`L04`** | Đầu vào và chính sách được duyệt | `BLOCKED` | Còn thiếu quyết định chính sách chốt từ leader cho 7 nhóm mục đã ghi trong `Docs/T3-PH/LEADER-REVIEW-FIXES.md` (nguồn nghiệm thu, danh sách SKU/ngưỡng/trần, hàng sale/thuế/làm tròn, ngày sinh 29–31 & đăng ký muộn, hạn mã khi sửa DOB, vòng đời lượt dùng, chính sách email thật); `baseline_approved = false`, `allow_coupon_writes = false`. |
| **`T30`** | Quyền quản trị và nonce qua WordPress (kiểm tay) | `BLOCKED` | 5 ca guard ở mức stub đạt `PASS`, nhưng chưa kiểm lại trực tiếp trên phiên trình duyệt WordPress thật của commit `4ef81de`. |

**Khẳng định kết quả kiểm chốt:**
- **Không phát hiện lỗi chức năng mới nào của phân hệ PH** trên nền commit `4ef81de` (PR #11).
- Toàn bộ 5 ca `BLOCKED` (`L01`–`L04`, `T30`) và 7 ca `PENDING_POLICY` xuất phát từ điều kiện môi trường QA, lỗi kết nối TCP `10013` và các chính sách nghiệp vụ chờ leader chốt — không phải lỗi chức năng phát sinh từ code PH.
- Phân hệ PH giữ nguyên cơ chế an toàn chỉ đọc (`integration-readonly`, `allow_coupon_writes = false`), không tự mở khóa ghi coupon thật và không nhận vơ kết quả `PASS` cho luồng coupon WooCommerce live khi chưa kiểm trực tiếp trên site QA đúng commit.

---

## 4. Đối chiếu mã băm SHA-256 cấu hình tích hợp

| Tệp tin | Vị trí / Nguồn | Mã băm SHA-256 | Kết quả đối chiếu |
|---|---|---|---|
| `integration.php` (hiện tại) | `D:\T4-PH\wp-content\plugins\mammart-marketing\config\integration.php` (commit `4ef81de`) | `89656c95061d53b576aac42524e4f50aec40d895ff02b4a3b45f2c64188ffb5e` | **KHỚP 100%** |
| `cau-hinh-T3.php` (bản chốt bàn giao) | Trong gói `24521383_NguyTrongPhuc_T4-PH.zip` | `89656c95061d53b576aac42524e4f50aec40d895ff02b4a3b45f2c64188ffb5e` | **KHỚP 100%** |

**Kết luận đối chiếu:** Hai tệp trùng khớp hoàn toàn về nội dung và mã băm SHA-256; không có bất kỳ thay đổi trái phép nào đối với cấu hình bảo vệ `integration-readonly` và `allow_coupon_writes = false`.

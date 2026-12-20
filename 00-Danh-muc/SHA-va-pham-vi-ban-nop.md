# SHA và Phạm vi Bản Ứng viên Tuần 4 (`T4-KH` / `KH-01`)

- **Repository GitHub:** `https://github.com/LiangKhanh/MamMart`
- **Nhánh ứng viên:** `feat/T4-KH-rc` (`https://github.com/LiangKhanh/MamMart/tree/feat/T4-KH-rc`)
- **Commit nền Tuần 3 đã chốt (`main` / PR #11):** `4ef81deff9fd880db6b968da44b518856d4ba317` ([PR #11](https://github.com/LiangKhanh/MamMart/pull/11))
  - `71004efd60e04702e158004f1883a8c19736c7bd` — *Handover Week 3 integration for Mầm Mart*
  - `60b142cfda3ea34e73ebac1b874fcbfd4af85e79` — *Add Week 3 review summary and Week 4 handoff*
- **SHA chạy kiểm thử & đóng gói thực tế trên `feat/T4-KH-rc`:** `3c8fe91f339300a6d2848a0037dd7797c75d1d09` (`https://github.com/LiangKhanh/MamMart/commit/3c8fe91f339300a6d2848a0037dd7797c75d1d09`)
- **URL site chạy kiểm thử thực tế (Laragon):**
  - Trang chủ: `http://localhost/mammart/`
  - Cửa hàng (547 SP `publish`, 7 biến thể `publish`): `http://localhost/mammart/cua-hang/`
  - Lọc theo tuổi (`mm_age=8`): `http://localhost/mammart/cua-hang/?mm_age=8`
  - Sản phẩm demo nhắc mua (`MM-DEMO-KU-100`): `http://localhost/mammart/san-pham/khan-uot-em-be-mam-mart-khong-mui-100-to-demo-t3-lo/`

---

## 1. Phạm vi 7 gói Tuần 3 (`T3-*`) đã nằm trong bản ứng viên

| Gói | Thành viên | Thành phần chính trong `4ef81deff9fd880db6b968da44b518856d4ba317` |
|---|---|---|
| `T3-AL` | Phạm Phương Ái Linh | `wp-content/themes/mammart-ui/`, `Docs/T3-AL/` |
| `T3-NL` | Trần Hoàng Ngọc Lan | `wp-content/plugins/mammart-provinces/`, `Docs/T3-NL/` |
| `T3-LO` | Nguyễn Thành Long | `wp-content/plugins/mammart-recurring/`, `Docs/T3-LO/` |
| `T3-PH` | Ngụy Trọng Phúc | `wp-content/plugins/mammart-marketing/`, `Docs/T3-PH/` |
| `T3-YL` | Hà Yến Linh | `wp-content/plugins/mammart-child-profile/`, `Data/t3_yl_age_labels_*.csv`, `Docs/T3-YL/`, `Docs/T3-INTEGRATION/` |
| `T3-KH` | Lương Lâm Khánh | `Data/mammart_woocommerce_FINAL_READY.csv`, `SQL/T3-KH_recurring_eligible_patch.sql`, `Docs/T3-KH/` |
| `T3-LI` | Lê Đình Liêm | `wp-content/mu-plugins/mammart-account-orders.php`, `Docs/BAN-GIAO-T3-LI.md`, `Docs/T3-LI/` |

---

## 2. Các nhánh / PR Tuần 4 (`T4-*`) đang HOÃN (chưa gộp, chờ Leader chốt)

Theo nguyên tắc Tuần 4 không tự ý gộp nhánh `T4-*` khi chưa có quyết định chốt của Leader:
- `origin/fix/T4-LO-same-day-period` (`d9682a891272d90c12005ab5cb259dd3f297a163`) — *fix(lo): open next period after same-day orders*
- `origin/docs/T4-LO-acceptance` (`230f807b97c7d268a00844b046962e3be13d02c8`) — *chore: add LO fix to week 4 handover*
- `origin/feat/T4-PH-rc` (`f5719e68420eb18eff31961194f0fa7535f289f8`) — nhánh ứng viên `T4-PH`
- `PR #15` (`1bda6f64dd90a0f03bfba72b043b8a792588a9f3`, `https://github.com/LiangKhanh/MamMart/pull/15`) — *T4-NL B08: khối NL hiện "Đã hoàn tiền" khi đã ghi nhận hoàn thủ công*
- Các PR Tuần 4 khác (`PR #12`, `PR #13`, `PR #14` nếu mở trên GitHub) — **BỎ QUA** trong bản ứng viên `feat/T4-KH-rc` này cho đến khi Leader duyệt chốt.

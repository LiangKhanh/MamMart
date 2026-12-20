# SHA và Phạm vi Bản Ứng viên Tuần 4 (`T4-KH` / `KH-01`)

- **Repository GitHub:** `https://github.com/LiangKhanh/MamMart`
- **Nhánh ứng viên:** `feat/T4-KH-rc` (`https://github.com/LiangKhanh/MamMart/tree/feat/T4-KH-rc`)
- **Commit nền Tuần 3 (`main` / PR #11):** `4ef81deff9fd880db6b968da44b518856d4ba317` ([PR #11](https://github.com/LiangKhanh/MamMart/pull/11))
- **Các PR Tuần 4 đã gộp vào bản ứng viên (theo chốt của Leader):**
  - **[PR #14](https://github.com/LiangKhanh/MamMart/pull/14) (`T4-AL`):** `94835f9540488ad7b104f2e14e12084c2b6c28a5` (merge commit `15700ea6`) — sửa giao diện `D-02..D-05`, ảnh minh chứng `Docs/T4-AL/`.
  - **[PR #15](https://github.com/LiangKhanh/MamMart/pull/15) (`T4-NL B08`):** `1bda6f64dd90a0f03bfba72b043b8a792588a9f3` (merge commit `8273fcea`) — khối NL hiển thị *"Đã hoàn tiền"* khi đã ghi nhận hoàn thủ công.
- **SHA chạy kiểm thử & đóng gói `MamMart-source.zip`:** `8273fcea` (`https://github.com/LiangKhanh/MamMart/commit/8273fcea`, đã kiểm `php -l` 77/77 file 0 lỗi và HTTP 200 trên Laragon).
- **URL site chạy kiểm thử thực tế (Laragon):**
  - Trang chủ: `http://localhost/mammart/`
  - Cửa hàng (547 SP `publish`, 7 biến thể `publish`): `http://localhost/mammart/cua-hang/`
  - Lọc theo tuổi (`mm_age=8`): `http://localhost/mammart/cua-hang/?mm_age=8`
  - Sản phẩm demo nhắc mua (`MM-DEMO-KU-100`): `http://localhost/mammart/san-pham/khan-uot-em-be-mam-mart-khong-mui-100-to-demo-t3-lo/`

---

## 1. Phạm vi 7 gói Tuần 3 (`T3-*`) + các bản vá Tuần 4 đã gộp

| Gói | Thành viên | Thành phần chính trong bản ứng viên |
|---|---|---|
| `T3-AL` + `PR #14` | Phạm Phương Ái Linh | `wp-content/themes/mammart-ui/`, `Docs/T3-AL/`, `Docs/T4-AL/` |
| `T3-NL` + `PR #15` | Trần Hoàng Ngọc Lan | `wp-content/plugins/mammart-provinces/`, `Docs/T3-NL/` |
| `T3-LO` | Nguyễn Thành Long | `wp-content/plugins/mammart-recurring/`, `Docs/T3-LO/` |
| `T3-PH` | Ngụy Trọng Phúc | `wp-content/plugins/mammart-marketing/`, `Docs/T3-PH/` |
| `T3-YL` | Hà Yến Linh | `wp-content/plugins/mammart-child-profile/`, `Data/t3_yl_age_labels_*.csv`, `Docs/T3-YL/`, `Docs/T3-INTEGRATION/` |
| `T3-KH` + `T4-KH` | Lương Lâm Khánh | `Data/mammart_woocommerce_FINAL_READY.csv`, `SQL/`, `00-Danh-muc/`, `02-Thiet-ke/`, `03-Ca-nhan/KH/`, `04-Ma-nguon-du-lieu/`, `05-Minh-chung/` |
| `T3-LI` | Lê Đình Liêm | `wp-content/mu-plugins/mammart-account-orders.php`, `Docs/BAN-GIAO-T3-LI.md`, `Docs/T3-LI/` |

---

## 2. Các nhánh / PR Tuần 4 (`T4-*`) còn lại đang HOÃN (chờ Leader chốt)
- `origin/fix/T4-LO-same-day-period` (`d9682a891272d90c12005ab5cb259dd3f297a163`)
- `origin/docs/T4-LO-acceptance` (`230f807b97c7d268a00844b046962e3be13d02c8`)
- `origin/feat/T4-PH-rc` (`f5719e68420eb18eff31961194f0fa7535f289f8`)
- Các PR Tuần 4 khác (`PR #12`, `PR #13` nếu mở trên GitHub) — chưa gộp trong bản ứng viên này.

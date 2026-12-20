# Nhật ký Dựng sạch & Kiểm chứng Backup/Restore (`T4-KH` / `KH-04`)

- **Nhánh:** `feat/T4-KH-rc` (nền Tuần 3 `4ef81deff9fd880db6b968da44b518856d4ba317`)
- **Database nguồn:** `mammart_db` (MySQL `8.4.3`, tiền tố bảng `wp_`)
- **Database thử nghiệm patch & khôi phục:** `mammart_kh_review_test` (chạy patch), `mammart_restore_test` (restore)

## 1. Kiểm chứng dữ liệu & Rà sạch Dump trước đóng gói
- Đã rà sạch `SQL/mammart_T4_rc_backup.sql` (`4,874,971 bytes`, xuất với `--single-transaction --skip-add-drop-table` không chứa `--databases` / `USE`):
  - Đổi email quản trị về `admin@example.invalid` (0 email cá nhân `gmail.com` còn sót).
  - Xóa tài khoản thử `khach_a`, `khach_b`, `wp_wc_customer_lookup`, `wp_woocommerce_sessions`, đơn hàng thử (`0` đơn), hồ sơ bé thử và transients tạm.

| Hạng mục | Kết quả đo trực tiếp | Yêu cầu | Trạng thái |
|---|---:|---|---|
| Tổng sản phẩm `publish` (`wp_posts`) | `547` | `>= 500` | **Đạt** |
| Tổng số bảng trong DB | `62` | Đầy đủ bảng WP/Woo/`wp_mm_*` | **Đạt** |
| Email cá nhân (`gmail.com`) / Session / Đơn thử trong dump | `0` / `0` / `0` | Sạch dữ liệu cá nhân trước đóng gói | **Đạt** |
| SKU `MM-DEMO-KU-100` (`ID = 1596`) | `_recurring_eligible = 1` | `1` | **Đạt** |
| SKU `7321000000002` (`ID = 741`) | `_recurring_eligible = 0` | `0` | **Đạt** |

## 2. Kết quả Backup & Restore sang DB tạm `mammart_restore_test`
- Log chi tiết tại [backup-restore.log](logs/backup-restore.log):
  - `Restore exit = 0`
  - `restored_products = 547`, `restored_tables = 62`, `restored_orders = 0`, `restored_users = 1` (`admin` / `admin@example.invalid`)
  - `7321000000002`: `_recurring_eligible = 0`; `MM-DEMO-KU-100`: `_recurring_eligible = 1`.
- Log chạy patch SQL trên `mammart_db` (`SKIPPED`) và `mammart_kh_review_test` (`SKIPPED` khi thiếu biến, `APPLIED` lần 1, `APPLIED` idempotent lần 2) lưu tại [kh-patch.log](logs/kh-patch.log).
- Log kiểm tra danh mục & HTTP WooCommerce lưu tại [catalog-run.log](logs/catalog-run.log).

## 3. Kiểm tra cú pháp PHP & CLI Tuần 3
- `php -l` (PHP `8.3.30`): **77/77 file PHP** tùy chỉnh đạt **0 lỗi cú pháp** ([php-lint.log](logs/php-lint.log)).
- `T3-YL` ([t3-yl-cli.log](logs/t3-yl-cli.log)): `verify_calendar.php` (`8` ca OK), `verify_logic.py` (`FAILS: 0`).
- `T3-LO` ([t3-lo-cli.log](logs/t3-lo-cli.log)): 6/6 runner Exit `0` (`test-t35.php`: `33 PASS`; `test-t37-reminder.php`: `22 PASS`).
- `T3-PH` ([t3-ph-cli.log](logs/t3-ph-cli.log)): 3/3 runner Exit `0` (`tests/t3/run.php`: `26 PASS, 0 FAIL, 4 BLOCKED, 7 PENDING_POLICY`).
- `NFR-001` ([nfr-001.log](logs/nfr-001.log) & [NFR-001.md](NFR-001.md)): Lọc tuổi (`p95 = 1,936.7 ms`) & Tìm kiếm (`p95 = 1,806.3 ms`) đạt `≤ 2s`; Cửa hàng (`2,813.7 ms`) chưa đạt do chưa bật cache; Thanh toán mới đo redirect chưa đăng nhập (`2,915.5 ms`).

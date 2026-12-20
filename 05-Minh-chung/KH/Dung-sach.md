# Nhật ký Dựng sạch & Kiểm chứng Backup/Restore (`T4-KH` / `KH-04`)

- **Nhánh:** `feat/T4-KH-rc` (nền Tuần 3 `4ef81def`)
- **Database nguồn:** `mammart_db` (MySQL `8.4.3`, tiền tố bảng `wp_`)
- **Database thử nghiệm khôi phục:** `mammart_restore_test`

## 1. Kiểm chứng dữ liệu trên `mammart_db`
| Hạng mục | Kết quả đo trực tiếp | Yêu cầu | Trạng thái |
|---|---:|---|---|
| Tổng sản phẩm `publish` (`wp_posts`) | `547` | `>= 500` | **Đạt** |
| Tổng số bảng trong `mammart_db` | `62` | Đầy đủ bảng WP/Woo/`wp_mm_*` | **Đạt** |
| Tổng số đơn trong `wp_wc_orders` | `2` | Khớp trước/sau restore | **Đạt** |
| SKU `MM-DEMO-KU-100` (`ID = 1596`) | `_recurring_eligible = 1` | `1` | **Đạt** |
| SKU `7321000000002` (`ID = 741`) | `_recurring_eligible = 0` | `0` | **Đạt** |

## 2. Kết quả Backup & Restore sang DB tạm `mammart_restore_test`
1. **Lệnh Backup (`mysqldump`):**
   ```powershell
   mysqldump.exe -u root --single-transaction --routines --triggers mammart_db --result-file="SQL\mammart_T4_rc_backup.sql"
   ```
   - Exit code: `0`
   - Dung lượng file: `6,211,540 bytes`
2. **Lệnh Restore vào `mammart_restore_test`:**
   ```powershell
   mysql.exe -u root -e "DROP DATABASE IF EXISTS mammart_restore_test; CREATE DATABASE mammart_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;"
   mysql.exe -u root mammart_restore_test < SQL\mammart_T4_rc_backup.sql
   ```
   - Exit code: `0`
3. **Đối chiếu sau Restore:**
   - `restored_products`: `547` (khớp 100%)
   - `restored_tables`: `62` (khớp 100%)
   - `restored_orders`: `2` (khớp 100%)
   - `7321000000002`: `_recurring_eligible = 0` (khớp 100%)
   - `MM-DEMO-KU-100`: `_recurring_eligible = 1` (khớp 100%)
4. Đã dọn sạch DB tạm `mammart_restore_test` sau khi kiểm chứng.

## 3. Kiểm tra cú pháp PHP & CLI Tuần 3
- `php -l` (PHP `8.3.30`): **77/77 file PHP** tùy chỉnh (`mammart-ui`, `mammart-provinces`, `mammart-child-profile`, `mammart-recurring`, `mammart-marketing`, `mammart-account-orders.php`) đạt **0 lỗi cú pháp** (log tại [php-lint.log](logs/php-lint.log)).
- `T3-YL` ([t3-yl-cli.log](logs/t3-yl-cli.log)): `verify_calendar.php` (`8 calendar cases` OK), `verify_logic.py` (`FAILS: 0`).
- `T3-LO` ([t3-lo-cli.log](logs/t3-lo-cli.log)): `test-plan.php`, `test-reminder.php`, `test-management.php`, `test-t34.php`, `test-t35.php` (`33 PASS`), `test-t37-reminder.php` (`22 PASS`) — tất cả Exit code `0`.
- `T3-PH` ([t3-ph-cli.log](logs/t3-ph-cli.log)): `tests/run.php`, `tests/t3/run.php` (`26 PASS, 0 FAIL, 4 BLOCKED, 7 PENDING_POLICY`), `tests/t3/source-contract.php` — tất cả Exit code `0`.

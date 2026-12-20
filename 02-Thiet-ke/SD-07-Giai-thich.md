# Giải thích Sơ đồ Tuần tự `SD-07` — Nạp SKU mẫu cho Nhắc mua định kỳ (`UC-KH-01`)

Sơ đồ `SD-07` mô tả luồng tương tác giữa **Khánh (`T3-KH` / Admin)**, **Script đồng bộ SQL (`SQL/T3-KH_recurring_eligible_patch.sql`)**, **MySQL (`mammart_db`, tiền tố `wp_`)** và **WooCommerce / module `T3-LO`** qua 3 nhánh chính:

1. **Nhánh 1 — Luồng chính (`APPLIED`, chạy lần đầu trên `mammart_db`):**
   - Đặt collation phiên kết nối chuẩn WordPress (`utf8mb4_unicode_520_ci`) trong transaction.
   - Tắt cờ `_recurring_eligible` (`1` → `0`) và gỡ tag `Recurring` khỏi SKU kem hăm tã **`7321000000002`** (`ID = 741`).
   - Kiểm tra `@existing_id` của SKU **`MM-DEMO-KU-100`**: chưa tồn tại (`NULL`) nên chèn mới sản phẩm `simple` (`ID = 1596`, giá `45.000đ`, tồn `100`, danh mục `Bỉm, Tã & Khăn ướt`), gắn `_recurring_eligible = '1'`, đồng bộ `wp_wc_product_meta_lookup` và `wp_term_relationships`.
   - `COMMIT` và chạy `SELECT` kiểm chứng; `T3-LO` (`WooProductEligibility`) đọc được `MM-DEMO-KU-100` đủ điều kiện.

2. **Nhánh 2 — Ngoại lệ (`SKIPPED`, sai DB / thiếu bảng / chưa xác nhận):**
   - Nếu chạy nhầm vào DB không phải `mammart_db`, sai tiền tố bảng (ví dụ dùng nhầm `wpmp_` khi DB đang là `wp_`), hoặc thiếu xác nhận thực thi `COMMIT` (chạy thử `ROLLBACK`): hệ thống báo lỗi/dừng giao dịch, không ghi đè dữ liệu.

3. **Nhánh 3 — Chạy lặp (Idempotent):**
   - Khi chạy lại script lần thứ 2 trên `mammart_db`, biến `@existing_id` tìm thấy `1596` (`IS NOT NULL`), do đó bỏ qua `INSERT INTO wp_posts`, chỉ cập nhật đảm bảo `_recurring_eligible = '1'` và `7321000000002 = '0'`, **không tạo SKU trùng**.

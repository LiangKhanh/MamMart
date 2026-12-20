# Giải thích Sơ đồ Tuần tự `SD-07` — Nạp SKU mẫu cho Nhắc mua định kỳ (`UC-KH-01`)

Sơ đồ `SD-07` mô tả luồng tương tác giữa **Khánh (`T3-KH` / Người vận hành QA)**, **Patch SQL (`SQL/T3-KH_recurring_eligible_patch.sql`)**, **MySQL DB thử (tiền tố `wp_`, tên DB khác `mammart_db`)** và **WooCommerce / module `T3-LO`** qua 3 nhánh chính:

1. **Nhánh 1 — Luồng chính (`APPLIED`, chạy lần đầu trên DB thử hợp lệ, ví dụ `mammart_kh_review_test`):**
   - Người vận hành chọn đúng DB thử (`DATABASE() <> 'mammart_db'`) và đặt `SET @mammart_kh_test_db = 'mammart_kh_review_test';`.
   - Patch kiểm tra `@mammart_kh_test_db = DATABASE()`, `DATABASE() <> 'mammart_db'`, xin khóa `GET_LOCK` và kiểm tra chưa có SKU trùng mơ hồ (`@existing_count = 0`).
   - Tắt `_recurring_eligible = '0'` và gỡ tag `Recurring` cho SKU kem hăm tã **`7321000000002`** (`ID = 741`).
   - Chèn mới SKU **`MM-DEMO-KU-100`** (`simple`, `publish`, `45.000đ`, tồn `100`, `_recurring_eligible = '1'`), đồng bộ `wp_wc_product_meta_lookup` & `wp_term_relationships`, trả `t3_kh_patch_status = 'APPLIED'`.

2. **Nhánh 2 — Ngoại lệ (`SKIPPED`, chặn `mammart_db` / thiếu xác nhận `@mammart_kh_test_db`):**
   - Nếu chạy trực tiếp trên `mammart_db` (`DATABASE() = 'mammart_db'`), thiếu/sai `@mammart_kh_test_db`, hoặc SKU demo bị trùng mơ hồ: `@kh_apply = 0`, toàn bộ `UPDATE/INSERT/DELETE` bị bỏ qua và patch trả `t3_kh_patch_status = 'SKIPPED'`.

3. **Nhánh 3 — Chạy lặp (Idempotent):**
   - Khi chạy lại trên DB thử đã có sẵn 1 SKU `MM-DEMO-KU-100` (`@existing_count = 1`), patch bỏ qua `INSERT INTO wp_posts`, giữ nguyên ID, giá và tồn kho hiện tại, chỉ bảo đảm hai cờ đúng (`MM-DEMO-KU-100 = 1`, `7321000000002 = 0`), trả `APPLIED`.

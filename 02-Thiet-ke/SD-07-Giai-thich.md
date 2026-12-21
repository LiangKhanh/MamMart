# Giải thích Sơ đồ Tuần tự `SD-07` — Nạp SKU mẫu cho Nhắc mua định kỳ (`UC-KH-01`)

Sơ đồ `SD-07` mô tả đúng trình tự thực thi giữa **Người vận hành (`Khánh / QA`)**, **Client SQL / Patch (`SQL/T3-KH_recurring_eligible_patch.sql`)**, **MySQL DB thử (tiền tố `wp_`, `DATABASE() <> 'mammart_db'`)** và **WooCommerce (`Catalog / T3-LO`)**:

- **Bước chung trước khối `alt`:**
  1. Người vận hành chọn DB trên client, đặt `@mammart_kh_test_db` và chạy `T3-KH_recurring_eligible_patch.sql`.
  2. Patch gửi truy vấn kiểm tra `DATABASE() <> 'mammart_db'`, `@mammart_kh_test_db = DATABASE()`, xin khóa `GET_LOCK` và đếm số bản ghi hiện có `@existing_count` của `MM-DEMO-KU-100`.

- **Khối `alt` [Điều kiện `@kh_apply` & `@existing_count`]:**
  1. **Nhánh 1 — `[APPLIED — Lần đầu: @kh_apply = 1 & @existing_count = 0]`:**
     - Patch thực thi trong transaction: tắt `_recurring_eligible = '0'` + gỡ tag `Recurring` cho `7321000000002`, chèn mới `MM-DEMO-KU-100` (`45.000đ`, tồn `100`, `_recurring_eligible = '1'`), đồng bộ `wp_wc_product_meta_lookup` & taxonomy, `COMMIT` và trả `APPLIED` về cho người vận hành.
     - Người vận hành mở WooCommerce kiểm tra 2 SKU; WooCommerce đọc DB thử và hiển thị `MM-DEMO-KU-100` (`=1`) cùng `7321000000002` (`=0`).
  2. **Nhánh 2 — `[SKIPPED — Ngoại lệ: @kh_apply = 0]`:**
     - Khi chạy trực tiếp trên `mammart_db`, thiếu/sai `@mammart_kh_test_db`, hoặc trùng SKU mơ hồ (`@existing_count > 1`): patch bỏ qua mọi thao tác ghi (`UPDATE/INSERT/DELETE`), giải phóng khóa và trả `t3_kh_patch_status = 'SKIPPED'`.
  3. **Nhánh 3 — `[APPLIED — Chạy lặp (Idempotent): @kh_apply = 1 & @existing_count = 1]`:**
     - Khi chạy lại trên DB thử đã có 1 bản ghi `MM-DEMO-KU-100`: patch bỏ qua `INSERT wp_posts`, giữ nguyên ID, giá và tồn kho hiện tại, chỉ bảo đảm hai cờ đúng (`7321000000002 = 0`, `MM-DEMO-KU-100 = 1`) và trả `APPLIED`.

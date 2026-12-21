# Giải thích Sơ đồ Tuần tự `SD-07` — Nạp SKU mẫu cho Nhắc mua định kỳ (`UC-KH-01`)

Sơ đồ `SD-07` mô tả trình tự tương tác giữa **Người vận hành (QA)**, **Trình chạy Patch SQL**, **CSDL MySQL thử (khác `mammart_db`)** và **WooCommerce**:

- **Bước chung trước khối `alt`:**
  1. Người vận hành chọn database thử, đặt biến xác nhận `@mammart_kh_test_db` và chạy patch SQL.
  2. Trình chạy Patch SQL kiểm tra điều kiện database (`DATABASE() <> 'mammart_db'`, `@mammart_kh_test_db = DATABASE()`), xin khóa phiên (`GET_LOCK`) và đếm số bản ghi SKU mẫu hiện có (`@existing_count`).

- **Khối `alt` [Điều kiện `@kh_apply` & `@existing_count`]:**
  1. **`[APPLIED — Lần đầu: @kh_apply = 1 & @existing_count = 0]`:**
     - `3a.` Tắt cờ kem hăm (`7321000000002 = 0`) và thêm khăn ướt (`MM-DEMO-KU-100 = 1`, giá `45.000đ`, tồn `100`), `COMMIT`.
     - `4a.` Trả kết quả `t3_kh_patch_status = 'APPLIED'` và bảng 2 SKU về cho Người vận hành.
     - `5a → 6a → 7a.` Người vận hành mở WooCommerce tra 2 SKU; WooCommerce đọc dữ liệu sản phẩm & cờ từ CSDL thử và hiển thị `MM-DEMO-KU-100` (`45k`, tồn `100`, `= 1`) cùng `7321000000002` (`= 0`).
  2. **`[SKIPPED — Ngoại lệ: @kh_apply = 0]`:**
     - Khi chạy trên `mammart_db`, thiếu xác nhận `@mammart_kh_test_db` hoặc trùng SKU mơ hồ: `3b.` bỏ qua mọi thao tác ghi (`UPDATE/INSERT/DELETE`), giải phóng khóa; `4b.` trả kết quả `'SKIPPED'` (giữ nguyên dữ liệu cũ).
  3. **`[APPLIED — Chạy lặp (Idempotent): @kh_apply = 1 & @existing_count = 1]`:**
     - Khi đã có 1 SKU mẫu: `3c.` bỏ qua thêm mới (`INSERT wp_posts`), giữ nguyên ID/giá/tồn hiện tại và giữ đúng 2 cờ; `4c.` trả kết quả `'APPLIED'` (đúng 1 bản ghi, không nhân bản).

# Đặc tả Use Case `UC-KH-01` & 3 Ca kiểm thử Nạp SKU mẫu (`T4-KH`)

*(Tài liệu gửi Hà Yến Linh ghép §3.3 và Trần Hoàng Ngọc Lan ghép Chương 5.)*

---

## 1. Đặc tả Use Case `UC-KH-01`: Nạp SKU mẫu cho nhắc mua định kỳ

| Mục | Nội dung |
|---|---|
| **Mã Use Case** | `UC-KH-01` |
| **Tên Use Case** | Nạp & chuẩn hóa SKU mẫu đủ điều kiện nhắc mua định kỳ (`_recurring_eligible`) |
| **Tác nhân chính** | Lương Lâm Khánh (`T3-KH` / Quản trị kỹ thuật) |
| **Tác nhân phụ** | MySQL `mammart_db` (`wp_`), WooCommerce Catalog, module `T3-LO` (`WooProductEligibility`) |
| **Mục tiêu** | Sửa lỗi dữ liệu danh mục Tuần 2 (tắt cờ trên kem hăm tã `7321000000002` đang bật nhầm) và cung cấp ít nhất 1 SKU tã/khăn ướt hợp lệ (`MM-DEMO-KU-100`, `_recurring_eligible = 1`, còn hàng, mua được) để `T3-LO` kiểm thử luồng nhắc mua định kỳ. |
| **Tiền điều kiện** | 1. Database `mammart_db` đã dựng bảng WordPress/WooCommerce (tiền tố `wp_`).<br>2. Đã có file `SQL/T3-KH_recurring_eligible_patch.sql` và `Data/mammart_woocommerce_FINAL_READY.csv`. |
| **Luồng chính (`APPLIED`)** | 1. Quản trị viên mở HeidiSQL/MySQL CLI, chọn đúng `mammart_db` và đặt `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;`.<br>2. Bắt đầu `START TRANSACTION;`, cập nhật `_recurring_eligible = '0'` và xóa tag `Recurring` cho SKU `7321000000002` (`ID = 741`).<br>3. Kiểm tra `MM-DEMO-KU-100`: chưa tồn tại (`@existing_id IS NULL`) → chèn mới vào `wp_posts` (`ID = 1596`, `publish`), `wp_postmeta` (`_sku = MM-DEMO-KU-100`, `_price = 45000`, `_stock = 100`, `_stock_status = instock`, `_recurring_eligible = 1`), `wp_wc_product_meta_lookup` và `wp_term_relationships` (`Bỉm`, `Tã & Khăn ướt`, `Recurring`).<br>4. `COMMIT;` và chạy câu truy vấn `SELECT` kiểm chứng; WooCommerce hiển thị sản phẩm và `T3-LO` tạo được kế hoạch nhắc mua. |
| **Luồng ngoại lệ (`SKIPPED`)** | Nếu chạy sai database, thiếu bảng `wp_postmeta` (ví dụ sai tiền tố `wpmp_`), hoặc chạy thử với `ROLLBACK` chưa xác nhận `COMMIT`: hệ thống dừng/hoàn tác giao dịch, giữ nguyên dữ liệu cũ. |
| **Hậu điều kiện** | Trên `mammart_db`: `7321000000002` có `_recurring_eligible = 0`; `MM-DEMO-KU-100` có `_recurring_eligible = 1`, tồn `100`, mua được trên WooCommerce. |

---

## 2. Bảng 3 Ca kiểm thử cho `UC-KH-01`

| Mã ca | Kịch bản & Đầu vào | Bước thực hiện | Kết quả mong đợi | Kết quả thật & Đối chiếu log / Woo |
|---|---|---|---|---|
| **TC-KH-01** | **Nạp lần đầu (`APPLIED`)**<br>Đầu vào: `mammart_db` bản T2 (`741` đang `=1`, chưa có `MM-DEMO-KU-100`), script `T3-KH_recurring_eligible_patch.sql`. | 1. Chọn `mammart_db` trên MySQL.<br>2. Chạy toàn bộ script với `COMMIT;`.<br>3. Mở WooCommerce kiểm tra `MM-DEMO-KU-100`. | Exit code `0`; `ID 741` (`7321000000002`) về `0`; tạo mới `MM-DEMO-KU-100` (`_recurring_eligible = 1`, giá `45.000đ`, tồn `100`); mua được trên web. | **Đạt.** Đã chạy thật trên `mammart_db`: `741 -> 0`, `1596 (MM-DEMO-KU-100) -> 1`, trang `/san-pham/khan-uot-em-be-mam-mart-khong-mui-100-to-demo-t3-lo/` trả `HTTP 200` (xem `05-Minh-chung/KH/Dung-sach.md`). |
| **TC-KH-02** | **Từ chối khi sai DB / chạy thử không commit (`SKIPPED`)**<br>Đầu vào: DB không có tiền tố `wpmp_` hoặc phiên chạy thử thay `COMMIT` bằng `ROLLBACK`. | 1. Chạy thử script với `ROLLBACK;` (hoặc trên DB sai tiền tố `wpmp_`).<br>2. Kiểm tra lại `wp_postmeta`. | Không làm hỏng dữ liệu thật; nếu sai tiền tố thì báo lỗi bảng không tồn tại; nếu `ROLLBACK` thì dữ liệu trước/sau không đổi. | **Đạt.** Đã kiểm chứng dry-run `ROLLBACK;` trên `mammart_db` trước khi nạp thật: Exit `0`, dữ liệu `741` giữ nguyên trước khi `COMMIT` chính thức. |
| **TC-KH-03** | **Chạy lặp (Idempotent)**<br>Đầu vào: `mammart_db` đã có sẵn `MM-DEMO-KU-100` (`ID = 1596`). | 1. Chạy lại `T3-KH_recurring_eligible_patch.sql` lần thứ 2 trên `mammart_db`.<br>2. Đếm số bản ghi có `_sku = 'MM-DEMO-KU-100'`. | Không tạo thêm sản phẩm trùng; `@existing_id = 1596` giữ nguyên; `_recurring_eligible` vẫn là `1`; `7321000000002` vẫn là `0`. | **Đạt.** Đã kiểm tra sau khi đồng bộ và backup/restore (`Dung-sach.md`): chỉ có đúng 1 bản ghi `ID = 1596` (`MM-DEMO-KU-100`, `_recurring_eligible = 1`). |

# Tài liệu đối chiếu kỹ thuật `UC-KH-01` & 3 Ca kiểm thử Nạp SKU mẫu (`T4-KH`)

> **Lưu ý cập nhật:** Trong báo cáo cuối kỳ, sơ đồ tuần tự **`SD-07`** đã được chuyển sang **`UC-01` — Xem và lọc sản phẩm theo Stage / độ tuổi** (xem [SD-07-Giai-thich.md](../../02-Thiet-ke/SD-07-Giai-thich.md)). Tệp này được giữ lại làm tài liệu đối chiếu cho các ca kiểm thử kỹ thuật `KH-PATCH-01/02` (`05-Minh-chung/KH/logs/kh-patch.log`).

*(Tài liệu đối chiếu gửi Hà Yến Linh & Trần Hoàng Ngọc Lan khi tổng hợp Chương 5.)*

---

## 1. Đặc tả Use Case `UC-KH-01`: Nạp SKU mẫu cho nhắc mua định kỳ

| Mục | Nội dung |
|---|---|
| **Mã Use Case** | `UC-KH-01` |
| **Tên Use Case** | Nạp & chuẩn hóa SKU mẫu đủ điều kiện nhắc mua định kỳ (`_recurring_eligible`) |
| **Tác nhân chính** | Lương Lâm Khánh (`T3-KH` / Quản trị QA) |
| **Tác nhân phụ** | MySQL DB thử (`<> 'mammart_db'`, tiền tố `wp_`), WooCommerce Catalog, module `T3-LO` (`WooProductEligibility`) |
| **Mục tiêu** | Sửa lỗi dữ liệu danh mục Tuần 2 (tắt cờ trên kem hăm tã `7321000000002` đang bật nhầm) và cung cấp ít nhất 1 SKU tã/khăn ướt hợp lệ (`MM-DEMO-KU-100`, `_recurring_eligible = 1`, giá `45.000đ`, tồn `100`, mua được) để `T3-LO` kiểm thử luồng nhắc mua định kỳ. |
| **Tiền điều kiện** | 1. Database thử riêng **có tên khác `mammart_db`** (ví dụ `mammart_kh_review_test`) đã dựng bảng WooCommerce (tiền tố `wp_`) và danh mục `bim` / `ta-khan-uot`.<br>2. Đã có file `SQL/T3-KH_recurring_eligible_patch.sql`.<br>3. Đã dừng tiến trình ghi khác và đặt biến phiên `SET @mammart_kh_test_db = '<tên_db_thử>';`. |
| **Luồng chính (`APPLIED`)** | 1. Người vận hành kết nối MySQL/HeidiSQL vào DB thử (ví dụ `mammart_kh_review_test`), đặt `SET @mammart_kh_test_db = 'mammart_kh_review_test';` và chạy `SOURCE SQL/T3-KH_recurring_eligible_patch.sql;`.<br>2. Patch kiểm tra điều kiện khóa: `@mammart_kh_test_db IS NOT NULL AND BINARY @mammart_kh_test_db = BINARY DATABASE() AND DATABASE() <> 'mammart_db'`, xin khóa `GET_LOCK('mammart-kh:...')` và kiểm tra tính duy nhất của `MM-DEMO-KU-100`.<br>3. Trong transaction, patch cập nhật `_recurring_eligible = '0'` và gỡ tag `Recurring` cho SKU `7321000000002` (`ID = 741`); nếu `MM-DEMO-KU-100` chưa tồn tại (`@existing_count = 0`) thì chèn mới sản phẩm `simple` (`publish`, `45.000đ`, tồn `100`, `_recurring_eligible = '1'`), đồng bộ `wp_wc_product_meta_lookup` và `wp_term_relationships`.<br>4. `COMMIT` và trả cột `t3_kh_patch_status = 'APPLIED'` kèm bảng kiểm chứng; WooCommerce hiển thị sản phẩm và `T3-LO` tạo được kế hoạch nhắc mua. |
| **Luồng ngoại lệ (`SKIPPED`)** | Nếu chạy trực tiếp trên `mammart_db` (`DATABASE() = 'mammart_db'`), hoặc thiếu/sai biến `@mammart_kh_test_db`, hoặc SKU `MM-DEMO-KU-100` bị trùng mơ hồ (`@existing_count > 1`): biến `@kh_apply` bằng `0`, patch **không ghi đè bất kỳ dòng nào** và trả về `t3_kh_patch_status = 'SKIPPED'`. |
| **Luồng lặp (Idempotent)** | Khi chạy lại patch trên DB thử đã có sẵn 1 SKU `MM-DEMO-KU-100` (`@existing_count = 1`), patch bỏ qua `INSERT INTO wp_posts`, giữ nguyên ID, giá và tồn kho hiện tại, chỉ bảo đảm `_recurring_eligible = '1'` (`MM-DEMO-KU-100`) và `'0'` (`7321000000002`), trả `APPLIED`. |

---

## 2. Bảng 3 Ca kiểm thử cho `UC-KH-01` (log thật tại `05-Minh-chung/KH/logs/kh-patch.log`)

| Mã ca | Kịch bản & Đầu vào | Bước thực hiện | Kết quả mong đợi | Kết quả thật & Đối chiếu log |
|---|---|---|---|---|
| **TC-KH-01** | **Nạp lần đầu (`APPLIED`)**<br>Đầu vào: DB thử `mammart_kh_review_test` (`741` đang `=1`, chưa có `MM-DEMO-KU-100`). | 1. Chọn `mammart_kh_review_test`.<br>2. Chạy `SET @mammart_kh_test_db = 'mammart_kh_review_test';` + `T3-KH_recurring_eligible_patch.sql`. | `t3_kh_patch_status = APPLIED`; `ID 741` về `0`; tạo mới `MM-DEMO-KU-100` (`45.000đ`, tồn `100`, `_recurring_eligible = 1`). | **Đạt.** Log CA 3 trong `kh-patch.log`: `APPLIED`, `ID 741 = 0`, `ID 1622 (MM-DEMO-KU-100) = 1`. |
| **TC-KH-02** | **Từ chối khi chạy trên `mammart_db` hoặc thiếu `@mammart_kh_test_db` (`SKIPPED`)**<br>Đầu vào: (a) DB `mammart_db`, hoặc (b) `mammart_kh_review_test` với `@mammart_kh_test_db = NULL`. | 1. Chạy patch trực tiếp trên `mammart_db`.<br>2. Chạy patch trên `mammart_kh_review_test` khi `@mammart_kh_test_db = NULL`. | Cả 2 trường hợp trả `t3_kh_patch_status = SKIPPED`, không thực hiện `INSERT/UPDATE/DELETE` nào. | **Đạt.** Log CA 1 (`mammart_db`) và CA 2 (`NULL`) trong `kh-patch.log` đều trả `SKIPPED` với Exit `0`. |
| **TC-KH-03** | **Chạy lặp (Idempotent)**<br>Đầu vào: `mammart_kh_review_test` đã có sẵn `MM-DEMO-KU-100` (`ID = 1622`). | 1. Chạy lại patch lần thứ 2 với `SET @mammart_kh_test_db = 'mammart_kh_review_test';`.<br>2. Kiểm tra số bản ghi và giá/tồn. | Trả `APPLIED`, giữ nguyên đúng 1 bản ghi `ID = 1622`, không nhân bản SKU, không reset giá/tồn. | **Đạt.** Log CA 4 trong `kh-patch.log`: `APPLIED`, giữ nguyên đúng 1 bản ghi `ID 1622` (`45.000đ`, tồn `100`, `= 1`). |

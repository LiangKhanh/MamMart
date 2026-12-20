# Kịch bản Thuyết trình & Vấn đáp Cá nhân (`T4-KH` — Lương Lâm Khánh)

## 1. Bài trình bày ngắn (60–90 giây)

> "Em là Lương Lâm Khánh, phụ trách nền tảng dữ liệu, tích hợp và đóng gói cho dự án **Mầm Mart**.
>
> Về mặt kiến trúc và dữ liệu, nhóm triển khai mô hình **Modular Monolith** trên nền **WordPress + WooCommerce** với database `mammart_db` (tiền tố `wp_`). Thay vì sửa trực tiếp vào core, mỗi nghiệp vụ được tách thành plugin riêng như `mammart-provinces`, `mammart-child-profile`, `mammart-recurring`, `mammart-marketing`, kết nối qua WooCommerce CRUD API và bảng HPOS `wp_wc_orders`. Trong MySQL có 62 bảng InnoDB với khóa chính/unique đầy đủ, không tạo khóa ngoại vật lý nên toàn vẹn tham chiếu được kiểm soát ở tầng ứng dụng.
>
> Về mặt kiểm thử và đóng gói Tuần 4 (`feat/T4-KH-rc`, từ nền Tuần 3 `4ef81def`), em đã kiểm tra cú pháp 77/77 file PHP đạt 0 lỗi, chạy lại toàn bộ bộ test CLI của `T3-YL`, `T3-LO`, `T3-PH`, backup `mammart_db` (547 sản phẩm, 62 bảng) và khôi phục thử sang `mammart_restore_test` khớp 100%. Kết quả đo `NFR-001` cho thấy trang lọc tuổi (`p95 = 1,936.7 ms`) và tìm kiếm (`p95 = 1,806.3 ms`) đạt ngưỡng `≤ 2s`, trong khi trang cửa hàng đầy đủ (`2,813.7 ms`) chưa đạt do chưa bật cache và trang thanh toán mới đo ở mức redirect chưa đăng nhập.
>
> Cuối cùng, Use Case cá nhân **`UC-KH-01`** giúp làm sạch cờ nhắc mua định kỳ: tắt cờ bật nhầm trên kem hăm tã `7321000000002` và nạp SKU khăn ướt `MM-DEMO-KU-100` (`_recurring_eligible = 1`) an toàn, idempotent khi chạy lặp."

---

## 2. 3 Câu hỏi vấn đáp dự kiến & Trả lời ngắn gọn

1. **Câu 1:** *Tại sao trong `mammart_db` không có khóa ngoại (FK) vật lý giữa `wp_mm_child_profile` với `wp_users` hoặc `wp_wc_orders` với `wp_users`?*
   - **Trả lời:** WordPress và WooCommerce mặc định không tạo ràng buộc `FOREIGN KEY` vật lý trong MySQL (đã kiểm chứng trên `information_schema.KEY_COLUMN_USAGE` trả về 0 dòng) để giữ tương thích nâng cấp schema và HPOS. Toàn vẹn dữ liệu được đảm bảo ở tầng ứng dụng thông qua hàm `mm_cp_children($customer_id)` (luôn lọc theo `get_current_user_id()`) và quyền `view_order` của WooCommerce.

2. **Câu 2:** *Khi đo `NFR-001`, tại sao trang `/cua-hang/` có `p95 = 2,813.7 ms` vượt ngưỡng `2s` còn trang lọc tuổi lại đạt?*
   - **Trả lời:** Đo thực tế trên Laragon cục bộ chưa bật object/page cache với `547` sản phẩm `publish`. Trang `/cua-hang/` tải đầy đủ 230 KB HTML và query toàn danh mục nên `p95 = 2,813.7 ms`, còn trang lọc `?mm_age=8` thu gọn kết quả còn 3 sản phẩm (125 KB) nên `p95 = 1,936.7 ms` đạt ngưỡng. Nhóm ghi nhận trung thực trạng thái chưa đạt ở `/cua-hang/` và chưa nghiệm thu đầy đủ checkout phiên đăng nhập.

3. **Câu 3:** *Nếu chạy lại script `T3-KH_recurring_eligible_patch.sql` nhiều lần thì có tạo ra nhiều SKU `MM-DEMO-KU-100` trùng nhau không?*
   - **Trả lời:** Không. Script kiểm tra biến `@existing_id` theo `_sku = 'MM-DEMO-KU-100'` trước khi `INSERT INTO wp_posts`. Nếu đã tồn tại (`ID = 1596`), lệnh `INSERT` được bỏ qua và chỉ `UPDATE` giữ nguyên `_recurring_eligible = '1'` trong transaction `START TRANSACTION ... COMMIT`.

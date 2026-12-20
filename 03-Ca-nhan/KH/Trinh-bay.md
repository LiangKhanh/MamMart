# Kịch bản Thuyết trình & Vấn đáp Cá nhân (`T4-KH` — Lương Lâm Khánh)

## 1. Bài trình bày ngắn (60–90 giây)

> "Em là Lương Lâm Khánh, phụ trách nền tảng dữ liệu, tích hợp và đóng gói cho dự án **Mầm Mart**.
>
> Về mặt dựng lại hệ thống trên máy khác, bất kỳ thành viên nào chỉ cần giải nén `MamMart-source.zip`, cấu hình `wp-config.php` trỏ tới một DB thử riêng có tên **khác `mammart_db`** (ví dụ `mammart_kh_review_test`, tiền tố `wp_`), nạp bản backup SQL sạch hoặc `catalog-demo.csv`, chạy `Docs/T2-AL/setup_t2al.php` và bật 4 plugin theo đúng hướng dẫn `HUONG-DAN-DUNG.md` là dựng lại được đầy đủ bản nộp từ nền `4ef81def`.
>
> Về cơ sở dữ liệu, em tách rõ **ERD logic** với **nơi lưu vật lý thật**: đơn hàng và dòng hàng nằm ở bảng HPOS `wp_wc_orders`, `wp_wc_orders_meta` và `wp_woocommerce_order_items`; hồ sơ bé và đồng ý marketing nằm ở 4 bảng InnoDB `wp_mm_*`; kỳ nhắc mua nằm ở `wp_posts` (`mammart_lo_plan`, `mammart_lo_period`). Toàn bộ 62 bảng đều có khóa chính nhưng 0 khóa ngoại vật lý, nên toàn vẹn tham chiếu được kiểm soát ở tầng ứng dụng.
>
> Về Use Case cá nhân **`UC-KH-01`** và sơ đồ **`SD-07`**, patch `T3-KH_recurring_eligible_patch.sql` chủ động **chặn chạy trực tiếp trên `mammart_db`** (`DATABASE() <> 'mammart_db'`) và yêu cầu khai báo `@mammart_kh_test_db` trong phiên. Nếu thiếu xác nhận hoặc chạy nhầm trên `mammart_db` thì trả `SKIPPED`; nếu hợp lệ thì tắt cờ trên kem hăm tã `7321000000002`, nạp SKU khăn ướt `MM-DEMO-KU-100` (45.000đ, tồn 100, cờ `_recurring_eligible = 1`) và trả `APPLIED`. Khi chạy lặp lại nhiều lần, hệ thống giữ nguyên đúng 1 bản ghi, không sinh SKU trùng."

---

## 2. Màn hình & Minh chứng sẽ mở khi bảo vệ
1. **Terminal / MySQL Client:** mở `05-Minh-chung/KH/logs/kh-patch.log` (chứng minh 4 ca: `SKIPPED` trên `mammart_db`, `SKIPPED` khi `@mammart_kh_test_db = NULL`, `APPLIED` trên `mammart_kh_review_test`, và chạy lặp idempotent), kèm `05-Minh-chung/KH/logs/backup-restore.log` (restore sạch `547` SP, `62` bảng, `0` email thật) và `php-lint.log` (77/77 file 0 lỗi).
2. **Trang sản phẩm WooCommerce (`http://localhost/mammart/`):** mở `MM-DEMO-KU-100` (giá `45.000 ₫`, tồn `100`, còn hàng) và đối chiếu `catalog-run.log`.
3. **File `05-Minh-chung/KH/NFR-001.md` & `logs/nfr-001.log`:** trình bày trung thực số liệu đo 5 lượt (lọc tuổi `1,657.4 ms` và tìm kiếm `1,657.9 ms` đạt `≤ 2s`; `/cua-hang/` `2,767.0 ms` chưa đạt do chưa bật cache; `/thanh-toan/` chưa nghiệm thu đầy đủ phiên đăng nhập).

---

## 3. Các câu hỏi vấn đáp dự kiến & Trả lời ngắn gọn

1. **Câu 1 (theo tab `02 Khánh`):** *Vì sao phải xác nhận tên DB và chặn `mammart_db` trước khi chạy patch?*
   - **Trả lời:** Để bảo vệ database gốc `mammart_db` và đảm bảo patch chỉ ghi trên DB thử đã chọn (`DATABASE() <> 'mammart_db'` và `@mammart_kh_test_db = DATABASE()`). Nếu chạy trên `mammart_db` hoặc thiếu biến xác nhận, patch tự động trả `SKIPPED` và không sửa dòng nào.

2. **Câu 2 (theo tab `02 Khánh`):** *Vì sao phải kiểm tra ca chạy lại (idempotent)?*
   - **Trả lời:** Để chứng minh khi chạy lại patch nhiều lần, hệ thống kiểm tra `@existing_count` trước khi chèn nên không sinh thêm SKU trùng và giữ nguyên ID, giá, tồn kho hiện tại.

3. **Câu 3 (theo tab `02 Khánh`):** *Có thể nói đã nhập hết CSV qua Woo Admin trong Use Case này không?*
   - **Trả lời:** Không. Ca `UC-KH-01` chứng minh luồng đồng bộ có kiểm soát bằng patch SQL cho 2 SKU mục tiêu (`7321000000002` và `MM-DEMO-KU-100`); việc import CSV qua giao diện Woo Admin có trong `HUONG-DAN-DUNG.md` nhưng là luồng khác, không gộp thành kết quả của ca này.

4. **Câu 4 (Kiến trúc & CSDL):** *Tại sao trong `mammart_db` không có khóa ngoại (FK) vật lý mà vẫn đảm bảo dữ liệu hợp lệ?*
   - **Trả lời:** WordPress và WooCommerce không tạo `FOREIGN KEY` vật lý trong MySQL để tương thích nâng cấp schema và HPOS. Toàn vẹn tham chiếu được kiểm soát tại tầng ứng dụng thông qua WooCommerce CRUD API và các kiểm tra quyền chủ sở hữu (`customer_id = get_current_user_id()`, quyền `view_order`).

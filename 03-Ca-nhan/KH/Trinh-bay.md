# Kịch bản Thuyết trình & Vấn đáp Cá nhân (`T4-KH` — Lương Lâm Khánh)

## 1. Bài trình bày ngắn (60–90 giây)

> "Em là Lương Lâm Khánh, phụ trách nền tảng dữ liệu, tích hợp và đóng gói cho dự án **Mầm Mart**.
>
> Về mặt dựng lại hệ thống trên máy khác, bất kỳ thành viên nào chỉ cần giải nén `MamMart-source.zip`, cấu hình `wp-config.php` trỏ tới database `mammart_db` (tiền tố `wp_`), nạp `catalog-demo.csv` hoặc file backup SQL, chạy `Docs/T2-AL/setup_t2al.php` và bật 4 plugin theo đúng hướng dẫn `HUONG-DAN-DUNG.md` là dựng lại được đầy đủ bản nộp từ nền `4ef81def`.
>
> Về cơ sở dữ liệu, em tách rõ **ERD logic** với **nơi lưu vật lý thật**: đơn hàng và dòng hàng nằm ở bảng HPOS `wp_wc_orders`, `wp_wc_orders_meta` và `wp_woocommerce_order_items`; hồ sơ bé và đồng ý marketing nằm ở 4 bảng InnoDB `wp_mm_*`; kỳ nhắc mua nằm ở `wp_posts` (`mammart_lo_plan`, `mammart_lo_period`). Toàn bộ 62 bảng đều có khóa chính nhưng 0 khóa ngoại vật lý, nên toàn vẹn tham chiếu được kiểm soát ở tầng ứng dụng.
>
> Về Use Case cá nhân **`UC-KH-01`** và sơ đồ **`SD-07`**, em đưa dữ liệu mẫu sạch vào `mammart_db` bằng `T3-KH_recurring_eligible_patch.sql`: xác nhận đúng DB thử trước khi chạy, tắt cờ bật nhầm trên kem hăm tã `7321000000002` và nạp SKU khăn ướt `MM-DEMO-KU-100` (45.000đ, tồn 100, cờ `_recurring_eligible = 1`). Nếu thiếu xác nhận hoặc sai DB thì trả `SKIPPED`; nếu chạy lặp lại nhiều lần thì giữ nguyên đúng 1 bản ghi, không sinh SKU trùng."

---

## 2. Màn hình & Minh chứng sẽ mở khi bảo vệ
1. **Terminal / HeidiSQL trên `mammart_db`:** mở `SQL/T3-KH_recurring_eligible_patch.sql` và kết quả truy vấn kiểm chứng (`ID 741 = 0`, `ID 1596 = 1`), kèm `05-Minh-chung/KH/Dung-sach.md` (kết quả restore `547` SP, `62` bảng, `2` đơn) và `05-Minh-chung/KH/logs/php-lint.log` (77/77 file 0 lỗi).
2. **Trang sản phẩm WooCommerce (`http://localhost/mammart/`):** mở sản phẩm `MM-DEMO-KU-100` (giá `45.000 ₫`, tồn `100`, còn hàng) và kiểm tra đối chiếu với `7321000000002` (`_recurring_eligible = 0`).
3. **File `05-Minh-chung/KH/NFR-001.md`:** trình bày trung thực số liệu đo 5 lượt (lọc tuổi `1,936.7 ms` và tìm kiếm `1,806.3 ms` đạt `≤ 2s`; `/cua-hang/` `2,813.7 ms` chưa đạt do chưa bật cache; `/thanh-toan/` chưa nghiệm thu phiên đăng nhập).

---

## 3. Các câu hỏi vấn đáp dự kiến & Trả lời ngắn gọn

1. **Câu 1 (theo tab `02 Khánh`):** *Vì sao phải xác nhận tên DB trước khi chạy patch?*
   - **Trả lời:** Để đảm bảo patch chỉ ghi trên DB thử `mammart_db` đã chọn, tránh ghi nhầm sang database khác hoặc sai tiền tố bảng. Nếu thiếu xác nhận hoặc sai DB/tiền tố, luồng xử lý trả `SKIPPED` / hoàn tác giao dịch.

2. **Câu 2 (theo tab `02 Khánh`):** *Vì sao phải kiểm tra ca chạy lại (idempotent)?*
   - **Trả lời:** Để chứng minh khi chạy lại patch nhiều lần, hệ thống kiểm tra `@existing_id` trước khi chèn nên không sinh thêm SKU trùng và không đặt lại giá/tồn kho đang thử nghiệm.

3. **Câu 3 (theo tab `02 Khánh`):** *Có thể nói đã nhập hết CSV qua Woo Admin trong Use Case này không?*
   - **Trả lời:** Không. Ca `UC-KH-01` chứng minh luồng nạp sạch và đồng bộ có kiểm soát bằng patch SQL cho 2 SKU mục tiêu (`7321000000002` và `MM-DEMO-KU-100`); việc import CSV qua giao diện Woo Admin kèm ảnh đã có trong `HUONG-DAN-DUNG.md` nhưng là luồng khác, không gộp thành kết quả của ca này.

4. **Câu 4 (Kiến trúc & CSDL):** *Tại sao trong `mammart_db` không có khóa ngoại (FK) vật lý mà vẫn đảm bảo dữ liệu hợp lệ?*
   - **Trả lời:** WordPress và WooCommerce không tạo `FOREIGN KEY` vật lý trong MySQL để tương thích nâng cấp schema và HPOS. Toàn vẹn tham chiếu được kiểm soát tại tầng ứng dụng thông qua WooCommerce CRUD API và các kiểm tra quyền chủ sở hữu (`customer_id = get_current_user_id()`, quyền `view_order`).

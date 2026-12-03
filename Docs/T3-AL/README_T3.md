# T3-AL — Ghép và sửa hành trình mua trên các bản Tuần 2

## Dựng site thử

1. Tạo site WordPress và database thử riêng với cấu hình tạo tại chỗ. Nhập danh mục CSV UTF-8 theo [hướng dẫn dựng sạch của KH](../T3-KH/RESTORE-LOCAL.md).
2. Đặt `WP_ENVIRONMENT_TYPE` là `local` hoặc `development` và đặt `MAMMART_TEST_DATABASE` đúng bằng `DB_NAME` của site thử. Ví dụ trong PowerShell, nếu đã tạo database `mammart_t3_al_review`, dùng `$env:MAMMART_TEST_DATABASE = 'mammart_t3_al_review'`.
3. Từ thư mục gốc site thử, chạy `php Docs/T2-AL/setup_t2al.php`. Khi thử, tắt các plugin quảng cáo hoặc kênh bán có gọi mạng ngoài. MU-plugin xem đơn của LI tự nạp.
4. Chạy `php Docs/T3-AL/sandbox_nl_config.php` để thay vùng giao hàng của database thử bằng hai vùng phí 20.000/30.000đ và bật COD.
5. Có thể chạy `php Docs/T2-AL/seed_test_products.php` để nạp hàng và biến thể giả. Với danh mục KH, dùng nhập nhãn YL theo SKU. Script gắn nhãn mẫu `sandbox_age_labels.php` dùng ID của bộ thử ban đầu.
6. Chạy `php Docs/T3-AL/kiem_tra_may.php` để đọc kết quả kiểm máy. Khi site thiếu ảnh tải lên, theme thử dùng URL nguồn. Muốn dùng ảnh cục bộ, lấy thư mục `wp-content/uploads` từ Khánh.

Runner Python/Playwright và batch nhập DB của bài gốc được lưu trong nhánh review AL vì gắn với môi trường và bản ghi thử ban đầu. Xem các ca đã chạy trong [báo cáo tích hợp](../T3-INTEGRATION/LEADER-INTEGRATION-REPORT.md#al--nl--li) và [kịch bản mời người dùng thử](../T3-INTEGRATION/AL-USER-TEST-SCRIPT.md).

Kết quả gốc được ghi trong `evidence/ket_qua_ca_thu.json` và ảnh giao diện đã soát. Bản bàn giao đã bỏ chuỗi truy cập đơn và ảnh có thông tin hồ sơ, liên hệ hoặc địa chỉ thử. Xem [điểm nối](DIEM_NOI_T3.md) và [lỗi theo chủ](LOI_THEO_CHU.md).

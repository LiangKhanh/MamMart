# Giải thích Kiến trúc Hệ thống `ARCH-01` — Mầm Mart

## 1. Mô hình kiến trúc lựa chọn
Hệ thống **Mầm Mart** áp dụng mô hình **Modular Monolith kết hợp Phân tầng (Layered Architecture) trên nền WordPress + WooCommerce**.
- **Lý do chọn:** Phù hợp quy mô đồ án 7 thành viên phát triển song song theo từng domain độc lập (Giao diện, Đơn hàng/Thanh toán, Hồ sơ bé/Lọc tuổi, Nhắc mua định kỳ, Ưu đãi, Xem đơn, Danh mục/Nền), dùng chung một database `mammart_db` (tiền tố `wp_`), giao tiếp qua WordPress Hooks/Filters, WooCommerce CRUD API và các Adapter tích hợp mà không cần hạ tầng microservices phức tạp.

## 2. Phân tách tầng và ranh giới trách nhiệm

1. **Tầng Trình diễn (Presentation / Theme Layer):**
   - **Theme con `mammart-ui` (`T3-AL` + `PR #14`):** kế thừa `twentytwentyfive`, phụ trách trang chủ, cửa hàng, chi tiết sản phẩm, giỏ hàng, Việt hóa chuỗi giao diện và khung My Account.
   - **MU-Plugin `mammart-account-orders.php` (`T3-LI`):** tùy biến màn hình `Đơn hàng của tôi` và `Chi tiết đơn hàng`, tách biệt cột *Trạng thái thanh toán* và *Trạng thái xử lý*, kiểm quyền `view_order` phía máy chủ.

2. **Nền tảng Lõi (Core Layer):**
   - **WordPress 6.x + WooCommerce Core:** cung cấp Hooks/Filters, Store API, `WC_Order` / `WC_Product` CRUD, WP-Cron và phân quyền Roles, làm cầu nối trung gian giữa Tầng Trình diễn và Tầng Nghiệp vụ.

3. **Tầng Nghiệp vụ & Domain Plugins (Application / Domain Layer):**
   - **`mammart-provinces` (`T3-NL` + `PR #15`):** 34 tỉnh/thành Việt Nam, tính phí giao 20.000đ (TP.HCM) / 30.000đ (tỉnh khác), cổng COD & SePay mô phỏng, quản lý trạng thái đơn, trừ/hoàn tồn kho chống lặp, hủy đơn, hiển thị `Đã hoàn tiền` (`B08`) và phát sự kiện hợp đồng (`OrderPlaced`, `PaymentConfirmed`, `OrderCompleted`, `OrderCancelled`).
   - **`mammart-child-profile` (`T3-YL`):** quản lý hồ sơ bé, giai đoạn phát triển (`Stage`), quy trình duyệt đổi ngày sinh (`dob_version`), consent marketing độc lập và bộ lọc tuổi sản phẩm theo `_mm_age_min` / `_mm_age_max_excl`.
   - **`mammart-recurring` (`T3-LO`):** kiểm tra cờ `_recurring_eligible`, tạo/quản lý kế hoạch nhắc mua (`mammart_lo_plan`) và kỳ (`mammart_lo_period`), quét WP-Cron nhắc T−2 ngày, tạo link quay lại giỏ hàng.
   - **`mammart-marketing` (`T3-PH`):** đọc hồ sơ/consent từ `T3-YL` và coupon/đơn từ WooCommerce ở chế độ **chỉ đọc (`integration-readonly`)**; phần tự cấp coupon và quản lý lượt dùng vẫn giữ nguyên trạng thái `PENDING_POLICY` chờ chốt chính sách.

3. **Tầng Dữ liệu (`mammart_db` — MySQL 8.4, tiền tố `wp_`):**
   - **Bảng lõi WP/Woo & HPOS:** `wp_posts` / `wp_postmeta` (lưu sản phẩm, cờ `_recurring_eligible`, nhãn tuổi `_mm_age_*`, và custom post type riêng tư `mammart_lo_plan`, `mammart_lo_period`), `wp_wc_orders` / `wp_wc_orders_meta` (lưu đơn hàng HPOS), `wp_terms` / `wp_term_taxonomy` / `wp_term_relationships`, `wp_users` / `wp_options`.
   - **Bảng tùy chỉnh `wp_mm_*` (`T3-YL`):** `wp_mm_stage`, `wp_mm_child_profile`, `wp_mm_dob_change_request`, `wp_mm_marketing_consent`.

4. **Dịch vụ Mô phỏng & Tác vụ Nền:**
   - Công cụ mô phỏng webhook SePay (`sepay-simulator.php`), WP-Cron (hủy đơn SePay quá hạn 24h và nhắc mua T−2), cùng `FakeMailer` / `wp_mail` trên môi trường Laragon cục bộ.

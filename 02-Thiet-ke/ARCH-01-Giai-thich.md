# Giải thích Kiến trúc Hệ thống `ARCH-01` — Mầm Mart

## 1. Mô hình kiến trúc lựa chọn
Hệ thống **Mầm Mart** áp dụng mô hình **Modular Monolith kết hợp Phân tầng (Layered Architecture) trên nền WordPress + WooCommerce**.
- **Lý do chọn:** Phù hợp quy mô đồ án 7 thành viên phát triển song song theo từng phân hệ nghiệp vụ độc lập (Giao diện, Thanh toán & Đơn hàng, Hồ sơ bé & Lọc tuổi, Nhắc mua định kỳ, Ưu đãi theo tuổi, Xem đơn hàng, Danh mục & Nền tảng), dùng chung một cơ sở dữ liệu MySQL (tiền tố bảng `wp_`), giao tiếp qua WordPress Hooks/Filters và WooCommerce CRUD API mà không cần hạ tầng microservices phức tạp.

## 2. Phân tách tầng và ranh giới trách nhiệm (khớp sơ đồ `ARCH-01`)

1. **Tầng Trình diễn (Giao diện khách hàng):**
   - **Theme Giao diện (`mammart-ui`):** phụ trách trang chủ, cửa hàng, chi tiết sản phẩm, giỏ hàng, Việt hóa chuỗi giao diện và khung Tài khoản.
   - **Xem đơn hàng (`mammart-account-orders`):** tùy biến danh sách & chi tiết đơn hàng trong Tài khoản, tách biệt *Trạng thái thanh toán* và *Trạng thái xử lý*, kiểm quyền chủ đơn (`view_order`) phía máy chủ.

2. **Nền tảng Lõi:**
   - **WordPress 6.x + WooCommerce Core:** cung cấp Hooks/Filters, Store API, `WC_Order` / `WC_Product` CRUD, WP-Cron và phân quyền, đóng vai trò lớp trung gian kết nối Tầng Trình diễn với Tầng Nghiệp vụ.

3. **Tầng Nghiệp vụ & Phân hệ (Domain Plugins):**
   - **Thanh toán & Đơn hàng (`mammart-provinces`):** quản lý 34 tỉnh/thành, phí giao 20.000đ/30.000đ, COD / SePay mô phỏng, tồn kho, hủy & hoàn tiền, phát sự kiện đơn và tương tác với Dịch vụ Mô phỏng (`Webhook / Cron / Mail`).
   - **Nhắc mua định kỳ (`mammart-recurring`):** kiểm tra điều kiện mua lại (`_recurring_eligible`), quản lý kế hoạch & kỳ (21/28/35 ngày), nhắc trước 2 ngày và link quay lại giỏ hàng.
   - **Hồ sơ bé & Lọc tuổi (`mammart-child-profile`):** quản lý hồ sơ bé, giai đoạn tuổi, quy trình duyệt đổi ngày sinh (`dob_version`) và bộ lọc sản phẩm theo tuổi.
   - **Ưu đãi theo tuổi (`mammart-marketing`):** hoạt động ở chế độ chỉ đọc (`Read-Only`), đọc hồ sơ từ `mammart-child-profile` và coupon WooCommerce; phần tự cấp mã/lượt dùng giữ trạng thái chờ chốt.

4. **Tầng Dữ liệu (MySQL 8.4 — tiền tố `wp_`, 62 bảng InnoDB, 0 FK vật lý) & Dịch vụ Mô phỏng:**
   - **Bảng lõi WP / Woo & HPOS:** `wp_posts`, `wp_postmeta` (Sản phẩm, cờ mua lại, Kế hoạch/Kỳ), `wp_wc_orders`, `wp_wc_orders_meta`, `wp_woocommerce_order_items`, `wp_terms`, `wp_users`, `wp_options`.
   - **Bảng tùy chỉnh Hồ sơ bé:** `wp_mm_stage`, `wp_mm_child_profile`, `wp_mm_dob_change_request`, `wp_mm_marketing_consent`.
   - **Dịch vụ Mô phỏng & Nền:** SePay mô phỏng, WP-Cron (hủy đơn SePay quá 24h, nhắc mua trước 2 ngày) và gửi mail (`wp_mail` / `FakeMailer`).

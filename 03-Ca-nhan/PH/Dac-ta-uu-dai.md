# Đặc tả Use Case phân hệ Ưu đãi (PH) — Bản nháp cho `Dac-ta-uu-dai.docx`

- **Dự án:** Mầm Mart (EC312) · **Phân hệ:** PH (Marketing / Ưu đãi mốc 6 tháng — `mammart-marketing`)
- **Sinh viên:** Ngụy Trọng Phúc (`24521383`) · **Nền mã nguồn:** Commit `4ef81de` (`feat/T4-PH-marketing-validation`)
- **Cấu hình áp dụng:** `mode => 'integration-readonly'`, `allow_coupon_writes => false`, `baseline_approved => false`

---

## 1. Đặc tả chi tiết UC-PH08: Tra cứu dữ liệu ưu đãi ở trang quản trị chỉ đọc

| Thuộc tính | Nội dung |
|---|---|
| **Mã Use Case** | `UC-PH08` |
| **Tên Use Case** | Tra cứu dữ liệu ưu đãi ở trang quản trị chỉ đọc |
| **Phân hệ / Tệp nguồn** | PH (`wp-content/plugins/mammart-marketing/src/Integration/ReadOnlyPage.php`) |
| **Đường dẫn quản trị** | `wp-admin/tools.php?page=mammart-marketing-t3` (**Công cụ → Mầm Mart T3 — chỉ đọc**) |
| **Mức tích hợp** | Mức 1 (đọc chỉ đọc YL, NL/Woo HPOS, KH/Woo CRUD) — không ghi DB, không cấp coupon, không gửi email |
| **Mục tiêu** | Cho phép quản trị viên kiểm tra, đối chiếu dữ liệu đầu vào của phân hệ PH (hồ sơ bé & consent từ YL, điều kiện ưu đãi mốc 6 tháng, thông tin đơn hàng & ID coupon lịch sử từ NL/WooCommerce, thông tin SKU & giá từ KH/WooCommerce) và trạng thái sẵn sàng chính sách (`Policy::readiness`) ngay trên trang quản trị WordPress một cách an toàn tuyệt đối (chỉ đọc). |
| **Tác nhân chính** | Quản trị viên WordPress có quyền `manage_options`. |
| **Tác nhân / Hệ thống phụ** | - Plugin hồ sơ bé YL (`mammart-child-profile`: `mm_cp_children`, `mm_cp_marketing_granted`, `mm_cp_get_marketing_audience`, `mm_cp_last_request`).<br>- WooCommerce CRUD & HPOS (`wc_get_order`, `wc_get_product_id_by_sku`, `wc_get_product`).<br>- Tệp cấu hình máy chủ `config/integration.php`. |
| **Tiền điều kiện** | 1. Plugin `mammart-marketing` đã được kích hoạt trên WordPress ở chế độ `integration-readonly` (`allow_coupon_writes = false`).<br>2. Quản trị viên đã đăng nhập tài khoản có quyền `manage_options`.<br>3. Đã có dữ liệu QA giả (ID khách hàng, ID bé, ID đơn hàng hoặc SKU) cần đối chiếu trong môi trường thử nghiệm. |
| **Hậu điều kiện** | 1. Kết quả chẩn đoán dạng JSON chỉ đọc (gắn nhãn `T3 READ ONLY — không cấp mã, gửi thư hoặc sửa đơn`) được hiển thị an toàn trên màn hình.<br>2. Không có bất kỳ thay đổi ghi nào đối với cơ sở dữ liệu WordPress/WooCommerce, bảng hồ sơ YL, đơn hàng NL, coupon hay lượt gửi email (`live_coupon_created: false`, `real_email_sent: false`). |

---

### 1.1. Luồng chính (`[1] → [10]`)

1. **`[1]`** Quản trị viên đăng nhập vào trang quản trị WordPress và mở mục **Công cụ → Mầm Mart T3 — chỉ đọc** (`tools.php?page=mammart-marketing-t3`).
2. **`[2]`** WordPress kích hoạt hook `load-tools_page_mammart-marketing-t3` gọi `ReadOnlyPage::prepare()`. Hệ thống kiểm tra quyền `current_user_can('manage_options')`; khi hợp lệ, đánh dấu trạng thái sẵn sàng và gọi `ReadOnlyPage::render()` hiển thị biểu mẫu `POST` có kèm trường ẩn CSRF nonce (`mammart_ph_t3_read`) cùng 4 ô nhập: `Customer ID thử`, `Child/Baby ID thử`, `Order ID thử`, `SKU thử`.
3. **`[3]`** Quản trị viên nhập các định danh dữ liệu QA giả cần đối chiếu (cặp `customer_id` + `baby_id`, và/hoặc `customer_id` + `order_id`, và/hoặc `sku`) rồi bấm nút **Đọc dữ liệu thử**.
4. **`[4]`** `ReadOnlyPage::prepare()` tiếp nhận yêu cầu `POST`, kiểm tra lại quyền `manage_options` và xác thực mã nonce qua `check_admin_referer('mammart_ph_t3_read')`.
5. **`[5]`** Hệ thống nạp cấu hình máy chủ `config/integration.php`, gọi `Policy::readiness($config)` để xác định các cờ chính sách chưa chốt, đồng thời đọc thông tin môi trường chạy (`yl_api`, `woo_api`, `wp_timezone`, `currency`, trạng thái `hpos`).
6. **`[6]`** Hệ thống kiểm tra và làm sạch dữ liệu nhập: xác thực số nguyên dương (`>= 1`, `FILTER_VALIDATE_INT`) cho `customer_id`, `baby_id`, `order_id` và chuẩn hóa chuỗi `sku` (tối đa 100 ký tự qua `sanitize_text_field(wp_unslash())`).
7. **`[7]`** Khi có `customer_id` và `baby_id`, hệ thống khởi tạo `YlProfileAdapter` (với `SystemClock` múi giờ `Asia/Ho_Chi_Minh`) và gọi `read($customer, $baby)` để đọc DOB hiện hành (`CURRENT_DOB:<birth_date>`), trạng thái duyệt DOB gần nhất (`mm_cp_last_request`) và trạng thái consent thực tế không cache (`mm_cp_marketing_granted`). Nếu hồ sơ trả về `status = 'OK'`, hệ thống tiếp tục gọi `Eligibility::evaluate()` để đánh giá điều kiện ưu đãi mốc 6 tháng.
8. **`[8]`** Khi có `customer_id` và `order_id`, hệ thống gọi `WooOrderAdapter::read($order, $customer)` thông qua `wc_get_order()` (tương thích HPOS), xác thực đúng chủ đơn, đọc danh sách sản phẩm, dòng coupon cùng ID coupon lịch sử (`coupon_info` / `coupon_data`), tổng giảm giá, phí giao hàng, tổng hoàn và các meta của NL (`_mammart_payment_status`, `_mammart_cancelled_by`, `_mammart_refund_amount`), giữ nguyên `usage_decision = 'PENDING_POLICY'`.
9. **`[9]`** Khi có `sku`, hệ thống gọi `WooProductAdapter::read($sku)` qua `wc_get_product_id_by_sku()` và `wc_get_product()` để lấy giá bán từ máy chủ, danh mục sản phẩm và cờ đang giảm giá (`on_sale`).
10. **`[10]`** `ReadOnlyPage::render()` tổng hợp toàn bộ mảng kết quả dưới nhãn `T3 READ ONLY — không cấp mã, gửi thư hoặc sửa đơn`, mã hóa JSON (`JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE`) và xuất an toàn qua `esc_html()` trong thẻ `<pre>` cho quản trị viên đối chiếu.

---

### 1.2. Luồng thay thế và xử lý ngoại lệ (`[alt 1]`, `[alt 2]`, `[alt 3]`)

- **`[alt 1]` Không đủ quyền quản trị hoặc thiếu/sai Nonce (xảy ra tại bước `[2]` hoặc `[4]`):**
  - Nếu người dùng chưa đăng nhập (`guest`), WordPress chuyển hướng `302` về trang đăng nhập.
  - Nếu tài khoản không có quyền `manage_options` (ví dụ khách hàng `customer`) hoặc gửi yêu cầu `POST` thiếu/sai nonce `mammart_ph_t3_read`, hệ thống dừng ngay bằng `wp_die('Không có quyền.', '', ['response' => 403])` và không đọc bất kỳ dữ liệu nào.

- **`[alt 2]` Sai chủ sở hữu, thiếu API đối tác hoặc dữ liệu đầu vào không hợp lệ (xảy ra tại bước `[7]`–`[9]`):**
  - Nếu `baby_id` không thuộc `customer_id` hoặc `order_id` thuộc khách hàng khác → adapter trả về `['status' => 'WRONG_OWNER']`, không làm lộ dữ liệu của người khác.
  - Nếu API của YL hoặc WooCommerce chưa sẵn sàng → trả về `BLOCKED` kèm mã lý do (`YL_API_UNAVAILABLE`, `WOO_ORDER_API_UNAVAILABLE`, `WOO_PRODUCT_API_UNAVAILABLE`).
  - Nếu yêu cầu đổi DOB của YL có trạng thái `approved` nhưng không khớp `birth_date` hiện hành hoặc thiếu `reviewed_at` → trả về `BLOCKED / YL_APPROVAL_SOURCE_MISMATCH`.
  - Nếu `sku` không tồn tại hoặc trỏ vào sản phẩm cha loại `variable` (thiếu SKU riêng của biến thể) → trả về `PRODUCT_NOT_FOUND` hoặc `BLOCKED / EXPLICIT_VARIATION_REQUIRED`.

- **`[alt 3]` Thiếu chính sách chốt (`PENDING_POLICY`) hoặc phát sinh lỗi ngoại lệ khi đọc nguồn (xảy ra tại bước `[5]`, `[7]`–`[9]`):**
  - Do cấu hình mặc định giữ `integration-readonly`, `allow_coupon_writes = false` và các cờ chính sách bằng `false`, `Policy::readiness()` và `Eligibility::evaluate()` trả rõ trạng thái `PENDING_POLICY` (ví dụ ca ngày sinh 29–31 trả `DOB_DAY_29_31`, đơn hàng giữ `usage_decision = 'PENDING_POLICY'`). Hệ thống dừng an toàn ở mức chẩn đoán chỉ đọc.
  - Nếu xảy ra bất kỳ ngoại lệ `Throwable` nào trong quá trình truy vấn nguồn dữ liệu, khối `try/catch` trong `ReadOnlyPage::prepare()` bắt lỗi và chỉ ghi `['read_error' => ['status' => 'BLOCKED', 'reason' => 'SOURCE_READ_FAILED']]`, tuyệt đối không in thông báo lỗi SQL, đường dẫn máy chủ hay thông tin cấu hình nhạy cảm ra HTML.

---

## 2. Đoạn văn giải thích hình `SD-05-Tra-cuu-uu-dai.png`

> *(Đoạn văn mẫu để dán trực tiếp dưới hình `SD-05-Tra-cuu-uu-dai.png` trong `Dac-ta-uu-dai.docx`)*

**Hình SD-05** (*SD-05 – Tra cứu dữ liệu ưu đãi ở trang quản trị chỉ đọc (UC-PH08)*) minh họa luồng tuần tự trên nền commit `4ef81de`, chế độ `integration-readonly`, `allow_coupon_writes = false`. Quản trị viên gửi yêu cầu `POST` **Đọc dữ liệu thử** kèm `customer_id`, `baby_id`, `order_id` và nonce (bước `1`). `ReadOnlyPage` tự kiểm tra quyền `manage_options` và nonce qua `check_admin_referer('mammart_ph_t3_read')` (bước `1.1`); khung `alt` ngoài cùng tách hai nhánh: **[Sai quyền / Thiếu nonce]** trả ngay `HTTP 403 Forbidden` và dừng (bước `1.2`), còn **[Đúng quyền]** tiếp tục nạp `config/integration.php` và gọi `Policy::readiness()`, nhận về trạng thái `PENDING_POLICY` kèm danh sách cờ chính sách còn thiếu (bước `1.2`–`1.3`). Trang sau đó gọi `YlProfileAdapter::read(customer, baby)` đọc hồ sơ bé, `CURRENT_DOB:<birth_date>` và consent thời gian thực qua các API `mm_cp_children`, `mm_cp_last_request`, `mm_cp_marketing_granted` — không nghe hook `mm_cp_dob_approved` và chưa dùng `dob_version` (bước `1.4`); khung `alt` thứ hai phân nhánh **[Bé không thuộc khách hàng]** → trả `WRONG_OWNER`, hoặc **[Hồ sơ hợp lệ]** → trả hồ sơ `CURRENT_DOB` & consent (`status = OK`) rồi `ReadOnlyPage` gọi `Eligibility::evaluate()` cho kết quả `OK` hoặc `PENDING_POLICY` (ví dụ DOB ngày 29–31) (bước `1.5`–`1.6`). Tiếp theo, `WooOrderAdapter::read(order, customer)` đọc đơn hàng qua `WC_Order` (bước `1.7`); khung `alt` thứ ba phân nhánh **[Sai chủ đơn]** → `WRONG_OWNER`, hoặc **[Khớp chủ đơn]** → trả đơn cùng ID coupon lịch sử với `usage_decision = PENDING_POLICY` (bước `1.8`). Các nhánh trạng thái bên trong không dừng luồng: cuối cùng `ReadOnlyPage::render()` gộp toàn bộ kết quả thành một khối JSON chẩn đoán chỉ đọc, thoát HTML bằng `esc_html()` và hiển thị cho quản trị viên (bước `2`), không tạo coupon, không sửa đơn và không gửi email. Để gọn khổ A4, hình lược bỏ bước GET hiển thị biểu mẫu, nhánh đọc SKU qua `WooProductAdapter`, nhánh `BLOCKED` (API đối tác chưa sẵn sàng / `SOURCE_READ_FAILED`) và chuyển hướng `302` với khách chưa đăng nhập; các nhánh này được mô tả đầy đủ ở mục 1.1–1.2.

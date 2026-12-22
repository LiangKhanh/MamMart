# Giải thích Sơ đồ Tuần tự `SD-07` — Xem và lọc sản phẩm theo Stage / độ tuổi (`UC-01`)

Sơ đồ `SD-07` ([`SD-07 Lọc sản phẩm theo stage.drawio`](file:///d:/ProgramFiles/laragon/www/MamMart/02-Thiet-ke/SD-07%20L%E1%BB%8Dc%20s%E1%BA%A3n%20ph%E1%BA%A9m%20theo%20stage.drawio) / [`SD-07 Lọc sản phẩm theo stage.drawio.png`](file:///d:/ProgramFiles/laragon/www/MamMart/02-Thiet-ke/SD-07%20L%E1%BB%8Dc%20s%E1%BA%A3n%20ph%E1%BA%A9m%20theo%20stage.drawio.png)) mô tả trình tự tương tác thực tế giữa **5 thành phần** bám sát mã nguồn `wp-content/plugins/mammart-child-profile/includes/products.php` và `includes/age.php`:

1. **`Khách hàng / Khách vãng lai`** (Actor)
2. **`: TrangCuaHang`** (`WooCommerce / mammart-ui`)
3. **`: BoLocTuoi`** (`includes/products.php`)
4. **`: XuLyTuoi`** (`includes/age.php`)
5. **`: CSDL (MySQL 8.4)`** (`wp_mm_child_profile`, `wp_posts`, `wp_postmeta`)

---

## 1. Luồng mở đầu (trước khối `alt` thứ 1)
- **`1:`** Khách gửi `GET /cua-hang/` (có thể kèm `?mm_age=0|12|24` từ thẻ Stage trang chủ hoặc nhập tay, hoặc `?mm_child=<id>` nếu đã đăng nhập chọn hồ sơ bé).
- **`2:`** `: TrangCuaHang` kích hoạt hook `woocommerce_product_query($q)` chuyển tiếp sang `: BoLocTuoi`.
- **`3:`** `: BoLocTuoi` gọi `mm_cp_filter_age()` để xác định độ tuổi `$age` (tính theo tháng) dùng cho lượt truy vấn hiện tại.

---

## 2. Khối `alt` thứ 1 — Xác định độ tuổi `$age`
1. **`[Có mm_age — nhập tay hoặc bấm thẻ Stage]`:**
   - **`3.1:`** Kiểm tra bằng `filter_var(mm_age, FILTER_VALIDATE_INT, 0..240)`. Nếu hợp lệ thì `$age = (int) mm_age`; nếu sai định dạng hoặc ngoài khoảng `0–240` thì `$age = null`. Luồng này ưu tiên trước `mm_child` và không ghi dữ liệu vào hồ sơ bé.
2. **`[Không có mm_age (hoặc rỗng), có mm_child & is_user_logged_in()]`:**
   - **`3.2 → 3.3:`** Truy vấn `SELECT birth_date FROM wp_mm_child_profile WHERE child_id=%d AND customer_id=%d` trên `: CSDL (MySQL 8.4)` để kiểm tra đúng chủ sở hữu; trả về `birth_date` (hoặc `null` nếu sai chủ / không tìm thấy).
   - **Khung `Opt [birth_date !== null]`:**
     - **`3.4 → 3.5:`** Chỉ khi có `birth_date`, `: BoLocTuoi` mới gọi `mm_cp_age_months(birth_date)` ở `: XuLyTuoi` (bên trong gọi `mm_cp_validate_dob()` theo múi giờ `Asia/Ho_Chi_Minh`) và trả về `$age` (số tháng đã đủ) hoặc `null` nếu ngày sinh lỗi / ở tương lai.
3. **`[Không truyền tham số / "Xóa lọc" / chưa đăng nhập]`:**
   - **`3.6:`** Gán `$age = null` (không áp lọc tuổi).

---

## 3. Khối `alt` thứ 2 — Áp dụng `meta_query` và trả kết quả
1. **`[$age !== null — Áp dụng bộ lọc theo tuổi]`:**
   - **`4:`** `: BoLocTuoi` gắn điều kiện `meta_query` theo khoảng nửa mở: `_mm_age_min <= $age AND (_mm_age_max_excl NOT EXISTS OR _mm_age_max_excl > $age)`.
   - **`5:`** Truy vấn sản phẩm từ `wp_posts` + `wp_postmeta`; sản phẩm chưa có nhãn tuổi bị ẩn theo cấu hình hiện tại (`MM_CP_UNLABELED_POLICY = 'exclude'`).
   - **`6 → 7:`** `: CSDL` trả danh sách sản phẩm khớp tuổi về `: TrangCuaHang`; `: TrangCuaHang` hiển thị sản phẩm kèm dòng thông báo *"Đang lọc cho bé N tháng. Sản phẩm chưa có nhãn tuổi được ẩn."* cho khách.
2. **`[$age === null — Không lọc tuổi (bỏ lọc / tuổi sai / bé sai chủ / DOB lỗi)]`:**
   - **`4b:`** Không gắn `meta_query` lọc tuổi (vẫn giữ nguyên các bộ lọc giá / còn hàng / sắp xếp nếu có).
   - **`5b → 6b:`** `: CSDL` trả danh sách sản phẩm không lọc tuổi về `: TrangCuaHang`; `: TrangCuaHang` hiển thị toàn bộ sản phẩm (không in dòng *"Đang lọc cho bé..."*).

---

## 4. Ghi chú bám sát mã nguồn
- **Chính sách hiện tại:** `MM_CP_UNLABELED_POLICY = 'exclude'` (ẩn sản phẩm chưa gắn `_mm_age_min` khi lọc).
- **Lối vào Stage trên trang chủ (`mammart-ui`):** shortcode `[mammart_stage_entry]` đọc `mm_cp_stages()` để tạo liên kết `/cua-hang/?mm_age=0 | 12 | 24`.
- **Không ghi vào DB:** việc lọc thủ công chỉ áp dụng cho lượt xem hiện tại, không thay đổi dữ liệu trong `wp_mm_child_profile`.

---

## 5. Bảng ánh xạ bước đặc tả `UC-01` ↔ thông điệp `SD-07` ↔ mã nguồn

| Bước `UC-01` | Thông điệp `SD-07` | Hàm / File nguồn thực tế |
|---|---|---|
| Mở `/cua-hang/` hoặc bấm thẻ Stage | `1`, `2` | `mammart-ui/functions.php` (`[mammart_stage_entry]`) & hook `woocommerce_product_query` |
| Nhập tuổi thủ công (`0–240`) | `3`, `3.1` | `includes/products.php` — `mm_cp_filter_age()` (`filter_var`) |
| Chọn hồ sơ bé (`mm_child`) | `3.2`, `3.3`, `3.4`, `3.5` | `includes/products.php` (`$wpdb->get_var`) & `includes/age.php` (`mm_cp_age_months`, `mm_cp_validate_dob`) |
| Bỏ lọc / chưa đăng nhập / tuổi sai | `3.6`, `4b`, `5b`, `6b` | `includes/products.php` — `if ( null === $age ) { return; }` |
| Lọc sản phẩm & hiển thị kết quả | `4`, `5`, `6`, `7` | `includes/products.php` — `woocommerce_product_query` & `woocommerce_before_shop_loop` |

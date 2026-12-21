# Kịch bản trình bày bảo vệ đồ án — Phân hệ PH (60–90 giây)

- **Sinh viên:** Ngụy Trọng Phúc (`24521383`) · **Phân hệ:** PH (Marketing / Ưu đãi mốc 6 tháng)
- **Trọng tâm demo:** **UC-PH08 — Tra cứu dữ liệu ưu đãi ở trang quản trị chỉ đọc** (`ReadOnlyPage` — `wp-admin/tools.php?page=mammart-marketing-t3`)
- **Thời lượng mục tiêu:** 60–90 giây

---

## 1. Danh sách màn hình & tệp cần mở sẵn trước khi trình bày

1. **Tệp cấu hình an toàn:** `wp-content/plugins/mammart-marketing/config/integration.php` (chỉ ra `mode => 'integration-readonly'`, `allow_coupon_writes => false`, `baseline_approved => false`).
2. **Màn hình demo chính (hoặc mã nguồn `ReadOnlyPage.php` nếu không bật site QA):**
   - **Nếu có site QA đúng commit `4ef81de`:** Mở `wp-admin/tools.php?page=mammart-marketing-t3` (**Công cụ → Mầm Mart T3 — chỉ đọc**), nhập 4 ô dữ liệu QA giả (`Customer ID thử`, `Child/Baby ID thử`, `Order ID thử`, `SKU thử`) và bấm **Đọc dữ liệu thử** để hiện khung JSON kết quả chỉ đọc.
   - **Nếu demo trên code/bằng chứng tĩnh:** Mở `wp-content/plugins/mammart-marketing/src/Integration/ReadOnlyPage.php` (dòng 20–91) cùng tệp bằng chứng `Ban-giao-T4-PH.md` / `24521383_NguyTrongPhuc_T4-PH_Kiem_Chot.md`.

---

## 2. Kịch bản lời nói (60–90 giây)

> **[0–15 giây · Giới thiệu & bối cảnh]**  
> "Chào thầy/cô, em là Ngụy Trọng Phúc, phụ trách phân hệ **PH — Marketing / Ưu đãi mốc 6 tháng** của Mầm Mart trên nền commit chốt `4ef81de`. Trong phạm vi tích hợp Tuần 3–4, phân hệ của em nối chỉ đọc với hồ sơ bé của YL, đơn hàng của NL và danh mục SKU của KH để xét điều kiện ưu đãi mà không làm ảnh hưởng dữ liệu của các module khác."
>
> **[15–50 giây · Demo trọng tâm UC-PH08]**  
> "Em xin demo **UC-PH08: Tra cứu dữ liệu ưu đãi ở trang quản trị chỉ đọc** (`Mầm Mart T3 — chỉ đọc`). Trang này khóa quyền quản trị `manage_options` và kiểm tra nonce `mammart_ph_t3_read` nên khách vãng lai hoặc tài khoản thường sẽ bị chặn 302/403. Khi admin nhập ID khách, ID bé, ID đơn và SKU thử rồi bấm **Đọc dữ liệu thử**, hệ thống đọc trực tiếp DOB hiện hành và trạng thái consent từ API của YL (không cache nên opt-out có hiệu lực ngay), đọc đơn hàng qua `WC_Order` tương thích HPOS kể cả ID coupon lịch sử, và đọc SKU từ WooCommerce CRUD — rồi trả về bản JSON chẩn đoán chỉ đọc kèm trạng thái chính sách, tuyệt đối không tạo coupon, không gửi email và không sửa đơn."
>
> **[50–75 giây · Điểm mạnh & giới hạn trung thực]**  
> "**Điểm mạnh** của phân hệ PH là thiết kế **khóa ghi an toàn**: luôn kiểm tra quyền sở hữu, không cấp trùng mã cho cùng một bé trong chiến dịch, tôn trọng opt-out theo thời gian thực và chặn ghi bằng `allow_coupon_writes = false` khi cấu hình chưa duyệt. Về **giới hạn trung thực**, hiện 7 nhóm chính sách nghiệp vụ như ngày biên DOB 29–31, danh sách SKU ăn dặm chính thức, quy tắc sale/thuế/làm tròn/trần và vòng đời lượt mã vẫn đang ở trạng thái **`PENDING_POLICY`** chờ leader chốt, nên luồng tự động cấp mã coupon WooCommerce và gửi email thật đang được giữ khóa và chưa nghiệm thu live; các ca kiểm chốt mô phỏng và hợp đồng nguồn đều đạt 0 lỗi (T3 stub 26 PASS, T2 sandbox 29 PASS, PHP lint 29 PASS)."

---

## 3. Điểm nhấn cốt lõi cần nhớ khi nói

- **1 điểm mạnh nổi bật:** Khóa ghi an toàn (`integration-readonly`, `allow_coupon_writes = false`), chống cấp trùng theo `campaign_id + baby_id`, kiểm quyền chủ hồ sơ/đơn (`WRONG_OWNER`) và tuân thủ consent thời gian thực (không cache opt-out).
- **1 giới hạn trung thực:** Các cờ `PENDING_POLICY` trong `config/integration.php` (`baseline_approved`, `pricing_confirmed`, `date_boundary_confirmed`, `late_registration_confirmed`, `dob_after_issue_confirmed`, `usage_confirmed`) vẫn đang `false` chờ leader chốt; chưa chạy lại live checkout trên site QA đúng commit `4ef81de` (`L01`–`L04`, `T30` ghi rõ `BLOCKED`).

---

## 4. Ba câu hỏi hội đồng dễ hỏi & gợi ý trả lời ngắn gọn

### Câu 1: "Tại sao hệ thống chưa tự động cấp coupon và gửi email thật? Như vậy có bị coi là làm chưa xong không?"
- **Ý trả lời:** Không phải bỏ dở mà là **chủ động khóa an toàn theo quy trình tích hợp**. Logic xét điều kiện, chống cấp trùng, phục hồi lỗi và adapter chỉ đọc đã xây và kiểm thử đầy đủ (26 PASS T3 stub, 29 PASS T2 sandbox, 0 FAIL). Tuy nhiên, 7 nhóm chính sách nghiệp vụ (danh sách SKU ăn dặm chính thức, trần/ngưỡng/thuế, ngày biên 29–31, vòng đời giữ/hoàn lượt mã và quy định email thật) chưa được leader chốt nên `allow_coupon_writes` phải giữ `false` để tránh phát hành mã sai quy định lên hệ thống chung.

### Câu 2: "Nếu khách hàng sửa ngày sinh (DOB) của bé hoặc tắt đồng ý nhận ưu đãi (opt-out) thì phân hệ PH xử lý thế nào?"
- **Ý trả lời:**
  - **Về DOB:** PH đọc DOB hiện hành qua API của YL (`mm_cp_children` + `mm_cp_last_request`). Yêu cầu sửa DOB đang `pending` hoặc bị `rejected` không làm thay đổi DOB đang xét. Nếu bé đã được cấp mã trước đó, việc sửa DOB không tạo mã mới (và quy tắc cập nhật hạn mã cũ đang chờ chốt `dob_after_issue_confirmed`).
  - **Về consent:** `YlProfileAdapter::consent()` gọi trực tiếp `mm_cp_marketing_granted()` không dùng cache snapshot; nếu khách opt-out trước khi cấp thì không tạo quyền lợi, còn opt-out sau khi cấp thì dừng gửi lại email ngay lập tức.

### Câu 3: "Khi mã coupon cũ bị xóa và tạo lại cùng tên mã với ID mới, hoặc khi đơn hàng dùng HPOS, PH đọc có bị nhầm không?"
- **Ý trả lời:** Không bị nhầm. `WooOrderAdapter` đọc đơn thông qua `wc_get_order()` chuẩn WooCommerce CRUD nên tương thích HPOS, và đọc **ID coupon lịch sử** trực tiếp từ metadata `coupon_info` / `coupon_data` lưu trên dòng coupon của đơn hàng thay vì tra ngược theo chuỗi mã hiện tại. Điểm này đã được leader rà soát và kiểm chứng lại trên đơn thử trong `Docs/T3-PH/LEADER-REVIEW-FIXES.md`.

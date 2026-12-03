# Báo cáo Tích hợp, Kiểm thử Hệ thống, NFR & Backup/Restore — `T3-KH`

> Báo cáo bên dưới giữ kết quả lịch sử trên máy Khánh. Quy trình dựng và khôi phục sau review nằm ở [RESTORE-LOCAL.md](RESTORE-LOCAL.md). Bản SQL thô của lượt thử gốc được loại khỏi gói review vì chứa dữ liệu tài khoản, phiên và cấu hình.

- **Người thực hiện:** Lương Lâm Khánh (`T3-KH`)
- **Nhánh tích hợp:** `feat/T3-KH-integration` (xuất phát từ `main` `bf4e8c0d` — bản chốt Tuần 2)
- **Môi trường kiểm thử:** Laragon (Windows), Apache 2.4, PHP `8.3.30`, MySQL `8.4.3`, Database `mammart_db` (tiền tố bảng thực tế `wp_`), URL `http://localhost/mammart/`
- **Thời điểm thực hiện:** `2026-12-02`

---

## 1. Dựng môi trường & đồng bộ dữ liệu Tuần 2 (`T3-KH`)

### 1.1. Cấu hình nền tích hợp trên `mammart_db`
- Chạy [T3-KH_recurring_eligible_patch.sql](../../SQL/T3-KH_recurring_eligible_patch.sql) vào `mammart_db`:
  - Gỡ cờ `_recurring_eligible` (`1` → `0`) và tag `Recurring` trên SKU kem hăm tã **`7321000000002`** (*Kem làm dịu hăm tã Cetaphil Baby Diaper Cream Calendula 70g*, `ID = 741`).
  - Bổ sung SKU demo nhóm khăn ướt **`MM-DEMO-KU-100`** (*Khăn ướt em bé Mầm Mart Không Mùi 100 tờ (Demo T3-LO)*, `ID = 1596`, giá `45000`, tồn `100`, `instock`, `publish`, `_recurring_eligible = 1`) vào cả [mammart_woocommerce_FINAL_READY.csv](../../Data/mammart_woocommerce_FINAL_READY.csv) và `mammart_db`.
- Chạy `Docs/T2-AL/setup_t2al.php`: kích hoạt theme **Mầm Mart UI** (`mammart-ui`), cấu hình tiền tệ VND, trang tiếng Việt (`/cua-hang/`, `/gio-hang/`, `/thanh-toan/`, `/tai-khoan/`), bắt buộc đăng nhập khi checkout (`woocommerce_enable_guest_checkout = no`), permalink `/%postname%/`.
- Bổ sung quy tắc `mod_rewrite` (`RewriteBase /mammart/`) vào `.htaccess` để các đường dẫn WooCommerce hoạt động (khắc phục lỗi 404 ban đầu).
- Kích hoạt 4 plugin Tuần 2: `mammart-provinces`, `mammart-child-profile`, `mammart-recurring`, `mammart-marketing` (cùng mu-plugin `mammart-account-orders.php`).
- Nạp nhãn tuổi từ [sample_age_labels.csv](../../Data/sample_age_labels.csv) (`Tạo mới 18, cập nhật 0, không có nhãn tuổi 2`).
- Cấu hình lại vùng giao hàng: xóa vùng mặc định `#1 Vietnam (Free shipping)` bị xung đột thứ tự, giữ `#2 TP. Hồ Chí Minh` (`flat_rate = 20000`, order `1`) và `#3 Các tỉnh thành khác (Việt Nam)` (`flat_rate = 30000`, order `2`); bật cổng `cod` và `mammart_sepay`.
- Tạo 2 tài khoản khách thử nghiệm: `khach_a` (`ID = 2`) và `khach_b` (`ID = 3`).

---

## 2. Kết quả kiểm thử tích hợp (Functional & Security)

### 2.1. Kiểm tra cú pháp PHP & Bộ test CLI độc lập của các gói T2
| Hạng mục | Lệnh / Phạm vi kiểm | Kết quả |
|---|---|---|
| Cú pháp PHP (`php -l`) | 48 file `.php` (`mammart-ui`, `mammart-provinces`, `mammart-child-profile`, `mammart-recurring`, `mammart-marketing`, `mammart-account-orders.php`) | **PASS** (0 lỗi cú pháp) |
| `T2-YL` logic tuổi & lịch | `verify_calendar.php` + `verify_logic.py` | **PASS** (8 ca lịch OK, `FAILS: 0`) |
| `T2-LO` sandbox nhắc mua | `test-plan.php`, `test-reminder.php`, `test-management.php` | **PASS** (Plan `19`, Reminder `15`, MGMT `25`, EVT `15`, `0 FAIL`) |
| `T2-PH` sandbox ưu đãi | `tests/run.php` | **29 PASS, 0 FAIL, 1 BLOCKED** (`T30` cần phiên WP thật) |

### 2.2. Kiểm thử tích hợp trực tiếp trên nền WordPress / WooCommerce (`mammart_db`)
| Mã ca | Chủ | Nội dung kiểm thử | Kết quả | Ghi chú quan sát |
|---|---|---|---|---|
| `QA-KH-01` | KH | Số lượng sản phẩm công khai `>= 500` | **PASS** | `547` sản phẩm `publish` (bao gồm 510 SP T2 + 18 SP mẫu `T2-YL` + 1 SP demo `T3-LO` + mẫu nền T1) |
| `QA-KH-02` | KH/LO | Kem hăm tã `7321000000002` đã tắt `_recurring_eligible` | **PASS** | `ID = 741`, `_recurring_eligible = 0` |
| `QA-KH-03` | KH/LO | SKU `MM-DEMO-KU-100` mua được và `_recurring_eligible = 1` | **PASS** | `ID = 1596`, `price = 45000`, `stock = 100`, `instock`, `_recurring_eligible = 1` |
| `QA-AL-01` | AL | Theme `mammart-ui` đang hoạt động | **PASS** | Active stylesheet = `mammart-ui` |
| `QA-AL-02` | AL | Khách chưa đăng nhập bị chuyển sang `/tai-khoan/` khi vào `/thanh-toan/` | **PASS** | `guest_checkout = no`; HTTP `/thanh-toan/` chuyển hướng về `/tai-khoan/?redirect_to=.../thanh-toan/` (`HTTP 200`) |
| `QA-YL-01` | YL | Tạo hồ sơ bé cho `khach_a` không tự opt-in marketing | **PASS** | `child_id = 1`, `mm_cp_marketing_granted(khach_a) = false` |
| `QA-YL-02` | YL | Chặn lọc chéo `mm_child` của `khach_a` khi đăng nhập `khach_b` | **PASS** | `mm_cp_filter_age()` trả về `NULL` |
| `QA-YL-03` | YL | `khach_a` tự lọc theo `mm_child` của mình | **PASS** | `mm_cp_filter_age()` trả về `8` (tháng) |
| `QA-YL-04` | YL/AL | Lọc theo tuổi trên giao diện Cửa hàng (`/cua-hang/?mm_age=8`) | **PASS (HTTP)** | HTTP `/cua-hang/` hiển thị `16` SP trang 1; `/cua-hang/?mm_age=8` lọc còn `3` SP + thông báo `"Đang lọc cho bé 8 tháng"` *(lưu ý: gọi `new WP_Query` trực tiếp trong CLI không kích hoạt `woocommerce_product_query`)* |
| `QA-NL-01` | NL | Phí giao hàng HCM `20.000đ`, tỉnh khác (Hà Nội) `30.000đ` | **PASS** | `VN:HCM = 20000`, `VN:HANOI = 30000` |
| `QA-NL-02` | NL | Tạo đơn COD không trừ tồn kho trước | **PASS** | Tổng đơn `65000` (`45000 + 20000`), tồn giữ nguyên `100/100` |
| `QA-NL-03` | NL | Duyệt COD sang `confirmed` trừ tồn đúng 1 lần | **PASS** | Tồn giảm `100 → 99`, `_mammart_stock_deducted = yes` |
| `QA-NL-04` | NL | Hủy đơn hoàn tồn đúng 1 lần về mức ban đầu | **PASS** | Tồn tăng `99 → 100`, `_mammart_stock_restocked = yes` |
| `QA-LI-01` | LI/NL | Trạng thái thanh toán & xử lý ở trang Xem đơn LI khớp đơn NL | **PASS** | Đơn A (`cancelled`/`Unpaid`) → `Chưa thanh toán / Đã hủy`; Đơn B (`on-hold` SePay/`Unpaid`) → `Chưa thanh toán / Chờ thanh toán` |
| `QA-LI-02` | LI | Kiểm quyền 2 tài khoản (`khach_a`, `khach_b`) & khách chưa đăng nhập | **PASS** | `A->A: 1`, `A->B: 0`, `B->B: 1`, `B->A: 0`, `Guest->A: 0` |
| `QA-PH-01` | PH | Kiểm quyền admin trên `Tools → Mầm Mart Sandbox` (`T30` role guard) | **PASS** | `customer = 0`, `admin = 1` |

---

## 3. Kết quả đo NFR (HTTP trên `http://localhost/mammart/`, 3 lượt đo mỗi route)

| Trang / Luồng | HTTP Status | Kích thước HTML | Lỗi PHP hiển thị | Min (ms) | Avg (ms) | Max (ms) |
|---|---|---|---|---:|---:|---:|
| Trang chủ (`/`) | `200` | `151,507 B` | Không (`False`) | `1,972.8` | `2,147.8` | `2,460.9` |
| Cửa hàng 500+ SP (`/cua-hang/`) | `200` | `270,485 B` | Không (`False`) | `2,164.7` | `2,554.8` | `2,852.9` |
| Lọc tuổi (`/cua-hang/?mm_age=8`) | `200` | `125,274 B` | Không (`False`) | `1,520.6` | `1,636.5` | `1,855.5` |
| Chi tiết SP Demo LO (`MM-DEMO-KU-100`) | `200` | `152,194 B` | Không (`False`) | `3,056.4` | `3,113.6` | `3,204.9` |
| Giỏ hàng (`/gio-hang/`) | `200` | `235,354 B` | Không (`False`) | `2,164.1` | `2,272.2` | `2,417.3` |
| Tài khoản (`/tai-khoan/`) | `200` | `86,816 B` | Không (`False`) | `1,705.2` | `2,080.5` | `2,277.9` |

*(Ghi chú NFR: Toàn bộ trang trả về `HTTP 200` và 0 lỗi PHP; tuy nhiên thời gian phản hồi cục bộ trên Laragon chưa bật cache dao động `1.6s – 3.1s`, cần lưu ý tối ưu hoặc kiểm tra lại nếu có ngưỡng NFR `< 2s` trong bản chốt Tuần 1.)*

---

## 4. Kết quả Backup & Restore Database

- **Lệnh Backup:** `mysqldump -u root --single-transaction --routines --triggers mammart_db --result-file="SQL\mammart_T3_backup_test.sql"`
  - Exit code: `0`
  - File đầu ra lịch sử `SQL/mammart_T3_backup_test.sql` (`5,998,346 bytes`)
- **Kiểm chứng Restore sang database tạm (`mammart_restore_test`):**
  - Import Exit code: `0`
  - Số sản phẩm `publish` khôi phục: **`547`** (khớp `mammart_db`)
  - Số bảng `wp_mm_*` của `T2-YL` khôi phục: **`4`** (`wp_mm_stage`, `wp_mm_child_profile`, `wp_mm_dob_change_request`, `wp_mm_marketing_consent`)
  - Dữ liệu `_recurring_eligible` khôi phục: `7321000000002` = `0`, `MM-DEMO-KU-100` = `1`.
  - Đã xóa DB tạm `mammart_restore_test` sau khi kiểm chứng xong.

---

## 5. Bảng tổng hợp lỗi & điểm chưa khớp khi ghép 7 bản Tuần 2

| Mã lỗi | Chủ module | Mức độ ảnh hưởng | Mô tả lỗi / điểm chưa khớp | Phiên bản / Nguồn | Trạng thái |
|---|---|---|---|---|---|
| `BUG-T3KH-01` | **KH / LO** | Chặn (T3-LO) | Danh mục 510 SP Tuần 2 gắn nhầm `_recurring_eligible = 1` cho kem hăm tã `7321000000002` và chưa có SKU tã/khăn ướt phù hợp để test mua định kỳ | `ea162383` (`FINAL_READY.csv` & `mammart_T2_510_products.sql`) | **Đã xử lý ở `T3-KH`** (`435a55d9` + `T3-KH_recurring_eligible_patch.sql`) |
| `BUG-T3KH-02` | **KH / AL** | Chặn (Điều hướng) | `.htaccess` gốc thiếu khối `mod_rewrite` cho `/mammart/`, khiến toàn bộ permalink `/cua-hang/`, `/tai-khoan/`, `/gio-hang/`, `/thanh-toan/` bị HTTP 404 | `bf4e8c0d` (`.htaccess`) | **Đã xử lý ở `T3-KH`** (bổ sung `RewriteBase /mammart/`) |
| `BUG-T3KH-03` | **NL / KH** | Chặn (Phí ship) | Zone mặc định `#1 Vietnam (Free shipping)` ở `zone_order = 0` trong DB Tuần 2 chặn trước các vùng `TP. Hồ Chí Minh (20k)` và `Việt Nam (30k)` | `ea162383` (`mammart_T2_510_products.sql`) | **Đã xử lý trên DB thử `mammart_db`** (xóa Zone `#1` mặc định) |
| `BUG-T3KH-04` | **LO / PH** | Chặn tích hợp E2E | Hai module `T2-LO` (nhắc mua) và `T2-PH` (ưu đãi 6 tháng `DEMO-*`) đang ở mức sandbox độc lập T2, chưa nối hook WooCommerce Order/Checkout/WC_Coupon thật; menu tài khoản `mm-plans` và `mm-offers` vẫn hiển thị màn hình giữ chỗ của `T2-AL` | `b01da4d7` (`mammart-recurring`, `mammart-marketing`, `mammart-ui`) | **Chuyển Leader tổng kết 23/11** (chờ gói `T3-LO`, `T3-PH`) |
| `BUG-T3KH-05` | **YL / KH** | Trung bình | 510 SP trong `FINAL_READY.csv` chỉ có `Tags` (`Stage 1/2/3`), chưa có meta `_mm_age_min` / `_mm_age_max_excl`; do đó bộ lọc `mm_age` chỉ trả về các SP mẫu trong `sample_age_labels.csv` (`MM-YL-*`) và ẩn 510 SP chính | `b01da4d7` (`mammart-child-profile`, `FINAL_READY.csv`) | **Chuyển Leader tổng kết 23/11** |
| `BUG-T3KH-06` | **AL** | Thấp (UI) | Giao diện `archive-product.html` vẫn hiển thị dòng chữ `"Lọc theo độ tuổi của bé: sắp có (nối T2-YL)"` và trang chủ `front-page.html` vẫn hiện badge `"Sắp có"` dù `T2-YL` đã bật | `b01da4d7` (`mammart-ui`) | **Chuyển Leader tổng kết 23/11** (`T3-AL`) |
| `BUG-T3KH-07` | **LO / KH** | Thấp (Giao ước) | Tên meta key chưa thống nhất tuyệt đối: CSV & `wp_postmeta` dùng `_recurring_eligible`, còn fixture/doc của `T2-LO` dùng `_is_recurring_eligible` | `b01da4d7` (`mammart-recurring` vs `FINAL_READY.csv`) | **Đã ghi chú bàn giao cho `T3-LO`** |
| `BUG-T3KH-08` | **Tài liệu / DB** | Thấp (Môi trường) | Kế hoạch ghi tiền tố `wpmp_`, nhưng `wp-config.php`, SQL dump T2 và DB thực tế đang dùng tiền tố `wp_` | `91de33be` (`wp-config.php`, `mammart_T2_510_products.sql`) | **Đã ghi chú trong SQL patch & báo cáo** |

### Kết luận tổng quan Tuần 3 (`T3-KH`)
- Nền tích hợp Tuần 2 đã dựng lại, cấu hình và thử Backup/Restore thành công trên `mammart_db`; luồng lõi `AL + KH + YL + NL + LI` hoạt động khớp nhau trên các ca đã kiểm.
- **Trạng thái nghiệm thu hệ thống toàn luồng:** **Chưa đạt toàn luồng E2E** ở mốc Tuần 2 vì 2 module `T2-LO` và `T2-PH` mới ở dạng sandbox độc lập (lỗi `BUG-T3KH-04`) và chưa đồng bộ meta tuổi lên toàn bộ 510 SP (`BUG-T3KH-05`), đúng nguyên tắc Tuần 3 bàn giao cho Leader tổng kết.

# Báo cáo sửa lỗi AL — T4

## D-08 — Nhãn tổng tiền trong giỏ

- **Tệp:** `wp-content/themes/mammart-ui/inc/vi-strings.php`, `functions.php`.
- **Thay đổi:** `Subtotal` giữ là “Tạm tính”; `Estimated total` là “Tổng cộng (tạm tính)”; `Total` giữ “Thành tiền”. PHP gettext và locale data của WooCommerce Blocks dùng cùng bản dịch.
- **Kiểm tra:** Thêm một sản phẩm vào giỏ trên trình duyệt: “Tạm tính” là 209.000 ₫, “Tổng cộng (tạm tính)” là 239.000 ₫. Mini-cart hiển thị “Giỏ hàng của bạn (1 sản phẩm)”, chú thích “Sản phẩm trong giỏ” và câu phí giao hàng/giảm giá tiếng Việt. Đã xóa sản phẩm thử khỏi giỏ.
- **Kết quả:** Nhãn giỏ và mini-cart khác nhau. Chưa xác nhận trực quan nhãn checkout “Thành tiền” vì checkout chuyển khách chưa đăng nhập về trang tài khoản; bản dịch `Total` vẫn được giữ trong code.

## D-02 — Việt hóa giao diện WooCommerce

- **Tệp:** `functions.php`, `inc/vi-strings.php`, `assets/product-page.js`, `templates/404.html`, `templates/product-search-results.html`, `templates/single-product.html`.
- **Thay đổi:** Bổ sung bản dịch PHP và locale data JS; hỗ trợ số ít/số nhiều cho danh mục và thẻ; dịch tìm kiếm, mini-cart, tài khoản, quên mật khẩu, thông tin sản phẩm và nhãn truy cập. Mẫu 404/tìm kiếm được ghi đè bằng block template; mẫu sản phẩm bỏ đánh giá và thay tiền tố SKU/danh mục/thẻ. Bộ lọc privacy giữ nguyên liên kết chính sách. Tiêu đề `Order #%s` chỉ đổi tại endpoint xem đơn. JavaScript đặt thông báo giới hạn số lượng bằng tiếng Việt.
- **Kiểm tra:** Đã xem trang tìm kiếm không kết quả, 404, tài khoản/đăng ký, quên mật khẩu, giỏ và trang sản phẩm. Liên kết chính sách bảo mật còn hoạt động; nhãn “Hiện mật khẩu” và nhãn số lượng giỏ được bản địa hóa. Tab/khối đánh giá không còn trong chi tiết sản phẩm.
- **Chưa xác nhận:** Chưa có đơn hàng gắn với phiên kiểm thử để mở endpoint `view-order`.

## D-03 — Khớp wireframe 6.1–6.3

- **Tệp:** `functions.php`, `style.css`, `assets/product-page.js`, `templates/404.html`.
- **Thay đổi:** Thẻ tuổi đọc metadata sản phẩm mà không phụ thuộc trực tiếp vào hàm plugin YL; lọc thương hiệu ưu tiên taxonomy và dùng chỉ mục mô tả ngắn khi taxonomy chưa có dữ liệu; thẻ hết hàng, trạng thái lựa chọn biến thể, thông báo thêm giỏ, gợi ý danh mục ở 404 và giao diện bảng mô tả được bổ sung.
- **Kiểm tra:** Thẻ sản phẩm ở cửa hàng với bộ lọc tuổi hiển thị chip “Từ 24 tháng” và “Từ 0 tháng”; lọc thương hiệu được kiểm tra cùng giá/tồn kho/thứ tự sắp xếp; thông báo thêm giỏ có “Xem giỏ hàng” và liên kết tiếp tục mua sắm; 404 có sáu gợi ý danh mục và nút về trang chủ. Bảng mô tả được chụp trực tiếp ở desktop và mobile.
- **Chưa xác nhận:** Trang chủ hiện không có thẻ sản phẩm với metadata tuổi phù hợp để chụp chip. Cửa hàng không có sản phẩm biến thể hoặc hết hàng phù hợp để thử dropdown biến thể và cảnh báo chưa chọn thuộc tính.

## D-09 — Cải thiện phụ

- **Tệp:** `functions.php`, `style.css`.
- **Thay đổi:** Ảnh danh mục dự phòng lần lượt dùng ảnh sản phẩm (tối đa 10 sản phẩm) rồi chữ cái đầu; nhãn “Quy cách” rỗng được bỏ qua ở mô tả ngắn và getter Store API; nhãn giảm giá dùng màu đào và chữ nâu đậm.
- **Kiểm tra:** Đã xác nhận mô tả ngắn sản phẩm không còn nhãn `Quy cách` rỗng. Ảnh danh mục dự phòng và màu sắc cần xem lại trên giao diện desktop/mobile.

## D-04 — Cải thiện giỏ hàng

- **Tệp:** `functions.php`, `style.css`, `assets/cart-page.js`.
- **Thay đổi:** SKU hiển thị dưới từng sản phẩm trong giỏ shortcode và được đọc từ trường `sku` của Store API trong Cart Block. Phí giao hàng và coupon bị ẩn/chặn tính tại giỏ nhưng không đổi checkout. Có liên kết “Tiếp tục mua sắm”; nhập số lượng 0 rồi rời ô hoặc nhấn Enter sẽ kích hoạt xóa sản phẩm. Khung nhắc đăng nhập chỉ xuất hiện với khách có giỏ hàng.
- **Kiểm tra:** Trên Cart Block, Store API trả SKU `MM-DEMO-KU-100` và nhãn xuất hiện dưới tên hàng; đặt số lượng thành 0 rồi phát sinh `change` đã xóa dòng. Đã kiểm tra trạng thái giỏ rỗng (không còn nhắc đăng nhập), giỏ có hàng (có nhắc đăng nhập), liên kết “Tiếp tục mua sắm”, và giao diện chỉ còn tổng tiền sau khi block tải xong.
- **Giới hạn:** Checkout có đăng nhập và giỏ shortcode cổ điển chưa được xác nhận trực quan; ảnh kiểm thử được liệt kê ở mục minh chứng.

## D-05 — Bố cục lọc và tài khoản trên mobile

- **Tệp:** `functions.php`, `style.css`, `assets/filter-drawer.js`.
- **Thay đổi:** Bộ lọc cửa hàng được đặt trong ngăn kéo mở/đóng chỉ hiện ở màn hình rộng tối đa 768px; các tham số thương hiệu, tuổi, hồ sơ bé, khoảng giá, tồn kho và sắp xếp vẫn được giữ khi gửi biểu mẫu. Menu tài khoản đổi thành hàng pill cuộn ngang trên mobile.
- **Kiểm tra:** Ở viewport 390px, drawer ban đầu đóng, nút cập nhật `aria-expanded` và mở drawer. Gửi thử đủ `mm_brand`, `mm_age`, `mm_child`, giá tối thiểu/tối đa, tồn kho và `orderby` đều giữ lại. Tài khoản đăng nhập có đủ 8 mục; menu mobile cuộn ngang qua các vị trí đầu, giữa và cuối danh sách, trang không tràn ngang.

## Ảnh minh chứng kiểm thử sau sửa lỗi

Ảnh chụp sau sửa nằm riêng trong `evidence/after-fix/`; ảnh cũ không bị đổi tên hay ghi đè. Kích thước desktop là 1366×900, mobile là 390×844 (D-05 chỉ chụp mobile).

### D-08 — Giỏ một sản phẩm

![D-08 desktop: Tạm tính và Tổng cộng (tạm tính)](evidence/after-fix/d08-cart-labels-single-item-desktop.png)
![D-08 mobile: giỏ một sản phẩm](evidence/after-fix/d08-cart-labels-single-item-mobile.png)
![D-08 mobile toàn trang: thấy cả Tạm tính và Tổng cộng (tạm tính)](evidence/after-fix/d08-cart-labels-fullpage-mobile.png)

### D-02 — Việt hóa giao diện

![D-02 desktop: tìm kiếm không có kết quả](evidence/after-fix/d02-search-empty-desktop.png)
![D-02 mobile: tìm kiếm không có kết quả](evidence/after-fix/d02-search-empty-mobile.png)
![D-02 desktop: trang 404](evidence/after-fix/d02-404-desktop.png)
![D-02 mobile: trang 404](evidence/after-fix/d02-404-mobile.png)
![D-02 desktop: mini-cart](evidence/after-fix/d02-mini-cart-desktop.png)
![D-02 mobile: mini-cart](evidence/after-fix/d02-mini-cart-mobile.png)
![D-02 desktop: tài khoản](evidence/after-fix/d02-account-desktop.png)
![D-02 mobile: tài khoản](evidence/after-fix/d02-account-mobile.png)
![D-02 desktop: quên mật khẩu](evidence/after-fix/d02-lost-password-desktop.png)
![D-02 mobile: quên mật khẩu](evidence/after-fix/d02-lost-password-mobile.png)
![D-02 desktop: SKU, danh mục và thẻ sản phẩm](evidence/after-fix/d02-product-meta-desktop.png)
![D-02 mobile: chi tiết sản phẩm](evidence/after-fix/d02-product-meta-mobile.png)

### D-03 — Sản phẩm và bộ lọc

![D-03 desktop: trang chủ và nhóm tuổi](evidence/after-fix/d03-home-age-chip-desktop.png)
![D-03 mobile: trang chủ và nhóm tuổi](evidence/after-fix/d03-home-age-chip-mobile.png)
![D-03 desktop: cửa hàng, bộ lọc và thẻ sản phẩm](evidence/after-fix/d03-shop-brand-filter-desktop.png)
![D-03 mobile: cửa hàng và bộ lọc](evidence/after-fix/d03-shop-brand-filter-mobile.png)
![D-03 desktop: thông báo sau khi thêm giỏ](evidence/after-fix/d03-add-cart-message-desktop.png)
![D-03 mobile: thông báo sau khi thêm giỏ](evidence/after-fix/d03-add-cart-message-mobile.png)
![D-03 desktop: trang chi tiết sản phẩm, phần đầu](evidence/after-fix/d03-description-table-desktop.png)
![D-03 mobile: trang chi tiết sản phẩm, phần đầu](evidence/after-fix/d03-description-table-mobile.png)
![D-03 desktop: chip tuổi trên thẻ sản phẩm](evidence/after-fix/d03-age-chip-filter-desktop.png)
![D-03 mobile: chip tuổi trên thẻ sản phẩm](evidence/after-fix/d03-age-chip-filter-mobile.png)
![D-03 desktop: bảng mô tả sản phẩm](evidence/after-fix/d03-description-table-focused-desktop.png)
![D-03 mobile: bảng mô tả sản phẩm](evidence/after-fix/d03-description-table-focused-mobile.png)

### D-04 — Giỏ hàng

![D-04 desktop: SKU và giỏ có sản phẩm](evidence/after-fix/d04-cart-sku-desktop.png)
![D-04 mobile: SKU và giỏ có sản phẩm](evidence/after-fix/d04-cart-sku-mobile.png)
![D-04 desktop: giỏ trống](evidence/after-fix/d04-cart-empty-desktop.png)
![D-04 mobile: giỏ trống](evidence/after-fix/d04-cart-empty-mobile.png)

### D-05 — Giao diện mobile

![D-05 mobile: ngăn kéo bộ lọc](evidence/after-fix/d05-filter-drawer-mobile.png)
![D-05 mobile: trang tài khoản khi chưa đăng nhập](evidence/after-fix/d05-account-mobile.png)
![D-05 desktop: tài khoản đã đăng nhập](evidence/after-fix/d05-account-logged-in-desktop.png)
![D-05 mobile: menu tài khoản, vị trí đầu](evidence/after-fix/d05-account-logged-in-mobile.png)
![D-05 mobile: menu tài khoản, vị trí giữa](evidence/after-fix/d05-account-logged-in-mobile-middle.png)
![D-05 mobile: menu tài khoản, vị trí cuối](evidence/after-fix/d05-account-logged-in-mobile-end.png)

### Giới hạn ảnh kiểm thử

- D-03: chip tuổi được xác nhận trên thẻ sản phẩm ở cửa hàng; trang chủ hiện không có thẻ sản phẩm với metadata tuổi phù hợp. Bảng mô tả đã được chụp riêng ở desktop và mobile.
- D-03: dữ liệu cửa hàng hiện không có sản phẩm biến thể hoặc sản phẩm hết hàng phù hợp để chụp dropdown hết hàng, trạng thái nút khóa và nhãn hết hàng.
- D-02: cần đơn hàng phù hợp để chụp endpoint xem đơn.
- Ảnh D-08 mobile toàn trang cho thấy đồng thời cả “Tạm tính” và “Tổng cộng (tạm tính)”.

## Kiểm tra kỹ thuật

- PHP lint: `functions.php` và `inc/vi-strings.php` không có lỗi cú pháp bằng PHP 8.3.37 của Laragon.
- JavaScript: `node --check assets/product-page.js`, `assets/cart-page.js` và `assets/filter-drawer.js` thành công.
- `git diff --check` thành công.
- `php Docs\T3-AL\kiem_tra_may.php`: 0 lỗi, 0 cảnh báo.
- Không sửa plugin, core, cấu hình hay dữ liệu cơ sở dữ liệu.

## Chuỗi tiếng Anh còn lại / giới hạn xác nhận

- Không thấy chuỗi tiếng Anh trong phần giao diện đã chờ tải xong ở các trang đã kiểm tra. `Vietnam` là tên quốc gia từ dữ liệu WooCommerce và được giữ nguyên theo yêu cầu.
- Trang checkout và endpoint xem đơn cần phiên đăng nhập để xác nhận trực quan; chưa thể kết luận về chuỗi hiển thị tại hai màn hình này.
- Dòng `Loading products in cart…` chỉ xuất hiện trong lúc block đang tải; sau khi tải xong, nội dung giỏ và tổng tiền hiển thị đúng.

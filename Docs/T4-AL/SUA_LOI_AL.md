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
- **Chưa xác nhận:** Không gửi yêu cầu đặt lại mật khẩu nên chưa kiểm tra email thực nhận và thông báo sau khi gửi. Không có phiên đăng nhập để mở `view-order`; chuỗi email được bổ sung qua gettext nhưng không sửa template/plugin hay dữ liệu email editor.

## D-03 — Khớp wireframe 6.1–6.3

- **Tệp:** `functions.php`, `style.css`, `assets/product-page.js`, `templates/404.html`.
- **Thay đổi:** Thẻ tuổi đọc metadata sản phẩm mà không phụ thuộc trực tiếp vào hàm plugin YL; lọc thương hiệu ưu tiên taxonomy và dùng chỉ mục mô tả ngắn khi taxonomy chưa có dữ liệu; thẻ hết hàng, trạng thái lựa chọn biến thể, thông báo thêm giỏ, gợi ý danh mục ở 404 và giao diện bảng mô tả được bổ sung.
- **Kiểm tra:** Trang sản phẩm hiển thị nhãn “Từ 24 tháng”; lọc thương hiệu được kiểm tra cùng giá/tồn kho/thứ tự sắp xếp; thông báo thêm giỏ có “Xem giỏ hàng” và liên kết tiếp tục mua sắm; 404 có sáu gợi ý danh mục và nút về trang chủ.
- **Chưa xác nhận:** Cửa hàng hiện không có sản phẩm biến thể phù hợp để thử lựa chọn hết hàng và cảnh báo chưa chọn thuộc tính. Trạng thái sản phẩm hết hàng và bố cục bảng trên điện thoại cần kiểm tra trực quan.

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
- **Kiểm tra:** Ở viewport 390px, drawer ban đầu đóng, nút cập nhật `aria-expanded` và mở drawer. Gửi thử đủ `mm_brand`, `mm_age`, `mm_child`, giá tối thiểu/tối đa, tồn kho và `orderby` đều giữ lại. Kiểu danh sách tài khoản là flex không xuống dòng, cuộn ngang; trang không tràn ngang (375px nội dung trong viewport 375px).
- **Giới hạn:** Menu tài khoản gồm các mục đăng nhập yêu cầu phiên tài khoản; chưa thể xác nhận trực quan ở trạng thái đã đăng nhập.

## Ảnh minh chứng kiểm thử sau sửa lỗi

Chụp ảnh trên Laragon, lưu vào `Docs/T4-AL/evidence/` đúng tên dưới đây để các ảnh tự hiển thị:

- D-08 — nhãn tổng tiền hai dòng trong giỏ: `d08-cart-labels.png`
  ![D-08: nhãn tiền hàng và tổng cộng trong giỏ](evidence/d08-cart-labels.png)
- D-02 — tìm kiếm, 404, tài khoản và chi tiết sản phẩm: `d02-search-account-product.png`
  ![D-02: các trang đã Việt hóa](evidence/d02-search-account-product.png)
- D-03 — thẻ tuổi, lọc thương hiệu và nút/khối sản phẩm: `d03-product-card-filters.png`
  ![D-03: thẻ sản phẩm và bộ lọc](evidence/d03-product-card-filters.png)
- D-04 — SKU, tổng giỏ và tiếp tục mua sắm: `d04-cart-desktop.png`
  ![D-04: SKU và thao tác trong giỏ](evidence/d04-cart-desktop.png)
- D-05 — drawer bộ lọc và menu tài khoản trên điện thoại: `d05-mobile-filters-account.png`
  ![D-05: bố cục mobile](evidence/d05-mobile-filters-account.png)

## Kiểm tra kỹ thuật

- PHP lint: `functions.php` và `inc/vi-strings.php` không có lỗi cú pháp bằng PHP 8.3.37 của Laragon.
- JavaScript: `node --check assets/product-page.js`, `assets/cart-page.js` và `assets/filter-drawer.js` thành công.
- `git diff --check` thành công.
- `php Docs\T3-AL\kiem_tra_may.php`: 0 lỗi, 0 cảnh báo.
- Không sửa plugin, core, cấu hình hay dữ liệu cơ sở dữ liệu.

## Chuỗi tiếng Anh còn lại / giới hạn xác nhận

- Không thấy chuỗi tiếng Anh trong phần giao diện đã chờ tải xong ở các trang đã kiểm tra. `Vietnam` là tên quốc gia từ dữ liệu WooCommerce và được giữ nguyên theo yêu cầu.
- Nội dung email đặt lại mật khẩu chưa được xác nhận thực tế; nếu email editor dùng nội dung tùy chỉnh lưu riêng, gettext của theme có thể không thay được nội dung đó. Không chỉnh plugin/email editor.
- Trang checkout và endpoint xem đơn cần phiên đăng nhập để xác nhận trực quan; chưa thể kết luận về chuỗi hiển thị tại hai màn hình này.
- Dòng `Loading products in cart…` chỉ xuất hiện trong lúc block đang tải; sau khi tải xong, nội dung giỏ và tổng tiền hiển thị đúng.

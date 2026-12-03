# T3-LI · Kiểm và sửa sau review

## Mốc mã và phạm vi

| Mốc | SHA |
| --- | --- |
| Nền Tuần 2 | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Head PR #6 của Lê Đình Liêm, `t3-li/le-dinh-liem` | `7a2c81cdf84239c18e4cc5d0c4038e1738b0a0a1` |
| Commit mã LI dùng để kiểm | `8de147fa7ba2d8bda21db261a77053a354df7592` |
| NL ở site ghép QA | `d48a9db573f03e95917933acfa0509ab86a3b55c` |
| LO ở site ghép QA | `51661c1b35bbdc297c606d9c8f55e4ea77822603` |
| KH, nguồn duy nhất của dòng CSV cho SKU QA | `e0c8e1f732dcb79945e915efc619cf4d0dbff0ef` |

Nhánh `review/t3-li-fix` tạo từ nền Tuần 2. Head PR #6 khớp giữa GitHub và object local. Diff bài gốc gồm một MU plugin LI và một tài liệu bàn giao. AL dùng theme và setup từ nền Tuần 2 ở cả hai site. Ghép NL, LO và một dòng CSV KH chỉ diễn ra ở site thử riêng. [PR #6](https://github.com/LiangKhanh/MamMart/pull/6) · [Sheet dòng 22](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A22:N22)

## Bài gốc đã làm

- Hiện hai trạng thái thanh toán và xử lý, các khoản tiền từ WooCommerce, nhận cả mã gateway `sepay` và `mammart_sepay` ở đơn đang chờ. Giữ quyền xem đơn ở WooCommerce.
- Giới hạn mã đơn trong `h1` và `<title>` ở trang chi tiết theo quyền `view_order`, mở ô mã đơn trên màn hình nhỏ và giữ thao tác Xem chi tiết. Bàn giao có Use Case, Sequence, bảng quyền và ánh xạ dữ liệu.
- Bằng chứng PR có ca owner, khách khác, guest, danh sách trống và đơn WooCommerce demo kèm coupon tạo sẵn. Tại thời điểm bàn giao chưa có ca đơn mua lại liên kết LO hoặc coupon do PH tự cấp. [Bàn giao gốc LI](../BAN-GIAO-T3-LI.md)

## Leader sửa sau review

| File | Bài gốc | Leader sửa và lý do | Kiểm lại |
| --- | --- | --- | --- |
| `wp-content/mu-plugins/mammart-account-orders.php` | Không nhận `Refunded` trong cột thanh toán. Đơn NL đã ghi nhận hoàn thủ công có thể vẫn mang Woo status `refund-pending`, nên cột xử lý tiếp tục hiện “Chờ hoàn tiền”. Trạng thái Woo `refunded` chưa có nhãn riêng. | Dùng số thực Woo ghi trong `get_total_refunded()` hoặc căn cứ hoàn thủ công của NL. Căn cứ NL gồm `Refunded`, thời điểm `_mammart_refunded_at` và số tiền `_mammart_refund_amount`. So với tổng thanh toán gồm phí giao. Dùng số lớn hơn trong hai nguồn để tránh cộng hai bản ghi của cùng khoản hoàn. Áp dụng chung cho danh sách và chi tiết, phân biệt hoàn đủ, một phần và mới chờ. Tình trạng hủy tiếp tục đứng riêng. | Đơn QA `#16` của bản gốc trên site ghép hiện “Chưa xác định / Chờ hoàn tiền” dù hàm NL đã xác nhận hoàn đủ 220.000 ₫. Bản sửa hiện “Đã hoàn tiền / Đã hoàn tiền” với cùng đơn và dữ liệu. PHP lint và `git diff --check` đạt. |
| `Docs/T3-LI/LEADER-REVIEW-FIXES.md` | Tài liệu gốc chưa có kết quả NL đã sửa, refund native hoặc đơn mua lại SKU KH. | Ghi mốc nguồn, thay đổi và bằng chứng từng lượt. | Soát riêng SHA và kết quả CLI, trình duyệt. |

Ở `d48a9db`, NL xác nhận số hoàn bằng số yêu cầu, lưu thời điểm, ghi `Refunded` và có thể giữ Woo status hiện tại. Woo lưu các dòng Refund riêng. Hook Woo khi chuyển đơn sang `refunded` có thể tự tạo bản ghi đủ tiền còn thiếu. LI hiển thị theo số tiền đã ghi nhận trong Woo hoặc NL. Việc ghi nhận trên site thử và nhãn hiển thị chưa xác nhận tiền đã chuyển qua ngân hàng.

## Các ca hoàn tiền

| Ca WooCommerce QA | Trạng thái thanh toán trên LI | Trạng thái xử lý trên LI |
| --- | --- | --- |
| `#15`, mới yêu cầu hoàn 220.000 ₫, chưa xác nhận | Chờ hoàn tiền | Chờ hoàn tiền |
| `#16`, NL ghi hoàn thủ công 220.000/220.000 ₫, có thời điểm, Woo vẫn `refund-pending` | Đã hoàn tiền | Đã hoàn tiền |
| `#17`, Woo có bản ghi hoàn 220.000/220.000 ₫ | Đã hoàn tiền | Đã hoàn tiền |
| `#19`, Woo hoàn 30.000/220.000 ₫ | Đã hoàn tiền một phần | Đã xác nhận / Chờ đóng gói |
| `#21`, đơn hủy chưa thanh toán | Chưa thanh toán | Đã hủy |
| `#22`, chỉ có cờ NL và số yêu cầu, thiếu thời điểm xác nhận | Chưa xác định | Đã xác nhận / Chờ đóng gói |
| `#23`, chuyển Woo sang `refunded` bằng workflow chuẩn và Woo tạo dòng hoàn đủ | Đã hoàn tiền | Đã hoàn tiền |
| `#30` ở nền T2 và `#36` ở site ghép, chỉ có Woo status `refunded`, tổng refund bằng 0 | Chưa xác định | Chưa xác định |

Site nền T2 dùng dữ liệu giả theo định dạng NL cho `#15` và `#16`. Site ghép gọi `mammart_cancel_workflow_order` và `mammart_record_manual_refund` thật của `d48a9db`, với thanh toán môi trường thử. Các ca Woo hoàn toàn bộ hoặc một phần dùng `WC_Order_Refund`, `refund_payment=false` và không gọi cổng thanh toán.

## Quyền, giao diện và tổng tiền

- Chromium kiểm 12 đơn trên site giữ nền Tuần 2 và 14 đơn trên site ghép, trên cả danh sách và chi tiết, ở 1280 × 720 và 390 × 844. Các nhãn trong bảng trên khớp cả hai màn hình. Mã đơn hiển thị ở 390 px, danh sách vừa khung và nút Xem chi tiết mở đúng đơn. Các ca `sepay`, `mammart_sepay` chờ chuyển khoản và COD chờ xác nhận giữ đúng nhãn.
- A và B chỉ thấy đơn của mình trong danh sách. Chủ đơn thấy mã trong `h1` và `<title>`. Hai chiều mở chéo và ID không tồn tại dùng tiêu đề chung, không hiện thông tin người mua hoặc bảng chi tiết. Guest mở danh sách, đơn có thật và ID không tồn tại đều gặp form đăng nhập, trên URL chi tiết không lộ mã trong tiêu đề. C thấy danh sách trống và mở được Cửa hàng từ liên kết.
- Với refund native, tổng danh sách dùng đúng cách Woo hiển thị tổng gốc gạch ngang và tổng còn lại. `#19` đi từ 220.000 ₫ xuống 190.000 ₫. Đơn `#29` dùng coupon Woo tạo sẵn. `WC_Order` và chi tiết cùng có tiền hàng 400.000 ₫, giảm 15.000 ₫, giao hàng 20.000 ₫, tổng 405.000 ₫. Ca coupon xác minh LI đọc số WooCommerce. Luồng cấp coupon PH chưa chạy.

## Lượt ghép đơn mua lại KH

Nạp đúng dòng `MM-DEMO-KU-100` từ CSV KH `e0c8e1f7`, giá 45.000 ₫, tồn khởi tạo 100 và `_recurring_eligible=1`. Tạo kế hoạch `#31` trong QA cho tài khoản B. Đơn đầu `#33` đi qua giỏ, `WC_Checkout`, SePay mock và hoàn thành để LO mở kỳ `#34`. B chủ động tạo đơn mua lại `#35` qua giỏ và `WC_Checkout`. Woo Order lưu role `reorder` và adapter LO ghi `is_first_order=false`. Ca thử bắt đầu từ kế hoạch được tạo sẵn bằng API LO.

LI mở đúng đơn `#35` từ danh sách của B ở hai khung nhìn. Cả hai màn hình hiện “Chưa thanh toán / Chờ thanh toán”. Chi tiết ghi đúng khăn ướt của KH, số lượng 1, tiền hàng 45.000 ₫, giảm 0 ₫, giao hàng 20.000 ₫ và tổng 65.000 ₫. Các giá trị này khớp `WC_Order`. Bước checkout dùng API Woo trong ngữ cảnh B, bước xem đơn chạy qua trình duyệt. Khách tự tạo kế hoạch KH qua UI chưa được kiểm.

## Kết luận merge

Trong phạm vi LI đã kiểm, bản sửa đủ để review và hợp nhất. Có thể nghiệm thu riêng quyền, bố cục, hiển thị số tiền và hoàn tiền đã ghi nhận. Các ca còn mở của nghiệm thu toàn hệ thống gồm PH tự cấp coupon, khách tự tạo kế hoạch cho SKU KH, hoàn qua cổng thật và bản ghép AL mới nhất. Hai lượt kiểm checkout trong QA dùng API Woo và SePay mock. Việc xác nhận điều kiện vận hành cuối thuộc bản tích hợp chung.

Bằng chứng local nằm trong `.qa-t3-li-fix/review` và `.qa-t3-li-fix/joined`. Hai tệp `original-wc-order.json` và `fixed-wc-order.json` đối chiếu cùng đầu vào. `browser-results.json` giữ kết quả trình duyệt, `file_sha256` đối chiếu file MU plugin trên site với worktree. Hai site dùng MariaDB loopback và email/HTTP ngoài bị chặn. Chưa thử với người dùng thật.

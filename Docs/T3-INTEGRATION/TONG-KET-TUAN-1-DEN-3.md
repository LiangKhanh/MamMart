# Mầm Mart · Tổng kết Tuần 1–3 và đầu vào Tuần 4

## Tuần 1 · Chốt nghiệp vụ và thiết kế

Nhóm chọn WordPress/WooCommerce cho cửa hàng mẹ và bé. Khách chọn biến thể, giữ giỏ qua đăng nhập, dùng COD hoặc SePay và trả phí giao 20.000 ₫ tại TP.HCM, 30.000 ₫ ở các tỉnh thành khác. Nhóm tách mốc đặt đơn, nhận tiền và giao hàng. Chủ đơn được xem đơn và hủy trước khi đóng gói. Đơn SePay chưa trả hết hạn sau 24 giờ. Lọc theo tuổi dùng hồ sơ bé, nhắc mua cần khách tự xác nhận và đồng ý nhận ưu đãi được hỏi riêng.

Ái Linh thiết kế hành trình mua, Ngọc Lan phụ trách đơn và thanh toán, Liêm thiết kế xem đơn. Khánh dựng nền và danh mục, Yến Linh thiết kế hồ sơ và lọc tuổi, Long thiết kế nhắc mua, Phúc thiết kế ưu đãi theo tuổi. [Bàn giao và quyết định nhóm](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.byqolfytatm9) · [Phân công Tuần 1](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A2:N8)

## Tuần 2 · Triển khai trên nền chung

PR #5 ghép giao diện và giỏ, checkout COD/SePay mô phỏng, trạng thái đơn và tồn kho, hồ sơ bé và lọc theo nhãn mẫu, cùng trang xem đơn kiểm quyền. Danh mục KH có CSV 510 SKU. Long thử kế hoạch, ngày nhắc và sự kiện đơn bằng dữ liệu và đồng hồ giả. Phúc thử điều kiện, mã ưu đãi và email bằng hồ sơ/đơn giả. Cả hai module ở mức thử độc lập với luồng WooCommerce. [PR #5](https://github.com/LiangKhanh/MamMart/pull/5) · [Phân công Tuần 2](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A9:N15)

## Tuần 3 · Các luồng có thể demo

Trên cùng bản ghép WooCommerce/MariaDB với dữ liệu sạch, nhóm đã kiểm giỏ → đăng nhập → checkout COD/SePay mô phỏng → xem đúng đơn ở desktop và 390 px. Ca kiểm bao gồm tiền, tồn, hủy/hoàn và quyền xem. Với `MM-DEMO-KU-100`, khách thử tự tạo kế hoạch #626, đặt đơn đầu #628, nhận nhắc T−2 mô phỏng rồi tự đặt và mở đơn mua lại #630.

Có thể demo nhập và lọc nhãn tuổi, cùng PH đọc tiền giảm từ coupon WooCommerce tạo sẵn. Nâng schema hồ sơ và duyệt DOB đồng thời đã được kiểm trên MariaDB thử. Bộ ERD, Class, từ điển và truy vết có phần LI đã được bổ sung. [Báo cáo kiểm chung](LEADER-INTEGRATION-REPORT.md) · [Các sửa đổi sau review](TONG-HOP-SUA-LOI-TUAN-3.md)

## Tuần 4 · Thứ tự ưu tiên kiểm

Dùng bản từ PR #11 trên `main` làm nền chung. Các thành viên kiểm theo phân công của mình trên cùng bản, không chờ đầu ra mới trong Tuần 4. Ghi kết quả và bằng chứng từng ca, chuyển lỗi mới cho leader. [PR #11](https://github.com/LiangKhanh/MamMart/pull/11) · [Phân công Tuần 4, dòng 23–29](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A23:N29)

1. Dựng lại bằng dữ liệu sạch của KH. Ưu tiên giỏ, tiền, tồn, trạng thái và quyền xem đơn (AL/NL/LI).
2. Kiểm vòng nhắc mua, ngày tính kỳ và ca ngoại lệ bằng thời gian mô phỏng có ghi nhãn (LO/NL/LI).
3. Kiểm quyền hồ sơ, lọc tuổi và đối chiếu ngày/consent mà PH đọc. Cập nhật mô hình và truy vết theo cùng bản (YL/PH/LI).

**Chưa nghiệm thu.** PH vẫn chỉ đọc. Chính sách YL–PH về ngày sinh 29–31 và dữ liệu DOB/consent, cùng việc tự cấp coupon và quản lý lượt mã, còn chờ chốt. AL chưa thử với người dùng thật. p95 theo NFR-001 chưa xác nhận. [Kịch bản thử với người dùng AL](AL-USER-TEST-SCRIPT.md)

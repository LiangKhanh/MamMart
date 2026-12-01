# T3-PH — bảng điều kiện cập nhật

Candidate base: `bf4e8c0`; chưa có manifest được leader chốt ngày 16/11.
Không coi ngày merge 24/11 là bằng chứng chốt đầu vào. Sáu quyết định NL ngày
18/11 đã có trong Tổng chốt, nhưng cần leader xác nhận phạm vi áp dụng cho T3.

| Điều kiện | Quyết định của bản này | Bằng chứng kiểm |
|---|---|---|
| Không có consent hiện tại | NO_CONSENT, không tạo quyền lợi mới | I03, I30 |
| Chỉ đồng ý lưu DOB | Không suy ra opt-in marketing | Adapter YL, I03 |
| Không có đồng ý lưu DOB | NO_DOB_CONSENT | I08 |
| Sai chủ/khách chưa đăng nhập | WRONG_OWNER | I02, I17, I22 |
| DOB thiếu/sai/tương lai | INVALID_DOB | I08 |
| Trước mốc 6 tháng | NOT_DUE | I07 |
| Đúng mốc thông thường, đủ nguồn thời gian | ELIGIBLE ở bước tính; chưa có nghĩa được phát coupon thật | I07 |
| 29/30/31 thiếu ngày tháng đích | PENDING_POLICY; không dùng quy tắc YL để tự cấp | I09, source-contract.json |
| Timezone nguồn hoặc timestamp thiếu | PENDING_POLICY/BLOCKED, không đoán GMT+7 từ constant YL | I11 |
| Đăng ký/opt-in muộn | PENDING_POLICY mặc định; next-day/max-anchor chỉ là trial trong test | I10 |
| Ngày cấp thử sang tháng kế | OUTSIDE_CAMPAIGN_MONTH, không cấp bù | I10 |
| Chưa có bộ phiên bản/whitelist/min/cap/usage được duyệt | PENDING_POLICY; không áp giảm thật | I14 |
| SKU thực phẩm, kể cả nhầm whitelist | Không đủ điều kiện theo taxonomy loại trừ đã cấu hình thử | I13 |
| SKU/variation không được liệt kê | Không kế thừa eligibility từ cha | I12, I33 |
| Variable parent | BLOCKED: phải chọn variation cụ thể | I33 |
| Đã có issue cùng campaign+baby | Cùng quyền lợi, không dùng DOB làm khóa mới | I18, I24, I32 |
| DOB sửa trước cấp | Đọc DOB hiện tại của YL; nếu yêu cầu approved thì kiểm ngày đã duyệt khớp nguồn | I05, I06 |
| DOB sửa sau cấp | Không cấp lại/không đổi hạn; báo PENDING_POLICY về hạn cũ | I20 |
| DOB đổi trong lúc phục hồi coupon mồ côi | Cách ly để xử lý, không thay code | I31 |
| Opt-out sau cấp | Giữ quyền lợi cũ; không gửi lại; identity check không đòi consent để dùng mã cũ | I17, I21 |
| Email lỗi | Chỉ FakeMailer, retry cùng code, kiểm consent mới nhất | I21 |
| Chưa đến giờ cấp/hết hạn exclusive | NOT_YET_ISSUED/EXPIRED | I17 |
| Có mã khác hoặc nhiều mã | ONE_COUPON_PER_ORDER qua API validation, chưa hook checkout | I17 |
| Hủy, chờ hoàn, hoàn một phần/toàn bộ | Chỉ đọc; usage PENDING_POLICY; không ghi đơn/tồn/lượt | I23 |

Các cờ `*_confirmed=true` trong `tests/t3/support.php` chỉ thuộc cấu hình
SIMULATION ONLY. Không sao chép chúng vào cấu hình vận hành.

Nguồn nghiệp vụ: sheet Phân công dòng 19; Tổng chốt và bàn giao 10/11 trong
https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit

Nguồn task:
https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A19:N19

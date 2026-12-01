> Cập nhật bàn giao 01/12/2026: xem [T3-QA-UPDATE.md](T3-QA-UPDATE.md)
> và [T3-QA-MANUAL.md](T3-QA-MANUAL.md) cho bằng chứng QA mới hơn.
> Nội dung triển khai ban đầu bên dưới giữ như lịch sử, không phải tổng kết QA mới nhất.
> Bản này bàn giao review một phần; chưa nghiệm thu toàn luồng hoặc duyệt chính sách.

# T3-PH — bàn giao triển khai một phần

## Nơi dựng và giới hạn Git

Repository gốc ở thư mục OneDrive người dùng đã cung cấp. Đọc được source và ref
branch feat/T3-PH-marketing-integration tại bf4e8c0. Native git status báo
`Permission denied`; không xác nhận working tree clean.

Phiên này chỉ có quyền ghi tại D:\T2-PH và các root được cấp. Vì vậy plugin được
copy riêng và triển khai tại `D:\T2-PH\wp-content\plugins\mammart-marketing`.
Không ghi vào repository OneDrive; không chuyển branch/reset/merge/commit/push.
Không sửa YL/NL/KH/LI hoặc core. T3-CHANGES ghi khác biệt với bản PH đọc ban đầu.

## Phần đã làm

Adapter YL hiện tại, chuẩn hóa DOB/consent/owner; Woo product/cart/order/coupon
reader; policy và eligibility; kho PH riêng có UNIQUE + advisory lock (chưa cài
schema); orchestration reserve/create/link/recover; validation API; retry FakeMailer;
inspector admin chỉ đọc; test T3 và hồi quy T2; bảng điều kiện/thiết kế/ma trận.

## Phân biệt thật và giả

- Source YL/NL/LI thực tế đã đọc/hash; age.php YL thực sự chạy với ngày giả.
- I01–I33 dùng double của API YL/Woo, product/order/customer numeric ID đều giả.
- Concurrency/recovery dùng kho JSON giả; không phải test MySQL native.
- Chưa có luồng browser/checkout/database Woo thật nào được chứng nhận trong đợt này.
- T2 T30 kiểm tay cũ được giữ nguyên; inspector T3 mới phải kiểm tay riêng.
- Kết quả chi tiết: reports/t3/test-results.json, source-contract.json và verification.json.

PENDING_POLICY trong runner T3 nghĩa là assertion dừng đúng đã chạy; không có nghĩa
chính sách đã được duyệt. BLOCKED nghĩa là phép thử/đầu vào cần thiết chưa thực thi.
Không cộng các tập này thành “toàn bộ T3 PASS”.

## BLOCKED và bằng chứng

| Mã | Vướng | Bằng chứng |
|---|---|---|
| B01 | Bộ phiên bản chốt 16/11 | Sheet Phân công hàng 19 yêu cầu; Tổng kết T2 chưa có kết luận; PR5 merge 24/11 VN; bộ KH ea162383 ngày 20/11 |
| B02 | Native runtime qua công cụ | TCP 8080/3307/3306 bị WinError 10013; không suy ra Apache/MySQL đang tắt |
| B03 | MySQL schema/race/recovery | WpIssueStore chưa cài bảng/chạy thật; chỉ I24 dùng flock JSON |
| B04 | SKU/giá/ngưỡng/cap/sale/tax/rounding | config/integration.php để trống/chưa xác nhận; không lấy cờ recurring làm marketing |
| B05 | Ngày 29–31/muộn/bật lại consent/hạn sau đổi DOB | PH giữ PENDING_POLICY; YL age.php có quy tắc khác, đã đối chiếu thực thi |
| B06 | Lượt coupon khi hủy/hoàn | Chưa có bảng giữ/trừ/trả lượt; Woo tự quản ở một số trạng thái; PH chưa can thiệp |
| B07 | Checkout Classic/Block, HPOS, hai phiên khách, màn hình LI | Adapter chưa chạy web thật; native validation callbacks chưa đăng ký/triển khai hoàn chỉnh |
| B08 | Email | Không có quyết định/provider; chỉ FakeMailer, không gửi thật |
| B09 | YL version/event | Không có dob_version/BabyDobApproved native; fingerprint chỉ so trạng thái hiện tại, không thay lịch sử duyệt |

Sáu quyết định NL ngày 18/11 có trong Tổng chốt, ưu tiên hơn README NL cũ ghi
“giả định”. Chưa có bằng chứng chúng được duyệt làm ngoại lệ đầu vào 16/11.

Nguồn: https://github.com/LiangKhanh/MamMart/pull/5 và Google Docs Tổng chốt
được liên kết trong T3-CONDITIONS.md. Bản nền thiếu bốn reports T2; bản dựng này
tái tạo chúng bằng thực thi hồi quy, không gán lại timestamp của bằng chứng cũ.

## Thử tại máy người dùng sau khi chép PH

1. Trong terminal repository gốc, tự kiểm `git status --short --branch` và
   `git rev-parse --short HEAD`. Nếu có thay đổi PH mới, đối chiếu trước khi chép.
2. Giữ một bản backup plugin PH hiện tại ngoài repository. Chép plugin dựng mới
   vào đúng thư mục PH, không dùng robocopy /MIR hoặc chép toàn bộ repository.
3. Chạy T2/T3 theo README; kiểm counts và limitations, không chỉ exit code.
4. Website QA riêng đã có Woo/YL: bật plugin PH, vào Tools → Mầm Mart T3 — chỉ đọc.
   Chuẩn bị ID hai khách, hai bé, SKU gear/food/variation và đơn QA thuộc từng khách.
5. Admin GET/POST nonce đúng đọc được; thiếu/sai nonce phải bị 403 trước đọc dữ liệu.
   Subscriber/chưa đăng nhập không được xem; lưu ảnh và kết quả Network.
6. Đọc đúng chủ và thử customer A + order/baby B: WRONG_OWNER. Đối chiếu giá,
   subtotal-before/total-after-discount, ship, giảm, tổng với Woo admin/LI.
7. Giữ allow_coupon_writes=false và mode integration-readonly. Không cài schema,
   định nghĩa interlock hay mở checkout/email thật chỉ để hết BLOCKED.

## Hạn chế cần nói khi nộp

Chưa hoàn thành toàn luồng T3: thiếu đầu vào được duyệt và môi trường kiểm thật.
Native cap/minimum, checkout callbacks và bảng lượt dùng còn bị chặn; writer chưa
thể mở trong bản này. Không tự triển khai production. Không có email/payment thật.
Không chờ code mới cùng tuần của thành viên khác để ghi nhận các lỗi này.

## Kết quả thực thi của bản dựng

- PHP 8.0.30: 29 file php -l không lỗi.
- T2: 29 PASS, 0 FAIL, 1 BLOCKED (T30 CLI). Biên bản T30 cũ giữ riêng, không chạy lại web.
- T3: 26 PASS, 0 FAIL, 7 PENDING_POLICY, 4 BLOCKED; I01–I33 là contract/double.
- 5 guard T2 + 5 guard T3: chạy stub, không phải trình duyệt.
- Source contract: 5 tệp đúng dấu hiệu API/schema; 1 ca gọi hàm tuổi YL thật với ngày giả, đều đạt phạm vi nêu trong JSON.
- Demo T2: giảm 60000, shipping 20000, tổng 480000 VND.
- Không có native WordPress/MySQL/checkout PASS. Mọi dữ liệu phát sinh là giả.
- reports/t3/environment.json giữ lỗi Git/TCP thực tế; verification.json lưu lệnh kiểm, output và exit code.

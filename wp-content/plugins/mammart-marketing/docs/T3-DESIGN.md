# T3-PH — thiết kế phần PH

## Phân lớp

- T2 `MarketingService`, FakeRepository/FakeClock/FakeMailer và fixture giữ nguyên.
- `Integration/Contracts.php`: ProfileSource, ProductSource, CouponPort, IssueStore.
- `YlProfileAdapter`: mm_cp_children, mm_cp_marketing_granted,
  mm_cp_get_marketing_audience và mm_cp_last_request. Chỉ đọc, không ghi bảng YL.
- `Eligibility`/`Policy`: kiểm DOB, consent, mốc và readiness; không gọi Woo.
- `WooProductAdapter`/`WooCartAdapter`/`WooOrderAdapter`: đọc API server/CRUD;
  không viết SQL vào đơn, sản phẩm hoặc tồn kho.
- `CouponService`: khóa cấp, lưu reservation, phục hồi, gửi lại bằng FakeMailer.
- `WooCouponAdapter`: reader và writer ngủ; `CouponValidation`: API kiểm riêng,
  chưa gắn checkout. Không đăng ký các callback live từ plugin entry.
- `ReadOnlyPage`: manage_options + nonce tại load hook trước output; escape HTML.

## Chuẩn hóa dữ liệu YL

`baby_id` là integer `child_id`; `customer_id` là WordPress user ID, không dùng email
thay quyền sở hữu. API audience là tập đang opt-in; quyền lợi cũ đọc từ kho issue,
không xóa vì bé biến mất khỏi audience sau opt-out.

YL không có dob_version hoặc BabyDobApproved hook thật. PH dùng
`source_revision=CURRENT_DOB:YYYY-MM-DD` để so snapshot, KHÔNG gọi đây là version
đơn điệu. `approval_request_id` chỉ có khi yêu cầu mới nhất được duyệt và khớp ngày
hiện tại. Pending/rejected không thay DOB/fingerprint. Bản nhập đầu dùng ngày đã
được YL chấp nhận; không giả vờ có quy trình admin duyệt lần nhập đầu.

Giới hạn: không chứng minh lịch sử A→B→A giữa hai lần đọc; không bắt sự kiện tức
thì; YL chưa cung cấp snapshot/transaction dùng chung để khóa DOB/consent xuyên
quá trình cấp. Trước lúc phát hành vẫn đọc lại consent; không tuyên bố giao dịch
nguyên tử giữa hai module. Không sửa YL để bổ sung version hoặc hook.

## Kho quyền lợi và phục hồi

`WpIssueStore::schema()` trả DDL hai bảng riêng, không tự thực thi:

| Bảng | Trường chính |
|---|---|
| `{prefix}mm_ph_issues` | campaign_id + baby_id là PRIMARY KEY; issue_key và code UNIQUE; customer_id, source_revision, birth_date, coupon_id, issued_at, expires_at_exclusive, state |
| `{prefix}mm_ph_audit` | audit_id, action, data_json tối thiểu có thời điểm UTC |

Timestamp PH là Unix epoch; ngày nguồn YL cần timezone đã xác nhận. Không dùng
`dob_version` trong khóa quyền lợi. `GET_LOCK` theo campaign+baby + UNIQUE là hai
lớp bảo vệ; phải kiểm thật trên MySQL/MariaDB trước khi bật. Không tự cài schema
hoặc thay engine của bảng khác. Database phải cho phép advisory lock và autocommit
đúng; chưa có test mất điện/HA/nhiều DB server.

Luồng: policy → khóa → đọc issue/nguồn → eligibility/consent → lưu RESERVED với
code ngẫu nhiên cố định → ensure WC coupon theo code + metadata → attach ISSUED.
Không rollback reservation sau khi Woo đã lưu. Retry tìm lại code và kiểm owner,
campaign, baby, revision, hạn, kiểu percent 15. Xung đột metadata: cách ly, không
tự sửa hoặc tạo mã thay thế. Issue đã ISSUED không đổi theo DOB mới.

`SimulationIssueStore` dùng flock/JSON và `SimulationCouponPort` dùng một kho giả
khác để test lỗi giữa hai lần lưu. Đây không phải bằng chứng MySQL/WordPress đã
chống race/crash. Trường hợp đã ISSUED mà coupon bị xóa ngoài PH cần đối soát,
không tự phát hành lại.

## Coupon và tiền

Writer có nhiều chốt: policy đủ, allow_coupon_writes, mode local-enabled, runtime
local, interlock và callback checkout đã triển khai/đăng ký. Bản này chưa có các
callback native `wooValid`/`wooProductValid`, nên không thể mở writer chỉ bằng đổi
config/constant. Mã tạo qua WC_Coupon được chuẩn bị nhưng CHƯA nghiệm thu.

Native cap VND và ngưỡng theo tiền hàng hợp lệ chưa triển khai; writer từ chối khi
cần chúng. Không dùng `maximum_amount` của Woo làm cap tiền giảm. Preview thử
tính giá từ WooProductAdapter, loại food trước whitelist, không giảm ship, không
ghi giỏ. Giá lẻ VND chưa hỗ trợ được báo PENDING_POLICY. Chính sách thử hiện dùng
NO_TAX/CURRENT_WOO_PRICE/HALF_UP_VND; không phải quyết định nhóm.

Mỗi variation cần SKU được duyệt riêng; taxonomy cha chỉ mô tả loại hàng. Chặn
variable parent để tránh vô tình cấp phạm vi cho mọi variation.

## Đơn, LI và email

WooOrderAdapter đọc WC_Order, coupon items, trước/sau giảm, ship, tổng, meta tiền
NL; không suy Paid từ Processing/Confirmed. Thiết kế dùng CRUD phù hợp HPOS,
chưa kiểm runtime HPOS. Sự kiện NL chỉ quan sát, không tăng/hoàn usage_count hoặc
đổi tồn/trạng thái. Callback native Woo vẫn thuộc Woo, PH chưa hook can thiệp.

Không có outbox/email provider thật trong bản này. Retry thử chỉ nhận FakeMailer,
dùng code persisted và consent hiện tại. Cần policy/provider/outbox được duyệt
ở bước mở gửi thật; không tuyên bố đã triển khai gửi nền bền vững.

## Bảo mật và phạm vi

Chỉ thêm lớp/màn hình trong PH. Không tự bật checkout/cron, không chạy migration,
không gọi wp_mail, không seed đơn. Audit whitelist field, bỏ tên/email/phone/code
từ payload chia sẻ. ID/SKU trên inspector chỉ dành dữ liệu QA giả. T2/T3 stub
guard không thay thế phép thử trình duyệt thật của inspector mới.

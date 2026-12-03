# T3-PH — ma trận đầu ra dòng 19

| Tiêu chí | Code/tài liệu | Bằng chứng | Trạng thái thực tế |
|---|---|---|---|
| Nối hồ sơ DOB/consent T2-YL | YlProfileAdapter; ReadOnlyPage | I01–I11, I29; source-contract.json | Adapter có; source contract đã kiểm; live DB BLOCKED |
| SKU/giá/variation KH | WooProductAdapter; PricingPreview | I12–I16, I33 | Test double; 510 SKU/cờ chính thức chưa được duyệt để áp giảm |
| Coupon không cấp trùng | CouponService; IssueStores; WooCouponAdapter | I18/I19/I24/I31/I32 | Hai process JSON đã chạy; MySQL/Woo thật BLOCKED |
| Đúng tài khoản/consent | YL source, CouponValidation | I02/I03/I17/I21/I30 | Contract assertions đã chạy; checkout chưa gắn |
| Không giảm sai/giá/ship đúng | Product source + PricingPreview | I13/I15/I16 | Preview 480000; không đổi cart/ship thật |
| Ngày biên/muộn/sửa DOB/opt-out | Eligibility, CouponService | I05–I11/I20/I21/I29/I31 | Nhánh đủ thông tin được thử; nhánh chính sách PENDING_POLICY |
| Đọc đơn/coupon/giảm/ship/tiền LI-NL | WooOrderAdapter | I22/I23; source contract NL/LI | CRUD adapter có; không sửa NL/LI; live/HPOS BLOCKED |
| Hủy/hoàn và lượt dùng | observeEvent | I23 | Quan sát, PENDING_POLICY; không tự tăng/hoàn lượt |
| Log + ca thử | tests/t3, reports/t3 | test-results.json/md, audit-log.json, verification.json | Phân loại PASS/FAIL/BLOCKED/PENDING_POLICY và execution scope |
| Code sửa và truy vết | T3-CHANGES.md/json | Hash trước/sau, bản nguồn không đổi | Chỉ PH; bản dựng riêng ở D do quyền OneDrive |
| Bảng điều kiện/thiết kế cập nhật | T3-CONDITIONS.md, T3-DESIGN.md | Tài liệu hiện tại | Đã có |
| Đầu vào chốt 16/11 | T3-HANDOFF.md | Sheet Tổng kết trống; PR5 merge sau mốc | BLOCKED, không tự nhận được duyệt |

Đầu ra hiện là **T3 triển khai một phần, an toàn để review**, không phải toàn luồng
đã đạt. Nộp kèm lỗi nguồn/phụ thuộc, không yêu cầu thành viên khác giao bản T3 mới.

# T3-AL — Điểm nối sau khi ghép (cập nhật từ Docs/T2-AL/DIEM_NOI.md)

Nền ghép: `main` tại merge PR #5 (`bf4e8c0d`, "Tích hợp Mầm Mart Tuần 2"). Không dùng nhánh Tuần 3 của người khác (`t3-li/…`).

| Mã | Nối với | Trạng thái sau T3-AL | Còn thiếu / chủ |
|---|---|---|---|
| N-01 | T2-NL checkout | Đã ghép và chạy thật: giỏ → đăng nhập → thanh toán → đặt COD/SePay mô phỏng → trang thành công. Phí 20.000 (HCM) / 30.000 (tỉnh khác) đúng **sau khi cấu hình theo README của NL**. | Bản SQL tích hợp chưa chứa vùng giao hàng và COD đang tắt (E-02, E-03). Chủ NL/KH. |
| N-02 | T2-YL Stage | Đã nối: 3 thẻ trang chủ dẫn tới `/cua-hang/?mm_age=<tháng>`; ô lọc tuổi của YL hiện trên danh mục (AL chỉ tạo kiểu). | 0/510 sản phẩm có nhãn tuổi, lọc cho kết quả rỗng nếu không gắn nhãn (E-04). Chủ KH/YL. |
| N-03 | T2-YL hồ sơ bé | Đã nối: mục "Hồ sơ bé" (`mm-children`) của YL nằm trong khung AL; tạo hồ sơ rồi lọc `?mm_child=` chạy đúng. AL bỏ mục giả `mm-baby`. | — |
| N-04 | T2-LO nhắc mua | Chưa ghép được: LO mới có bản thử độc lập (không có giao diện/endpoint trong WooCommerce). Mục "Kế hoạch nhắc mua" vẫn là giữ chỗ. | Bản tích hợp thật của LO (T3-LO). |
| N-05 | T2-PH ưu đãi | Chưa ghép được: PH mới có bản thử độc lập. Mục "Ưu đãi của tôi" vẫn là giữ chỗ; ô mã giảm giá trong giỏ/thanh toán là của WooCommerce. | Bản tích hợp thật của PH. |
| N-06 | T2-LI xem đơn | Đã ghép: danh sách đơn, chi tiết đơn, chặn khách khác xem đơn của mình chạy đúng trong khung AL. | — |
| N-07 | T2-KH dữ liệu | 510 sản phẩm hiển thị được ở danh mục/tìm kiếm/giỏ. | Danh mục demo WooCommerce còn lẫn, thuộc tính rỗng, ảnh (E-04). |

## Quy tắc ghép AL áp dụng
1. AL **không** ghi đè mục menu hay hành vi của module khác; chỉ sắp xếp, gắn nhãn và tạo kiểu. Mục chưa có module thật mới hiện "Sắp có".
2. Chuỗi tiếng Việt nằm trong theme (`inc/vi-strings.php`). Đây là nhãn giao diện; logic của NL/LI/YL giữ nguyên.
3. Lỗi của module khác chỉ **ghi ca** (Docs/T3-AL/LOI_THEO_CHU.md) và chuyển leader, không sửa thay.

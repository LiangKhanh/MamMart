# T4-NL — Tổng hợp lỗi còn lại & Điểm chờ chốt

- **Người thực hiện:** Trần Hoàng Ngọc Lan (NL)
- **Nhánh / Commit SHA:** `feature/t4-nl-kiem-chot` @ `4ef81def`
- **Ngày cập nhật:** 07/12/2026

## Bảng theo dõi lỗi & Điểm lưu ý

| Mã mục | Mô tả lỗi / vấn đề | Ca phát hiện | Ảnh hưởng | Thuộc module | Đề xuất xử lý | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `NOTE-01` | Trang mô phỏng nội bộ `Bước 3 - T2-NL` chỉ có 4 nút kịch bản cố định (đủ tiền, thiếu tiền `-10.000đ`, trùng mã GD, tiền về trễ), chưa có nút hoặc ô nhập số tiền cho trường hợp khách chuyển **dư tiền**. | `T4-A4` | Thấp (không ảnh hưởng nghiệp vụ thực tế, chỉ giới hạn công cụ test UI) | Công cụ mô phỏng SePay (`T2-NL`) | Giữ nguyên hiện trạng do quy tắc không sửa code Tuần 4; đề xuất leader bổ sung nút/ô nhập dư tiền nếu cần ở giai đoạn sau. | `Chờ leader` |

## Kết luận rà soát

- **Lỗi chức năng nghiệp vụ:** Không phát sinh (`0` lỗi trên toàn bộ `19/19` ca kiểm thử).
- **Tuân thủ phạm vi:** Giữ nguyên mã nguồn từ commit `4ef81def`, không chỉnh sửa code trong quá trình kiểm chốt.
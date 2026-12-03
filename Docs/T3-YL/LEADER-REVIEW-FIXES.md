# T3-YL · Kiểm và sửa sau review

## Mốc mã và phạm vi

| Mốc | Bản đã dùng |
| --- | --- |
| Nền Tuần 2 | `bf4e8c0db5903edae87b085d7968f8df96f09afd` |
| Head PR #9, đã xác nhận từ API GitHub và `refs/pull/9/head` | `70a7042a6251f76acf8b7043bc6526b3204fb74e` |
| Bản KH đối chiếu bổ sung | `49ae1e61ab23e62cafd5626688c881bf11d5ddc9` |
| Mã PH đã nạp riêng vào runner đọc dữ liệu | `99e5c312febe724e400abe7d1d903bca81626176` |
| SHA-256 manifest của mã PHP YL và hai CSV đã kiểm sau sửa | `19db951b9fc8b366cd401d24668d531f880753a20a74af380b16385e67b5686e` |

Worktree `review/t3-yl-fix` khởi tạo từ nền Tuần 2, đã đưa nguyên diff PR #9 vào rồi sửa tại chỗ. SHA-256 nhận diện nội dung PHP và CSV đã kiểm. PH chỉ được nạp từ bản sao riêng khi chạy đối chiếu. [Sheet dòng 20](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A20:N20) · [PR #9](https://github.com/LiangKhanh/MamMart/pull/9)

### Phạm vi kiểm thử

Lệnh tạo MariaDB loopback riêng bị bước duyệt tự động từ chối do hết hạn mức. Lượt này chạy PHP thật của plugin với SQLite riêng và các hàm WordPress/WooCommerce mô phỏng. Runner ánh xạ DDL, `FOR UPDATE` và bộ `meta_query` sang thao tác thử tương ứng. Vì vậy còn chặn các ca chạy site WordPress/WooCommerce, `dbDelta` MariaDB và khóa hàng khi hai phiên admin duyệt đồng thời. Chưa thử với người dùng thật.

## Yến Linh đã làm

- Thêm CSV 214 SKU có nguồn và CSV 23 SKU chờ duyệt. Thêm nút nhập nhãn cho SKU KH đã tồn tại. Giữ bộ lọc hiện hành theo tuổi nhập tay hoặc bé thuộc tài khoản.
- Thêm `dob_version` mặc định 1, tăng khi duyệt đổi DOB và phát `mm_cp_dob_approved`. Payload `BabyDobApproved` gồm `event_id`, ID bé, ID khách, DOB và version. Điểm đọc audience thêm `dob_version` và `registered_at`.
- Mô tả PR bàn giao hai đầu việc và nêu các mục cần leader chốt. Tìm trong bảy file thay đổi chỉ có hai CSV và mã plugin. PR chưa kèm bộ mô hình tổng hợp theo dòng 20. [Mô tả và diff PR #9](https://github.com/LiangKhanh/MamMart/pull/9/files)

## Đối chiếu dữ liệu và lọc tuổi

| Nhóm SKU nền KH | Kết quả đối chiếu |
| --- | --- |
| 214 có nhãn | Cả 214 SKU khớp danh mục. Tên, URL `concung.com` và trích đoạn khớp bản dữ liệu KH tại trường đã ghi. 84 nhãn từ `Name`, 130 từ `Description`. Không có khoảng số đảo chiều hoặc thiếu cận dưới. |
| 23 chờ duyệt tay | Khớp cả 23 SKU và URL. 14 có nhiều khoảng tuổi, 8 thiếu đơn vị, 1 chỉ có “sơ sinh”. Tệp chờ duyệt không đi qua luồng nhập nhãn. |
| 273 để nguyên | Nằm ngoài hai danh sách. Nội dung nhập không gắn meta tuổi cho nhóm này. |

Hai CSV nhãn không trùng nội bộ và không giao nhau. Không có SKU lệch hoặc thiếu khi đối chiếu cả CSV 510 SKU tại nền lẫn CSV 511 SKU tại nhánh KH. SKU thêm ở KH là `MM-DEMO-KU-100`, nằm ngoài hai danh sách YL. Dump T2 có đủ 510 SKU CSV, cộng 25 SKU khác. Kết quả kiểm nguồn dựa trên trích đoạn và URL trong snapshot KH. Các trang bán hàng chưa được xác minh lại trực tiếp trong lượt này. [CSV KH tại nền](https://github.com/LiangKhanh/MamMart/blob/bf4e8c0db5903edae87b085d7968f8df96f09afd/Data/mammart_woocommerce_FINAL_READY.csv) · [CSV KH bổ sung](https://github.com/LiangKhanh/MamMart/blob/49ae1e61ab23e62cafd5626688c881bf11d5ddc9/Data/mammart_woocommerce_FINAL_READY.csv)

Nạp 510 SKU vào SQLite fixture rồi gọi importer YL hai lần, mỗi lần cập nhật 214 SKU, tạo 0, thiếu 0. Bỏ thử một SKU ra khỏi fixture cho kết quả cập nhật 213, báo thiếu 1 và tạo 0. Có 296 SKU chưa có meta tuổi trong fixture sạch, gồm 23 chờ duyệt và 273 để nguyên. Hook lọc trả 24/71/142/187 SKU ở 0/6/12/24 tháng. Với SKU `2862000000001`, lọc 71 tháng có sản phẩm và 72 tháng loại sản phẩm đúng cận trên loại trừ. Bỏ lọc tuổi không thêm điều kiện meta. Đây là kết quả trên fixture SQLite, chưa xác minh lớp truy vấn WordPress hoặc hiển thị cửa hàng trên site thật.

## Mô hình và truy vết theo dòng 20

| Hạng mục | Đã tìm thấy | Phần còn thiếu |
| --- | --- | --- |
| ERD | Sơ đồ gốc Stage/Child Profile/Product trong BT3 của Phúc, fragment Product/Catalog của Long. [BT3 phần Phúc](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.5xz5e9ng2zao) · [BT3 phần Long](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.8633pklc8rru) | Chưa tìm thấy ERD hợp nhất đã gắn mốc Tuần 2 và có phần LI. |
| Class | Cùng hai phần BT3 có Class Diagram Stage-based và fragment catalog. | Chưa tìm thấy Class Diagram hợp nhất Tuần 2 có phần LI. |
| Từ điển dữ liệu | Mục 4 bảng ánh xạ vật lý trong [đặc tả KH](../../Docs/KH_Design_specification.md) và schema plugin YL tại nền. | Chưa tìm thấy từ điển hợp nhất được version hóa và chỉ rõ phần LI. |
| Truy vết LI | [Bàn giao T2-LI](../../Docs/BAN-GIAO-T2-LI.md) ghi đường dẫn triển khai, quyền xem đơn và các ca thử. [Bàn giao chung](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.byqolfytatm9) ghi quyết định và điểm nối T2. | Chưa tìm thấy bản YL truy vết từ yêu cầu sang ERD/Class, từ điển, module và phiên bản có phần LI. |

Đã đối chiếu thư mục `Docs` của nền và của PR, mô tả/thảo luận PR, ô link bàn giao dòng 20 và các kết quả Drive truy cập được. Ô link dòng 20 trống. Các mảnh tìm được có thể làm căn cứ khi rà soát bộ hợp nhất.

## Leader sửa sau review

| File | Bài gốc | Leader sửa và lý do | Kiểm lại |
| --- | --- | --- | --- |
| `includes/db.php`, `mammart-child-profile.php` | DDL có cột mới nhưng chỉ chạy khi kích hoạt plugin. | Thêm nâng schema có phiên bản cho plugin đang hoạt động. Chỉ ghi mốc schema khi đọc thấy `dob_version`. | T2 fixture giữ nguyên hồ sơ cũ và nhận version 1. Giả lập lần thêm cột thất bại không ghi mốc, lần chạy tiếp theo nâng được. Không lặp DDL sau khi thành công. |
| `includes/dob-request.php` | Ghi hồ sơ rồi phát event khi yêu cầu vẫn `pending`. Lỗi khi ghi yêu cầu có thể để lại DOB đã đổi và event đã phát. | Khóa yêu cầu/hồ sơ trong giao dịch. Chặn yêu cầu có DOB gốc đã lỗi thời. Chỉ phát event sau khi cả hai ghi thành công và `COMMIT`. | Duyệt đưa version 1 lên 2 và phát một event; từ chối, duyệt lại và duyệt sau từ chối giữ nguyên. Tiêm lỗi ghi yêu cầu giữ version 2, trạng thái `pending` và không thêm event. Thử lại hợp lệ đưa version lên 3 đúng một lần. |
| `includes/profile.php` | Phát event ngay cả khi lưu hồ sơ lỗi và trước khi ghi opt-in khách đã chọn. | Kiểm kết quả insert, giữ ID hồ sơ, ghi opt-in đã chọn rồi phát event cho bản ghi tồn tại. | Hồ sơ mới version 1. Khi insert lỗi không báo thành công, không sinh event và không có cảnh báo PHP. Khi khách chọn opt-in, PH đọc thấy consent tại thời điểm event. |
| `includes/audience.php` | Hàm tạo event đọc kết quả rỗng như hồ sơ hợp lệ. Seed đặt lại mật khẩu cố định trên tài khoản thử sẵn có. | Trả `null` cho hồ sơ không tồn tại. Bỏ lệnh đặt lại mật khẩu. | Ca insert lỗi không tạo payload rỗng. Seed gọi đặt lại mật khẩu 0 lần trên bản sửa, 6 lần trên bài gốc với cùng dữ liệu giả. |
| `includes/products.php` | `is_readable()` trả `false` trên host thử dù PHP mở và đọc được chính CSV. | Dựa trên kết quả mở file thật và báo rõ khi CSV trống. | Bài gốc dừng trước khi nhập. Bản sửa nhập đúng hai lần như trên và xử lý file trống. Nội dung hai CSV giữ nguyên. |

Runner PHP đã chạy nhánh quyền guest, khác chủ, owner hợp lệ, khách thử duyệt và admin sai nonce. PHP lint đạt 8 file. Bộ lịch gốc đạt 8 ca và runner logic gốc báo `FAILS: 0`.

## Ngày biên và ghép PH chỉ đọc

- YL cho đúng 5 tháng ở giây trước và 6 tháng lúc 00:00 giờ Việt Nam tại mốc thường. Với DOB 29, 30 hoặc 31/08/2026, tháng 02/2027 thiếu ngày tương ứng nên YL chuyển mốc đủ 6 tháng sang 01/03/2027. DOB 29/08/2027 đạt mốc 29/02/2028. Đây là hành vi hiện hành của YL. `age.php` giữ nguyên.
- PH tại `99e5c312` đọc `mm_cp_children`, `mm_cp_last_request`, consent và audience theo API. Nó tạo `source_revision=CURRENT_DOB:...` và đọc `approval_request_id`, chưa dùng `dob_version` trong kết quả và chưa có listener `mm_cp_dob_approved`. Trong runner có observer thử gọi adapter PH ngay lúc event. Bài gốc để PH thấy yêu cầu `pending`; bản sửa để PH thấy `approved`, DOB mới và ID yêu cầu ngay lúc event. Observer chỉ nằm trong runner thử. Ba ca tháng 02 thiếu ngày của PH trả `PENDING_POLICY / DOB_DAY_29_31`.
- KH ghi tên meta dự kiến trong đặc tả, dump T2 có `_recurring_eligible` nhưng thiếu `_product_stage_ids`, `_is_recurring_eligible` và `_is_weaning_gear`. YL hiện lọc bằng `_mm_age_min` và `_mm_age_max_excl`. Chưa đổi tên hoặc tự đồng nhất các cờ. [Đặc tả KH, mục 4](../../Docs/KH_Design_specification.md)

## Việc còn chặn merge

- **YL** đủ để review lại ở phạm vi mã và fixture. Cần một lượt WordPress/WooCommerce + MariaDB riêng cho nâng schema trên plugin đang hoạt động, quyền qua phiên HTTP, hai phiên admin duyệt cùng yêu cầu và nhập/lọc cửa hàng. Bộ mô hình hợp nhất Tuần 2 có LI cũng còn thiếu nguồn để nghiệm thu dòng 20.
- **KH** và YL cần xác nhận nguồn quyết định của 23 SKU chờ duyệt và chuẩn meta catalog trước khi đồng bộ. Leader cần chốt ẩn hay vẫn hiện SKU thiếu nhãn khi lọc và mức tối đa hồ sơ. Mã hiện vẫn dùng điều kiện ẩn và giới hạn 5 của bài gốc.
- **Cần chốt cùng PH** cách tính mốc đủ 6 tháng khi thiếu ngày 29–31, đặc biệt tháng xét và hạn coupon khi mốc vắt sang tháng sau. Cần quyết định hồ sơ mới version 1 có phát cùng sự kiện với duyệt sửa DOB không, PH tiếp tục đọc API hay nhận hook, và trường chuẩn để đối chiếu version, chống lặp và nhận diện sự kiện. Gồm cả ảnh hưởng của DOB sửa lên hạn coupon đã cấp, quyền lợi cũ và consent hiện tại theo chính sách PH.

Bằng chứng local nằm ở `.qa-t3-yl-fix` với `qa-original.json`, `qa-fixed.json`, `catalog-audit.json` và `tested-source-manifest.json`. PR #9 và các nhánh AL/NL/LO/PH giữ nguyên.

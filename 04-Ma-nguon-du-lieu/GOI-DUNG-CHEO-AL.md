# Gói dựng chéo AL

| Mục | Giá trị xác minh |
| --- | --- |
| Đầu nhánh ứng viên khi bắt đầu | [`f7a69153c9b2e70e776e2afd23fe9de526a9af82`](https://github.com/LiangKhanh/MamMart/commit/f7a69153c9b2e70e776e2afd23fe9de526a9af82) |
| SHA nguồn của ZIP mới đã dựng | `90daf33aa8a37898647c6313041870d4986d14f8` |
| SHA trong chú thích ZIP cũ | `8273fceaf7b58f244df4c1b54a4a2a410b76f4f6` |
| SHA-256 của ZIP mới | `69e1c9b01f4340edc9566b6b49c7fcd35ad59bb0e5c9e2c755381ba376aa7cf2` |
| SHA-256 của SQL đã nạp | `7863fe65fc8552274f118d1bc7ad54452a97de50d49784da048814a28af1a599` |

Tệp nguồn có tên `MamMart-source.zip`. SQL đi riêng ở [`SQL/mammart_T4_rc_backup.sql`](../SQL/mammart_T4_rc_backup.sql), giữ nguyên như nhánh ứng viên. ZIP chứa mã nguồn và công cụ dựng. SQL backup, ZIP lồng và `wp-config.php` được giữ ngoài ZIP. Tệp xác minh gói nằm bên cạnh ZIP và SQL khi bàn giao.

ZIP mới được tạo bằng `git archive` tại SHA nguồn ở trên. Commit thêm ZIP, manifest và minh chứng chỉ bổ sung hồ sơ bàn giao. Khi cần tạo lại cùng bytes từ Git có đủ SHA nguồn, chạy tại repo:

```powershell
git archive --format=zip -9 --output=MamMart-source.zip 90daf33aa8a37898647c6313041870d4986d14f8 -- . ':(exclude)04-Ma-nguon-du-lieu/MamMart-source.zip' ':(exclude)SQL/mammart_T4_rc_backup.sql'
```

Dùng thư mục web ngắn như `C:\laragon\www\mammart`. Trên Windows, giải nén từ thư mục quá sâu có thể lỗi vì Jetpack có tên tệp dài. Đọc [hướng dẫn dựng](HUONG-DAN-DUNG.md) và [báo cáo kiểm AL](../05-Minh-chung/AL/dung-cheo-f7a/README.md). Mốc này phục vụ QA, SHA nộp do nhóm xác nhận sau.

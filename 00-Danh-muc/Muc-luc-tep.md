# Mục lục Tệp Nộp (`00-Danh-muc/Muc-luc-tep.md` — phần `T4-KH`)

- **Nhánh ứng viên:** `feat/T4-KH-rc` (`https://github.com/LiangKhanh/MamMart/tree/feat/T4-KH-rc`)
- **Nền Tuần 3:** `4ef81deff9fd880db6b968da44b518856d4ba317` (PR #11)
- **SHA bản kiểm thử & đóng gói:** `3c8fe91f339300a6d2848a0037dd7797c75d1d09`

| Thư mục | Tệp | Mô tả | Trạng thái |
|---|---|---|---|
| `00-Danh-muc/` | `SHA-va-pham-vi-ban-nop.md` | Chốt SHA nền `4ef81def`, URL + SHA chạy thực tế và danh sách `T4-*` đang hoãn | Đã hoàn thành |
| `00-Danh-muc/` | `Muc-luc-tep.md` | Danh mục tệp bàn giao phần `T4-KH` | Đã hoàn thành |
| `02-Thiet-ke/` | `ARCH-01-Kien-truc.{drawio,png}` & `ARCH-01-Giai-thich.md` | Sơ đồ kiến trúc tổng thể Modular Monolith và giải thích ranh giới tầng | Đã hoàn thành |
| `02-Thiet-ke/` | `SD-07 Lọc sản phẩm theo stage.drawio`, `SD-07 Lọc sản phẩm theo stage.drawio.png`, `SD-07-Giai-thich.md` | Sơ đồ tuần tự `SD-07` (`UC-01`: Xem và lọc sản phẩm theo Stage / độ tuổi) bám sát `products.php` & `age.php` | Đã hoàn thành |
| `03-Ca-nhan/KH/` | `Anh-xa-du-lieu.xlsx` | Bảng ánh xạ HPOS/WP/`wp_mm_*`, PK không FK, ví dụ chuẩn hóa, SQL thật | Đã hoàn thành |
| `03-Ca-nhan/KH/` | `UC-KH-01-Dac-ta-va-ca-kiem.md` | Tài liệu đối chiếu kỹ thuật `KH-PATCH-01/02` (ca kiểm patch SQL; `SD-07` chính thức đã chuyển sang `UC-01`) | Đã cập nhật ghi chú |
| `03-Ca-nhan/KH/` | `Phan-bao-cao.docx` | Bài viết ghép thẳng: Mục 4.1, 4.2, §2.3 (`NFR-001`), §5.1, bảo vệ `UC-01` / `SD-07`, Phụ lục | Đã hoàn thành |
| `04-Ma-nguon-du-lieu/` | `MamMart-source.zip`, `catalog-demo.csv`, `HUONG-DAN-DUNG.md` | Gói nguồn sạch, catalog 511 SP và hướng dẫn dựng chéo trên Laragon | Đã hoàn thành |
| `05-Minh-chung/` | `Muc-luc-ca-kiem.xlsx` | Bảng tổng hợp các ca kiểm đã chạy (`KH`, `YL`, `LO`, `PH`) | Đã hoàn thành |
| `05-Minh-chung/KH/` | `Dung-sach.md`, `NFR-001.md` | Kết quả rà sạch dump, backup/restore và đo HTTP 5 lượt NFR-001 | Đã hoàn thành |
| `05-Minh-chung/KH/logs/` | `php-lint.log`, `t3-yl-cli.log`, `t3-lo-cli.log`, `t3-ph-cli.log`, `kh-patch.log`, `backup-restore.log`, `nfr-001.log`, `catalog-run.log` | Đủ 8 file log thô kiểm chứng kỹ thuật | Đã hoàn thành |
| `SQL/` | `mammart_T4_rc_backup.sql`, `T3-KH_recurring_eligible_patch.sql` | Bản sao lưu đã rà sạch (`4,874,971 B`) và script đồng bộ SKU mẫu | Đã hoàn thành |
| *(Chờ cả nhóm)* | `EC312-MamMart.zip` | Gói tổng hợp cuối cùng toàn nhóm (`KH-05`) | Chờ đủ hồ sơ nhóm & Liêm chốt SHA cuối |

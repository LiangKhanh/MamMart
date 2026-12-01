# T3-PH — danh sách thay đổi

Bản dựng riêng trong D:\T2-PH; repository OneDrive không đổi. Chưa xác nhận git status clean.

## File PH gốc được sửa

- `README.md`
- `mammart-marketing.php`

## File PH được thêm

- `bin/t3-inspect.php`
- `config/integration.php`
- `docs/T3-CHANGES.json`
- `docs/T3-CHANGES.md`
- `docs/T3-CONDITIONS.md`
- `docs/T3-DESIGN.md`
- `docs/T3-HANDOFF.md`
- `docs/T3-MATRIX.md`
- `fixtures/t3/simulation.json`
- `reports/demo-log.json`
- `reports/t3/audit-log.json`
- `reports/t3/environment.json`
- `reports/t3/source-contract.json`
- `reports/t3/test-results.json`
- `reports/t3/test-results.md`
- `reports/t3/verification.json`
- `reports/test-audit-log.json`
- `reports/test-results.json`
- `reports/test-results.md`
- `src/Integration/Contracts.php`
- `src/Integration/CouponService.php`
- `src/Integration/IssueStores.php`
- `src/Integration/Policy.php`
- `src/Integration/ReadOnlyPage.php`
- `src/Integration/WooCouponAdapter.php`
- `src/Integration/WooReadAdapters.php`
- `src/Integration/YlProfileAdapter.php`
- `src/Integration/bootstrap.php`
- `tests/t3/read-guard.php`
- `tests/t3/run.php`
- `tests/t3/source-contract.php`
- `tests/t3/support.php`
- `tests/t3/verify.ps1`
- `tests/t3/worker.php`

## Phạm vi

Không sửa các file T2 core src/MarketingService.php, FakeRepository/FakeClock/FakeMailer, SandboxPage hoặc tests/run.php. Bốn reports T2 được tái tạo bằng runner/demo trong bản dựng, không phải bằng chứng lịch sử được chép lại. reports/t3 là bằng chứng thực thi phân loại phạm vi.

Không có .git, wp-config.php, SQL, dữ liệu thật, state.json/state.lock hoặc cấu hình XAMPP trong gói. ZIP đặt ngoài plugin, không đưa vào commit. Cấu hình integration mặc định khóa phát hành thật.

Không chép toàn bộ D:\T2-PH lên repository. Chỉ chép thư mục plugin PH sau khi kiểm Git tại máy người dùng.

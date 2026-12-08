# T4-LO · Biên bản kiểm chốt vòng nhắc mua

**Nguyễn Thành Long · EC312 · Mầm Mart · 08/12/2026 (UTC+7)**

Đã kiểm chốt phạm vi T4-LO trên bản tích hợp Tuần 3 từ PR #11. Luồng chính, đối chiếu NL/LI và các ca ngoại lệ đã chạy có bằng chứng. **Chưa nghiệm thu toàn bộ LO** do một lỗi tái hiện được khi đơn đầu và đơn mua lại hoàn tất cùng ngày. Kết quả này được bàn giao để leader quyết định xử lý.

**Cập nhật sau kiểm chốt.** Bản vá `T4-LO-01` đã được kiểm lại trên WooCommerce QA. Hai đơn hoàn tất cùng ngày tạo đúng một kỳ mới và hai lượt quét T-2 chỉ ghi một reminder mô phỏng. Nhánh bàn giao đã có bản vá LO. Bảng kết quả bên dưới lưu trạng thái của bản PR #11 tại thời điểm kiểm chốt. [PR #13](https://github.com/LiangKhanh/MamMart/pull/13) · [Log kiểm lại](T4-LO-01_RETEST.md)

## Phiên bản và môi trường

- Mã nguồn và cấu hình tham chiếu: PR #11 tại `4ef81deff9fd880db6b968da44b518856d4ba317`. Dựng bản sao riêng với WordPress 7.1.4, WooCommerce 11.2.1, HPOS, PHP 8.1.0, MariaDB 10.6.5 và theme `mammart-ui`. Homepage trả HTTP `200`. [Đầu vào đã chốt](https://github.com/LiangKhanh/MamMart/blob/4ef81deff9fd880db6b968da44b518856d4ba317/Docs/T3-INTEGRATION/TONG-KET-TUAN-1-DEN-3.md)
- **T3-KH DEMO DATA.** Nạp hai dòng từ CSV đã ghép vào database thử riêng. SKU khăn ướt `MM-DEMO-KU-100` có giá đầu `45.000 ₫`, tồn `100` và `_recurring_eligible=1`. SKU kem hăm `7321000000002` có cờ `0`. Nạp qua Woo CRUD và không tải ảnh. Phí giao hàng fixture tại TP.HCM là `20.000 ₫`. [Nguồn dữ liệu KH](https://github.com/LiangKhanh/MamMart/blob/4ef81deff9fd880db6b968da44b518856d4ba317/Data/mammart_woocommerce_FINAL_READY.csv)
- **T3-LO DEMO DATA** trên nhánh bàn giao cũ dùng SKU `T3-LO-DEMO-DIAPER-M-01` và các đơn `#256/#258`. Bộ regression vẫn có fixture demo LO. Các đơn T4 trong biên bản dùng SKU demo từ KH ở trên. [Bàn giao T3-LO](https://github.com/LiangKhanh/MamMart/blob/42c5db27b42ea5c3dcd9ea7129c33a8202c49cc1/wp-content/plugins/mammart-recurring/docs/T3-LO_HANDOVER.md)
- Phiên khách QA tạo kế hoạch và bấm mua qua giao diện. Runner gửi checkout có chủ đích qua Store API trong cùng phiên khách. Woo lưu đơn, NL phát sự kiện thật và LI đọc đơn. SePay dùng simulator nội bộ. `wp_mail()` được chặn tại QA để đo kết quả trả về. Không có giao dịch ngân hàng hoặc email gửi ra ngoài.
- Hook `mammart_lo_scan_recurring_periods` đăng ký hourly. QA tắt tự chạy cron giữa các bước và gọi scanner với thời gian UTC ghi trong log. Mọi ca thời gian giả lập được đánh dấu **CONTROLLED TEST TIME**.

## Đối chiếu với phạm vi đồ án

Phần nghiên cứu của nhóm dùng Coterie làm tham chiếu chính và đối chiếu thêm Hello Bello, Chewy. Mầm Mart kế thừa chu kỳ 21/28/35 ngày và nhắc T-2. Trong luồng đã chốt, khách tự xác nhận, đặt đơn và chuyển khoản SePay. LO dùng ngày hoàn tất đơn để tính kỳ và Pause khi bỏ kỳ hoặc hủy đơn mua lại. [Nghiên cứu so sánh](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.kvxeec2xdjbo) · [Tổng chốt nghiệp vụ của nhóm](https://docs.google.com/document/d/17CFpOXsyEL2F27e_GYEDskOFepetvcE4pwa4R3Ve96M/edit?tab=t.obzxs32dnd0o)

## Kết quả kiểm theo ca

| Ca | Kết quả | Bằng chứng chính |
|---|---|---|
| LO-01 · Tạo kế hoạch và checkout hợp lệ | Đạt | Plan `#16`, kỳ đầu `#17`, đơn `#18`. Tạo Plan và thêm giỏ giữ số đơn bằng 0. `OrderPlaced` liên kết đúng vai trò `initial`. |
| LO-02 · Checkout bị từ chối | Đạt | Request thiếu địa chỉ nhận HTTP `400`. Woo giữ draft `#29` rỗng metadata LO, Period `#28` vẫn `open`, số đơn hợp lệ và số event không tăng. Checkout hợp lệ sau đó dùng lại `#29`. |
| LO-03 · Kích hoạt và tính ngày | Đạt | `PaymentConfirmed` lặp chỉ được lưu một lần, tồn `100 → 99`, Plan vẫn `PendingActivation`. `OrderCompleted` của `#18` mở kỳ `#19`, dự kiến `05/01/2027` sau 28 ngày. |
| LO-04 · Reminder T-2 và chống lặp | Đạt | CONTROLLED TEST TIME. `02/01/2027` (T-3) chưa gửi. Hai scan `03/01/2027` (T-2) ghi đúng một lần `SENT`. Số đơn, số event và tồn giữ nguyên. |
| LO-05 · Link, giỏ, giá và tồn | Đạt | Mở link hai lần giữ giỏ trống. Khi hết hàng chặn mua. Bấm mua hai lần khi có tồn giữ một dòng số lượng 1 và dùng giá cập nhật `47.000 ₫`. Yêu cầu 100 khi tồn 99 bị Store API trả `400 invalid_quantity`. |
| LO-06 · Đơn mua lại và T3-LI | Đạt | `#20` liên kết kỳ `#19`, role `reorder`, `is_first_order=false`. LI hiện **Chưa thanh toán / Chờ thanh toán**, khách chủ đơn mở được chi tiết, tài khoản khác bị chặn. Tổng `67.000 ₫` và tồn vẫn `99` lúc đặt. Kỳ giữ ngày cũ tới khi hoàn tất. |
| LO-07 · Hoàn tất mua lại khác ngày | Đạt | CONTROLLED TEST TIME cho timestamp hoàn tất `#20` ngày `05/01/2027`. Hook NL mở đúng một kỳ `#21`, dự kiến `02/02/2027`. Phát lại cùng `OrderCompleted` giữ nguyên stream, Plan và tập Period. |
| LO-08 · Hủy đơn mua lại | Đạt | Đơn QA `#22` hủy ở trạng thái chưa thanh toán. Một `OrderCancelled`, Plan `#16` sang `Paused`. Kỳ `#21` giữ liên kết và tồn không đổi. |
| LO-09 · Email lỗi và bỏ kỳ | Đạt | Plan `#23` chu kỳ 21 ngày. CONTROLLED TEST TIME, ngày `27/12/2026` ghi một lần `FAILED / WP_MAIL_FAILED`, `sent_at=null`. Ngày `29/12` kỳ `#26` vẫn mở. Qua `30/12` kỳ `missed`, Plan `Paused`, không tăng số đơn/event. |
| LO-10 · Đơn đầu và mua lại hoàn tất cùng ngày | **Chưa đạt** | Plan `#27` chu kỳ 35 ngày, đơn `#29` và `#31` cùng hoàn tất ngày `08/12/2026`. Plan `Active` có `next_expected_date=12/01/2027` nhưng không có Period mở. |

## Lỗi T4-LO-01 · Thiếu kỳ sau khi hai đơn hoàn tất cùng ngày

1. Dùng SKU `MM-DEMO-KU-100`, tạo Plan chu kỳ 35 ngày. Đặt đơn đầu, xác nhận SePay mô phỏng và hoàn tất.
2. Dùng nút **Mua theo kế hoạch** của kỳ mới. Đặt và hoàn tất đơn mua lại trong cùng ngày.
3. Đọc stream NL, Plan và Period. `OrderCompleted` của `#29` là `EVT-779D7493C423`, lúc `10:50:58`. Event hoàn tất `#31` là `EVT-BF39634A5C3B`, lúc `10:51:09` (UTC+7). Cả hai event có khóa dedupe đúng và LO ghi nhận.

**Kỳ vọng.** Sau hoàn tất đơn mua lại, có một kỳ mở mới, ngày dự kiến bằng ngày hoàn tất cộng 35 ngày.

**Thực tế.** Plan `#27` giữ lịch `12/01/2027`, nhưng chỉ có kỳ đầu `#28` và kỳ mua lại `#30`, vốn đã `linked` với `#31`. Phát lại event đã lưu không khôi phục kỳ. Scan tại T-2 `10/01/2027` (CONTROLLED TEST TIME) cũng không sinh reminder cho Plan này.

**Nguyên nhân theo mã nguồn.** `createPeriodUnderLock()` tìm lại bản ghi theo `order_role` và `expected_date`. Khi hai lần hoàn tất cho cùng ngày dự kiến, hàm trả về kỳ cũ đã liên kết đơn. Chủ xử lý **LO**, chờ leader quyết định. [RecurringRecords.php](https://github.com/LiangKhanh/MamMart/blob/4ef81deff9fd880db6b968da44b518856d4ba317/wp-content/plugins/mammart-recurring/src/RecurringRecords.php#L128-L159)

## Regression và bàn giao

| Bộ kiểm trên PR #11 | Kết quả |
|---|---|
| Sandbox T2 | 74/74 |
| T3.4 | 35/35 |
| T3.5 | 33/33 |
| Reminder/Pause | 22/22 |
| PHP lint | 29/29 |

Log kèm dataset và timestamp nằm trong [T4-LO_TEST_LOG.json](T4-LO_TEST_LOG.json). Log gồm 41 xác nhận đạt trên site QA và một lỗi chức năng, cùng log kiểm phát lại và scanner cho lỗi. Sai lệch cách đọc đơn vị giá Store API và timeout điều hướng được xử lý trong runner QA rồi kiểm lại. Mã nguồn và cấu hình bàn giao T3 giữ nguyên.

### Giới hạn kiểm và nội dung còn mở

- Pause khi bỏ kỳ hoặc hủy đơn mua lại đã được kiểm trên WooCommerce. Các thao tác Pause, Resume và hủy Plan thủ công có bằng chứng ở sandbox T2. Đợt T4 này chưa xác nhận những thao tác đó trên giao diện WooCommerce.
- Recurring COD, email retry, đổi chu kỳ sau reminder và Resume khi quá ngày dự kiến vẫn **OPEN**.
- T4-LO-01 **chưa đạt trên bản PR #11** và **đạt khi kiểm lại bản vá PR #13**. Xem kết quả theo từng phiên bản trong các log tương ứng.

[Phân công T4-LO, dòng 25](https://docs.google.com/spreadsheets/d/1SpMd-ozSm8hoZ0Hl9jdOxiSj00tMou3wVNXfDWsXdWg/edit#gid=101&range=A25:N25) · [Hướng dẫn dựng dữ liệu thử KH](https://github.com/LiangKhanh/MamMart/blob/4ef81deff9fd880db6b968da44b518856d4ba317/Docs/T3-KH/RESTORE-LOCAL.md)

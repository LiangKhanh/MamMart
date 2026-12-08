# T4-LO-01 · Log kiểm lại kỳ mua hoàn tất cùng ngày

Ngày kiểm 08/12/2026 (UTC+7). Nền PR #11, commit `4ef81deff9fd880db6b968da44b518856d4ba317`. WordPress 7.1.4, WooCommerce 11.2.1 HPOS, PHP 8.1.0, MariaDB 10.6.5. Dữ liệu thử riêng, SKU `MM-DEMO-KU-100` thuộc **T3-KH DEMO DATA**.

## Kết quả trước và sau bản vá

- Trước khi vá, ca regression mới thoát mã 1 với `FAIL same-day initial and reorder completions keep the date and open exactly one distinct Period`. Bằng chứng ban đầu ở [gói kiểm chốt T4-LO](https://github.com/LiangKhanh/MamMart/blob/docs/T4-LO-acceptance/Docs/T4-LO/T4-LO_KIEM_CHOT.md).
- Sau khi vá, phiên khách QA chạy qua giao diện và Woo Store API với SePay mô phỏng. Sự kiện do NL lưu. Plan `#32` tạo đúng một kỳ mở mới `#37`, cùng ngày dự kiến `2027-01-12`. Kỳ cũ `#35` giữ liên kết với đơn `#36`.

| Order QA | Event NL | Thời điểm (UTC+7) | Khóa dedupe |
|---|---|---|---|
| 34 | EVT-C77A79FDAB57 | 2026-12-08T11:48:27+07:00 | OrderCompleted:ORD-34 |
| 36 | EVT-DC1AC29AB014 | 2026-12-08T11:48:41+07:00 | OrderCompleted:ORD-36 |

## Bằng chứng reminder và phát lại

- **CONTROLLED TEST TIME**. T-3 `2027-01-09T10:00:00Z` không gửi. Hai lượt quét T-2 `2027-01-10T10:00:00Z` cho đúng một lần gọi mail được chặn tại QA. Receipt của kỳ mới ghi `SENT` và ngày `2027-01-10`. Link trỏ về đúng kỳ mới. Kỳ đã liên kết không gửi.
- Phát lại cả hai event hoàn tất giữ nguyên kỳ, Plan và stream. Mở link hai lần giữ giỏ trống. Khách QA chủ động bấm mua và đặt đơn `#38` trên kỳ mới. Đơn chưa thanh toán và phát lại event cũ vẫn giữ nguyên tổng số kỳ.
- Với Plan lỗi cũ `#27` trong DB QA, xử lý lại event hoàn tất đã lưu `EVT-BF39634A5C3B` mở kỳ `#39` đúng một lần. Lần phát lại thứ hai giữ nguyên dữ liệu, hai scan T-2 ghi một lần gửi mô phỏng. Bản vá không chạy migration hay tự phát lại các event cũ.

## Regression

| Bộ kiểm | Kết quả |
|---|---|
| Sandbox T2 | 74/74 |
| T3.4 | 35/35 |
| T3.5 | 33/33 |
| Reminder/Pause | 28/28 (gồm 6 xác nhận mới) |
| PHP lint | 29/29 |

Chạy ca hồi quy trong repo bằng `php wp-content/plugins/mammart-recurring/bin/test-t37-reminder.php`. Bài kiểm trên Woo QA có 15 xác nhận đạt. SePay và email đều mô phỏng. Toàn bộ thay đổi chạy trong LO, hợp đồng và mã NL giữ nguyên.

## Trích log QA

```json
{
  "initial": {
    "event_id": "EVT-C77A79FDAB57",
    "event_name": "OrderCompleted",
    "occurred_at": "2026-12-08T11:48:27+07:00",
    "idempotency_key": "OrderCompleted:ORD-34",
    "woo_order_id": 34,
    "customer_id": 2,
    "plan_id": null,
    "period_id": null,
    "is_first_order": null,
    "order_status": "completed",
    "payment_status": "Paid",
    "dedupe_ok": true,
    "normalized": {
      "event_id": "EVT-C77A79FDAB57",
      "event_type": "OrderCompleted",
      "order_id": "34",
      "customer_id": "2",
      "plan_id": "32",
      "period_id": "33",
      "is_first_order": true
    }
  },
  "reorder": {
    "event_id": "EVT-DC1AC29AB014",
    "event_name": "OrderCompleted",
    "occurred_at": "2026-12-08T11:48:41+07:00",
    "idempotency_key": "OrderCompleted:ORD-36",
    "woo_order_id": 36,
    "customer_id": 2,
    "plan_id": null,
    "period_id": null,
    "is_first_order": null,
    "order_status": "completed",
    "payment_status": "Paid",
    "dedupe_ok": true,
    "normalized": {
      "event_id": "EVT-DC1AC29AB014",
      "event_type": "OrderCompleted",
      "order_id": "36",
      "customer_id": "2",
      "plan_id": "32",
      "period_id": "35",
      "is_first_order": false
    }
  },
  "new_period": 37,
  "previous_period": {
    "period_id": "35",
    "plan_id": "32",
    "order_role": "reorder",
    "expected_date": "2027-01-12",
    "status": "linked",
    "order_id": "36"
  },
  "expected_date": "2027-01-12",
  "clock": "CONTROLLED TEST TIME",
  "t3_no_mail": "2027-01-09T10:00:00Z",
  "t2_receipt": {
    "status": "SENT",
    "reminder_date": "2027-01-10",
    "attempted_at": "2027-01-10T10:00:00+00:00",
    "sent_at": "2027-01-10T10:00:00+00:00",
    "failure": null
  },
  "target_period": 37,
  "mail_attempts": 1,
  "replay_kept_state": [
    {
      "order": 34,
      "event": "EVT-C77A79FDAB57",
      "results": [
        "duplicate_event_skipped",
        "duplicate_event_skipped"
      ],
      "periods_unchanged": true,
      "plan_unchanged": true,
      "stream_unchanged": true
    },
    {
      "order": 36,
      "event": "EVT-DC1AC29AB014",
      "results": [
        "duplicate_event_skipped",
        "duplicate_event_skipped"
      ],
      "periods_unchanged": true,
      "plan_unchanged": true,
      "stream_unchanged": true
    }
  ],
  "next_customer_order": 38,
  "legacy": {
    "ok": true,
    "plan_id": 27,
    "order_id": 31,
    "event": "EVT-BF39634A5C3B",
    "older_periods": [
      {
        "period_id": "30",
        "plan_id": "27",
        "order_role": "reorder",
        "expected_date": "2027-01-12",
        "status": "linked",
        "order_id": "31"
      },
      {
        "period_id": "28",
        "plan_id": "27",
        "order_role": "initial",
        "expected_date": null,
        "status": "linked",
        "order_id": "29"
      }
    ],
    "open": {
      "period_id": "39",
      "plan_id": "27",
      "order_role": "reorder",
      "expected_date": "2027-01-12",
      "status": "open",
      "order_id": null
    },
    "first_replay": {
      "order": 31,
      "event": "EVT-BF39634A5C3B",
      "handler_result": [
        "duplicate_event_skipped",
        "duplicate_event_skipped"
      ],
      "periods_unchanged": false,
      "plan_unchanged": true,
      "stream_unchanged": true,
      "next_date": "2027-01-12"
    },
    "second_replay": {
      "order": 31,
      "event": "EVT-BF39634A5C3B",
      "handler_result": [
        "duplicate_event_skipped",
        "duplicate_event_skipped"
      ],
      "periods_unchanged": true,
      "plan_unchanged": true,
      "stream_unchanged": true,
      "next_date": "2027-01-12"
    },
    "controlled_time": "2027-01-10T10:00:00Z",
    "receipt": {
      "status": "SENT",
      "reminder_date": "2027-01-10",
      "attempted_at": "2027-01-10T10:00:00+00:00",
      "sent_at": "2027-01-10T10:00:00+00:00",
      "failure": null
    },
    "mail_attempts": 1
  }
}
```

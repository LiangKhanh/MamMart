# T3-NL — Sơ đồ luồng trạng thái Đơn – Tiền – Tồn & Sự kiện

## 1. Sơ đồ chuyển trạng thái đơn hàng, thanh toán và tồn kho

```mermaid
stateDiagram-v2
    [*] --> CodAwaiting: Đặt đơn COD\n(Unpaid, chưa trừ tồn)
    [*] --> OnHoldSePay: Đặt đơn mammart_sepay\n(Unpaid, chưa trừ tồn)

    CodAwaiting --> Confirmed: Admin duyệt đơn & đủ hàng\n[Trừ tồn 1 lần]
    CodAwaiting --> Cancelled: Khách / Admin hủy\n[Không hoàn tồn]

    OnHoldSePay --> Confirmed: SePay báo Paid & đủ hàng\n[Trừ tồn 1 lần]
    OnHoldSePay --> RefundPending: SePay báo Paid nhưng hết hàng\n[Không trừ tồn, hoàn 100%]
    OnHoldSePay --> Cancelled: Quá 24h chưa Paid (Cron system)\nhoặc Khách / Admin hủy\n[Không hoàn tồn]

    Confirmed --> Processing: Bắt đầu đóng gói\n[Lưu packing_started_at, khóa hủy]
    Confirmed --> Cancelled: Khách / Admin hủy (COD)\n[Hoàn tồn 1 lần]
    Confirmed --> RefundPending: Khách / Admin hủy (SePay Paid)\n[Hoàn tồn 1 lần + hoàn 100%]

    Processing --> Shipping: Giao cho ĐVVC
    Shipping --> Completed: Giao thành công\n[Lưu completed_at, COD -> Paid]

    Cancelled --> Cancelled: Tiền SePay về muộn (>24h)\n[Gắn cờ đối soát thủ công]
    RefundPending --> [*]: Admin xác nhận hoàn tiền thủ công
    Completed --> [*]
```

## 2. Sơ đồ phát sự kiện giao ước (Idempotent)

```mermaid
flowchart LR
    A[Biến cố đơn hàng WooCommerce] --> B{Sự kiện hợp lệ?}
    B -->|OrderPlaced / PaymentConfirmed\nOrderCompleted / OrderCancelled| C[Tạo khóa dedupe\nevent_type:order_id]
    C --> D{Đã tồn tại khóa?}
    D -->|Có| E[Bỏ qua bản lặp]
    D -->|Chưa| F[Ghi snapshot và xuất JSON/JSONL]
```

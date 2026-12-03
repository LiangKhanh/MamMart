# ERD hợp nhất · Mầm Mart

Mốc triển khai Tuần 2 là `bf4e8c0db5903edae87b085d7968f8df96f09afd`. Mốc T3 gồm bản ghép và phần mở đăng ký LO. Sơ đồ mô tả quan hệ logic ở mức tích hợp. Thuộc tính mang quan hệ tham chiếu nghiệp vụ qua API hoặc metadata, trừ khi định nghĩa schema xác nhận ràng buộc vật lý. Xem [từ điển dữ liệu](DATA-DICTIONARY.md) để đối chiếu tên trường và cách lưu.

## Tuần 2 · Danh mục, hồ sơ và đơn hàng

```mermaid
erDiagram
    CUSTOMER o|--o{ WC_ORDER : owns
    WC_ORDER ||--o{ ORDER_LINE : records
    PRODUCT o|--o{ ORDER_LINE : referenced_by
    PRODUCT ||--o{ VARIATION : has
    VARIATION o|--o{ ORDER_LINE : selected_in
    PRODUCT }o--o{ CATEGORY : assigned_to
    CUSTOMER ||--o{ CHILD_PROFILE : owns
    STAGE o|--o{ CHILD_PROFILE : current_stage
    CHILD_PROFILE ||--o{ DOB_CHANGE_REQUEST : requests
    CUSTOMER ||--o{ MARKETING_CONSENT : grants_or_withdraws
    WC_ORDER ||--o{ COUPON_LINE : records
    WC_ORDER ||--o{ REFUND_RECORD : may_have
    WC_ORDER ||--o{ NL_EVENT : references

    CUSTOMER {
        bigint user_id PK
    }
    PRODUCT {
        bigint product_id PK
        string sku
        decimal current_price
        int current_stock
        int age_min_months
        int age_max_months_exclusive
    }
    VARIATION {
        bigint variation_id PK
        bigint parent_product_id
        string sku
    }
    CATEGORY {
        bigint term_id PK
        string slug
    }
    WC_ORDER {
        bigint woo_order_id PK
        bigint customer_id
        string woo_status
        string payment_method
        string payment_status
        decimal order_total
    }
    ORDER_LINE {
        bigint order_item_id PK
        bigint woo_order_id
        bigint product_id
        bigint variation_id
        int quantity
        decimal subtotal
        decimal total
    }
    COUPON_LINE {
        bigint order_item_id PK
        string code
        decimal discount
    }
    REFUND_RECORD {
        bigint refund_id PK
        bigint parent_order_id
        decimal amount
    }
    NL_EVENT {
        string event_id PK
        bigint woo_order_id
        string event_type
        datetime event_time
    }
    CHILD_PROFILE {
        bigint child_id PK
        bigint customer_id
        int current_stage_id
        date birth_date
        datetime dob_consent_at
    }
    STAGE {
        int stage_id PK
        int min_age_months
        int max_age_months
    }
    DOB_CHANGE_REQUEST {
        bigint request_id PK
        bigint child_id
        date old_birth_date
        date new_birth_date
        string status
    }
    MARKETING_CONSENT {
        bigint consent_id PK
        bigint customer_id
        string status
        datetime granted_at
        datetime withdrawn_at
    }
```

- LI là màn hình đọc cùng `WC_ORDER`. Khách chỉ đọc đơn của mình, còn dữ liệu dòng đơn vẫn có thể tồn tại khi sản phẩm gốc không còn. Mã hiển thị từ `get_order_number()` và ID truy cập là hai giá trị có thể khác nhau. [Bàn giao T2-LI](../BAN-GIAO-T2-LI.md) · [Bàn giao T3-LI](../BAN-GIAO-T3-LI.md)
- BT3 thiết kế quan hệ Stage–Product qua `PRODUCT_STAGE`. Bản Woo ghép lọc bằng khoảng tháng nửa mở trên meta sản phẩm. Không có FK Stage–Product trong module YL. BR về SKU thiếu nhãn còn cần chốt, mã đang ẩn khi lọc. [BT3 phần Stage](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.5xz5e9ng2zao) · [BT3 phần Catalog](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.8633pklc8rru) · [Ánh xạ KH](../KH_Design_specification.md#4-bảng-ánh-xạ-dữ-liệu-wordpresswoocommerce-data-mapping-table)
- BT3 mô hình hóa Payment, Order Status History, Inventory Transaction và Checkout Session. Ở bản ghép, các điểm nối trong phạm vi dùng Woo Order, metadata, sự kiện NL, trình mô phỏng SePay và tồn Woo. Quan hệ Payment 1:1 trong BT3 chưa được xác nhận thành bảng riêng. Đơn chưa thanh toán và đơn yêu cầu hoàn cùng tồn tại. [BT3 phần đơn hàng](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.iymta7gn3ds5) · [BT3 phần checkout](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.dx1a6jf4f80)

## Tuần 3 · Quan hệ bổ sung và điểm đọc

```mermaid
erDiagram
    CUSTOMER ||--o{ RECURRING_PLAN : creates
    WC_PRODUCT ||--o{ RECURRING_PLAN : product_reference
    WC_VARIATION o|--o{ RECURRING_PLAN : chosen_variant
    RECURRING_PLAN ||--o{ RECURRING_PERIOD : owns
    RECURRING_PERIOD o|--o| WC_ORDER : linked_when_placed
    RECURRING_PERIOD ||--o| REMINDER_RECEIPT : records
    CHILD_PROFILE ||--o{ DOB_APPROVED_EVENT : publishes

    RECURRING_PLAN {
        bigint plan_id PK
        bigint customer_id
        bigint product_id
        bigint variation_id
        int frequency_days
        int quantity
        string status
        date next_expected_date
    }
    RECURRING_PERIOD {
        bigint period_id PK
        bigint plan_id
        string order_role
        date expected_date
        bigint order_id
        string status
    }
    REMINDER_RECEIPT {
        date reminder_date
        string status
    }
    DOB_APPROVED_EVENT {
        string event_id PK
        bigint baby_id
        date birth_date
        int dob_version
    }
```

- LO của T2 chạy sandbox cho Plan, Order event và Reminder. T3 lưu Plan và Period dưới dạng post riêng tư. Reminder receipt nằm trong trạng thái kỳ. Liên kết Period–Order mô tả một đơn đã được LO liên kết, chưa bao gồm Woo checkout draft. Thời điểm tạo Order do Woo checkout, sau thao tác của khách. [Hợp đồng sandbox](../../wp-content/plugins/mammart-recurring/docs/sandbox-contract.md) · [Bàn giao T3-LO](../../wp-content/plugins/mammart-recurring/docs/T3-LO_HANDOVER.md)
- T3-YL thêm `dob_version` và phát hook `mm_cp_dob_approved`. Event trong sơ đồ là đối tượng phát khi chạy, chưa có bảng event riêng trong YL. PH đọc hồ sơ hiện hành, consent, yêu cầu DOB và dòng coupon trên Woo Order. Chuẩn event/version chung, ngày biên, cấp coupon và quản lý lượt mã còn chờ. Các bảng cấp mã/audit có DDL trong PH nhưng nằm ngoài luồng chỉ đọc nghiệm thu. [Ghi chú YL](../T3-YL/LEADER-REVIEW-FIXES.md) · [Ghi chú PH](../T3-PH/LEADER-REVIEW-FIXES.md)

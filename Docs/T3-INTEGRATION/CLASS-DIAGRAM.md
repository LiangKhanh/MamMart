# Sơ đồ Class hợp nhất · Mầm Mart

BT3 đặt WooCommerce làm nền cho mua hàng và dùng addon cho Stage-based Shopping và Recurring Purchase. Sơ đồ sau đối chiếu các fragment với lớp và API của mã ghép. `YLProfileModule`, `NLOrderWorkflow`, `LIAccountOrders` và `ALStorefront` là tên nhóm hàm WordPress/PHP, thể hiện bằng nhãn `module`.

```mermaid
classDiagram
    direction LR
    class ALStorefront {
        <<module>>
        accountEndpoints
        loginToCheckout
    }
    class WC_Cart
    class WC_Order {
        +get_order_number()
        +get_customer_id()
        +get_items()
        +get_total()
    }
    class WC_Product
    class WC_Product_Simple
    class WC_Product_Variation
    class NLOrderWorkflow {
        <<module>>
        mammart_expire_sepay_orders()
        mammart_cancel_workflow_order()
        mammart_record_manual_refund()
        mammart_emit_contract_event()
    }
    class LIAccountOrders {
        <<module>>
        mammart_account_order_payment_status()
        mammart_account_order_fulfillment_status()
        mammart_account_order_refund_kind()
    }
    class YLProfileModule {
        <<module>>
        mm_cp_filter_age()
        mm_cp_review_dob_request()
        mm_cp_children()
        mm_cp_marketing_granted()
    }
    class RecurringPlan
    class RecurringAccount {
        +createPlan()
        +addPeriodToCart()
        +render()
    }
    class RecurringCheckout
    class RecurringRecords
    class WooProductEligibility {
        +read()
    }
    class RecurringOrderHooks
    class RecurringOrderEvents
    class NlOrderEventAdapter
    class RecurringReminderScan
    class WooReminderMailer
    class YlProfileAdapter
    class WooOrderAdapter

    WC_Product <|-- WC_Product_Simple
    WC_Product_Simple <|-- WC_Product_Variation
    ALStorefront ..> WC_Cart : storefront and checkout
    ALStorefront ..> LIAccountOrders : Woo account
    ALStorefront ..> RecurringAccount : mm-plans
    NLOrderWorkflow ..> WC_Order : updates and emits
    LIAccountOrders ..> WC_Order : reads with view_order
    YLProfileModule ..> WC_Product : filters by month limits
    RecurringAccount --> RecurringRecords : Plan and Period
    RecurringAccount --> RecurringCheckout : cart
    RecurringAccount ..> WooProductEligibility : validate selection
    WooProductEligibility ..> WC_Product : canonical and legacy flags
    RecurringCheckout ..> WC_Cart : stores context
    RecurringCheckout ..> WC_Order : persists context
    RecurringRecords ..> RecurringPlan : hydrates and saves
    RecurringOrderHooks ..> NLOrderWorkflow : consumes saved events
    RecurringOrderHooks --> RecurringOrderEvents
    RecurringOrderEvents --> RecurringRecords
    RecurringOrderEvents --> NlOrderEventAdapter
    NlOrderEventAdapter ..> WC_Order : reads LO metadata
    RecurringReminderScan --> RecurringRecords
    RecurringReminderScan --> WooReminderMailer
    YlProfileAdapter ..> YLProfileModule : reads profiles and consent
    WooOrderAdapter ..> WC_Order : reads discount and coupon line
```

| Phạm vi | Tuần 2 | Bổ sung trong Tuần 3 |
| --- | --- | --- |
| KH, AL, NL | WooCommerce làm nguồn danh mục, giỏ, checkout, tồn và đơn. AL nối giao diện, NL tích hợp quy trình COD/SePay. | KH chuẩn hóa bộ thử và cờ SKU demo. AL chỉnh điều hướng và mobile. NL làm cứng kiểm trạng thái, hoàn và đường sửa đơn. |
| LI | Hai trang tài khoản đọc và kiểm quyền WooCommerce. | Mã đơn ở 390 px, tiêu đề an toàn, hai nhãn trạng thái và cách nhận biết hoàn toàn bộ từ NL/WooCommerce. |
| YL | Hồ sơ và lọc theo tuổi. | Nhập nhãn có nguồn. Thêm version DOB và khóa khi duyệt. |
| LO | `RecurringPlan` và service giả lập sự kiện và mail. | `RecurringAccount`, `RecurringCheckout`, `RecurringRecords`, adapter NL và scheduler dùng Woo thật. UI tích hợp nhận SKU đã được đánh dấu đủ điều kiện. |
| PH | Mô hình voucher và luật ưu đãi Stage-based trong sandbox. | Các adapter đọc Woo/YL hoạt động ở chế độ chỉ đọc. `YlProfileAdapter` chưa đăng ký nhận `mm_cp_dob_approved` hay dùng version đó làm revision chuẩn. |

LI đọc trạng thái xử lý, thanh toán và hoàn tiền từ cùng đối tượng WooCommerce mà NL cập nhật. Luồng quản lý trạng thái đơn, tiền, kho và duyệt DOB có điểm nối riêng trong [bảng truy vết](TRACEABILITY.md). [BT3 phân công và quan hệ dùng chung](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.yhzfnxbclo2c) · [BT3 Class Stage-based](https://docs.google.com/document/d/11ePVvw8QbVp3KUSlK47xE5421BQdK1AaTt4tGLz2jS0/edit?tab=t.5xz5e9ng2zao) · [Quyết định Tuần 1–2](https://docs.google.com/document/d/1ntUA5mRWMojti0ZbJBJRM0kG1JPIVqfSqVuJqJUNJOo/edit?tab=t.crclfxplre5l)

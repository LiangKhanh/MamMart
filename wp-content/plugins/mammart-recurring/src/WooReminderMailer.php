<?php

declare(strict_types=1);

namespace Mammart\Recurring;

final class WooReminderMailer
{
    public function send(array $plan, array $period): ?string
    {
        $customer = get_user_by('id', (int) $plan['customer_id']);
        if (!$customer || !is_email($customer->user_email)) {
            return 'RECIPIENT_UNAVAILABLE';
        }
        $product = wc_get_product((int) ($plan['variation_id'] ?? $plan['product_id']));
        if (!$product) {
            return 'PRODUCT_UNAVAILABLE';
        }

        $link = add_query_arg('mammart_lo_period', $period['period_id'], wc_get_account_endpoint_url('mm-plans'))
            . '#mammart-lo-period-' . $period['period_id'];
        $message = sprintf(
            "Đã đến gần ngày mua dự kiến theo kế hoạch của bạn.\n\nSản phẩm: %s\nSố lượng: %d\nNgày dự kiến: %s\n\nXem kỳ mua và chủ động mua theo kế hoạch: %s\n",
            wp_strip_all_tags($product->get_name()), $plan['quantity'], $period['expected_date'], $link,
        );

        return wp_mail($customer->user_email, 'Mầm Mart · Nhắc mua theo kế hoạch', $message) ? null : 'WP_MAIL_FAILED';
    }

    public function dataSource(int $productId): ?string
    {
        $product = wc_get_product($productId);
        if (!$product) {
            return null;
        }
        if ($product->get_meta('_mammart_lo_data_source') === 'T3-LO DEMO DATA') {
            return 'T3-LO DEMO DATA';
        }
        return $product->get_meta('_source_file') !== '' ? 'T2-KH DATA' : null;
    }
}

<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class WooProductAdapter implements ProductSource
{
    public function read(string $sku): array
    {
        if (!function_exists('wc_get_product_id_by_sku') || !function_exists('wc_get_product')) {
            return ['status' => 'BLOCKED', 'reason' => 'WOO_PRODUCT_API_UNAVAILABLE'];
        }
        if ($sku === '') { return ['status' => 'INVALID_DATA']; }
        $product = wc_get_product(wc_get_product_id_by_sku($sku));
        if (!$product || $product->get_sku() !== $sku) { return ['status' => 'PRODUCT_NOT_FOUND']; }
        if ($product->is_type('variable')) {
            return ['status' => 'BLOCKED', 'reason' => 'EXPLICIT_VARIATION_REQUIRED'];
        }
        $categories = $product->get_category_ids();
        $variation = $product->is_type('variation');
        if ($variation && !$categories) {
            $parent = wc_get_product($product->get_parent_id());
            $categories = $parent ? $parent->get_category_ids() : [];
        }
        return ['status' => 'OK', 'product' => [
            'product_id' => (int) $product->get_id(),
            'parent_id' => $variation ? (int) $product->get_parent_id() : null,
            'variation_id' => $variation ? (int) $product->get_id() : null,
            'sku' => $product->get_sku(), 'price_vnd' => (string) $product->get_price(),
            'category_ids' => array_map('intval', $categories),
            'on_sale' => (bool) $product->is_on_sale(), 'source' => 'WooCommerce CRUD',
        ]];
    }

    public static function eligible(array $product, array $config): ?bool
    {
        if (empty($config['approved_skus']) || empty($config['approved_gear_category_ids']) ||
            empty($config['excluded_food_category_ids'])) { return null; }
        // An explicit SKU is required for EACH variation. Category inheritance is
        // descriptive only; it never opts an unlisted variation into the campaign.
        if (array_intersect($product['category_ids'], $config['excluded_food_category_ids'])) { return false; }
        return in_array($product['sku'], $config['approved_skus'], true) &&
            (bool) array_intersect($product['category_ids'], $config['approved_gear_category_ids']);
    }
}

final class WooOrderAdapter
{
    public function read(int $orderId, int $customerId): array
    {
        if ($orderId < 1 || $customerId < 1) { return ['status' => 'WRONG_OWNER']; }
        if (!function_exists('wc_get_order')) { return ['status' => 'BLOCKED', 'reason' => 'WOO_ORDER_API_UNAVAILABLE']; }
        $order = wc_get_order($orderId);
        if (!$order || !is_a($order, 'WC_Order') || (int) $order->get_customer_id() !== $customerId) {
            return ['status' => 'WRONG_OWNER'];
        }
        $lines = [];
        foreach ($order->get_items('line_item') as $item) {
            $product = $item->get_product();
            $lines[] = ['product_id' => (int) $item->get_product_id(),
                'variation_id' => (int) $item->get_variation_id(),
                'sku' => $product ? $product->get_sku() : null,
                'quantity' => $item->get_quantity(),
                'subtotal_before_discount' => (string) $item->get_subtotal(),
                'total_after_discount' => (string) $item->get_total()];
        }
        $coupons = [];
        foreach ($order->get_items('coupon') as $item) {
            $coupons[] = ['code' => $item->get_code(), 'coupon_id' => $this->orderCouponId($item),
                'discount' => (string) $item->get_discount(), 'discount_tax' => (string) $item->get_discount_tax()];
        }
        return ['status' => 'OK', 'order' => ['order_id' => (int) $order->get_id(),
            'customer_id' => (int) $order->get_customer_id(), 'order_status' => $order->get_status(),
            'payment_method' => $order->get_payment_method(),
            // Do not infer payment from processing/confirmed or overwrite NL's field.
            'payment_status' => $order->get_meta('_mammart_payment_status') ?: 'UNKNOWN',
            'cancelled_by' => $order->get_meta('_mammart_cancelled_by') ?: null,
            'discount_total' => (string) $order->get_discount_total(),
            'shipping_total' => (string) $order->get_shipping_total(),
            'refunded_total' => (string) $order->get_total_refunded(),
            'refund_pending_amount' => $order->get_meta('_mammart_refund_amount') ?: null,
            'total' => (string) $order->get_total(), 'currency' => $order->get_currency(),
            'lines' => $lines, 'coupons' => $coupons,
            'usage_decision' => 'PENDING_POLICY', 'source' => 'WC_Order CRUD (HPOS-compatible)']];
    }

    private function orderCouponId(\WC_Order_Item_Coupon $item): ?int
    {
        // The saved line identifies the historical coupon even if its code is reused.
        $info = $item->get_meta('coupon_info', true);
        if (is_string($info) && $info !== '') {
            $data = json_decode($info, true);
            $id = $data[0] ?? null;
        } else {
            $data = (array) $item->get_meta('coupon_data', true);
            $id = $data['id'] ?? null;
        }
        if (!is_int($id) && !is_string($id)) { return null; }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    public function observeEvent(array $event, int $customerId): array
    {
        if (empty($event['event_id']) || empty($event['event_name']) || empty($event['woo_order_id']) ||
            (int) ($event['customer_id'] ?? 0) !== $customerId) { return ['status' => 'INVALID_EVENT']; }
        if (!in_array($event['event_name'], ['OrderPlaced', 'PaymentConfirmed', 'OrderCompleted', 'OrderCancelled'], true)) {
            return ['status' => 'INVALID_EVENT'];
        }
        $read = $this->read((int) $event['woo_order_id'], $customerId);
        if ($read['status'] !== 'OK') { return $read; }
        return ['status' => 'PENDING_POLICY', 'reason' => 'ORDER_USAGE_MAPPING_UNCONFIRMED',
            'event_id' => $event['event_id'], 'order' => $read['order']];
    }
}

final class WooCartAdapter
{
    public function read(): array
    {
        if (!function_exists('WC') || !function_exists('get_current_user_id') || !WC()->cart) {
            return ['status' => 'BLOCKED', 'reason' => 'WOO_CART_RUNTIME_UNAVAILABLE'];
        }
        $customer = (int) get_current_user_id();
        if ($customer < 1) { return ['status' => 'WRONG_OWNER']; }
        $lines = [];
        foreach (WC()->cart->get_cart() as $line) {
            $product = $line['data'] ?? null;
            if (!$product || !$product->get_sku()) { return ['status' => 'INVALID_DATA']; }
            $lines[] = ['sku' => $product->get_sku(), 'quantity' => $line['quantity']];
        }
        return ['status' => 'OK', 'cart' => ['customer_id' => $customer, 'lines' => $lines,
            'shipping_vnd' => (string) WC()->cart->get_shipping_total(),
            'coupon_codes' => WC()->cart->get_applied_coupons(),
            'source' => 'server WC cart; not customer request']];
    }
}

final class PricingPreview
{
    private ProductSource $products;
    private array $config;
    public function __construct(ProductSource $products, array $config) { $this->products = $products; $this->config = $config; }

    public function quote(array $lines, string $shipping): array
    {
        $ready = Policy::readiness($this->config);
        if ($ready['status'] !== 'READY') { return $ready; }
        if (!$lines || !preg_match('/^\d+(?:\.0+)?$/D', $shipping) || (float) $shipping > 100000000) {
            return ['status' => 'INVALID_DATA'];
        }
        $subtotal = 0; $eligible = 0;
        foreach ($lines as $line) {
            if (!is_string($line['sku'] ?? null) || !is_int($line['quantity'] ?? null) ||
                $line['quantity'] < 1 || $line['quantity'] > 1000) { return ['status' => 'INVALID_DATA']; }
            $read = $this->products->read($line['sku']);
            if ($read['status'] !== 'OK') { return $read; }
            $product = $read['product'];
            if (!preg_match('/^\d+(?:\.0+)?$/D', $product['price_vnd']) || (float) $product['price_vnd'] > 100000000) {
                return ['status' => 'PENDING_POLICY', 'reason' => 'FRACTIONAL_OR_UNSUPPORTED_PRICE'];
            }
            $amount = (int) $product['price_vnd'] * $line['quantity'];
            $subtotal += $amount;
            if (WooProductAdapter::eligible($product, $this->config) === true) { $eligible += $amount; }
        }
        if ($eligible === 0) { return ['status' => 'NO_ELIGIBLE_ITEMS']; }
        if ($eligible < $this->config['minimum_vnd']) { return ['status' => 'MINIMUM_NOT_MET']; }
        $discount = intdiv($eligible * 15 + 50, 100);
        if ($this->config['cap_vnd'] !== null) { $discount = min($discount, $this->config['cap_vnd']); }
        return ['status' => 'PREVIEW_ONLY', 'subtotal_vnd' => $subtotal, 'eligible_subtotal_vnd' => $eligible,
            'discount_vnd' => $discount, 'shipping_vnd' => (int) $shipping,
            'total_vnd' => $subtotal - $discount + (int) $shipping, 'applied_to_woo_cart' => false];
    }
}

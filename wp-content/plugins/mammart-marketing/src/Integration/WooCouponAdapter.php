<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class WooCouponAdapter implements CouponPort
{
    private array $config;
    public function __construct(array $config) { $this->config = $config; }

    public function read(string $code): array
    {
        if (!class_exists('WC_Coupon') || !function_exists('wc_get_coupon_id_by_code')) {
            return ['status' => 'BLOCKED', 'reason' => 'WOO_COUPON_API_UNAVAILABLE'];
        }
        $id = (int) wc_get_coupon_id_by_code($code);
        if (!$id) { return ['status' => 'NOT_FOUND']; }
        $coupon = new \WC_Coupon($id);
        return ['status' => 'OK', 'coupon' => ['coupon_id' => $id, 'code' => $coupon->get_code(),
            'campaign_id' => $coupon->get_meta('_mm_ph_campaign'),
            'baby_id' => (int) $coupon->get_meta('_mm_ph_baby_id'),
            'customer_id' => (int) $coupon->get_meta('_mm_ph_customer_id'),
            'issue_key' => $coupon->get_meta('_mm_ph_issue_key'),
            'source_revision' => $coupon->get_meta('_mm_ph_source_revision'),
            'issued_at' => (int) $coupon->get_meta('_mm_ph_issued_at'),
            'expires_at_exclusive' => (int) $coupon->get_meta('_mm_ph_expires_exclusive'),
            'discount_type' => $coupon->get_discount_type(), 'amount' => (string) $coupon->get_amount(),
            'usage_count' => (int) $coupon->get_usage_count()]];
    }

    public function ensure(array $issue): array
    {
        $ready = Policy::readiness($this->config);
        if ($ready['status'] !== 'READY') { return $ready; }
        // Dormant writer: no entrypoint installs guards or grants this switch.
        if (($this->config['allow_coupon_writes'] ?? false) !== true ||
            ($this->config['mode'] ?? '') !== 'integration-local-enabled' ||
            !function_exists('wp_get_environment_type') || wp_get_environment_type() !== 'local' ||
            !defined('MAMMART_PH_LOCAL_GUARDS_READY') || MAMMART_PH_LOCAL_GUARDS_READY !== true) {
            return ['status' => 'BLOCKED', 'reason' => 'LIVE_COUPON_WRITES_DISABLED'];
        }
        // No such native hook callbacks are shipped/enabled by this partial release.
        // A constant or changing config alone must not open the writer.
        if (!is_callable([CouponValidation::class, 'wooValid']) ||
            !is_callable([CouponValidation::class, 'wooProductValid']) ||
            !function_exists('has_filter') ||
            has_filter('woocommerce_coupon_is_valid', [CouponValidation::class, 'wooValid']) === false ||
            has_filter('woocommerce_coupon_is_valid_for_product', [CouponValidation::class, 'wooProductValid']) === false) {
            return ['status' => 'BLOCKED', 'reason' => 'NATIVE_CHECKOUT_GUARDS_NOT_IMPLEMENTED'];
        }
        $existing = $this->read($issue['code']);
        if ($existing['status'] === 'OK') {
            $c = $existing['coupon'];
            if ($c['issue_key'] !== $issue['issue_key'] || $c['customer_id'] !== $issue['customer_id'] ||
                $c['baby_id'] !== $issue['baby_id'] || $c['campaign_id'] !== $issue['campaign_id'] ||
                $c['source_revision'] !== $issue['source_revision'] || $c['discount_type'] !== 'percent' ||
                (float) $c['amount'] !== 15.0 || $c['expires_at_exclusive'] !== $issue['expires_at_exclusive']) {
                return ['status' => 'BLOCKED', 'reason' => 'COUPON_RECOVERY_CONFLICT'];
            }
            return ['status' => 'READY', 'coupon_id' => $c['coupon_id'], 'recovered' => true];
        }
        if ($existing['status'] !== 'NOT_FOUND') { return $existing; }
        $productIds = [];
        $products = new WooProductAdapter();
        foreach ($this->config['approved_skus'] as $sku) {
            $read = $products->read($sku);
            if ($read['status'] !== 'OK' || WooProductAdapter::eligible($read['product'], $this->config) !== true) {
                return ['status' => 'BLOCKED', 'reason' => 'WHITELIST_SOURCE_MISMATCH'];
            }
            $productIds[] = $read['product']['product_id'];
        }
        // A VND cap is not WC_Coupon maximum_amount (which is maximum spend).
        // Until a native discount-cap adapter is approved and verified, reject it.
        if ($this->config['cap_vnd'] !== null) { return ['status' => 'BLOCKED', 'reason' => 'NATIVE_CAP_ADAPTER_NOT_IMPLEMENTED']; }
        if ($this->config['minimum_vnd'] !== 0) { return ['status' => 'BLOCKED', 'reason' => 'NATIVE_ELIGIBLE_MINIMUM_ADAPTER_NOT_IMPLEMENTED']; }
        $coupon = new \WC_Coupon();
        $coupon->set_code($issue['code']); $coupon->set_discount_type('percent'); $coupon->set_amount(15);
        $coupon->set_product_ids($productIds); $coupon->set_free_shipping(false);
        $coupon->set_individual_use(true); $coupon->set_usage_limit(1); $coupon->set_usage_limit_per_user(1);
        $coupon->set_date_expires($issue['expires_at_exclusive'] - 1);
        foreach (['campaign_id' => '_mm_ph_campaign', 'baby_id' => '_mm_ph_baby_id',
            'customer_id' => '_mm_ph_customer_id', 'issue_key' => '_mm_ph_issue_key',
            'source_revision' => '_mm_ph_source_revision', 'issued_at' => '_mm_ph_issued_at',
            'expires_at_exclusive' => '_mm_ph_expires_exclusive'] as $key => $meta) {
            $coupon->update_meta_data($meta, $issue[$key]);
        }
        $id = (int) $coupon->save();
        if (!$id) { throw new \RuntimeException('Woo did not save coupon.'); }
        return ['status' => 'READY', 'coupon_id' => $id, 'recovered' => false];
    }
}

/** Explicit validation API only; no checkout filters are registered in this release. */
final class CouponValidation
{
    public static function check(array $coupon, int $customerId, int $now, array $appliedCodes): array
    {
        if (empty($coupon['issue_key']) || empty($coupon['campaign_id'])) { return ['status' => 'NOT_PH_COUPON']; }
        if ($customerId < 1 || $customerId !== $coupon['customer_id']) { return ['status' => 'WRONG_OWNER']; }
        if ($now < $coupon['issued_at']) { return ['status' => 'NOT_YET_ISSUED']; }
        if (!$coupon['expires_at_exclusive'] || $now >= $coupon['expires_at_exclusive']) { return ['status' => 'EXPIRED']; }
        if ($coupon['usage_count'] > 0) { return ['status' => 'ALREADY_USED']; }
        if (count($appliedCodes) > 1 || (count($appliedCodes) === 1 &&
            strtolower($appliedCodes[0]) !== strtolower($coupon['code']))) { return ['status' => 'ONE_COUPON_PER_ORDER']; }
        return ['status' => 'IDENTITY_VALID', 'pricing_and_usage_policy_checked' => false];
    }
}

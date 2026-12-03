<?php
declare(strict_types=1);

// Standalone contract doubles. Never load this file into WordPress.
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { http_response_code(403); exit('CLI doubles only'); }
require_once dirname(__DIR__, 2) . '/src/Integration/bootstrap.php';

function mm_cp_children($customer): array { return array_values(array_filter($GLOBALS['fixture']['profiles'], static fn($r) => $r['customer_id'] === $customer)); }
function mm_cp_marketing_granted($customer): bool { return $GLOBALS['consent'][$customer] ?? false; }
function mm_cp_last_request($child) { return $GLOBALS['reviews'][$child] ?? null; }
function mm_cp_get_marketing_audience($today = null): array
{
    $rows = [];
    foreach ($GLOBALS['fixture']['profiles'] as $r) {
        if (mm_cp_marketing_granted($r['customer_id']) && $r['dob_consent_at']) {
            $rows[] = $r + ['marketing_granted_at' => $GLOBALS['grants'][$r['customer_id']]];
        }
    }
    return $rows;
}

final class FakeProduct
{
    public array $data;
    public function __construct(array $data) { $this->data = $data; }
    public function get_id() { return $this->data['id']; }
    public function get_sku() { return $this->data['sku']; }
    public function get_price() { return $this->data['price']; }
    public function get_category_ids() { return $this->data['categories']; }
    public function is_type($type) { return $this->data['type'] === $type; }
    public function get_parent_id() { return $this->data['parent'] ?? 0; }
    public function is_on_sale() { return $this->data['sale'] ?? false; }
}
function wc_get_product_id_by_sku($sku) { foreach ($GLOBALS['fixture']['products'] as $p) { if ($p['sku'] === $sku) { return $p['id']; } } return 0; }
function wc_get_product($id) { foreach ($GLOBALS['fixture']['products'] as $p) { if ($p['id'] === $id) { return new FakeProduct($p); } } return false; }
function wc_get_coupon_id_by_code($code) { return isset($GLOBALS['wooCoupons'][$code]) ? $GLOBALS['wooCoupons'][$code]['coupon_id'] : 0; }

final class WC_Coupon
{
    private array $row;
    public function __construct($id) { foreach ($GLOBALS['wooCoupons'] as $r) { if ($r['coupon_id'] === $id) { $this->row = $r; return; } } throw new RuntimeException('Unknown fake coupon'); }
    public function get_code() { return $this->row['code']; }
    public function get_meta($key) { return $this->row['meta'][$key] ?? ''; }
    public function get_discount_type() { return 'percent'; }
    public function get_amount() { return '15'; }
    public function get_usage_count() { return $this->row['usage_count'] ?? 0; }
}

final class FakeLine
{
    public function get_product() { return wc_get_product(301); }
    public function get_product_id() { return 301; }
    public function get_variation_id() { return 0; }
    public function get_quantity() { return 2; }
    public function get_subtotal() { return '400000'; }
    public function get_total() { return '340000'; }
}
final class WC_Order_Item_Coupon
{
    public function get_code() { return 't3-fake-code'; }
    public function get_meta($key, $single = true) { return $GLOBALS['order']['coupon_meta'][$key] ?? ''; }
    public function get_discount() { return '60000'; }
    public function get_discount_tax() { return '0'; }
}
final class WC_Order
{
    public array $data;
    public function __construct(array $data) { $this->data = $data; }
    public function get_id() { return 401; }
    public function get_customer_id() { return 201; }
    public function get_status() { return $this->data['status']; }
    public function get_payment_method() { return 'mammart_sepay'; }
    public function get_meta($key) { return $this->data['meta'][$key] ?? ''; }
    public function get_items($type) { return $type === 'coupon' ? [new WC_Order_Item_Coupon()] : [new FakeLine()]; }
    public function get_discount_total() { return '60000'; }
    public function get_shipping_total() { return '20000'; }
    public function get_total_refunded() { return $this->data['refunded_total'] ?? '0'; }
    public function get_total() { return '360000'; }
    public function get_currency() { return 'VND'; }
}
function wc_get_order($id) { return $id === 401 ? new WC_Order($GLOBALS['order']) : false; }

final class SimulationCouponPort implements \MamMart\Marketing\Integration\CouponPort
{
    private \MamMart\Marketing\FakeRepository $repository;
    public bool $failAfterSave = false;
    public function __construct(string $path) { $this->repository = new \MamMart\Marketing\FakeRepository($path, ['coupons' => []]); }
    public function ensure(array $issue): array
    {
        $result = $this->repository->transaction(static function (array &$s) use ($issue): array {
            if (!isset($s['coupons'][$issue['code']])) {
                $s['coupons'][$issue['code']] = $issue + ['simulated' => true];
                $s['coupons'][$issue['code']]['coupon_id'] = 900 + count($s['coupons']);
            }
            return ['status' => 'READY', 'coupon_id' => $s['coupons'][$issue['code']]['coupon_id']];
        });
        if ($this->failAfterSave) { throw new RuntimeException('Injected crash after external save'); }
        return $result;
    }
    public function read(string $code): array { return ['status' => 'OK', 'coupon' => $this->repository->snapshot()['coupons'][$code] ?? null]; }
    public function count(): int { return count($this->repository->snapshot()['coupons']); }
}

function resetFixture(): void
{
    $GLOBALS['fixture'] = json_decode(file_get_contents(dirname(__DIR__, 2) . '/fixtures/t3/simulation.json'), true, 512, JSON_THROW_ON_ERROR);
    $GLOBALS['consent'] = [201 => true, 202 => true]; $GLOBALS['reviews'] = [];
    $GLOBALS['grants'] = [201 => '2026-10-01 09:00:00', 202 => '2026-10-01 09:00:00'];
    $GLOBALS['order'] = ['status' => 'confirmed', 'meta' => ['_mammart_payment_status' => 'Paid']];
    $GLOBALS['wooCoupons'] = [];
}

function trialConfig(): array
{
    return array_replace(require dirname(__DIR__, 2) . '/config/integration.php', [
        'mode' => 'SIMULATION ONLY', 'source_timezone' => 'Asia/Ho_Chi_Minh', 'baseline_approved' => true,
        'approved_skus' => ['T3-FAKE-BOWL'], 'approved_gear_category_ids' => [11], 'excluded_food_category_ids' => [12],
        'pricing_confirmed' => true, 'minimum_vnd' => 0, 'cap_vnd' => null,
        'sale_policy' => 'CURRENT_WOO_PRICE', 'tax_policy' => 'NO_TAX', 'rounding_policy' => 'HALF_UP_VND',
        'date_boundary_confirmed' => true, 'late_registration_confirmed' => true,
        'late_anchor' => 'MAX_PROFILE_CREATED_AND_GRANT', 'late_registration_policy' => 'CALENDAR_NEXT_DAY',
        'dob_after_issue_confirmed' => true, 'usage_confirmed' => true, 'usage_policy' => 'EXTERNALLY_MANAGED',
    ]);
}
function same($actual, $expected): void { if ($actual !== $expected) { throw new RuntimeException('expected=' . json_encode($expected) . ' actual=' . json_encode($actual)); } }

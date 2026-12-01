<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use WC_Product;

require_once __DIR__ . '/RecurringCheckout.php';

final class RecurringAccount
{
    private const ENDPOINT = 'mm-plans';
    private const NONCE = 'mammart_lo_account';
    private const DEMO_ID = 247;
    private const DEMO_SKU = 'T3-LO-DEMO-DIAPER-M-01';
    private const DEMO_SOURCE = 'T3-LO DEMO DATA';

    public function __construct(
        private readonly RecurringRecords $records,
        private readonly RecurringCheckout $checkout,
    ) {
    }

    public function registerHooks(): void
    {
        add_filter('woocommerce_get_query_vars', [$this, 'queryVars']);
        add_filter('woocommerce_account_menu_items', [$this, 'menu'], 20);
        add_action('woocommerce_account_mm-plans_endpoint', [$this, 'render']);
        add_action('init', [$this, 'refreshRewriteRules'], 99);
        add_action('template_redirect', [$this, 'handlePost']);
    }

    public function queryVars(array $variables): array
    {
        $variables[self::ENDPOINT] = self::ENDPOINT;
        return $variables;
    }

    public function menu(array $items): array
    {
        $logout = $items['customer-logout'] ?? null;
        unset($items['customer-logout']);
        $items[self::ENDPOINT] = 'Kế hoạch nhắc mua';
        if ($logout !== null) {
            $items['customer-logout'] = $logout;
        }
        return $items;
    }

    public function refreshRewriteRules(): void
    {
        if (!function_exists('WC') || !get_option('permalink_structure')) {
            return;
        }
        foreach ((array) get_option('rewrite_rules', []) as $rule) {
            if (str_contains((string) $rule, self::ENDPOINT . '=')) {
                return;
            }
        }
        // The plugin was already active when this endpoint was added. Use a soft flush only.
        flush_rewrite_rules(false);
    }

    public function createDemoPlan(int $quantity, int $cycle = 28): int
    {
        $customerId = $this->customerId();
        $product = $this->demoProduct(self::DEMO_ID);
        $planId = $this->records->createPlan($customerId, $product->get_id(), $quantity, $cycle);
        try {
            $this->records->createPeriod($planId, 'initial', null);
        } catch (Throwable $error) {
            wp_delete_post($planId, true);
            throw $error;
        }
        return $planId;
    }

    public function addPeriodToCart(int $planId, int $periodId): void
    {
        $customerId = $this->customerId();
        $plan = $this->records->plan($planId);
        if ($plan['customer_id'] !== (string) $customerId) {
            throw new DomainException('Bạn chỉ có thể mua theo kế hoạch của mình.');
        }
        $period = $this->records->period($periodId);
        if ($period['plan_id'] !== $plan['plan_id'] || $period['order_id'] !== null) {
            throw new DomainException('Kỳ mua này không còn khả dụng cho kế hoạch đã chọn.');
        }

        $product = $this->demoProduct((int) $plan['product_id']);
        $price = $product->get_price();
        if (!is_numeric($price) || (float) $price < 0 || !$product->is_purchasable()) {
            throw new DomainException('Sản phẩm chưa có giá bán hợp lệ.');
        }
        if (!$product->is_in_stock()) {
            throw new DomainException('Sản phẩm đã hết hàng.');
        }
        $cart = WC()->cart;
        $inCart = $cart->get_cart_item_quantities()[$product->get_stock_managed_by_id()] ?? 0;
        $context = $this->checkout->cartContext($cart->get_cart());
        $samePeriod = $context !== null && $context['plan_id'] === $plan['plan_id']
            && $context['period_id'] === $period['period_id'] && $context['order_role'] === $period['order_role'];
        $additionalQuantity = $samePeriod ? 0 : $plan['quantity'];
        if ($product->managing_stock() && ($product->get_stock_quantity() === null
            || $product->get_stock_quantity() - $inCart < $additionalQuantity)) {
            throw new DomainException('Số lượng trong kế hoạch và giỏ vượt quá tồn kho hiện tại.');
        }

        $this->checkout->addToCart($plan['plan_id'], $period['period_id'], $period['order_role']);
    }

    public function handlePost(): void
    {
        $action = $_POST['mammart_lo_action'] ?? null;
        if ($action === null || !function_exists('is_account_page') || !is_account_page() || !is_wc_endpoint_url(self::ENDPOINT)) {
            return;
        }

        $target = wc_get_account_endpoint_url(self::ENDPOINT);
        try {
            $this->customerId();
            $nonce = $_POST['_mammart_lo_nonce'] ?? null;
            if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), self::NONCE)) {
                throw new DomainException('Yêu cầu đã hết hạn. Vui lòng thử lại.');
            }
            if ($action === 'create') {
                $this->createDemoPlan($this->positiveInteger($_POST['quantity'] ?? null), $this->positiveInteger($_POST['cycle'] ?? '28'));
                wc_add_notice('Đã tạo kế hoạch chờ đơn đầu.', 'success');
            } elseif ($action === 'buy') {
                $this->addPeriodToCart($this->positiveInteger($_POST['plan_id'] ?? null), $this->positiveInteger($_POST['period_id'] ?? null));
                wc_add_notice('Đã thêm kỳ mua vào giỏ hàng.', 'success');
                $target = wc_get_cart_url();
            } else {
                throw new DomainException('Hành động không hợp lệ.');
            }
        } catch (DomainException | InvalidArgumentException | RuntimeException $error) {
            wc_add_notice(esc_html($error->getMessage()), 'error');
        }
        wp_safe_redirect($target, 303);
        exit;
    }

    public function render(): void
    {
        $customerId = get_current_user_id();
        if ($customerId < 1) {
            echo '<p>Vui lòng đăng nhập để dùng kế hoạch nhắc mua.</p>';
            return;
        }

        $url = wc_get_account_endpoint_url(self::ENDPOINT);
        echo '<h2>Kế hoạch nhắc mua</h2>';
        try {
            $product = $this->demoProduct(self::DEMO_ID);
            echo '<p>' . esc_html($product->get_name()) . ' · ' . esc_html(self::DEMO_SOURCE) . '</p>';
            echo '<form action="' . esc_url($url) . '" method="post">';
            wp_nonce_field(self::NONCE, '_mammart_lo_nonce');
            echo '<input type="hidden" name="mammart_lo_action" value="create">';
            echo '<p><label>Số lượng <input name="quantity" type="number" min="1" step="1" value="1" required></label></p>';
            echo '<p><label>Chu kỳ <select name="cycle"><option value="21">21 ngày</option>'
                . '<option value="28" selected>28 ngày</option><option value="35">35 ngày</option></select></label></p>';
            echo '<p><button class="button" type="submit">Tạo kế hoạch</button></p></form>';
        } catch (DomainException $error) {
            echo '<p>' . esc_html($error->getMessage()) . '</p>';
        }

        $plans = $this->records->plansForCustomer($customerId);
        if (!$plans) {
            echo '<p>Bạn chưa có kế hoạch nhắc mua.</p>';
            return;
        }

        $requestedPeriod = $_GET['mammart_lo_period'] ?? null;
        foreach ($plans as $plan) {
            $period = $this->records->openPeriod($plan);
            $statuses = [
                RecurringPlan::PENDING => 'Chờ đơn đầu',
                RecurringPlan::ACTIVE => 'Đang hoạt động',
                RecurringPlan::PAUSED => 'Tạm dừng',
                RecurringPlan::CANCELLED => 'Đã hủy',
            ];
            $fragment = $period === null ? '' : ' id="mammart-lo-period-' . esc_attr($period['period_id']) . '"';
            $current = $period !== null && $requestedPeriod === $period['period_id'] ? ' aria-current="true"' : '';
            echo '<div' . $fragment . $current . '><p>' . esc_html(sprintf('Kế hoạch #%s · %s · Chu kỳ %d ngày · Số lượng %d',
                $plan['plan_id'], $statuses[$plan['status']] ?? $plan['status'], $plan['frequency_days'], $plan['quantity'])) . '</p>';
            if ((int) $plan['product_id'] === self::DEMO_ID && $period !== null) {
                echo '<p>' . esc_html(self::DEMO_SKU . ' · ' . self::DEMO_SOURCE) . '</p>';
                if ($period['expected_date'] !== null) {
                    echo '<p>Ngày mua dự kiến ' . esc_html($period['expected_date']) . '</p>';
                }
                echo '<form action="' . esc_url($url) . '" method="post">';
                wp_nonce_field(self::NONCE, '_mammart_lo_nonce');
                echo '<input type="hidden" name="mammart_lo_action" value="buy">';
                echo '<input type="hidden" name="plan_id" value="' . esc_attr($plan['plan_id']) . '">';
                echo '<input type="hidden" name="period_id" value="' . esc_attr($period['period_id']) . '">';
                echo '<p><button class="button" type="submit">Mua theo kế hoạch</button></p></form>';
            }
            echo '</div>';
        }
    }

    private function customerId(): int
    {
        $customerId = get_current_user_id();
        if ($customerId < 1) {
            throw new DomainException('Vui lòng đăng nhập để dùng kế hoạch nhắc mua.');
        }
        return $customerId;
    }

    private function demoProduct(int $id): WC_Product
    {
        $product = $id === self::DEMO_ID ? wc_get_product($id) : false;
        if (!$product instanceof WC_Product || $product->get_sku() !== self::DEMO_SKU || $product->get_type() !== 'simple'
            || $product->get_status() !== 'publish'
            || $product->get_meta('_mammart_lo_data_source') !== self::DEMO_SOURCE) {
            throw new DomainException('Sản phẩm T3-LO DEMO DATA đã duyệt không khả dụng.');
        }
        if ((new WooProductEligibility())->read($product)['_is_recurring_eligible'] !== 1) {
            throw new DomainException('Sản phẩm demo không đủ điều kiện nhắc mua.');
        }
        return $product;
    }

    private function positiveInteger(mixed $value): int
    {
        if (!is_string($value) || (int) $value < 1 || (string) (int) $value !== $value) {
            throw new InvalidArgumentException('Số lượng, chu kỳ hoặc mã kế hoạch không hợp lệ.');
        }
        return (int) $value;
    }
}

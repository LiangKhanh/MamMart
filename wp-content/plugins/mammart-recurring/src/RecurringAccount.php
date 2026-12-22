<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use WC_Product;
use WC_Product_Variation;

require_once __DIR__ . '/RecurringCheckout.php';

final class RecurringAccount
{
    private const ENDPOINT = 'mm-plans';
    private const NONCE = 'mammart_lo_account';
    private const DEMO_SOURCE = 'T3-LO DEMO DATA';

    public function __construct(
        private RecurringRecords $records,
        private RecurringCheckout $checkout,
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

    public function createPlan(int $selectedProductId, int $quantity, int $cycle = 28): int
    {
        $customerId = $this->customerId();
        $selected = wc_get_product($selectedProductId);
        if (!$selected instanceof WC_Product) {
            throw new DomainException('Sản phẩm đã chọn không còn khả dụng.');
        }
        $variationId = $selected instanceof WC_Product_Variation ? $selected->get_id() : null;
        $productId = $variationId === null ? $selected->get_id() : $selected->get_parent_id();
        $this->planProduct(['product_id' => $productId, 'variation_id' => $variationId]);
        $planId = $this->records->createPlan($customerId, $productId, $quantity, $cycle, $variationId);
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

        $product = $this->planProduct($plan);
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
                if (($_POST['confirm_plan'] ?? null) !== '1') {
                    throw new DomainException('Vui lòng xác nhận đăng ký kế hoạch nhắc mua.');
                }
                $this->createPlan(
                    $this->positiveInteger($_POST['product_id'] ?? null),
                    $this->positiveInteger($_POST['quantity'] ?? null),
                    $this->positiveInteger($_POST['cycle'] ?? '28')
                );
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
        echo '<div class="mm-plans-wrap">';
        echo '<h2 class="mm-plans-heading">Kế hoạch nhắc mua</h2>';
        $choices = $this->productChoices();
        if ($choices) {
            echo '<form class="mm-plans-form" action="' . esc_url($url) . '" method="post">';
            wp_nonce_field(self::NONCE, '_mammart_lo_nonce');
            echo '<input type="hidden" name="mammart_lo_action" value="create">';
            echo '<div class="mm-plans-form__grid">';
            echo '<p class="mm-plans-field mm-plans-field--full"><label>Sản phẩm <select name="product_id" required><option value="">Chọn sản phẩm</option>';
            foreach ($choices as $id => $label) {
                echo '<option value="' . esc_attr((string) $id) . '">' . esc_html($label) . '</option>';
            }
            echo '</select></label></p>';
            echo '<p class="mm-plans-field"><label>Số lượng <input name="quantity" type="number" min="1" step="1" value="1" required></label></p>';
            echo '<p class="mm-plans-field"><label>Chu kỳ <select name="cycle"><option value="21">21 ngày</option>'
                . '<option value="28" selected>28 ngày</option><option value="35">35 ngày</option></select></label></p>';
            echo '</div>';
            echo '<p class="mm-plans-confirm"><label><input type="checkbox" name="confirm_plan" value="1" required> Tôi xác nhận đăng ký nhắc mua cho sản phẩm đã chọn.</label></p>';
            echo '<p class="mm-plans-note">Kế hoạch bắt đầu sau khi đơn đầu hoàn tất. Bạn tự xác nhận và đặt từng đơn hàng.</p>';
            echo '<p class="mm-plans-actions"><button class="button mm-plan-btn" type="submit">Tạo kế hoạch</button></p></form>';
        } else {
            echo '<p class="mm-plans-empty">Hiện chưa có sản phẩm đủ điều kiện nhắc mua.</p>';
        }

        $plans = $this->records->plansForCustomer($customerId);
        if (!$plans) {
            echo '<p class="mm-plans-empty">Bạn chưa có kế hoạch nhắc mua.</p></div>';
            return;
        }

        echo '<div class="mm-plans-list">';
        $requestedPeriod = $_GET['mammart_lo_period'] ?? null;
        foreach ($plans as $plan) {
            $period = $this->records->openPeriod($plan);
            $statuses = [
                RecurringPlan::PENDING => 'Chờ đơn đầu',
                RecurringPlan::ACTIVE => 'Đang hoạt động',
                RecurringPlan::PAUSED => 'Tạm dừng',
                RecurringPlan::CANCELLED => 'Đã hủy',
            ];
            $statusSlug = strtolower((string) $plan['status']);
            $fragment = $period === null ? '' : ' id="mammart-lo-period-' . esc_attr($period['period_id']) . '"';
            $current = $period !== null && $requestedPeriod === $period['period_id'] ? ' aria-current="true"' : '';
            echo '<div class="mm-plan-card is-' . esc_attr($statusSlug) . '"' . $fragment . $current . '>';
            echo '<p class="mm-plan-card__head">' . esc_html(sprintf('Kế hoạch #%s · %s · Chu kỳ %d ngày · Số lượng %d',
                $plan['plan_id'], $statuses[$plan['status']] ?? $plan['status'], $plan['frequency_days'], $plan['quantity'])) . '</p>';
            if ($period !== null) {
                try {
                    $product = $this->planProduct($plan);
                } catch (DomainException $error) {
                    echo '<p class="mm-plan-card__err">' . esc_html($error->getMessage()) . '</p></div>';
                    continue;
                }
                $label = $product->get_name() . ' · ' . $product->get_sku();
                if ($product->get_meta('_mammart_lo_data_source') === self::DEMO_SOURCE) {
                    $label .= ' · ' . self::DEMO_SOURCE;
                }
                echo '<p class="mm-plan-card__product">' . esc_html($label) . '</p>';
                if ($period['expected_date'] !== null) {
                    echo '<p class="mm-plan-card__date">Ngày mua dự kiến ' . esc_html($period['expected_date']) . '</p>';
                }
                echo '<form class="mm-plan-card__form" action="' . esc_url($url) . '" method="post">';
                wp_nonce_field(self::NONCE, '_mammart_lo_nonce');
                echo '<input type="hidden" name="mammart_lo_action" value="buy">';
                echo '<input type="hidden" name="plan_id" value="' . esc_attr($plan['plan_id']) . '">';
                echo '<input type="hidden" name="period_id" value="' . esc_attr($period['period_id']) . '">';
                echo '<p class="mm-plan-card__actions"><button class="button mm-plan-btn mm-plan-btn--outline" type="submit">Mua theo kế hoạch</button></p></form>';
            }
            echo '</div>';
        }
        echo '</div></div>';
    }

    private function customerId(): int
    {
        $customerId = get_current_user_id();
        if ($customerId < 1) {
            throw new DomainException('Vui lòng đăng nhập để dùng kế hoạch nhắc mua.');
        }
        return $customerId;
    }

    private function productChoices(): array
    {
        $choices = [];
        $ids = get_posts([
            'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids',
            'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC',
            'meta_query' => [
                'relation' => 'OR',
                ['key' => '_recurring_eligible', 'value' => '1'],
                ['key' => '_is_recurring_eligible', 'value' => '1'],
            ],
        ]);
        foreach ($ids as $id) {
            $parent = wc_get_product($id);
            if (!$parent instanceof WC_Product) {
                continue;
            }
            $variants = $parent->get_type() === 'variable' ? $parent->get_children() : [null];
            foreach ($variants as $variantId) {
                try {
                    $product = $this->planProduct(['product_id' => $id, 'variation_id' => $variantId]);
                } catch (DomainException $error) {
                    // An invalid or conflicting flag must not make other products unavailable.
                    continue;
                }
                $label = $parent->get_name();
                if ($product instanceof WC_Product_Variation) {
                    $label .= ' · ' . wc_get_formatted_variation($product, true);
                }
                $choices[$product->get_id()] = $label . ' · ' . $product->get_sku();
            }
        }
        return $choices;
    }

    private function planProduct(array $plan): WC_Product
    {
        $parentId = (int) $plan['product_id'];
        $parent = wc_get_product($parentId);
        if (!$parent instanceof WC_Product || $parent->get_status() !== 'publish') {
            throw new DomainException('Sản phẩm trong kế hoạch không còn khả dụng.');
        }
        if ((new WooProductEligibility())->read($parent)['_is_recurring_eligible'] !== 1) {
            throw new DomainException('Sản phẩm trong kế hoạch không đủ điều kiện nhắc mua.');
        }
        if ($plan['variation_id'] === null && $parent->get_type() === 'simple') {
            return $parent;
        }

        $variation = $plan['variation_id'] === null ? false : wc_get_product((int) $plan['variation_id']);
        if (!$variation instanceof WC_Product_Variation || $variation->get_parent_id() !== $parentId
            || $variation->get_status() !== 'publish') {
            throw new DomainException('Biến thể trong kế hoạch không còn khả dụng.');
        }
        return $variation;
    }

    private function positiveInteger(mixed $value): int
    {
        if (!is_string($value) || (int) $value < 1 || (string) (int) $value !== $value) {
            throw new InvalidArgumentException('Số lượng, chu kỳ hoặc mã kế hoạch không hợp lệ.');
        }
        return (int) $value;
    }
}

<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use DomainException;
use RuntimeException;
use Throwable;
use WC_Order;
use WC_Product_Variation;
use WP_REST_Request;

require_once __DIR__ . '/RecurringRecords.php';
require_once __DIR__ . '/NlOrderEventAdapter.php';
require_once __DIR__ . '/WooProductEligibility.php';

final class RecurringCheckout
{
    public const CART_KEY = 'mammart_lo_context';

    private ?array $classic = null;
    private ?int $blockOrderId = null;

    public function __construct(private readonly RecurringRecords $records)
    {
    }

    public function registerHooks(): void
    {
        add_action('woocommerce_checkout_create_order', [$this, 'prepareClassic']);
        add_action('woocommerce_checkout_update_order_meta', [$this, 'verifyClassic']);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [$this, 'stageBlock'], 10, 2);
        add_action('woocommerce_store_api_checkout_order_processed', [$this, 'verifyBlock'], 20);
    }

    /** Called by LO after the customer explicitly chooses to add this period to their cart. */
    public function addToCart(string $planId, string $periodId, string $role): string
    {
        $context = ['plan_id' => $planId, 'period_id' => $periodId, 'order_role' => $role];
        $cart = WC()->cart;
        $items = $cart->get_cart();
        $existing = $this->cartContext($items);
        if ($existing !== null && $existing !== $context) {
            $this->rejectMultiplePeriods();
        }

        $plan = $this->records->plan($this->recordId($planId));
        $productId = (int) $plan['product_id'];
        $variationId = (int) $plan['variation_id'];
        $this->validate($context, get_current_user_id(), $productId, $variationId, 0);
        if ($existing !== null) {
            foreach ($items as $key => $item) {
                if (!isset($item[self::CART_KEY])) {
                    continue;
                }
                if ((int) $item['product_id'] !== $productId || (int) $item['variation_id'] !== $variationId) {
                    throw new DomainException('The recurring cart product or variation does not match the plan.');
                }
                return (string) $key;
            }
        }
        $attributes = $variationId ? wc_get_product($variationId)->get_variation_attributes() : [];
        $key = $cart->add_to_cart($productId, $plan['quantity'], $variationId, $attributes, [self::CART_KEY => $context]);
        if (!$key) {
            throw new RuntimeException('WooCommerce could not add the recurring item to the cart.');
        }
        return $key;
    }

    /** Null means the cart contains ordinary products only. */
    public function cartContext(array $items): ?array
    {
        $context = null;
        foreach ($items as $item) {
            if (!array_key_exists(self::CART_KEY, $item)) {
                continue;
            }
            $candidate = $item[self::CART_KEY];
            if (!is_array($candidate)) {
                throw new DomainException('Invalid recurring checkout context.');
            }
            $candidate = [
                'plan_id' => (string) $this->recordId($candidate['plan_id'] ?? null),
                'period_id' => (string) $this->recordId($candidate['period_id'] ?? null),
                'order_role' => $candidate['order_role'] ?? null,
            ];
            if (!in_array($candidate['order_role'], ['initial', 'reorder'], true)) {
                throw new DomainException('Invalid order role.');
            }
            if ($context !== null && $context !== $candidate) {
                $this->rejectMultiplePeriods();
            }
            $context = $candidate;
        }
        return $context;
    }

    public function prepareClassic(WC_Order $order): void
    {
        if ($this->classic !== null) {
            throw new RuntimeException('A recurring Classic checkout is already being prepared.');
        }
        $items = WC()->cart->get_cart();
        $context = $this->cartContext($items);
        if ($context === null) {
            $this->assertNoUnexpectedLink($order);
            return;
        }

        $planId = (int) $context['plan_id'];
        $this->records->lock($planId);
        try {
            $this->assertCheckout($order, $items, $context);
            $this->assignMeta($order, $context);
            $this->classic = $context;
            register_shutdown_function([$this, 'releaseClassicLock']);
        } catch (Throwable $error) {
            $this->records->unlock($planId);
            throw $error;
        }
    }

    public function verifyClassic(int $orderId): void
    {
        if ($this->classic === null) {
            return;
        }
        try {
            $this->verifyAndLink($orderId, $this->classic);
        } finally {
            $this->releaseClassicLock();
        }
    }

    public function releaseClassicLock(): void
    {
        if ($this->classic !== null) {
            $planId = (int) $this->classic['plan_id'];
            $this->classic = null;
            $this->records->unlock($planId);
        }
    }

    public function stageBlock(WC_Order $order, WP_REST_Request $request): void
    {
        if ($request->get_method() === 'POST' && $request->get_route() === '/wc/store/v1/checkout') {
            $this->blockOrderId = $order->get_id();
        }
    }

    public function verifyBlock(WC_Order $order): void
    {
        // Woo has validated the draft now. Link it before NL emits OrderPlaced at priority 25.
        if ($this->blockOrderId !== $order->get_id()) {
            return;
        }
        $this->blockOrderId = null;

        try {
            $items = WC()->cart->get_cart();
            $context = $this->cartContext($items);
            if ($context === null) {
                $this->assertNoUnexpectedLink($order);
                return;
            }
            if ($order->get_id() < 1) {
                throw new RuntimeException('The recurring Woo order has not been saved.');
            }
            $this->records->withPlanLock((int) $context['plan_id'], function () use ($order, $items, $context): void {
                $this->assertCheckout($order, $items, $context);
                $this->assignMeta($order, $context);
                $order->save_meta_data();
                $this->verifyAndLink($order->get_id(), $context);
            });
        } catch (DomainException | RuntimeException $error) {
            throw new RouteException('mammart_lo_checkout', $error->getMessage(), 400);
        }
    }

    private function assertCheckout(WC_Order $order, array $items, array $context): void
    {
        $customer = get_current_user_id();
        if ($customer < 1 || $customer !== (int) $order->get_customer_id('edit')) {
            throw new DomainException('Please sign in with the account that owns this plan.');
        }

        foreach ($items as $item) {
            if (isset($item[self::CART_KEY])) {
                $this->validate($context, $customer, (int) $item['product_id'], (int) $item['variation_id'], $order->get_id());
            }
        }

        $plan = $this->records->plan((int) $context['plan_id']);
        foreach ($order->get_items() as $item) {
            if ((int) $item->get_product_id() === (int) $plan['product_id']
                && (int) $item->get_variation_id() === (int) $plan['variation_id']) {
                $this->assertNoOtherOrder((int) $context['period_id'], $order->get_id());
                return;
            }
        }

        throw new DomainException('The recurring product is missing from the Woo order.');
    }

    private function validate(array $context, int $customer, int $productId, int $variationId, int $orderId): void
    {
        $plan = $this->records->plan($this->recordId($context['plan_id']));
        $period = $this->records->period($this->recordId($context['period_id']));
        if ($customer < 1 || (string) $customer !== $plan['customer_id']) {
            throw new DomainException('Please sign in with the account that owns this plan.');
        }
        if ($period['plan_id'] !== $plan['plan_id']) {
            throw new DomainException('This period belongs to another plan.');
        }
        if ($context['order_role'] !== $period['order_role']) {
            throw new DomainException('Invalid order role for this period.');
        }
        if ($period['order_id'] !== null && $period['order_id'] !== (string) $orderId) {
            throw new DomainException('This period is already linked to another order.');
        }
        $initial = $context['order_role'] === 'initial';
        if (!in_array($period['status'], ['open', 'linked'], true)
            || ($initial && ($plan['status'] !== RecurringPlan::PENDING || $plan['initial_order_cancelled']
                || $period['expected_date'] !== null
                || ($plan['source_order_id'] !== null && $plan['source_order_id'] !== (string) $orderId)))
            || (!$initial && ($plan['status'] !== RecurringPlan::ACTIVE || $period['expected_date'] === null
                || $period['expected_date'] !== $plan['next_expected_date']))) {
            throw new DomainException('This plan or period is unavailable for checkout.');
        }
        if ($productId !== (int) $plan['product_id'] || $variationId !== (int) $plan['variation_id']) {
            throw new DomainException('The recurring cart product or variation does not match the plan.');
        }
        $product = wc_get_product($productId);
        $variation = $variationId ? wc_get_product($variationId) : null;
        if (!$product || ($variationId && (!$variation instanceof WC_Product_Variation || (int) $variation->get_parent_id() !== $productId))) {
            throw new DomainException('The recurring product or variation is unavailable.');
        }
        if ((new WooProductEligibility())->read($product)['_is_recurring_eligible'] !== 1) {
            throw new DomainException('This product is ineligible for recurring checkout.');
        }
    }

    private function assignMeta(WC_Order $order, array $context): void
    {
        foreach ($this->orderMeta($context) as $key => $value) {
            if ($order->meta_exists($key) && $order->get_meta($key, true, 'edit') !== $value) {
                throw new DomainException('The Woo order already has different recurring metadata.');
            }
        }
        foreach ($this->orderMeta($context) as $key => $value) {
            $order->update_meta_data($key, $value);
        }
    }

    private function verifyAndLink(int $orderId, array $context): void
    {
        $this->records->assertLock((int) $context['plan_id']);
        $saved = wc_get_order($orderId);
        if (!$saved instanceof WC_Order) {
            throw new RuntimeException('The recurring Woo order could not be reloaded.');
        }
        $saved->read_meta_data(true);
        foreach ($this->orderMeta($context) as $key => $value) {
            if ($saved->get_meta($key, true, 'edit') !== $value) {
                throw new RuntimeException('Could not verify recurring Woo order metadata.');
            }
        }
        $this->assertCheckout($saved, WC()->cart->get_cart(), $context);
        $this->records->linkPeriod((int) $context['period_id'], $orderId);
    }

    private function assertNoOtherOrder(int $periodId, int $orderId): void
    {
        foreach ($this->records->referencingOrderIds($periodId) as $linkedId) {
            if ((int) $linkedId !== $orderId) {
                throw new DomainException('This period is already referenced by another Woo order.');
            }
        }
    }

    private function assertNoUnexpectedLink(WC_Order $order): void
    {
        if ($order->meta_exists(NlOrderEventAdapter::PLAN_META)
            || $order->meta_exists(NlOrderEventAdapter::PERIOD_META)
            || $order->meta_exists(NlOrderEventAdapter::ROLE_META)) {
            throw new DomainException('The order cannot be reused without its original recurring cart context.');
        }
    }

    private function orderMeta(array $context): array
    {
        return [
            NlOrderEventAdapter::PERIOD_META => $context['period_id'],
            NlOrderEventAdapter::PLAN_META => $context['plan_id'],
            NlOrderEventAdapter::ROLE_META => $context['order_role'],
        ];
    }

    private function recordId(mixed $id): int
    {
        if (!is_string($id) || (int) $id < 1 || (string) (int) $id !== $id) {
            throw new DomainException('Invalid recurring record ID.');
        }
        return (int) $id;
    }

    private function rejectMultiplePeriods(): never
    {
        throw new DomainException('T3 IMPLEMENTATION LIMITATION: Please check out each recurring plan/period in a separate order.');
    }
}

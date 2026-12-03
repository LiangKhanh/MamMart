<?php

declare(strict_types=1);

namespace Automattic\WooCommerce\Utilities {
    final class OrderUtil
    {
        public static function custom_orders_table_usage_is_enabled(): bool { return true; }
    }
}

namespace Automattic\WooCommerce\StoreApi\Exceptions {
    final class RouteException extends \RuntimeException
    {
        public function __construct(string $code, string $message, int $status) { parent::__construct($message, $status); }
    }
}

namespace {
    use Mammart\Recurring\NlOrderEventAdapter as Meta;
    use Mammart\Recurring\RecurringCheckout;
    use Mammart\Recurring\RecurringOrderEvents;
    use Mammart\Recurring\RecurringPlan;
    use Mammart\Recurring\RecurringRecords;

    if (PHP_SAPI !== 'cli' || defined('ABSPATH')) {
        exit(1);
    }
    define('DB_NAME', 't34_controlled_fixture');
    $posts = $states = $orders = $orderMeta = $events = $hooks = $types = [];
    $nextId = 10;
    $customer = 7;
    $wpdb = new class {
        public string $prefix = 'fixture_';
        private array $locks = [];
        public function prepare(string $sql, string $key): array { return [$sql, $key]; }
        public function get_var(array $query): int
        {
            [$sql, $key] = $query;
            if (str_contains($sql, 'GET_LOCK(')) {
                $this->locks[$key] = true;
            } elseif (str_contains($sql, 'RELEASE_LOCK(')) {
                unset($this->locks[$key]);
                return 1;
            }
            return (int) isset($this->locks[$key]);
        }
    };

    final class WP_Post
    {
        public function __construct(public string $post_type, public string $post_status, public int $post_parent) {}
    }
    final class WP_REST_Request
    {
        public function __construct(private string $method, private string $route) {}
        public function get_method(): string { return $this->method; }
        public function get_route(): string { return $this->route; }
    }
    class WC_Product
    {
        public function get_id(): int { return 247; }
        public function get_name(): string { return 'Tã dán cho bé size M (DEMO T3-LO)'; }
        public function get_sku(): string { return $GLOBALS['productFixture']['sku'] ?? 'T3-LO-DEMO-DIAPER-M-01'; }
        public function get_type(): string { return 'simple'; }
        public function get_status(): string { return 'publish'; }
        public function get_price(): string { return $GLOBALS['productFixture']['price'] ?? '89000'; }
        public function is_purchasable(): bool { return $this->get_price() !== ''; }
        public function is_in_stock(): bool { return $GLOBALS['productFixture']['in_stock'] ?? true; }
        public function get_stock_managed_by_id(): int { return $this->get_id(); }
        public function managing_stock(): bool { return true; }
        public function get_stock_quantity(): int { return $GLOBALS['productFixture']['stock'] ?? 20; }
        public function meta_exists(string $key): bool { return $key === '_recurring_eligible'; }
        public function get_meta(string $key, bool $single = true, string $context = 'view'): string
        {
            return match ($key) {
                '_recurring_eligible' => $GLOBALS['productFixture']['eligible'] ?? '1',
                '_mammart_lo_data_source' => 'T3-LO DEMO DATA',
                default => '',
            };
        }
    }
    final class WC_Product_Variation extends WC_Product
    {
        public function get_id(): int { return 248; }
        public function get_parent_id(): int { return 247; }
        public function get_variation_attributes(): array { return ['attribute_pa_size' => 'm']; }
    }
    final class Item
    {
        public function __construct(private int $product, private int $variation) {}
        public function get_product_id(): int { return $this->product; }
        public function get_variation_id(): int { return $this->variation; }
    }
    final class WC_Order
    {
        private array $meta;
        public bool $dropOnSave = false;

        public function __construct(private int $id, private int $customer = 7, private int $product = 247, private int $variation = 0)
        {
            $this->read_meta_data(true);
        }
        public function set_id(int $id): void { $this->id = $id; }
        public function get_id(): int { return $this->id; }
        public function get_payment_method(): string { return 'mammart_sepay'; }
        public function get_customer_id(string $context = 'view'): int { return $this->customer; }
        public function get_items(): array { return [new Item($this->product, $this->variation)]; }
        public function meta_exists(string $key): bool { return array_key_exists($key, $this->meta); }
        public function get_meta(string $key, bool $single = true, string $context = 'view'): string { return $this->meta[$key] ?? ''; }
        public function update_meta_data(string $key, string $value): void { $this->meta[$key] = $value; }
        public function read_meta_data(bool $force = false): void { $this->meta = $GLOBALS['orderMeta'][$this->id] ?? []; }
        public function save_meta_data(): void
        {
            $GLOBALS['orders'][$this->id] = [$this->customer, $this->product, $this->variation];
            $GLOBALS['orderMeta'][$this->id] = $this->dropOnSave ? [] : $this->meta;
        }
    }
    final class Cart
    {
        public array $items = [];
        public function get_cart(): array { return $this->items; }
        public function get_cart_item_quantities(): array
        {
            $quantities = [];
            foreach ($this->items as $item) {
                $id = $item['variation_id'] ?: $item['product_id'];
                $quantities[$id] = ($quantities[$id] ?? 0) + ($item['quantity'] ?? 1);
            }
            return $quantities;
        }
        public function add_to_cart(int $product, int $quantity, int $variation, array $attributes, array $data): string
        {
            $key = 'item-' . count($this->items);
            $this->items[$key] = ['product_id' => $product, 'variation_id' => $variation, 'quantity' => $quantity] + $data;
            return $key;
        }
    }
    $woo = (object) ['cart' => new Cart()];

    function register_post_type(string $type, array $args): void { $GLOBALS['types'][$type] = $args; }
    function add_action(string $name, callable $callback, int $priority = 10, int $args = 1): void { $GLOBALS['hooks'][$name] = $priority; }
    function wp_insert_post(array $post, bool $returnError): int
    {
        if (($GLOBALS['failInsertType'] ?? null) === $post['post_type']) { return 0; }
        $id = ++$GLOBALS['nextId'];
        $GLOBALS['posts'][$id] = new WP_Post($post['post_type'], $post['post_status'], $post['post_parent']);
        return $id;
    }
    function wp_delete_post(int $id, bool $force): void { unset($GLOBALS['posts'][$id], $GLOBALS['states'][$id]); }
    function is_wp_error(mixed $value): bool { return false; }
    function wp_slash(array $value): array { return $value; }
    function update_post_meta(int $id, string $key, array $value): void { $GLOBALS['states'][$id] = $value; }
    function get_post_meta(int $id, string $key, bool $single): mixed { return $GLOBALS['states'][$id] ?? ''; }
    function get_post(int $id): ?WP_Post { return $GLOBALS['posts'][$id] ?? null; }
    function wp_cache_delete(int $id, string $group): void {}
    function get_posts(array $args): array
    {
        return array_keys(array_filter($GLOBALS['posts'], static fn (WP_Post $post): bool =>
            $post->post_type === $args['post_type'] && (!isset($args['post_parent']) || $post->post_parent === $args['post_parent'])
        ));
    }
    function get_current_user_id(): int { return $GLOBALS['customer']; }
    function WC(): object { return $GLOBALS['woo']; }
    function wc_get_product(int $id): WC_Product|false
    {
        return match ($id) { 247 => new WC_Product(), 248 => new WC_Product_Variation(), default => false };
    }
    function wc_get_order(int $id): WC_Order|false
    {
        return isset($GLOBALS['orders'][$id]) ? new WC_Order($id, ...$GLOBALS['orders'][$id]) : false;
    }
    function wc_get_orders(array $args): array
    {
        $meta = $args['meta_query'][0];
        return array_keys(array_filter($GLOBALS['orderMeta'], static fn (array $row): bool => ($row[$meta['key']] ?? null) === $meta['value']));
    }
    function wc_get_order_statuses(): array { return ['wc-pending' => 'Pending']; }
    function get_option(string $name, array $default): array { return $name === 'mammart_contract_events_stream' ? $GLOBALS['events'] : $default; }

    require __DIR__ . '/../src/RecurringCheckout.php';
    require __DIR__ . '/../src/RecurringOrderEvents.php';

    $passed = 0;
    function check(bool $result, string $description): void
    {
        if (!$result) {
            throw new RuntimeException('FAIL ' . $description);
        }
        ++$GLOBALS['passed'];
        echo "PASS $description\n";
    }
    function rejects(callable $work, string $message): bool
    {
        try {
            $work();
        } catch (DomainException | InvalidArgumentException | RuntimeException $error) {
            return str_contains($error->getMessage(), $message);
        }
        return false;
    }
    function fixtureEvent(string $id, string $type, int $order, string $date = '2026-12-01T00:00:00Z'): void
    {
        $GLOBALS['events'][] = ['event_id' => $id, 'event_name' => $type, 'occurred_at' => $date, 'woo_order_id' => $order, 'customer_id' => 7];
    }

    if (defined('MAMMART_LO_CONTROLLED_FIXTURES_ONLY')) {
        return;
    }

    $records = new RecurringRecords();
    $checkout = new RecurringCheckout($records);
    RecurringRecords::registerPostTypes();
    $checkout->registerHooks();
    check(count($types) === 2 && !$types[RecurringRecords::PLAN]['public'] && !$types[RecurringRecords::PERIOD]['show_in_rest'], 'private Plan and Period CPT registration');
    check(count($hooks) === 4 && $hooks['woocommerce_checkout_update_order_meta'] === 10
        && $hooks['woocommerce_store_api_checkout_order_processed'] === 20, 'Classic readback and validated Block checkout before NL');

    $planId = $records->createPlan(7, 247, 2);
    $periodId = $records->createPeriod($planId, 'initial', null);
    $records = new RecurringRecords();
    $checkout = new RecurringCheckout($records);
    check($records->plan($planId)['plan_id'] === (string) $planId && $records->hydratePlan($planId) === null, 'pending Plan round-trip has no source order');
    $period = $records->period($periodId);
    check($period['period_id'] === (string) $periodId && $period['plan_id'] === (string) $planId && $period['status'] === 'open', 'Period round-trip and ID mapping');
    check(rejects(fn () => $records->createPeriod($planId, 'initial', null), 'already has a period'), 'a Plan opens its initial period once');

    $otherId = $records->createPlan(7, 247, 2);
    $otherPeriod = $records->createPeriod($otherId, 'initial', null);
    $key = $checkout->addToCart((string) $planId, (string) $periodId, 'initial');
    $woo->cart->items[] = ['product_id' => 100, 'variation_id' => 0];
    $cart = $woo->cart->items;
    check($cart[$key][RecurringCheckout::CART_KEY]['period_id'] === (string) $periodId && count($cart) === 2, 'server context and ordinary cart item');
    check(rejects(fn () => $checkout->addToCart((string) $otherId, (string) $otherPeriod, 'initial'), 'T3 IMPLEMENTATION LIMITATION')
        && $woo->cart->items === $cart, 'second context rejected without overwriting');
    $woo->cart->items[] = ['product_id' => 247, 'variation_id' => 0, RecurringCheckout::CART_KEY => ['plan_id' => (string) $otherId, 'period_id' => (string) $otherPeriod, 'order_role' => 'initial']];
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'T3 IMPLEMENTATION LIMITATION'), 'multi-plan guard also runs at checkout');
    $woo->cart->items = $cart;
    $customer = 8;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0, 8)), 'owns this plan'), 'ownership validation');
    $customer = 0;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0, 0)), 'sign in'), 'guest recurring checkout rejected');
    $customer = 7;
    $woo->cart->items[$key]['product_id'] = 246;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'product or variation'), 'cart product mismatch');
    $woo->cart->items = $cart;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0, 7, 246)), 'missing from the Woo order'), 'Woo line item mismatch');
    $woo->cart->items[$key]['variation_id'] = 248;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'product or variation'), 'variation mismatch');
    $woo->cart->items = $cart;
    $woo->cart->items[$key][RecurringCheckout::CART_KEY]['period_id'] = '999';
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'record does not exist'), 'unknown period');
    $woo->cart->items[$key][RecurringCheckout::CART_KEY]['period_id'] = (string) $otherPeriod;
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'belongs to another plan'), 'period must belong to the selected plan');
    $woo->cart->items = $cart;
    $woo->cart->items[$key][RecurringCheckout::CART_KEY]['order_role'] = 'fake';
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'Invalid order role'), 'invalid role');
    $woo->cart->items[$key][RecurringCheckout::CART_KEY]['order_role'] = 'reorder';
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'Invalid order role for this period'), 'role must match the stored period');
    $woo->cart->items = $cart;

    $order = new WC_Order(0);
    $checkout->prepareClassic($order);
    check($order->get_meta(Meta::PLAN_META) === (string) $planId && $records->period($periodId)['order_id'] === null, 'Classic stages meta before native save');
    $order->set_id(500);
    $order->save_meta_data();
    $checkout->verifyClassic(500);
    check($records->period($periodId)['order_id'] === '500' && $records->plan($planId)['source_order_id'] === null, 'Classic verifies persisted metadata and links only Period before NL');
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'already linked'), 'period cannot link a different Order');
    $checkout->prepareClassic(wc_get_order(500));
    $checkout->verifyClassic(500);
    check($records->period($periodId)['order_id'] === '500', 'retry keeps same Period and Order');

    fixtureEvent('completed-too-early', 'OrderCompleted', 500);
    check(rejects(fn () => (new RecurringOrderEvents($records))->consume('completed-too-early'), 'initial OrderPlaced'), 'cannot bind source from completion');
    fixtureEvent('initial-placed', 'OrderPlaced', 500);
    $consumer = new RecurringOrderEvents($records);
    check($consumer->consume('initial-placed') === 'initial_order_placed' && $records->plan($planId)['source_order_id'] === '500'
        && $records->hydratePlan($planId)->snapshot()['status'] === RecurringPlan::PENDING, 'stored OrderPlaced binds source without activating');
    check((new RecurringOrderEvents(new RecurringRecords()))->consume('initial-placed') === 'duplicate_event_skipped', 'event receipt persists across repository instances');
    fixtureEvent('initial-completed', 'OrderCompleted', 500);
    check($consumer->consume('initial-completed') === 'initial_order_completed'
        && $records->hydratePlan($planId)->snapshot()['status'] === RecurringPlan::ACTIVE, 'completed initial order activates Plan');

    $reorder = $records->createPeriod($planId, 'reorder', '2026-12-29');
    $woo->cart->items = [];
    $checkout->addToCart((string) $planId, (string) $reorder, 'reorder');
    $blockOrder = new WC_Order(501);
    $checkout->stageBlock($blockOrder, new WP_REST_Request('POST', '/wc/store/v1/checkout/501'));
    $checkout->verifyBlock($blockOrder);
    $checkout->stageBlock($blockOrder, new WP_REST_Request('PATCH', '/wc/store/v1/checkout'));
    $checkout->verifyBlock($blockOrder);
    check(!$blockOrder->meta_exists(Meta::PERIOD_META), 'Block ignores pay-existing and PATCH');
    $checkout->stageBlock($blockOrder, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
    check(!$blockOrder->meta_exists(Meta::PERIOD_META) && $records->period($reorder)['order_id'] === null,
        'Block draft leaves the Period open before validation');
    $checkout->verifyBlock($blockOrder);
    check(wc_get_order(501)->get_meta(Meta::ROLE_META) === 'reorder' && $records->period($reorder)['order_id'] === '501', 'Block saves and rereads all three metadata fields');
    fixtureEvent('reorder-placed', 'OrderPlaced', 501, '2026-12-29T00:00:00Z');
    fixtureEvent('reorder-completed', 'OrderCompleted', 501, '2026-12-29T00:00:00Z');
    $consumer->consume('reorder-placed');
    check((new RecurringRecords())->hydratePlan($planId)->hasOpenOrder(), 'hydration restores order-to-period linkage');
    $consumer->consume('reorder-completed');
    $after = (new RecurringRecords())->hydratePlan($planId);
    check($after->persistenceState()['finished_orders'][501] && !$after->hasOpenOrder(), 'hydration restores finished orders');

    $woo->cart->items = [];
    $checkout->addToCart((string) $otherId, (string) $otherPeriod, 'initial');
    $interrupted = new WC_Order(502);
    $checkout->prepareClassic($interrupted);
    $interrupted->save_meta_data();
    $checkout->releaseClassicLock();
    check(rejects(fn () => $checkout->prepareClassic(new WC_Order(0)), 'already referenced'), 'persisted Order meta prevents another order after interrupted checkout');
    $checkout->prepareClassic(wc_get_order(502));
    $checkout->verifyClassic(502);
    fixtureEvent('other-placed', 'OrderPlaced', 502);
    fixtureEvent('other-cancelled', 'OrderCancelled', 502);
    $consumer->consume('other-placed');
    $consumer->consume('other-cancelled');
    check((new RecurringRecords())->hydratePlan($otherId)->persistenceState()['initial_order_cancelled'], 'hydration restores initial cancellation flag');

    $thirdId = $records->createPlan(7, 247, 1, 28, 248);
    $thirdPeriod = $records->createPeriod($thirdId, 'initial', null);
    $woo->cart->items = [];
    $checkout->addToCart((string) $thirdId, (string) $thirdPeriod, 'initial');
    $checkout->prepareClassic(new WC_Order(503, 7, 247, 248));
    $orders[503] = [7, 247, 248];
    check(rejects(fn () => $checkout->verifyClassic(503), 'verify recurring Woo order metadata')
        && $records->period($thirdPeriod)['order_id'] === null, 'Classic stops on failed meta readback');

    $unsaved = new WC_Order(0, 7, 247, 248);
    $request = new WP_REST_Request('POST', '/wc/store/v1/checkout');
    $checkout->stageBlock($unsaved, $request);
    check(rejects(fn () => $checkout->verifyBlock($unsaved), 'has not been saved'), 'Block requires a saved Woo order');
    $failed = new WC_Order(504, 7, 247, 248);
    $failed->dropOnSave = true;
    $checkout->stageBlock($failed, $request);
    check(rejects(fn () => $checkout->verifyBlock($failed), 'verify recurring Woo order metadata')
        && $records->period($thirdPeriod)['order_id'] === null, 'Block stops on failed meta readback');
    echo "$passed PASS (T3.4 controlled fixtures; no WordPress database or real Woo order)\n";
}

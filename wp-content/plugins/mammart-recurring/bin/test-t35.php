<?php

declare(strict_types=1);

use Mammart\Recurring\NlOrderEventAdapter;
use Mammart\Recurring\RecurringAccount;
use Mammart\Recurring\RecurringCheckout;
use Mammart\Recurring\RecurringOrderEvents;
use Mammart\Recurring\RecurringOrderHooks;
use Mammart\Recurring\RecurringPlan;
use Mammart\Recurring\RecurringRecords;

if (PHP_SAPI !== 'cli' || defined('ABSPATH')) {
    exit(1);
}
define('MAMMART_LO_CONTROLLED_FIXTURES_ONLY', true);
require __DIR__ . '/test-t34.php';
require __DIR__ . '/../src/RecurringAccount.php';
require __DIR__ . '/../src/RecurringOrderHooks.php';

function add_filter(string $name, callable $callback, int $priority = 10): void { add_action($name, $callback, $priority); }
function wc_get_logger(): object {
    return new class {
        public function error(string $message, array $context): void { $GLOBALS['logs'][] = [$message, $context]; }
    };
}
$logs = [];
$productFixture = [];
$records = new RecurringRecords();
$checkout = new RecurringCheckout($records);
$account = new RecurringAccount($records, $checkout);
$consumer = new RecurringOrderEvents($records);
$handler = new RecurringOrderHooks($consumer);
$account->registerHooks();
$handler->register();

check($account->queryVars([]) === ['mm-plans' => 'mm-plans']
    && $account->menu(['orders' => 'Orders', 'customer-logout' => 'Log out'])['mm-plans'] === 'Kế hoạch nhắc mua', 'My Account route and menu');
check(count(array_filter($hooks, fn (int $priority): bool => $priority === 30)) === 6
    && !isset($hooks['woocommerce_order_status_confirmed']), 'NL callbacks use priority 30 and skip PaymentConfirmed');

$customer = 0;
check(rejects(fn () => $account->createPlan(247, 1), 'Vui lòng đăng nhập'), 'guest cannot create a Plan');
$customer = 7;
check(rejects(fn () => $account->createPlan(247, 1, 14), 'Invalid recurring plan data'), 'invalid cycle');
check(rejects(fn () => $account->createPlan(247, 0), 'Invalid recurring plan data'), 'invalid quantity');
check(rejects(fn () => $account->createPlan(9999, 1), 'không còn khả dụng'), 'unknown product');
$productFixture = ['eligible' => '0'];
check(rejects(fn () => $account->createPlan(247, 1), 'không đủ điều kiện')
    && rejects(fn () => $account->createPlan(248, 1), 'không đủ điều kiện'), 'eligibility enforced for simple products and parents');
$productFixture = [];
$failInsertType = RecurringRecords::PERIOD;
check(rejects(fn () => $account->createPlan(247, 1), 'Could not create') && !$posts, 'failed first Period leaves no partial Plan');
$failInsertType = null;

$productFixture['sku'] = 'MM-DEMO-KU-100';
$plan = $account->createPlan(247, 2);
$state = $records->plan($plan);
$period = $records->openPeriod($state);
check($state['status'] === RecurringPlan::PENDING && $state['source_order_id'] === null
    && $state['product_id'] === '247' && $state['variation_id'] === null && $state['frequency_days'] === 28, 'eligible catalog product Plan defaults and owner');
check($period['plan_id'] === (string) $plan && $period['order_role'] === 'initial' && $period['expected_date'] === null, 'separate initial Period before a Woo order');
$firstPeriod = (int) $period['period_id'];
$customer = 8;
$foreign = $account->createPlan(248, 1, 35);
check($records->plan($foreign)['product_id'] === '247'
    && $records->plan($foreign)['variation_id'] === '248', 'selected variation and its parent are stored separately');
check(array_column($records->plansForCustomer(8), 'plan_id') === [(string) $foreign], 'only owned Plans are listed');
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'kế hoạch của mình'), 'foreign Plan cannot be used');
$customer = 0;
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'đăng nhập'), 'guest cannot add a recurring item');
$customer = 7;
$foreignPeriod = $records->openPeriod($records->plan($foreign));
check(rejects(fn () => $account->addPeriodToCart($plan, (int) $foreignPeriod['period_id']), 'không còn khả dụng'), 'foreign Period cannot be used');

$productFixture = ['price' => ''];
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'giá bán'), 'current price required');
$productFixture = ['in_stock' => false];
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'hết hàng'), 'out-of-stock rejected');
$productFixture = ['stock' => 1];
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'vượt quá tồn kho'), 'Plan quantity over stock rejected');
$productFixture = ['stock' => 2];
$woo->cart->items = [['product_id' => 247, 'variation_id' => 0, 'quantity' => 1]];
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'vượt quá tồn kho'), 'stock includes ordinary items already in cart');
$woo->cart->items = [];
$productFixture = ['price' => '91000', 'stock' => 20];
$account->addPeriodToCart($plan, $firstPeriod);
check($checkout->cartContext($woo->cart->items) === ['plan_id' => (string) $plan, 'period_id' => (string) $firstPeriod, 'order_role' => 'initial']
    && !isset($woo->cart->items['item-0']['price']) && !$orders, 'server context uses current Woo pricing without creating an order');

$productFixture['stock'] = 2;
$cartBeforeReplay = $woo->cart->items;
$checkoutKey = $checkout->addToCart((string) $plan, (string) $firstPeriod, 'initial');
$account->addPeriodToCart($plan, $firstPeriod);
check($checkoutKey === 'item-0' && $woo->cart->items === $cartBeforeReplay && !$orders,
    'repeated buy of the same Period reuses the line and does not add stock demand or create an order');
$productFixture['stock'] = 1;
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'vượt quá tồn kho') && $woo->cart->items === $cartBeforeReplay,
    'repeated buy still checks current stock without mutating the cart');
$productFixture['stock'] = 20;

$placedOrder = new WC_Order(600);
$checkout->stageBlock($placedOrder, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
$checkout->verifyBlock($placedOrder);
check(rejects(fn () => $account->addPeriodToCart($plan, $firstPeriod), 'không còn khả dụng'), 'linked period rejects another cart action');
$handler->placed($placedOrder);
check(count($logs) === 1 && str_contains($logs[0][0], 'missing') && !$events
    && $records->plan($plan)['source_order_id'] === null, 'missing NL event logs failure and changes no state');
fixtureEvent('unrelated', 'OrderPlaced', 699);
fixtureEvent('placed', 'OrderPlaced', 600);
check((new NlOrderEventAdapter())->findEventId(600, 'OrderPlaced') === 'placed'
    && (new NlOrderEventAdapter())->findEventId(600, 'OrderCancelled') === null, 'lookup matches persisted order and event type');
$orders[600] = [7, 246, 0];
$handler->placed($placedOrder);
check(count($logs) === 2 && str_contains($logs[1][0], 'Plan product')
    && $records->plan($plan)['source_order_id'] === null, 'placed event cannot bind an Order with the wrong product');
$orders[600] = [7, 247, 0];
$handler->placed($placedOrder);
$handler->placed($placedOrder);
check($records->plan($plan)['source_order_id'] === '600' && $records->plan($plan)['status'] === RecurringPlan::PENDING, 'OrderPlaced binds once and does not activate');
fixtureEvent('placed-repeated-id', 'OrderPlaced', 600);
check($consumer->consume('placed-repeated-id') === 'duplicate_event_skipped', 'logical duplicate with another event ID is skipped');
fixtureEvent('paid', 'PaymentConfirmed', 600);
check($consumer->consume('paid') === 'payment_confirmed_ignored' && $records->plan($plan)['next_expected_date'] === null, 'PaymentConfirmed does not set a cycle');

fixtureEvent('completed', 'OrderCompleted', 600);
$failInsertType = RecurringRecords::PERIOD;
$handler->completed(600, $placedOrder);
check(count($logs) === 3 && $records->plan($plan)['status'] === RecurringPlan::ACTIVE
    && $records->openPeriod($records->plan($plan)) === null, 'failed rollover after Plan save is reported');
$failInsertType = null;
$handler->completed(600, $placedOrder);
$next = $records->openPeriod($records->plan($plan));
check($next['expected_date'] === '2026-12-29' && $next['order_role'] === 'reorder', 'retry opens the next Period from completed time');
$before = count($posts);
$handler->completed(600, $placedOrder);
fixtureEvent('completion-repeated-id', 'OrderCompleted', 600);
check($consumer->consume('completion-repeated-id') === 'duplicate_event_skipped' && count($posts) === $before
    && $records->openPeriod($records->plan($plan))['period_id'] === $next['period_id'], 'repeated completion cannot advance the cycle or duplicate a Period');

$woo->cart->items = [];
$account->addPeriodToCart($plan, (int) $next['period_id']);
$reorder = new WC_Order(601);
$checkout->stageBlock($reorder, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
$checkout->verifyBlock($reorder);
fixtureEvent('reorder-placed', 'OrderPlaced', 601);
$handler->placed($reorder);
fixtureEvent('cancelled', 'OrderCancelled', 601);
$handler->cancelled(601, $reorder);
$handler->cancelled(601, $reorder);
check($records->plan($plan)['status'] === RecurringPlan::PAUSED && $records->openPeriod($records->plan($plan)) === null, 'OrderCancelled uses the T2 pause rule and is idempotent');

echo "$passed PASS (T3.5 controlled fixtures, no real Woo order)\n";

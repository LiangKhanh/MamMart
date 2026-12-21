<?php

declare(strict_types=1);

use Mammart\Recurring\NlOrderEventAdapter;
use Mammart\Recurring\RecurringAccount;
use Mammart\Recurring\RecurringCheckout;
use Mammart\Recurring\RecurringOrderEvents;
use Mammart\Recurring\RecurringPlan;
use Mammart\Recurring\RecurringRecords;
use Mammart\Recurring\RecurringReminderScan;
use Mammart\Recurring\WooReminderMailer;

if (PHP_SAPI !== 'cli' || defined('ABSPATH')) {
    exit(1);
}
define('MAMMART_LO_CONTROLLED_FIXTURES_ONLY', true);
require __DIR__ . '/test-t34.php';
require __DIR__ . '/../src/RecurringAccount.php';
require __DIR__ . '/../src/RecurringReminderScan.php';

$scheduled = $mail = $reminderLogs = [];
$mailResult = true;
$productFixture = [];

function wp_next_scheduled(string $hook): int|false { return $GLOBALS['scheduled'][$hook]['time'] ?? false; }
function wp_schedule_event(int $time, string $schedule, string $hook): void
{
    $GLOBALS['scheduled'][$hook] = ['time' => $time, 'schedule' => $schedule];
}
function wp_clear_scheduled_hook(string $hook): void { unset($GLOBALS['scheduled'][$hook]); }
function get_user_by(string $field, int $id): object { return (object) ['user_email' => "test-$id@example.invalid"]; }
function is_email(string $address): bool { return filter_var($address, FILTER_VALIDATE_EMAIL) !== false; }
function wp_strip_all_tags(string $text): string { return strip_tags($text); }
function wc_get_account_endpoint_url(string $name): string { return 'http://localhost/my-account/' . $name . '/'; }
function add_query_arg(string $key, string $value, string $url): string { return "$url?$key=$value"; }
function wp_mail(string $recipient, string $subject, string $body): bool
{
    $GLOBALS['mail'][] = [$recipient, $subject, $body];
    return $GLOBALS['mailResult'];
}
function wc_get_logger(): object
{
    return new class {
        public function info(string $message, array $context): void { $GLOBALS['reminderLogs'][] = ['info', $message, $context]; }
        public function error(string $message, array $context): void { $GLOBALS['reminderLogs'][] = ['error', $message, $context]; }
    };
}
function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function esc_attr(string $text): string { return esc_html($text); }
function esc_url(string $text): string { return esc_html($text); }
function wp_nonce_field(string $action, string $name): void { echo '<input name="' . esc_attr($name) . '">'; }

function activeReorder(RecurringRecords $records): array
{
    $id = $records->createPlan(7, 247, 2);
    $state = $records->plan($id);
    $state['source_order_id'] = '900';
    $plan = RecurringPlan::restore($state);
    $plan->completeInitialOrder('900', new DateTimeImmutable('2026-12-01T09:00:00Z'));
    $records->withPlanLock($id, fn () => $records->savePlan($plan, []));
    return [$id, $records->createPeriod($id, 'reorder', '2026-12-29')];
}

function runAt(RecurringReminderScan $scan, string $time): void
{
    $scan->run(new DateTimeImmutable($time));
}

echo "CONTROLLED TEST TIME · T3-LO DEMO DATA fixture · wp_mail stub · no real mail or Woo order\n";
RecurringReminderScan::schedule();
$firstSchedule = $scheduled;
RecurringReminderScan::schedule();
check(count($scheduled) === 1 && $scheduled === $firstSchedule
    && $scheduled[RecurringReminderScan::HOOK]['schedule'] === 'hourly', 'one hourly WP-Cron hook');
RecurringReminderScan::unschedule();
check(!$scheduled, 'deactivation clears only the LO cron');

$records = new RecurringRecords();
$scan = new RecurringReminderScan($records, new WooReminderMailer());
[$planId, $periodId] = activeReorder($records);
$checkout = new RecurringCheckout($records);
$account = new RecurringAccount($records, $checkout);
runAt($scan, '2026-12-26T23:59:00+07:00');
check(!$mail && !isset($records->period($periodId)['reminder']), 'before T-2 does not attempt mail');
runAt($scan, '2026-12-27T00:00:00+07:00');
$saved = (new RecurringRecords())->period($periodId)['reminder'];
check(count($mail) === 1 && $saved['status'] === 'SENT' && $saved['reminder_date'] === '2026-12-27'
    && $saved['sent_at'] === '2026-12-26T17:00:00+00:00', 'T-2 sends one email and persists SENT');
$link = "http://localhost/my-account/mm-plans/?mammart_lo_period=$periodId#mammart-lo-period-$periodId";
check(str_contains($mail[0][2], $link) && str_contains($mail[0][2], 'Tã dán cho bé size M (DEMO T3-LO)')
    && str_contains($mail[0][2], 'Số lượng: 2') && str_contains($mail[0][2], '2026-12-29'),
    'email names product, quantity, date and a read-only CTA to the right Period');

runAt(new RecurringReminderScan(new RecurringRecords(), new WooReminderMailer()), '2026-12-27T13:00:00Z');
check(count($mail) === 1 && !$orders, 'persistent dedupe survives another scan and service instance');

$_GET['mammart_lo_period'] = (string) $periodId;
$beforeLink = $states;
for ($i = 0; $i < 2; ++$i) {
    ob_start();
    $account->render();
    $html = ob_get_clean();
    check(str_contains($html, "id=\"mammart-lo-period-$periodId\" aria-current=\"true\"") && $states === $beforeLink
        && !$woo->cart->items && !$orders && count($mail) === 1, 'repeated CTA opens the owned Period without side effects');
}
$customer = 8;
ob_start();
$account->render();
$otherHtml = ob_get_clean();
check(!str_contains($otherHtml, "id=\"mammart-lo-period-$periodId\""), 'CTA does not expose someone else’s Period');
$customer = 7;
unset($_GET['mammart_lo_period']);

$productFixture = ['price' => '', 'stock' => 20];
check(rejects(fn () => $account->addPeriodToCart($planId, $periodId), 'giá bán'), 'CTA purchase checks the current Woo price');
$productFixture = ['price' => '91000', 'in_stock' => false];
check(rejects(fn () => $account->addPeriodToCart($planId, $periodId), 'hết hàng'), 'CTA purchase blocks out of stock');
$productFixture = ['price' => '91000', 'stock' => 1];
check(rejects(fn () => $account->addPeriodToCart($planId, $periodId), 'vượt quá tồn kho'), 'CTA purchase blocks quantity above current stock');
$productFixture['stock'] = 2;
$account->addPeriodToCart($planId, $periodId);
$account->addPeriodToCart($planId, $periodId);
$line = reset($woo->cart->items);
check(count($woo->cart->items) === 1 && $line['quantity'] === 2 && !isset($line['price']) && !$orders,
    'current price remains Woo-owned and repeated buy keeps one cart line');
$woo->cart->items = [];

[$failedPlan, $failedPeriod] = activeReorder($records);
$mailResult = false;
runAt($scan, '2026-12-27T14:00:00Z');
$failed = $records->period($failedPeriod)['reminder'];
check($failed['status'] === 'FAILED' && $failed['failure'] === 'WP_MAIL_FAILED' && $failed['sent_at'] === null
    && $records->plan($failedPlan)['status'] === RecurringPlan::ACTIVE && $records->period($failedPeriod)['status'] === 'open',
    'wp_mail false is persisted as FAILED and leaves the Plan and Period intact');
check(in_array(['error', 'LO_REMINDER_FAILED: WP_MAIL_FAILED', [
    'source' => 'mammart-lo-reminder', 'period_id' => $failedPeriod, 'plan_id' => $failedPlan, 'data_source' => 'T3-LO DEMO DATA',
]], $reminderLogs, true), 'failure log includes Plan, Period and data source');
$mailResult = true;
runAt($scan, '2026-12-27T18:00:00Z');
check(count($mail) === 2 && $records->period($failedPeriod)['reminder'] === $failed && !$orders,
    'failed mail is never retried automatically');

[$noOrderPlan, $noOrderPeriod] = activeReorder($records);
[$hasOrderPlan, $hasOrderPeriod] = activeReorder($records);
$orderMeta[901][NlOrderEventAdapter::PERIOD_META] = (string) $hasOrderPeriod;
runAt($scan, '2026-12-29T23:59:00+07:00');
check($records->plan($noOrderPlan)['status'] === RecurringPlan::ACTIVE && count($mail) === 2, 'expected date itself is not missed and T-2 mail is not sent late');
runAt($scan, '2026-12-30T00:00:00+07:00');
$paused = $records->plan($noOrderPlan);
$missed = $records->period($noOrderPeriod);
check($paused['status'] === RecurringPlan::PAUSED && $missed['status'] === 'missed' && $missed['order_id'] === null
    && $paused['next_expected_date'] === '2026-12-29', 'missed Period pauses its Plan without advancing the cycle');
check($records->plan($hasOrderPlan)['status'] === RecurringPlan::ACTIVE && $records->period($hasOrderPeriod)['status'] === 'open',
    'stored Checkout Order metadata prevents a false missed Period after interrupted linkage');
$logsCount = count($reminderLogs);
runAt($scan, '2026-12-31T00:00:00Z');
check(count($reminderLogs) === $logsCount && $records->plan($noOrderPlan) === $paused && count($mail) === 2
    && !$orders, 'repeated missed scan is idempotent and never creates an Order');

[$cancelledPlan, $cancelledPeriod] = activeReorder($records);
$account->addPeriodToCart($cancelledPlan, $cancelledPeriod);
$order = new WC_Order(902);
$checkout->stageBlock($order, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
$checkout->verifyBlock($order);
fixtureEvent('fixture-placed', 'OrderPlaced', 902, '2026-12-27T01:00:00Z');
fixtureEvent('fixture-cancelled', 'OrderCancelled', 902, '2026-12-27T02:00:00Z');
$eventsConsumer = new RecurringOrderEvents($records);
$eventsConsumer->consume('fixture-placed');
$eventsConsumer->consume('fixture-cancelled');
check($records->plan($cancelledPlan)['status'] === RecurringPlan::PAUSED && $records->period($cancelledPeriod)['order_id'] === '902',
    'cancelled reorder keeps its linked Order and pauses the Plan');
runAt($scan, '2026-12-27T15:00:00Z');
check(count($mail) === 2 && count($orders) === 1 && count($events) === 2, 'paused or order-linked Period does not remind or initiate an Order or payment event');

$woo->cart->items = [];
$sameDayPlan = $account->createPlan(247, 1);
$cycle = $records->openPeriod($records->plan($sameDayPlan));
// Both completions fall on December 1 in Vietnam, despite spanning two UTC dates.
foreach ([910 => '00:49:51', 911 => '07:00:00'] as $orderId => $time) {
    $woo->cart->items = [];
    $account->addPeriodToCart($sameDayPlan, (int) $cycle['period_id']);
    $order = new WC_Order($orderId);
    $checkout->stageBlock($order, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
    $checkout->verifyBlock($order);
    $timestamp = "2026-12-01T{$time}+07:00";
    fixtureEvent("same-day-placed-$orderId", 'OrderPlaced', $orderId, $timestamp);
    $eventsConsumer->consume("same-day-placed-$orderId");
    fixtureEvent("same-day-completed-$orderId", 'OrderCompleted', $orderId, $timestamp);
    $previousCycle = $cycle;
    $periodCount = count($records->periodIds());
    $eventsConsumer->consume("same-day-completed-$orderId");
    $cycle = $records->openPeriod($records->plan($sameDayPlan));
}
check($cycle !== null && $cycle['expected_date'] === '2026-12-29'
    && $cycle['expected_date'] === $previousCycle['expected_date']
    && $cycle['period_id'] !== $previousCycle['period_id'] && $cycle['order_id'] === null
    && count($records->periodIds()) === $periodCount + 1
    && $records->period((int) $previousCycle['period_id'])['order_id'] === '911',
    'same-day initial and reorder completions keep the date and open exactly one distinct Period');
$latestPeriodId = (int) $cycle['period_id'];
$eventsConsumer->consume('same-day-completed-910');
$eventsConsumer->consume('same-day-completed-911');
check(count($records->periodIds()) === $periodCount + 1
    && $records->openPeriod($records->plan($sameDayPlan))['period_id'] === $cycle['period_id'],
    'replays of both completions leave the new same-day Period intact');

$mailCount = count($mail);
runAt($scan, '2026-12-26T23:59:00+07:00');
check(count($mail) === $mailCount, 'new same-day Period does not send before T-2');
runAt($scan, '2026-12-27T00:00:00+07:00');
$eventsConsumer->consume('same-day-completed-911');
runAt(new RecurringReminderScan(new RecurringRecords(), new WooReminderMailer()), '2026-12-27T01:00:00Z');
$reminder = $records->period($latestPeriodId)['reminder'];
check(count($mail) === $mailCount + 1 && $reminder['status'] === 'SENT'
    && $reminder['reminder_date'] === '2026-12-27'
    && str_contains($mail[$mailCount][2], "mammart_lo_period=$latestPeriodId#")
    && !isset($records->period((int) $previousCycle['period_id'])['reminder']),
    'new same-day Period sends exactly one T-2 reminder and targets its own link');

$woo->cart->items = [];
$account->addPeriodToCart($sameDayPlan, $latestPeriodId);
$nextOrder = new WC_Order(912);
$checkout->stageBlock($nextOrder, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
$checkout->verifyBlock($nextOrder);
fixtureEvent('same-day-placed-912', 'OrderPlaced', 912, '2026-12-27T10:00:00Z');
check($eventsConsumer->consume('same-day-placed-912') === 'recurring_order_placed'
    && $records->period($latestPeriodId)['order_id'] === '912',
    'new Period accepts a reorder despite an older completed Period with the same date');
$eventsConsumer->consume('same-day-completed-910');
$eventsConsumer->consume('same-day-completed-911');
check(count($records->periodIds()) === $periodCount + 1
    && $records->openPeriod($records->plan($sameDayPlan)) === null,
    'replaying completion while the next reorder is unpaid does not open another Period');
echo "$passed PASS (production scheduler with controlled WordPress/WooCommerce fixtures)\n";

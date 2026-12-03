<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use WC_Order;

require_once __DIR__ . '/RecurringRecords.php';
require_once __DIR__ . '/NlOrderEventAdapter.php';

final class RecurringOrderEvents
{
    public function __construct(private readonly RecurringRecords $records)
    {
    }

    /** Consume an event after T2-NL has saved it. */
    public function consume(string $eventId): ?string
    {
        $event = (new NlOrderEventAdapter())->read($eventId);
        if ($event === null) {
            return null;
        }

        $planId = (int) $event['plan_id'];
        $periodId = (int) $event['period_id'];
        if ($planId < 1 || (string) $planId !== $event['plan_id'] || $periodId < 1 || (string) $periodId !== $event['period_id']) {
            throw new DomainException('An NL event must reference LO storage IDs.');
        }

        return $this->records->withPlanLock($planId, function () use ($planId, $periodId, $event): string {
            $state = $this->records->plan($planId);
            $period = $this->records->period($periodId);
            $role = $event['is_first_order'] ? 'initial' : 'reorder';
            if ($state['customer_id'] !== $event['customer_id'] || $period['plan_id'] !== $event['plan_id']
                || $period['order_id'] !== $event['order_id'] || $period['status'] !== 'linked' || $period['order_role'] !== $role) {
                throw new DomainException('The NL event does not match the persisted LO checkout link.');
            }

            $receipts = $state['event_receipts'];
            $fingerprint = hash('sha256', json_encode($event, JSON_THROW_ON_ERROR));
            $receiptKey = 'order-event:' . $event['event_type'] . ':' . $event['order_id'];
            $completed = $event['event_type'] === 'OrderCompleted';
            if (isset($receipts[$event['event_id']])) {
                if ($receipts[$event['event_id']] !== $fingerprint) {
                    throw new DomainException('EVENT_ID_CONFLICT');
                }
                if ($completed) {
                    $this->records->ensureNextPeriod($planId);
                }
                return 'duplicate_event_skipped';
            }
            if (isset($receipts[$receiptKey])) {
                if ($completed) {
                    $this->records->ensureNextPeriod($planId);
                }
                return 'duplicate_event_skipped';
            }

            if ($state['source_order_id'] === null) {
                if ($role !== 'initial' || $event['event_type'] !== 'OrderPlaced' || $state['status'] !== RecurringPlan::PENDING) {
                    throw new DomainException('The initial OrderPlaced must be processed before other events.');
                }
                $state['source_order_id'] = $event['order_id'];
            }
            if ($role === 'initial' && $state['source_order_id'] !== $event['order_id']) {
                throw new DomainException('The initial order does not match the plan source order.');
            }

            if ($event['event_type'] === 'OrderPlaced') {
                $this->assertOrderProduct((int) $event['order_id'], $state);
            }
            $plan = RecurringPlan::restore($state);
            $reason = 'payment_confirmed_ignored';
            if ($event['event_type'] !== 'PaymentConfirmed') {
                $at = SandboxDate::parse($event['completed_at'] ?? $event['cancelled_at'] ?? $event['event_time'], 'event_time');
                $reason = $plan->applyOrderEvent($event, $at);
            }
            $receipts[$event['event_id']] = $fingerprint;
            $receipts[$receiptKey] = $fingerprint;
            $this->records->savePlan($plan, $receipts);
            // If Period creation fails after the Plan save, a repeat can finish the same cycle.
            if ($reason === 'initial_order_completed' || $reason === 'recurring_cycle_recalculated') {
                $this->records->ensureNextPeriod($planId);
            }
            return $reason;
        });
    }

    private function assertOrderProduct(int $orderId, array $plan): void
    {
        $order = wc_get_order($orderId);
        if ($order instanceof WC_Order) {
            foreach ($order->get_items() as $item) {
                if ((int) $item->get_product_id() === (int) $plan['product_id']
                    && (int) $item->get_variation_id() === (int) $plan['variation_id']) {
                    return;
                }
            }
        }
        throw new DomainException('The placed Woo order does not contain the Plan product.');
    }
}

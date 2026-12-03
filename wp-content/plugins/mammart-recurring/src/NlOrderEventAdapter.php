<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use InvalidArgumentException;
use WC_Order;

require_once __DIR__ . '/SandboxDate.php';

final class NlOrderEventAdapter
{
    public const PLAN_META = '_mammart_lo_plan_id';
    public const PERIOD_META = '_mammart_lo_period_id';
    public const ROLE_META = '_mammart_lo_order_role';

    public function findEventId(int $orderId, string $type): ?string
    {
        foreach ($this->stream() as $event) {
            if (is_array($event) && ($event['woo_order_id'] ?? null) === $orderId && ($event['event_name'] ?? null) === $type) {
                $id = $event['event_id'] ?? null;
                if (!is_string($id) || trim($id) === '') {
                    throw new DomainException('The matching T2-NL event has no valid event_id.');
                }
                return $id;
            }
        }
        return null;
    }

    /** Read an NL event without applying a plan transition or writing order metadata. */
    public function read(string $eventId): ?array
    {
        if (trim($eventId) === '') {
            throw new InvalidArgumentException('event_id must be a non-empty string.');
        }

        foreach ($this->stream() as $event) {
            if (is_array($event) && ($event['event_id'] ?? null) === $eventId) {
                return $this->normalize($event);
            }
        }

        return null;
    }

    private function stream(): array
    {
        $events = get_option('mammart_contract_events_stream', []);
        if (!is_array($events)) {
            throw new DomainException('Invalid T2-NL event stream.');
        }
        return $events;
    }

    private function normalize(array $event): ?array
    {
        $orderId = $event['woo_order_id'] ?? null;
        if (!is_int($orderId) || $orderId < 1) {
            throw new DomainException('T2-NL event is missing a valid woo_order_id.');
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof WC_Order) {
            throw new DomainException('T2-NL event references an unavailable Woo order.');
        }
        if ($order->get_meta('_mammart_sample_code', true, 'edit')) {
            return null;
        }
        if (!$order->meta_exists(self::PLAN_META) && !$order->meta_exists(self::PERIOD_META) && !$order->meta_exists(self::ROLE_META)) {
            return null;
        }

        $planId = $order->get_meta(self::PLAN_META, true, 'edit');
        $periodId = $order->get_meta(self::PERIOD_META, true, 'edit');
        $role = $order->get_meta(self::ROLE_META, true, 'edit');
        if (!is_string($planId) || trim($planId) === '' || !is_string($periodId) || trim($periodId) === ''
            || !in_array($role, ['initial', 'reorder'], true)) {
            throw new DomainException('Incomplete or invalid LO metadata on Woo order ' . $orderId . '.');
        }

        $customerId = $event['customer_id'] ?? null;
        if (!is_int($customerId) || $customerId < 1 || $customerId !== (int) $order->get_customer_id('edit')) {
            throw new DomainException('T2-NL event customer does not match the linked Woo order.');
        }

        $type = $event['event_name'] ?? null;
        if (!in_array($type, ['OrderPlaced', 'PaymentConfirmed', 'OrderCompleted', 'OrderCancelled'], true)) {
            throw new DomainException('Unsupported T2-NL order event.');
        }
        $eventTime = $event['occurred_at'] ?? null;
        SandboxDate::parse($eventTime, 'occurred_at');

        $normalized = [
            'event_id' => $event['event_id'],
            'event_type' => $type,
            'event_time' => $eventTime,
            'order_id' => (string) $orderId,
            'customer_id' => (string) $customerId,
            'plan_id' => $planId,
            'period_id' => $periodId,
            'is_first_order' => $role === 'initial',
        ];

        // T2-LO uses event_time when the type-specific timestamp is absent.
        if ($type === 'OrderCompleted') {
            $normalized['completed_at'] = $eventTime;
        } elseif ($type === 'OrderCancelled') {
            $normalized['cancelled_at'] = $eventTime;
        }

        return $normalized;
    }
}

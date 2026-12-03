<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DomainException;
use Throwable;
use WC_Order;

require_once __DIR__ . '/RecurringOrderEvents.php';

final class RecurringOrderHooks
{
    public function __construct(private readonly RecurringOrderEvents $events)
    {
    }

    public function register(): void
    {
        // Register at plugins_loaded. NL registers its status hooks while loading its main file.
        add_action('woocommerce_checkout_order_created', [$this, 'placed'], 30);
        add_action('woocommerce_store_api_checkout_order_processed', [$this, 'placed'], 30);
        add_action('woocommerce_order_status_cod-awaiting', [$this, 'placedCod'], 30, 2);
        add_action('woocommerce_order_status_completed', [$this, 'completed'], 30, 2);
        add_action('woocommerce_order_status_cancelled', [$this, 'cancelled'], 30, 2);
        add_action('woocommerce_order_status_refund-pending', [$this, 'cancelled'], 30, 2);
    }

    public function placed(WC_Order $order): void
    {
        if ($order->get_payment_method() !== 'cod') {
            $this->handle('OrderPlaced', $order->get_id(), $order);
        }
    }

    public function placedCod(int $orderId, ?WC_Order $order = null): void
    {
        $this->handle('OrderPlaced', $orderId, $order);
    }

    public function completed(int $orderId, ?WC_Order $order = null): void
    {
        $this->handle('OrderCompleted', $orderId, $order);
    }

    public function cancelled(int $orderId, ?WC_Order $order = null): void
    {
        $this->handle('OrderCancelled', $orderId, $order);
    }

    private function handle(string $type, int $orderId, ?WC_Order $order): void
    {
        $order = $order ?? wc_get_order($orderId);
        if (!$order instanceof WC_Order || $order->get_meta('_mammart_sample_code', true, 'edit')
            || (!$order->meta_exists(NlOrderEventAdapter::PLAN_META) && !$order->meta_exists(NlOrderEventAdapter::PERIOD_META)
                && !$order->meta_exists(NlOrderEventAdapter::ROLE_META))) {
            return;
        }

        try {
            $eventId = (new NlOrderEventAdapter())->findEventId($orderId, $type);
            if ($eventId === null) {
                throw new DomainException('Expected T2-NL event is missing from the stored stream.');
            }
            if ($this->events->consume($eventId) === null) {
                throw new DomainException('T2-NL event did not resolve to a linked LO order.');
            }
        } catch (Throwable $error) {
            wc_get_logger()->error('LO–NL integration failure: ' . $error->getMessage(), [
                'source' => 'mammart-lo',
                'woo_order_id' => $orderId,
                'event_name' => $type,
                'data_source' => $this->dataSource($order),
            ]);
        }
    }

    private function dataSource(WC_Order $order): ?string
    {
        try {
            $plan = (new RecurringRecords())->plan((int) $order->get_meta(NlOrderEventAdapter::PLAN_META, true, 'edit'));
            $product = wc_get_product((int) $plan['product_id']);
            if ($product && $product->get_meta('_mammart_lo_data_source') === 'T3-LO DEMO DATA') {
                return 'T3-LO DEMO DATA';
            }
            if ($product && $product->get_meta('_source_file') !== '') {
                return 'T2-KH DATA';
            }
        } catch (DomainException) {
            // An unresolved Plan must not be attributed to either dataset.
        }
        return null;
    }
}

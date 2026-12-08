<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use Automattic\WooCommerce\Utilities\OrderUtil;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use WP_Post;

require_once __DIR__ . '/RecurringPlan.php';
require_once __DIR__ . '/NlOrderEventAdapter.php';

final class RecurringRecords
{
    public const PLAN = 'mammart_lo_plan';
    public const PERIOD = 'mammart_lo_period';

    private const STATE = '_mammart_lo_state';

    public static function registerPostTypes(): void
    {
        foreach ([self::PLAN => 'Recurring Plan', self::PERIOD => 'Recurring Period'] as $type => $label) {
            register_post_type($type, [
                'label' => $label,
                'public' => false,
                'show_ui' => false,
                'show_in_rest' => false,
                'rewrite' => false,
                'query_var' => false,
                'supports' => [],
            ]);
        }
    }

    public function createPlan(int $customerId, int $productId, int $quantity, int $frequencyDays = 28, ?int $variationId = null): int
    {
        if ($customerId < 1 || $productId < 1 || $quantity < 1 || ($variationId !== null && $variationId < 1)
            || !in_array($frequencyDays, [21, 28, 35], true)) {
            throw new InvalidArgumentException('Invalid recurring plan data.');
        }
        return $this->insert(self::PLAN, [
            'customer_id' => (string) $customerId,
            'product_id' => (string) $productId,
            'variation_id' => $variationId === null ? null : (string) $variationId,
            'quantity' => $quantity,
            'frequency_days' => $frequencyDays,
            'status' => RecurringPlan::PENDING,
            'next_expected_date' => null,
            'source_order_id' => null,
            'initial_order_cancelled' => false,
            'order_periods' => [],
            'finished_orders' => [],
            'event_receipts' => [],
        ]);
    }

    public function plan(int $planId): array
    {
        return ['plan_id' => (string) $planId] + $this->record($planId, self::PLAN);
    }

    public function plansForCustomer(int $customerId): array
    {
        if ($customerId < 1) {
            throw new DomainException('Sign in to view recurring plans.');
        }
        $plans = [];
        foreach (get_posts([
            'post_type' => self::PLAN, 'post_status' => 'private', 'post_parent' => 0,
            'fields' => 'ids', 'numberposts' => -1,
        ]) as $id) {
            $plan = $this->plan((int) $id);
            if ($plan['customer_id'] === (string) $customerId) {
                $plans[] = $plan;
            }
        }
        return $plans;
    }

    public function openPeriod(array $plan): ?array
    {
        $initial = $plan['status'] === RecurringPlan::PENDING && !$plan['initial_order_cancelled'];
        if (!$initial && $plan['status'] !== RecurringPlan::ACTIVE) {
            return null;
        }
        foreach ($this->periods((int) $plan['plan_id']) as $period) {
            if ($period['status'] === 'open' && $period['order_role'] === ($initial ? 'initial' : 'reorder')
                && $period['expected_date'] === ($initial ? null : $plan['next_expected_date'])) {
                return $period;
            }
        }
        return null;
    }

    public function hydratePlan(int $planId): ?RecurringPlan
    {
        $state = $this->plan($planId);
        return $state['source_order_id'] === null ? null : RecurringPlan::restore($state);
    }

    public function savePlan(RecurringPlan $plan, array $receipts): void
    {
        $state = $plan->persistenceState();
        $id = (int) $state['plan_id'];
        $this->assertLock($id);
        $state['event_receipts'] = $receipts;
        unset($state['plan_id']);
        $this->write($id, $state);
    }

    public function createPeriod(int $planId, string $role, ?string $expectedDate): int
    {
        return $this->withPlanLock($planId, fn (): int => $this->createPeriodUnderLock($planId, $role, $expectedDate));
    }

    public function ensureNextPeriod(int $planId): void
    {
        $this->assertLock($planId);
        $plan = $this->plan($planId);
        if ($plan['status'] === RecurringPlan::ACTIVE && $plan['next_expected_date'] !== null) {
            $this->createPeriodUnderLock($planId, 'reorder', $plan['next_expected_date']);
        }
    }

    private function createPeriodUnderLock(int $planId, string $role, ?string $expectedDate): int
    {
        $this->assertLock($planId);
        $plan = $this->plan($planId);
        if ($role === 'initial') {
            if ($plan['status'] !== RecurringPlan::PENDING || $plan['source_order_id'] !== null || $expectedDate !== null) {
                throw new DomainException('The plan cannot open an initial period.');
            }
        } elseif ($role === 'reorder') {
            if ($plan['status'] !== RecurringPlan::ACTIVE || $expectedDate === null || $expectedDate !== $plan['next_expected_date']) {
                throw new DomainException('The plan cannot open this reorder period.');
            }
            SandboxDate::parse($expectedDate, 'expected_date');
        } else {
            throw new InvalidArgumentException('Invalid order role.');
        }

        foreach ($this->periods($planId) as $period) {
            if ($period['order_role'] !== $role || $period['expected_date'] !== $expectedDate) {
                continue;
            }
            if ($role === 'initial') {
                throw new DomainException('This plan already has a period for that cycle.');
            }
            // A completed reorder can calculate the same date as the Period it just consumed.
            if ($period['order_id'] === null || !isset($plan['finished_orders'][$period['order_id']])) {
                return (int) $period['period_id'];
            }
        }

        return $this->insert(self::PERIOD, [
            'order_role' => $role,
            'expected_date' => $expectedDate,
            'status' => 'open',
            'order_id' => null,
        ], $planId);
    }

    private function periods(int $planId): iterable
    {
        foreach (get_posts([
            'post_type' => self::PERIOD, 'post_status' => 'private', 'post_parent' => $planId,
            'fields' => 'ids', 'numberposts' => -1, 'cache_results' => false,
        ]) as $id) {
            yield $this->period((int) $id);
        }
    }

    public function period(int $periodId): array
    {
        $state = $this->record($periodId, self::PERIOD);
        return [
            'period_id' => (string) $periodId,
            'plan_id' => (string) get_post($periodId)->post_parent,
        ] + $state;
    }

    public function linkPeriod(int $periodId, int $orderId): void
    {
        if ($orderId < 1) {
            throw new InvalidArgumentException('A saved Woo order is required.');
        }
        $period = $this->period($periodId);
        $this->assertLock((int) $period['plan_id']);
        if ($period['order_id'] !== null && $period['order_id'] !== (string) $orderId) {
            throw new DomainException('This period is already linked to another order.');
        }
        $period['order_id'] = (string) $orderId;
        $period['status'] = 'linked';
        unset($period['period_id'], $period['plan_id']);
        $this->write($periodId, $period);
    }

    /** @return int[] */
    public function periodIds(): array
    {
        return array_map('intval', get_posts([
            'post_type' => self::PERIOD, 'post_status' => 'private',
            'fields' => 'ids', 'numberposts' => -1, 'cache_results' => false,
        ]));
    }

    public function referencingOrderIds(int $periodId): array
    {
        // Also find an Order if checkout stopped after saving its metadata but before linking the Period.
        $statuses = array_merge(array_keys(wc_get_order_statuses()), ['wc-checkout-draft', 'trash']);
        $match = [['key' => NlOrderEventAdapter::PERIOD_META, 'value' => (string) $periodId]];
        return OrderUtil::custom_orders_table_usage_is_enabled()
            ? wc_get_orders(['type' => 'shop_order', 'status' => $statuses, 'return' => 'ids', 'limit' => 2, 'meta_query' => $match])
            : get_posts(['post_type' => 'shop_order', 'post_status' => $statuses, 'fields' => 'ids', 'numberposts' => 2, 'meta_query' => $match]);
    }

    public function markPeriodMissed(int $periodId): void
    {
        $period = $this->period($periodId);
        $this->assertLock((int) $period['plan_id']);
        $period['status'] = 'missed';
        unset($period['period_id'], $period['plan_id']);
        $this->write($periodId, $period);
    }

    public function saveReminder(int $periodId, array $receipt): void
    {
        $period = $this->period($periodId);
        $this->assertLock((int) $period['plan_id']);
        $period['reminder'] = $receipt;
        unset($period['period_id'], $period['plan_id']);
        $this->write($periodId, $period);
    }

    public function withPlanLock(int $planId, callable $work): mixed
    {
        $this->lock($planId);
        try {
            return $work();
        } finally {
            $this->unlock($planId);
        }
    }

    // Classic checkout retains the same database lock across Woo's two checkout hooks.
    public function lock(int $planId): void
    {
        global $wpdb;
        if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $this->lockName($planId))) !== '1') {
            throw new RuntimeException('Could not lock the recurring plan. Please retry checkout.');
        }
    }

    public function unlock(int $planId): void
    {
        global $wpdb;
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $this->lockName($planId)));
    }

    public function assertLock(int $planId): void
    {
        global $wpdb;
        if ((string) $wpdb->get_var($wpdb->prepare('SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $this->lockName($planId))) !== '1') {
            throw new RuntimeException('The recurring plan lock is no longer held.');
        }
    }

    private function lockName(int $planId): string
    {
        global $wpdb;
        return hash('sha256', DB_NAME . ':' . $wpdb->prefix . ':lo-plan:' . $planId);
    }

    private function insert(string $type, array $state, int $parent = 0): int
    {
        $id = wp_insert_post([
            'post_type' => $type,
            'post_status' => 'private',
            'post_parent' => $parent,
            'post_title' => $type,
        ], true);
        if (is_wp_error($id) || !$id) {
            throw new RuntimeException('Could not create a private recurring record.');
        }
        try {
            $this->write((int) $id, $state);
        } catch (RuntimeException $error) {
            wp_delete_post((int) $id, true);
            throw $error;
        }
        return (int) $id;
    }

    private function record(int $id, string $type): array
    {
        if ($id < 1) {
            throw new DomainException('Invalid recurring record ID.');
        }
        $post = get_post($id);
        if (!$post instanceof WP_Post || $post->post_type !== $type || $post->post_status !== 'private') {
            throw new DomainException('Recurring record does not exist.');
        }
        wp_cache_delete($id, 'post_meta');
        $state = get_post_meta($id, self::STATE, true);
        if (!is_array($state)) {
            throw new DomainException('Recurring record is missing its state.');
        }
        return $state;
    }

    private function write(int $id, array $state): void
    {
        update_post_meta($id, self::STATE, wp_slash($state));
        wp_cache_delete($id, 'post_meta');
        if (get_post_meta($id, self::STATE, true) !== $state) {
            throw new RuntimeException('Could not verify the saved recurring record.');
        }
    }
}

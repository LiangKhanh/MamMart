<?php

declare(strict_types=1);

namespace Mammart\Recurring;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

require_once __DIR__ . '/RecurringRecords.php';
require_once __DIR__ . '/WooReminderMailer.php';

final class RecurringReminderScan
{
    public const HOOK = 'mammart_lo_scan_recurring_periods';

    public function __construct(private readonly RecurringRecords $records, private readonly WooReminderMailer $mailer)
    {
    }

    public static function schedule(): void
    {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time(), 'hourly', self::HOOK);
        }
    }

    public static function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    public function run(?DateTimeImmutable $now = null): void
    {
        if (!function_exists('WC')) {
            return;
        }
        $now = ($now ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('UTC'));
        $today = SandboxDate::businessTime($now)->format('Y-m-d');
        foreach ($this->records->periodIds() as $periodId) {
            $context = ['source' => 'mammart-lo-reminder', 'period_id' => $periodId];
            try {
                $candidate = $this->records->period($periodId);
                if ($candidate['order_role'] !== 'reorder' || !in_array($candidate['status'], ['open', 'missed'], true)
                    || $candidate['order_id'] !== null) {
                    continue;
                }
                $this->records->withPlanLock((int) $candidate['plan_id'], function () use ($periodId, $now, $today, $context): void {
                    $period = $this->records->period($periodId);
                    $planId = (int) $period['plan_id'];
                    $plan = $this->records->plan($planId);
                    if ($plan['status'] !== RecurringPlan::ACTIVE || $period['order_role'] !== 'reorder'
                        || !in_array($period['status'], ['open', 'missed'], true) || $period['order_id'] !== null
                        || $period['expected_date'] === null || $period['expected_date'] !== $plan['next_expected_date']) {
                        return;
                    }
                    $expected = SandboxDate::parse($period['expected_date'], 'expected_date');
                    $reminderDate = $expected->modify('-2 days')->format('Y-m-d');
                    $overdue = $today > $period['expected_date'];
                    if (!$overdue && ($today !== $reminderDate || $period['status'] !== 'open' || isset($period['reminder']))) {
                        return;
                    }
                    if ($this->records->referencingOrderIds($periodId)) {
                        return;
                    }

                    $context['plan_id'] = $planId;
                    $context['data_source'] = $this->mailer->dataSource((int) $plan['product_id']);
                    if ($overdue) {
                        $this->pauseMissedPeriod($plan, $periodId, $today, $context);
                        return;
                    }
                    $this->sendOnce($plan, $period, $now, $reminderDate, $context);
                });
            } catch (Throwable $error) {
                wc_get_logger()->error('LO_REMINDER_SCAN_FAILED: ' . $error->getMessage(), $context);
            }
        }
    }

    private function pauseMissedPeriod(array $state, int $periodId, string $today, array $context): void
    {
        $plan = RecurringPlan::restore($state);
        if ($plan->hasOpenOrder() || !$plan->pauseIfMissed($today)) {
            return;
        }
        // Mark the Period first. A later scan can finish pausing if the Plan save fails.
        $this->records->markPeriodMissed($periodId);
        $this->records->savePlan($plan, $state['event_receipts']);
        wc_get_logger()->info('LO_PERIOD_MISSED: Plan paused after its expected date.', $context);
    }

    private function sendOnce(array $plan, array $period, DateTimeImmutable $now, string $reminderDate, array $context): void
    {
        $id = (int) $period['period_id'];
        $receipt = [
            'status' => 'STARTED',
            'reminder_date' => $reminderDate,
            'attempted_at' => $now->format(DATE_ATOM),
            'sent_at' => null,
            'failure' => null,
        ];
        // Claim the attempt before calling wp_mail. An uncertain attempt is never retried automatically.
        $this->records->saveReminder($id, $receipt);
        try {
            $receipt['failure'] = $this->mailer->send($plan, $period);
        } catch (Throwable) {
            $receipt['failure'] = 'MAIL_EXCEPTION';
        }
        $receipt['status'] = $receipt['failure'] === null ? 'SENT' : 'FAILED';
        $receipt['sent_at'] = $receipt['status'] === 'SENT' ? $now->format(DATE_ATOM) : null;
        $this->records->saveReminder($id, $receipt);
        if ($receipt['status'] === 'FAILED') {
            wc_get_logger()->error('LO_REMINDER_FAILED: ' . $receipt['failure'], $context);
        } else {
            wc_get_logger()->info('LO_REMINDER_SENT', $context);
        }
    }
}

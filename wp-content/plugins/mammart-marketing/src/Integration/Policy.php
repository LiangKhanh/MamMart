<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class Policy
{
    public static function readiness(array $config): array
    {
        $missing = [];
        foreach (['baseline_approved', 'pricing_confirmed', 'date_boundary_confirmed',
            'late_registration_confirmed', 'dob_after_issue_confirmed', 'usage_confirmed'] as $key) {
            if (($config[$key] ?? false) !== true) { $missing[] = $key; }
        }
        if (empty($config['approved_skus']) || !is_array($config['approved_skus'])) { $missing[] = 'approved_skus'; }
        foreach (['approved_gear_category_ids', 'excluded_food_category_ids'] as $key) {
            if (empty($config[$key]) || !is_array($config[$key])) { $missing[] = $key; }
        }
        if (empty($config['source_timezone'])) { $missing[] = 'source_timezone'; }
        if (!is_int($config['minimum_vnd'] ?? null) || $config['minimum_vnd'] < 0) { $missing[] = 'minimum_vnd'; }
        if (!array_key_exists('cap_vnd', $config) || ($config['cap_vnd'] !== null &&
            (!is_int($config['cap_vnd']) || $config['cap_vnd'] < 0))) { $missing[] = 'cap_vnd'; }
        foreach (['sale_policy' => 'CURRENT_WOO_PRICE', 'tax_policy' => 'NO_TAX',
            'rounding_policy' => 'HALF_UP_VND', 'usage_policy' => 'EXTERNALLY_MANAGED'] as $key => $supported) {
            if (($config[$key] ?? null) !== $supported) { $missing[] = $key; }
        }
        return $missing ? ['status' => 'PENDING_POLICY', 'missing' => array_values(array_unique($missing))]
            : ['status' => 'READY'];
    }

    public static function timestamp(?string $value, string $timezone): ?\DateTimeImmutable
    {
        if (!$value) { return null; }
        try {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new \DateTimeZone($timezone));
            return $d && $d->format('Y-m-d H:i:s') === $value ? $d : null;
        } catch (\Exception $e) { return null; }
    }
}

final class Eligibility
{
    public static function evaluate(array $profile, \DateTimeImmutable $now, array $config,
        ?string $grantedAt = null): array
    {
        $zone = new \DateTimeZone($config['timezone']);
        $now = $now->setTimezone($zone);
        $dob = \DateTimeImmutable::createFromFormat('!Y-m-d', $profile['birth_date'] ?? '', $zone);
        if (!$dob || $dob->format('Y-m-d') !== ($profile['birth_date'] ?? '') || $dob > $now) {
            return ['status' => 'INVALID_DOB'];
        }
        if (empty($profile['dob_consent_at'])) { return ['status' => 'NO_DOB_CONSENT']; }
        if (($profile['marketing_opt_in'] ?? false) !== true) { return ['status' => 'NO_CONSENT']; }
        $month = $dob->modify('first day of this month')->modify('+6 months');
        $day = (int) $dob->format('j');
        if ($day > (int) $month->format('t')) {
            // YL's next-month rule is deliberately NOT inherited for PH issuance.
            return ['status' => 'PENDING_POLICY', 'reason' => 'DOB_DAY_29_31'];
        }
        $due = $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day);
        $expiry = $month->modify('first day of next month');
        if ($now >= $expiry) { return ['status' => 'OUTSIDE_CAMPAIGN_MONTH']; }
        if ($now < $due) { return ['status' => 'NOT_DUE']; }
        if (empty($config['source_timezone'])) {
            return ['status' => 'PENDING_POLICY', 'reason' => 'SOURCE_TIMEZONE_UNCONFIRMED'];
        }
        $registered = Policy::timestamp($profile['registered_at'] ?? null, $config['source_timezone']);
        $grant = Policy::timestamp($grantedAt, $config['source_timezone']);
        if (!$registered || !$grant || $registered > $now || $grant > $now) {
            return ['status' => 'BLOCKED', 'reason' => 'REGISTRATION_OR_CONSENT_TIME_UNAVAILABLE'];
        }
        $registered = $registered->setTimezone($zone); $grant = $grant->setTimezone($zone);
        $effective = $registered > $grant ? $registered : $grant;
        if ($effective->format('Y-m-d') > $due->format('Y-m-d')) {
            if (($config['late_registration_confirmed'] ?? false) !== true ||
                ($config['late_anchor'] ?? '') !== 'MAX_PROFILE_CREATED_AND_GRANT' ||
                ($config['late_registration_policy'] ?? '') !== 'CALENDAR_NEXT_DAY') {
                return ['status' => 'PENDING_POLICY', 'reason' => 'LATE_REGISTRATION'];
            }
            $due = $effective->modify('+1 day')->setTime(0, 0);
            if ($due >= $expiry) { return ['status' => 'OUTSIDE_CAMPAIGN_MONTH']; }
            if ($now < $due) { return ['status' => 'WAIT_NEXT_DAY']; }
        }
        return ['status' => 'ELIGIBLE', 'expires_at_exclusive' => $expiry->getTimestamp(),
            'source_revision' => $profile['source_revision']];
    }
}

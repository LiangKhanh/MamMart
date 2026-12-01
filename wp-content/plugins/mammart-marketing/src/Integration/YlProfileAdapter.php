<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class YlProfileAdapter implements ProfileSource
{
    private ?\MamMart\Marketing\Clock $clock;

    public function __construct(?\MamMart\Marketing\Clock $clock = null)
    {
        $this->clock = $clock;
    }

    public function consent(int $customerId): bool
    {
        if ($customerId < 1 || !function_exists('mm_cp_marketing_granted')) {
            return false;
        }
        // No snapshot cache: opt-out must be visible on every call.
        return (bool) mm_cp_marketing_granted($customerId);
    }

    public function audience(int $customerId, \DateTimeImmutable $now): array
    {
        if (!function_exists('mm_cp_get_marketing_audience') || $customerId < 1) {
            return ['status' => 'BLOCKED', 'reason' => 'YL_API_UNAVAILABLE'];
        }
        $rows = array_values(array_filter(mm_cp_get_marketing_audience($now),
            static function (array $row) use ($customerId): bool {
                return (int) $row['customer_id'] === $customerId;
            }));
        return ['status' => 'OK', 'rows' => $rows];
    }

    public function read(int $customerId, int $babyId): array
    {
        if ($customerId < 1 || $babyId < 1) {
            return ['status' => 'WRONG_OWNER'];
        }
        foreach (['mm_cp_children', 'mm_cp_marketing_granted', 'mm_cp_get_marketing_audience', 'mm_cp_last_request'] as $api) {
            if (!function_exists($api)) {
                return ['status' => 'BLOCKED', 'reason' => 'YL_API_UNAVAILABLE', 'api' => $api];
            }
        }
        foreach (mm_cp_children($customerId) as $row) {
            if ((int) $row['child_id'] !== $babyId || (int) $row['customer_id'] !== $customerId) {
                continue;
            }
            $request = mm_cp_last_request($babyId);
            // A fingerprint of the CURRENT source DOB, not a monotonic YL version.
            // Pending/rejected requests must not change this fingerprint.
            $revision = 'CURRENT_DOB:' . $row['birth_date'];
            $approvalRequest = null;
            if ($request && $request['status'] === 'approved') {
                if ($request['new_birth_date'] !== $row['birth_date'] || empty($request['reviewed_at'])) {
                    return ['status' => 'BLOCKED', 'reason' => 'YL_APPROVAL_SOURCE_MISMATCH'];
                }
                $approvalRequest = (int) $request['request_id'];
            } elseif ($request && !in_array($request['status'], ['pending', 'rejected'], true)) {
                return ['status' => 'BLOCKED', 'reason' => 'YL_UNKNOWN_REVIEW_STATUS'];
            }
            $grantedAt = null;
            foreach (mm_cp_get_marketing_audience($this->clock ? $this->clock->now() : null) as $entry) {
                if ((int) $entry['child_id'] === $babyId && (int) $entry['customer_id'] === $customerId) {
                    $grantedAt = $entry['marketing_granted_at'] ?? null;
                    break;
                }
            }
            // A pending request never replaces the current DOB. This is an adapter revision
            // reference, NOT an invented YL dob_version or BabyDobApproved event.
            return ['status' => 'OK', 'profile' => [
                'baby_id' => $babyId, 'child_id' => $babyId, 'customer_id' => $customerId,
                'birth_date' => $row['birth_date'], 'source_revision' => $revision,
                'approval_request_id' => $approvalRequest,
                'dob_consent_at' => $row['dob_consent_at'] ?? null,
                'registered_at' => $row['created_at'] ?? null,
                'marketing_opt_in' => $this->consent($customerId),
                'marketing_granted_at' => $grantedAt,
                'source' => 'T2-YL/current-profile',
            ]];
        }
        return ['status' => 'WRONG_OWNER'];
    }
}

<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class CouponService
{
    private ProfileSource $profiles;
    private IssueStore $store;
    private CouponPort $coupons;
    private \MamMart\Marketing\Clock $clock;
    private array $config;

    public function __construct(ProfileSource $profiles, IssueStore $store, CouponPort $coupons,
        \MamMart\Marketing\Clock $clock, array $config)
    {
        $this->profiles = $profiles; $this->store = $store; $this->coupons = $coupons;
        $this->clock = $clock; $this->config = $config;
    }

    public function issue(int $customerId, int $babyId): array
    {
        $ready = Policy::readiness($this->config);
        if ($ready['status'] !== 'READY') { return $ready; }
        $campaign = $this->config['campaign_id'];
        if (!is_string($campaign) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $campaign) || $babyId < 1 || $customerId < 1) {
            return ['status' => 'INVALID_DATA'];
        }
        return $this->store->locked($campaign, $babyId, function () use ($campaign, $customerId, $babyId): array {
            $issue = $this->store->find($campaign, $babyId);
            if ($issue && $issue['customer_id'] !== $customerId) { return ['status' => 'WRONG_OWNER']; }
            if ($issue && $issue['state'] === 'ISSUED') {
                $read = $this->profiles->read($customerId, $babyId);
                if ($read['status'] !== 'OK') { return $read; }
                $result = ['status' => 'ALREADY_ISSUED', 'coupon_id' => $issue['coupon_id'],
                    'dob_changed' => $read['profile']['source_revision'] !== $issue['source_revision'],
                    'existing_expiry_policy' => $read['profile']['source_revision'] !== $issue['source_revision'] ? 'PENDING_POLICY' : null];
                $this->store->audit('issue', $result + ['baby_id' => $babyId]); return $result;
            }
            $read = $this->profiles->read($customerId, $babyId);
            if ($read['status'] !== 'OK') { return $read; }
            $profile = $read['profile'];
            if (!$this->profiles->consent($customerId)) { return ['status' => 'NO_CONSENT']; }
            $eligible = Eligibility::evaluate($profile, $this->clock->now(), $this->config, $profile['marketing_granted_at'] ?? null);
            if ($eligible['status'] !== 'ELIGIBLE') { return $eligible; }
            if ($issue && $issue['source_revision'] !== $profile['source_revision']) {
                // A reserved code might already exist in Woo after a crash. Never
                // rewrite it against a new DOB or issue a second benefit.
                return ['status' => 'PENDING_POLICY', 'reason' => 'DOB_CHANGED_DURING_RECOVERY'];
            }
            if (!$issue) {
                $issue = ['campaign_id' => $campaign, 'baby_id' => $babyId, 'customer_id' => $customerId,
                    'issue_key' => hash('sha256', $campaign . ':' . $babyId),
                    'code' => 'mmph-' . bin2hex(random_bytes(16)), 'coupon_id' => null,
                    'source_revision' => $profile['source_revision'], 'birth_date' => $profile['birth_date'],
                    'issued_at' => $this->clock->now()->getTimestamp(),
                    'expires_at_exclusive' => $eligible['expires_at_exclusive'], 'state' => 'RESERVED'];
                // Intentionally durable BEFORE Woo CRUD. No encompassing rollback
                // can erase the reservation after Woo has saved its own record.
                $this->store->insert($issue);
                $this->store->audit('reserved', ['status' => 'RESERVED', 'baby_id' => $babyId]);
            }
            if ($this->clock->now()->getTimestamp() >= $issue['expires_at_exclusive']) { return ['status' => 'EXPIRED']; }
            if (!$this->profiles->consent($customerId)) { return ['status' => 'NO_CONSENT']; }
            try {
                $created = $this->coupons->ensure($issue);
                if ($created['status'] !== 'READY') { return $created; }
                $this->store->attach($campaign, $babyId, $created['coupon_id']);
            } catch (\Throwable $error) {
                $this->store->audit('recovery', ['status' => 'BLOCKED', 'reason' => 'COUPON_LINK_RETRY_REQUIRED', 'baby_id' => $babyId]);
                return ['status' => 'BLOCKED', 'reason' => 'COUPON_LINK_RETRY_REQUIRED'];
            }
            $result = ['status' => 'ISSUED', 'coupon_id' => $created['coupon_id'], 'baby_id' => $babyId];
            $this->store->audit('issue', $result); return $result;
        });
    }

    public function retryNotification(int $customerId, int $babyId, \MamMart\Marketing\FakeMailer $mailer): array
    {
        return $this->store->locked($this->config['campaign_id'], $babyId, function () use ($customerId, $babyId, $mailer): array {
            $issue = $this->store->find($this->config['campaign_id'], $babyId);
            if (!$issue || $issue['customer_id'] !== $customerId) { return ['status' => 'WRONG_OWNER']; }
            if ($issue['state'] !== 'ISSUED') { return ['status' => 'BLOCKED', 'reason' => 'COUPON_NOT_LINKED']; }
            if (!$this->profiles->consent($customerId)) { return ['status' => 'NO_CONSENT']; }
            if ($this->clock->now()->getTimestamp() >= $issue['expires_at_exclusive']) { return ['status' => 'EXPIRED']; }
            // Type restriction deliberately forbids real email transports in T3.
            $result = $mailer->send(['coupon_code' => $issue['code']]);
            $this->store->audit('mail-simulation', ['status' => $result['status'], 'coupon_id' => $issue['coupon_id']]);
            return $result + ['label' => 'SIMULATION ONLY', 'coupon_id' => $issue['coupon_id']];
        });
    }
}

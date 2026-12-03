<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

/** Test-only persistence. It does not prove MySQL concurrency or production durability. */
final class SimulationIssueStore implements IssueStore
{
    private \MamMart\Marketing\FakeRepository $repository;
    private ?array $active = null;

    public function __construct(string $directory)
    {
        $this->repository = new \MamMart\Marketing\FakeRepository($directory,
            ['label' => 'SIMULATION ONLY', 'issues' => [], 'logs' => []]);
    }

    public function locked(string $campaign, int $babyId, callable $operation): array
    {
        return $this->repository->transaction(function (array &$state) use ($operation): array {
            if ($this->active !== null) { throw new \RuntimeException('Nested simulation transaction.'); }
            $this->active = $state;
            try {
                $result = $operation();
                $state = $this->active;
                return $result;
            } finally { $this->active = null; }
        });
    }

    public function find(string $campaign, int $babyId): ?array
    {
        $state = $this->active ?? $this->repository->snapshot();
        return $state['issues'][$campaign . ':' . $babyId] ?? null;
    }

    public function insert(array $issue): void
    {
        if ($this->active === null) { throw new \RuntimeException('Mutation requires lock.'); }
        $key = $issue['campaign_id'] . ':' . $issue['baby_id'];
        if (isset($this->active['issues'][$key])) { throw new \RuntimeException('Duplicate issue.'); }
        $this->active['issues'][$key] = $issue;
    }

    public function attach(string $campaign, int $babyId, int $couponId): void
    {
        if ($this->active === null) { throw new \RuntimeException('Mutation requires lock.'); }
        $key = $campaign . ':' . $babyId;
        $this->active['issues'][$key]['coupon_id'] = $couponId;
        $this->active['issues'][$key]['state'] = 'ISSUED';
    }

    public function audit(string $action, array $data): void
    {
        $entry = Audit::entry($action, $data);
        if ($this->active !== null) { $this->active['logs'][] = $entry; return; }
        $this->repository->transaction(static function (array &$state) use ($entry): array {
            $state['logs'][] = $entry; return ['status' => 'LOGGED'];
        });
    }

    public function snapshot(): array { return $this->repository->snapshot(); }
}

final class Audit
{
    public static function entry(string $action, array $data): array
    {
        // Whitelist log fields. Never copy entire NL payload, emails or coupon codes.
        $allowed = ['status', 'reason', 'baby_id', 'customer_id', 'coupon_id', 'order_id', 'event_id', 'missing'];
        return ['at_utc' => gmdate('c'), 'action' => $action,
            'data' => array_intersect_key($data, array_flip($allowed))];
    }
}

final class IssueStorageFailure extends \RuntimeException {}

/** Own tables only. DDL is exposed for review; no activation hook runs it. */
final class WpIssueStore implements IssueStore
{
    private object $db;
    private string $issues;
    private string $audit;
    private bool $locked = false;

    public function __construct(object $db)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $db->prefix)) { throw new \InvalidArgumentException('Invalid table prefix.'); }
        $this->db = $db; $this->issues = $db->prefix . 'mm_ph_issues'; $this->audit = $db->prefix . 'mm_ph_audit';
    }

    public function schema(): array
    {
        $collation = $this->db->get_charset_collate();
        return ["CREATE TABLE {$this->issues} (
            campaign_id varchar(64) NOT NULL,
            baby_id bigint unsigned NOT NULL,
            customer_id bigint unsigned NOT NULL,
            issue_key varchar(64) NOT NULL,
            code varchar(64) NOT NULL,
            coupon_id bigint unsigned NULL,
            source_revision varchar(100) NOT NULL,
            birth_date date NOT NULL,
            issued_at bigint unsigned NOT NULL,
            expires_at_exclusive bigint unsigned NOT NULL,
            state varchar(20) NOT NULL,
            PRIMARY KEY  (campaign_id,baby_id),
            UNIQUE KEY issue_key (issue_key),
            UNIQUE KEY coupon_code (code)
        ) ENGINE=InnoDB $collation;",
        "CREATE TABLE {$this->audit} (
            audit_id bigint unsigned NOT NULL AUTO_INCREMENT,
            action varchar(40) NOT NULL,
            data_json longtext NOT NULL,
            PRIMARY KEY  (audit_id)
        ) ENGINE=InnoDB $collation;"];
    }

    public function locked(string $campaign, int $babyId, callable $operation): array
    {
        if ($this->locked) { throw new \RuntimeException('Nested issue lock.'); }
        $lock = hash('sha256', $this->issues . ':' . $campaign . ':' . $babyId);
        if ((string) $this->db->get_var($this->db->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== '1') {
            return ['status' => 'BLOCKED', 'reason' => 'ISSUE_LOCK_UNAVAILABLE'];
        }
        $this->locked = true;
        try {
            return $operation();
        } catch (IssueStorageFailure $error) {
            return ['status' => 'BLOCKED', 'reason' => 'ISSUE_STORAGE_UNAVAILABLE'];
        } finally {
            $this->locked = false;
            $this->db->get_var($this->db->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    public function find(string $campaign, int $babyId): ?array
    {
        $this->db->last_error = '';
        $row = $this->db->get_row($this->db->prepare(
            "SELECT * FROM {$this->issues} WHERE campaign_id=%s AND baby_id=%d", $campaign, $babyId), ARRAY_A);
        if ($this->db->last_error !== '') { throw new IssueStorageFailure('PH issue storage unavailable; schema not automatically installed.'); }
        if (!$row) { return null; }
        foreach (['baby_id','customer_id','issued_at','expires_at_exclusive'] as $key) { $row[$key] = (int) $row[$key]; }
        $row['coupon_id'] = $row['coupon_id'] === null ? null : (int) $row['coupon_id'];
        return $row;
    }

    public function insert(array $issue): void
    {
        if (!$this->locked) { throw new \RuntimeException('Mutation requires issue lock.'); }
        if ($this->db->insert($this->issues, $issue) === false) { throw new IssueStorageFailure('Cannot durably reserve PH issue.'); }
    }

    public function attach(string $campaign, int $babyId, int $couponId): void
    {
        if (!$this->locked) { throw new \RuntimeException('Mutation requires issue lock.'); }
        if ($this->db->update($this->issues, ['coupon_id' => $couponId, 'state' => 'ISSUED'],
            ['campaign_id' => $campaign, 'baby_id' => $babyId]) === false) { throw new IssueStorageFailure('Cannot link coupon; retry recovers the persisted code.'); }
    }

    public function audit(string $action, array $data): void
    {
        if ($this->db->insert($this->audit, ['action' => $action,
            'data_json' => json_encode(Audit::entry($action, $data), JSON_THROW_ON_ERROR)]) === false) {
            throw new IssueStorageFailure('Cannot write PH audit.');
        }
    }
}

<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

interface ProfileSource
{
    public function read(int $customerId, int $babyId): array;
    public function consent(int $customerId): bool;
}

interface ProductSource
{
    public function read(string $sku): array;
}

interface CouponPort
{
    /** Recover by the already persisted code; never allocate a replacement code. */
    public function ensure(array $issue): array;
    public function read(string $code): array;
}

interface IssueStore
{
    public function locked(string $campaign, int $babyId, callable $operation): array;
    public function find(string $campaign, int $babyId): ?array;
    public function insert(array $issue): void;
    public function attach(string $campaign, int $babyId, int $couponId): void;
    public function audit(string $action, array $data): void;
}

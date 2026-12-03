<?php
declare(strict_types=1);

// Loading adapters is inert. No migration, scheduler, email or live checkout hooks.
require_once dirname(__DIR__) . '/bootstrap.php';
foreach (['Contracts', 'YlProfileAdapter', 'Policy', 'WooReadAdapters', 'IssueStores', 'CouponService', 'WooCouponAdapter', 'ReadOnlyPage'] as $file) {
    require_once __DIR__ . '/' . $file . '.php';
}

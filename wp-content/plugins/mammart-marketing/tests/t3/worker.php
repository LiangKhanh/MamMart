<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { http_response_code(403); exit('Standalone CLI only'); }
require __DIR__ . '/support.php';
resetFixture();
$dir = $argv[1];
$store = new \MamMart\Marketing\Integration\SimulationIssueStore($dir . '/issues');
$port = new SimulationCouponPort($dir . '/coupons');
$service = new \MamMart\Marketing\Integration\CouponService(new \MamMart\Marketing\Integration\YlProfileAdapter(),
    $store, $port, new \MamMart\Marketing\FakeClock('2026-11-06 09:00:00'), trialConfig());
file_put_contents($dir . '/ready-' . getmypid(), 'ready');
$deadline = microtime(true) + 8;
while (count(glob($dir . '/ready-*') ?: []) < 2) {
    if (microtime(true) > $deadline) { fwrite(STDERR, 'Barrier timed out'); exit(1); }
    usleep(10000);
}
echo json_encode($service->issue(201, 101), JSON_THROW_ON_ERROR);

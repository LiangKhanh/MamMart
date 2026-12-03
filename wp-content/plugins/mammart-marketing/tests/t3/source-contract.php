<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { http_response_code(403); exit('Standalone CLI only'); }
require dirname(__DIR__, 2) . '/src/Integration/bootstrap.php';
$source = realpath($argv[1] ?? '');
if (!$source || !is_file($source . '/wp-includes/version.php')) {
    fwrite(STDERR, "BLOCKED: pass the existing repository root as argument; no downloads or installs.\n"); exit(2);
}
$checks = [
    'wp-content/plugins/mammart-child-profile/includes/profile.php' => ['function mm_cp_children(', 'function mm_cp_marketing_granted('],
    'wp-content/plugins/mammart-child-profile/includes/audience.php' => ['function mm_cp_get_marketing_audience('],
    'wp-content/plugins/mammart-child-profile/includes/dob-request.php' => ['function mm_cp_last_request('],
    'wp-content/plugins/mammart-provinces/contract-events-and-samples.php' => ["'woo_order_id'", "'event_name'", 'function mammart_build_order_contract_payload('],
    'wp-content/mu-plugins/mammart-account-orders.php' => ["'_mammart_payment_status'"],
];
$results = [];
foreach ($checks as $path => $needles) {
    $file = $source . '/' . $path;
    $text = is_file($file) ? file_get_contents($file) : '';
    $ok = true; foreach ($needles as $needle) { $ok = $ok && strpos($text, $needle) !== false; }
    $results[] = ['path' => $path, 'status' => $ok ? 'PASS' : 'FAIL',
        'execution' => 'STATIC_SOURCE_CONTRACT', 'sha256' => $text === '' ? null : hash('sha256', $text)];
}
define('MM_CP_TZ', 'Asia/Ho_Chi_Minh');
require $source . '/wp-content/plugins/mammart-child-profile/includes/age.php';
$actual = mm_cp_age_months('2026-08-31', new DateTimeImmutable('2027-03-01T00:00:00+07:00'));
$p = ['birth_date' => '2026-08-31','dob_consent_at'=>'2026-10-01 09:00:00','marketing_opt_in'=>true];
$config = require dirname(__DIR__,2).'/config/integration.php';
$ph = \MamMart\Marketing\Integration\Eligibility::evaluate($p,new DateTimeImmutable('2027-03-01T00:00:00+07:00'),$config);
$results[] = ['path'=>'YL age.php versus PH calendar boundary','status'=>$actual===6 && $ph['status']==='PENDING_POLICY'?'PASS':'FAIL',
    'execution'=>'ACTUAL_YL_PURE_FUNCTION_WITH_FAKE_CLOCK','yl_months'=>$actual,'ph_decision'=>$ph];
$report=['executed_at_utc'=>gmdate('c'),'candidate_base'=>'bf4e8c0','leader_approval_verified'=>false,
    'live_wordpress_executed'=>false,'results'=>$results];
$out=dirname(__DIR__,2).'/reports/t3';if(!is_dir($out)){mkdir($out,0700,true);}
file_put_contents($out.'/source-contract.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL);
echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
exit(in_array('FAIL',array_column($results,'status'),true)?1:0);

<?php
declare(strict_types=1);

// Invoke only inside an already loaded QA WordPress CLI runtime.
// This script intentionally does NOT require wp-load.php or start services.
if (PHP_SAPI !== 'cli' || !defined('ABSPATH') || !function_exists('current_user_can')) {
    fwrite(STDERR, "BLOCKED: WordPress CLI runtime not loaded. Use the read-only Tools screen on the QA site.\n");
    exit(2);
}
if (!current_user_can('manage_options')) { fwrite(STDERR,"BLOCKED: administrator context required.\n");exit(2); }
require_once dirname(__DIR__).'/src/Integration/bootstrap.php';
$config=require dirname(__DIR__).'/config/integration.php';
echo json_encode(['mode'=>'READ ONLY','policy'=>\MamMart\Marketing\Integration\Policy::readiness($config),
    'yl_api'=>function_exists('mm_cp_children'),'woo_api'=>function_exists('wc_get_order'),
    'timezone'=>wp_timezone_string(),'real_coupon_created'=>false,'real_email_sent'=>false],
    JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;

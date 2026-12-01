<?php
/**
 * Plugin Name: Mầm Mart Marketing Sandbox
 * Description: T2 sandbox and T3 read-only adapters. No live marketing, orders or mail.
 * Version: 0.2.0
 * Requires PHP: 8.0
 * Text Domain: mammart-marketing
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/Demo.php';
require_once __DIR__ . '/src/SandboxPage.php';
require_once __DIR__ . '/src/Integration/bootstrap.php';

// No activation migration, scheduler, checkout filter, WC_Coupon creation or wp_mail hook.
add_action('admin_menu', [\MamMart\Marketing\SandboxPage::class, 'register']);
// T3 only exposes a protected, read-only inspector. No live marketing hooks.
add_action('admin_menu', [\MamMart\Marketing\Integration\ReadOnlyPage::class, 'register']);

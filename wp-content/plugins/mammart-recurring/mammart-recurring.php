<?php
/**
 * Plugin Name: Mầm Mart Recurring Reminder Sandbox
 * Description: Sandbox độc lập cho module nhắc mua T2-LO của Mầm Mart.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/FakeOrderEventAdapter.php';
require_once __DIR__ . '/src/SandboxScheduler.php';
require_once __DIR__ . '/src/WooProductEligibility.php';
require_once __DIR__ . '/src/NlOrderEventAdapter.php';
require_once __DIR__ . '/src/RecurringCheckout.php';
require_once __DIR__ . '/src/RecurringOrderEvents.php';
require_once __DIR__ . '/src/RecurringAccount.php';
require_once __DIR__ . '/src/RecurringOrderHooks.php';
require_once __DIR__ . '/src/RecurringReminderScan.php';

add_action('init', [\Mammart\Recurring\RecurringRecords::class, 'registerPostTypes']);
$mammartLoRecords = new \Mammart\Recurring\RecurringRecords();
$mammartLoCheckout = new \Mammart\Recurring\RecurringCheckout($mammartLoRecords);
$mammartLoCheckout->registerHooks();
(new \Mammart\Recurring\RecurringAccount($mammartLoRecords, $mammartLoCheckout))->registerHooks();
add_action('plugins_loaded', [new \Mammart\Recurring\RecurringOrderHooks(new \Mammart\Recurring\RecurringOrderEvents($mammartLoRecords)), 'register']);
$mammartLoReminderScan = new \Mammart\Recurring\RecurringReminderScan($mammartLoRecords, new \Mammart\Recurring\WooReminderMailer());
add_action(\Mammart\Recurring\RecurringReminderScan::HOOK, [$mammartLoReminderScan, 'run'], 10, 0);
add_action('init', [\Mammart\Recurring\RecurringReminderScan::class, 'schedule']);
register_deactivation_hook(__FILE__, [\Mammart\Recurring\RecurringReminderScan::class, 'unschedule']);

<?php
declare(strict_types=1);

namespace MamMart\Marketing\Integration;

final class SystemClock implements \MamMart\Marketing\Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('Asia/Ho_Chi_Minh'));
    }
}

/** Manual observation of existing QA records. Never seeds, creates or updates records. */
final class ReadOnlyPage
{
    private static bool $prepared = false;
    private static ?array $result = null;

    public static function register(): void
    {
        $hook = add_management_page('Mầm Mart T3 — chỉ đọc', 'Mầm Mart T3 — chỉ đọc', 'manage_options',
            'mammart-marketing-t3', [self::class, 'render']);
        if ($hook) { add_action('load-' . $hook, [self::class, 'prepare']); }
    }

    public static function prepare(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Không có quyền.', '', ['response' => 403]); return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            check_admin_referer('mammart_ph_t3_read');
            $config = require dirname(__DIR__, 2) . '/config/integration.php';
            $result = ['label' => 'T3 READ ONLY — không cấp mã, gửi thư hoặc sửa đơn',
                'policy' => Policy::readiness($config), 'candidate_base' => 'bf4e8c0',
                'baseline_16nov_approved' => false,
                'runtime' => ['yl_api' => function_exists('mm_cp_children'),
                    'woo_api' => function_exists('wc_get_order'),
                    'wp_timezone' => function_exists('wp_timezone_string') ? wp_timezone_string() : null,
                    'currency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : null,
                    'hpos' => class_exists('Automattic\WooCommerce\Utilities\OrderUtil')
                        ? \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() : null]];
            $id = static function (string $key): int {
                $value = $_POST[$key] ?? '';
                if (!is_string($value)) { return 0; }
                $n = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                return $n === false ? 0 : $n;
            };
            $customer = $id('customer_id'); $baby = $id('baby_id'); $order = $id('order_id');
            try {
                if ($customer && $baby) {
                    $clock = new SystemClock(); $profiles = new YlProfileAdapter($clock);
                    $result['profile'] = $profiles->read($customer, $baby);
                    if ($result['profile']['status'] === 'OK') {
                        $p = $result['profile']['profile'];
                        $result['eligibility'] = Eligibility::evaluate($p, $clock->now(), $config, $p['marketing_granted_at']);
                    }
                }
                if ($customer && $order) { $result['order'] = (new WooOrderAdapter())->read($order, $customer); }
                $sku = $_POST['sku'] ?? '';
                if (is_string($sku) && $sku !== '' && strlen($sku) <= 100) {
                    $result['product'] = (new WooProductAdapter())->read(sanitize_text_field(wp_unslash($sku)));
                }
            } catch (\Throwable $error) {
                // Do not expose DB errors, filesystem paths or credentials in HTML.
                $result['read_error'] = ['status' => 'BLOCKED', 'reason' => 'SOURCE_READ_FAILED'];
            }
            self::$result = $result;
        }
        self::$prepared = true;
    }

    public static function render(): void
    {
        if (!self::$prepared || !current_user_can('manage_options')) {
            wp_die('Không có quyền.', '', ['response' => 403]); return;
        }
        echo '<div class="wrap"><h1>Mầm Mart T3 — chỉ đọc</h1>';
        echo '<p>Chỉ nhập ID/SKU của dữ liệu QA giả. Đây là bản ghi WordPress/WooCommerce local, khác kho JSON T2. '
            . 'Không chạy marketing, không tạo coupon/đơn, không gửi email hoặc sửa lượt dùng.</p>';
        echo '<form method="post">'; wp_nonce_field('mammart_ph_t3_read');
        foreach (['customer_id' => 'Customer ID thử', 'baby_id' => 'Child/Baby ID thử', 'order_id' => 'Order ID thử', 'sku' => 'SKU thử'] as $key => $label) {
            echo '<p><label>' . esc_html($label) . ' <input name="' . esc_attr($key) . '" maxlength="100"></label></p>';
        }
        submit_button('Đọc dữ liệu thử'); echo '</form>';
        if (self::$result !== null) {
            echo '<pre>' . esc_html(json_encode(self::$result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
        }
        echo '</div>';
    }
}

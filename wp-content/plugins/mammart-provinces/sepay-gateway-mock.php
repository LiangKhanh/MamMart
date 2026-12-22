<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Đăng ký cổng thanh toán SePay giả lập
add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
    $gateways[] = 'WC_Gateway_MamMart_SePay_Mock';
    return $gateways;
} );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return;
    }

    class WC_Gateway_MamMart_SePay_Mock extends WC_Payment_Gateway {
        public function __construct() {
            $this->id                 = 'mammart_sepay';
            $this->method_title       = 'SePay Chuyển khoản QR (Mầm Mart)';
            $this->method_description = 'Cổng SePay giả lập trên localhost (tiền tố MM, tạo đơn On-Hold).';
            $this->has_fields         = false;

            $this->init_form_fields();
            $this->init_settings();

            $this->title       = $this->get_option( 'title', 'Chuyển khoản ngân hàng qua SePay (QR Code)' );
            $this->description = $this->get_option( 'description', 'Chuyển khoản đúng nội dung MM + Mã đơn hàng để xác nhận tự động.' );
            $this->enabled     = $this->get_option( 'enabled', 'yes' );

            add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title'   => 'Kích hoạt',
                    'type'    => 'checkbox',
                    'label'   => 'Bật cổng thanh toán SePay (Mầm Mart)',
                    'default' => 'yes',
                ),
                'title' => array(
                    'title'   => 'Tiêu đề hiển thị',
                    'type'    => 'text',
                    'default' => 'Chuyển khoản ngân hàng qua SePay (QR Code)',
                ),
                'description' => array(
                    'title'   => 'Mô tả',
                    'type'    => 'textarea',
                    'default' => 'Chuyển khoản đúng nội dung MM + Mã đơn hàng để xác nhận tự động.',
                ),
            );
        }

        public function process_payment( $order_id ) {
            $order = wc_get_order( $order_id );
            $order->update_status( 'on-hold', 'Chờ thanh toán chuyển khoản SePay. Nội dung CK: MM' . $order_id );
            $order->update_meta_data( '_mammart_payment_status', 'Unpaid' );
            $order->update_meta_data( '_mammart_transfer_code', 'MM' . $order_id );
            $order->save();

            WC()->cart->empty_cart();

            return array(
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            );
        }
    }
} );

// 2. Hiển thị thông tin chuyển khoản MM<ID> trên trang Cảm ơn / Chi tiết đơn
add_action( 'woocommerce_thankyou_mammart_sepay', function ( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    $transfer_code = 'MM' . $order_id;
    $amount_num    = (int) round( (float) $order->get_total() );
    $amount        = wc_price( $order->get_total() );
    $qr_url        = 'https://img.vietqr.io/image/MB-0123456789-compact2.png?amount=' . $amount_num
        . '&addInfo=' . rawurlencode( $transfer_code )
        . '&accountName=' . rawurlencode( 'CUA HANG MAM MART' );

    echo '<div style="padding:20px; border:1px solid #d0d7de; border-left:4px solid #2271b1; border-radius:8px; margin:20px 0; background:#f8fbff; max-width:640px;">';
    echo '<h3 style="margin:0 0 12px; color:#1d2327;">Thông tin chuyển khoản SePay (QR Code)</h3>';
    echo '<div style="display:flex; flex-wrap:wrap; gap:20px; align-items:flex-start;">';
    echo '<div style="flex:1 1 280px;">';
    echo '<p style="margin:6px 0;"><strong>Ngân hàng:</strong> MB Bank (Quân đội)</p>';
    echo '<p style="margin:6px 0;"><strong>Số tài khoản:</strong> <code>0123456789</code></p>';
    echo '<p style="margin:6px 0;"><strong>Chủ tài khoản:</strong> Cửa hàng Mầm Mart</p>';
    echo '<p style="margin:6px 0;"><strong>Số tiền cần chuyển:</strong> ' . $amount . '</p>';
    echo '<p style="margin:6px 0;"><strong>Nội dung chuyển khoản bắt buộc:</strong> <code style="font-size:16px; color:#d63638; background:#fff; padding:2px 8px; border-radius:4px; border:1px solid #f0c0c0;">' . esc_html( $transfer_code ) . '</code></p>';
    echo '</div>';
    echo '<div style="flex:0 0 170px; text-align:center;">';
    echo '<img src="' . esc_url( $qr_url ) . '" alt="Mã QR thanh toán SePay" style="width:165px; height:auto; border-radius:6px; border:1px solid #d0d7de; background:#fff; padding:4px;" />';
    echo '<div style="font-size:12px; color:#50575e; margin-top:4px;">Quét mã QR để chuyển khoản</div>';
    echo '</div>';
    echo '</div>';
    echo '<p style="margin:12px 0 0; font-size:13px; color:#50575e;">Đơn hàng đang ở trạng thái <strong>Chờ thanh toán</strong>. Sau khi chuyển khoản đúng nội dung trên, hệ thống sẽ tự động xác nhận và chuyển sang xử lý.</p>';
    echo '<p style="margin:6px 0 0; font-size:12px; color:#646970;"><em>Lưu ý: Vui lòng kiểm tra đúng số tiền và nội dung chuyển khoản trước khi xác nhận (môi trường kiểm thử — không chuyển khoản tiền thật).</em></p>';
    echo '</div>';
} );

// 3. Đăng ký trực tiếp với PaymentMethodRegistry của Block Checkout
add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
    if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
        return;
    }

    $registry->register( new class extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
        protected $name = 'mammart_sepay';

        public function initialize() {
            $this->settings = get_option( 'woocommerce_mammart_sepay_settings', array() );
        }

        public function is_active() {
            return true;
        }

        public function get_payment_method_script_handles() {
            wp_register_script(
                'mammart-sepay-blocks',
                plugins_url( 'sepay-block.js', __FILE__ ),
                array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ),
                '1.0.4',
                true
            );
            return array( 'mammart-sepay-blocks' );
        }

        public function get_payment_method_data() {
            return array(
                'title'       => 'Chuyển khoản ngân hàng qua SePay (QR Code)',
                'description' => 'Chuyển khoản đúng nội dung MM + Mã đơn hàng để xác nhận tự động.',
                'supports'    => array( 'products' ),
            );
        }
    } );
} );
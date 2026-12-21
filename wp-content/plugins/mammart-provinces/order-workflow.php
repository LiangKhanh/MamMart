<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Helper nhận diện phương thức SePay (hỗ trợ cả slug cũ và chuẩn mới 'mammart-sepay')
 */
function mammart_is_sepay_payment_method( $method ) {
    $method = strtolower( trim( (string) $method ) );
    return in_array( $method, array( 'sepay', 'mammart_sepay', 'mammart-sepay' ), true );
}

/**
 * =========================================================================
 * 1. TRẠNG THÁI ĐƠN HÀNG: Confirmed, Shipping, Refund_Pending & Nhãn Processing
 * =========================================================================
 */
add_action( 'init', function () {
    $custom_statuses = array(
        'wc-cod-awaiting'   => 'Chờ xác nhận',
        'wc-confirmed'      => 'Đã xác nhận / Chờ đóng gói (Confirmed)',
        'wc-shipping'       => 'Đang giao hàng (Shipping)',
        'wc-refund-pending' => 'Chờ hoàn tiền (Refund_Pending)',
    );

    foreach ( $custom_statuses as $slug => $label ) {
        register_post_status( $slug, array(
            'label'                     => $label,
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop(
                $label . ' <span class="count">(%s)</span>',
                $label . ' <span class="count">(%s)</span>'
            ),
        ) );
    }
} );

add_filter( 'wc_order_statuses', function ( $order_statuses ) {
    $new_statuses = array();
    foreach ( $order_statuses as $key => $label ) {
        if ( 'wc-processing' === $key ) {
            $new_statuses['wc-cod-awaiting'] = 'Chờ xác nhận';
            $new_statuses['wc-confirmed']    = 'Đã xác nhận / Chờ đóng gói (Confirmed)';
            $new_statuses['wc-processing']   = 'Đang đóng gói (Processing)';
            $new_statuses['wc-shipping']     = 'Đang giao hàng (Shipping)';
            continue;
        }
        $new_statuses[ $key ] = $label;
        if ( 'wc-cancelled' === $key ) {
            $new_statuses['wc-refund-pending'] = 'Chờ hoàn tiền (Refund_Pending)';
        }
    }
    return $new_statuses;
} );

// Cả Block Checkout và checkout cổ điển đều gọi cổng COD của WooCommerce.
add_filter( 'woocommerce_cod_process_payment_order_status', function ( $status, $order ) {
    $order->update_meta_data( '_mammart_payment_status', 'Unpaid' );
    return 'cod-awaiting';
}, 10, 2 );

add_action( 'woocommerce_order_status_cod-awaiting', 'wc_release_stock_for_order', 11 );

// COD không áp dụng hạn trả tiền. SePay mock dùng lịch riêng trong sepay-expiry.php.
add_filter( 'woocommerce_cancel_unpaid_order', function ( $cancel, $order ) {
    return $order && 'cod' === $order->get_payment_method() ? false : $cancel;
}, 10, 2 );

// Với COD, WooCommerce chỉ ghi ngày thu tiền khi đơn đã giao xong.
add_filter( 'woocommerce_payment_complete_order_status', function ( $status, $order_id, $order ) {
    return 'cod' === $order->get_payment_method() ? 'completed' : $status;
}, 10, 3 );

add_filter( 'woocommerce_order_is_paid', function ( $is_paid, $order ) {
    if ( 'cod' !== $order->get_payment_method() ) {
        return $is_paid;
    }
    $payment_status = $order->get_meta( '_mammart_payment_status' );
    return 'Paid' === $payment_status || ( '' === $payment_status && $order->has_status( 'completed' ) );
}, 10, 2 );

/**
 * =========================================================================
 * 1B. GHI NHẬN MỐC BẮT ĐẦU ĐÓNG GÓI
 * =========================================================================
 */
add_action( 'woocommerce_order_status_processing', function ( $order_id, $order ) {
    if ( ! $order ) {
        $order = wc_get_order( $order_id );
    }
    if ( ! $order || $order->get_meta( '_mammart_sample_code' ) ) {
        return;
    }
    if ( ! $order->get_meta( '_mammart_packing_started_at' ) ) {
        $now_iso = current_time( 'c' );
        $order->update_meta_data( '_mammart_packing_started_at', $now_iso );
        $order->add_order_note( '[ĐÓNG GÓI] Bắt đầu đóng gói đơn hàng (packing_started_at: ' . $now_iso . ').' );
        $order->save_meta_data();
    }
}, 10, 2 );

/**
 * =========================================================================
 * 2. KIỂM SOÁT TỒN KHO: KHÔNG TRỪ LÚC TẠO ĐƠN - CHỈ TRỪ 1 LẦN KHI PAID / DUYỆT COD
 * =========================================================================
 */
function mammart_note_no_stock_deduct_at_checkout( $order ) {
    if ( ! $order || 'yes' === $order->get_meta( '_mammart_checkout_noted' ) ) {
        return;
    }
    $order->update_meta_data( '_mammart_checkout_noted', 'yes' );
    $order->add_order_note( '[TỒN KHO] Chưa trừ tồn khi tạo đơn (chỉ kiểm tra & trừ 1 lần khi SePay báo Paid hoặc Admin duyệt đơn COD).' );
    $order->save();
}
add_action( 'woocommerce_checkout_order_created', 'mammart_note_no_stock_deduct_at_checkout', 10 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'mammart_note_no_stock_deduct_at_checkout', 10 );

add_filter( 'woocommerce_can_reduce_order_stock', function ( $can_reduce, $order ) {
    if ( ! $order || 'yes' === $order->get_meta( '_mammart_stock_deducted' ) ) {
        return false;
    }
    return $order->get_id() === ( $GLOBALS['mammart_allow_stock_reduce'] ?? null );
}, 10, 2 );

function mammart_acquire_workflow_lock( $resource ) {
    global $wpdb;

    $lock = hash( 'sha256', DB_NAME . ':' . $wpdb->prefix . ':mammart:' . $resource );
    return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ? $lock : false;
}

function mammart_release_workflow_lock( $lock ) {
    global $wpdb;

    $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
}

function mammart_check_and_deduct_stock_once( $order, $source_label ) {
    global $wpdb;

    if ( ! $order ) {
        return false;
    }

    if ( 'yes' === $order->get_meta( '_mammart_stock_deducted' ) ) {
        return true;
    }

    $required_stock = array();
    $managed_items  = array();
    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        if ( ! $product ) {
            return false;
        }
        if ( ! $product->managing_stock() ) {
            if ( ! $product->is_in_stock() ) {
                return false;
            }
            continue;
        }
        $stock_id        = $product->get_stock_managed_by_id();
        $managed_items[] = $item;
        $required_stock[ $stock_id ] = ( $required_stock[ $stock_id ] ?? 0 )
            + max( 0, $item->get_quantity() - (float) $item->get_meta( '_reduced_stock' ) );
    }

    ksort( $required_stock, SORT_NUMERIC );
    $locks = array();
    try {
        foreach ( $required_stock as $stock_id => $qty ) {
            $lock = mammart_acquire_workflow_lock( 'stock:' . $stock_id );
            if ( ! $lock ) {
                return false;
            }
            $locks[]   = $lock;
            $available = $wpdb->get_var( $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_stock' LIMIT 1",
                $stock_id
            ) );
            if ( null === $available || (float) $available < $qty ) {
                return false;
            }
        }

        $GLOBALS['mammart_allow_stock_reduce'] = $order->get_id();
        wc_reduce_stock_levels( $order );

        foreach ( $managed_items as $item ) {
            if ( $item->get_quantity() > 0 && ! $item->get_meta( '_reduced_stock' ) ) {
                wc_increase_stock_levels( $order );
                return false;
            }
        }

        $order->update_meta_data( '_mammart_stock_deducted', 'yes' );
        $order->save_meta_data();
        $order->add_order_note( '[TỒN KHO - TRỪ 1 LẦN] Kiểm tra đủ hàng & trừ tồn kho thành công (' . $source_label . ').' );
        return true;
    } finally {
        unset( $GLOBALS['mammart_allow_stock_reduce'] );
        foreach ( array_reverse( $locks ) as $lock ) {
            mammart_release_workflow_lock( $lock );
        }
    }
}

// Called by the mock simulator while it holds the order lock.
function mammart_process_sepay_paid_order( $order ) {
    if ( 'mammart_sepay' !== $order->get_payment_method()
        || ! $order->has_status( array( 'pending', 'on-hold' ) )
        || 'Paid' !== $order->get_meta( '_mammart_payment_status' ) ) {
        return;
    }
    if ( 'yes' === $order->get_meta( '_mammart_sepay_paid_handled' ) ) {
        return;
    }

    $order->update_meta_data( '_mammart_sepay_paid_handled', 'yes' );
    $has_stock = mammart_check_and_deduct_stock_once( $order, 'SePay báo Paid' );

    if ( $has_stock ) {
        $order->update_status(
            'confirmed',
            'SePay xác nhận thanh toán đủ -> Đã trừ tồn kho 1 lần và chuyển sang Đã xác nhận / Chờ đóng gói (Confirmed).'
        );
    } else {
        $refund_total = $order->get_total();
        $order->update_meta_data( '_mammart_refund_amount', $refund_total );
        $order->update_meta_data( '_mammart_payment_status', 'Refund_Pending' );

        $order->update_status(
            'refund-pending',
            sprintf(
                '[HẾT HÀNG LÚC TIỀN VỀ] Đơn SePay đã thanh toán nhưng sản phẩm không đủ tồn kho -> Chuyển Chờ hoàn tiền (Refund_Pending), hoàn 100%% tổng thanh toán (%s).',
                wp_strip_all_tags( wc_price( $refund_total ) )
            )
        );
    }
}

// Kiểm tra luồng chuyển trạng thái COD trên Admin
$mammart_cod_status_locks = array();
add_action( 'woocommerce_before_order_object_save', function ( $order ) use ( &$mammart_cod_status_locks ) {
    if ( ! $order->get_id() || 'cod' !== $order->get_payment_method()
        || $order->get_meta( '_mammart_sample_code' ) || ! isset( $order->get_changes()['status'] ) ) {
        return;
    }

    $lock = mammart_acquire_workflow_lock( 'order:' . $order->get_id() );
    if ( ! $lock ) {
        $order->set_status( $order->get_data()['status'], false );
        wc_add_notice( 'Đơn COD đang được cập nhật. Vui lòng thử lại.', 'error' );
        return;
    }
    $mammart_cod_status_locks[ spl_object_id( $order ) ] = $lock;

    $current = new WC_Order( $order->get_id() );
    $from    = $current->get_status();
    $to      = $order->get_status();
    $waiting = array( 'cod-awaiting', 'on-hold', 'pending' );
    if ( $from === $to ) {
        return;
    }

    $valid = true;
    if ( 'confirmed' === $to && in_array( $from, $waiting, true ) ) {
        if ( mammart_check_and_deduct_stock_once( $order, 'Admin duyệt đơn COD' ) ) {
            return;
        }
        set_transient( 'mammart_cod_stock_error_' . get_current_user_id(), $order->get_id(), 60 );
        $order->add_order_note( '[CẢNH BÁO TỒN KHO] Không thể duyệt đơn COD vì sản phẩm không đủ tồn kho.' );
        $valid = false;
    } elseif ( 'confirmed' === $to ) {
        $valid = false;
    } elseif ( 'processing' === $to ) {
        $valid = 'confirmed' === $from && 'yes' === $current->get_meta( '_mammart_stock_deducted' );
    } elseif ( 'shipping' === $to || 'completed' === $to ) {
        $valid = in_array( $from, array( 'processing', 'shipping' ), true );
    } elseif ( in_array( $to, $waiting, true ) ) {
        $valid = in_array( $from, array_merge( $waiting, array( 'checkout-draft', 'draft', 'failed' ) ), true );
    }

    if ( ! $valid ) {
        $order->set_status( $from, false );
        $order->set_date_paid( $current->get_date_paid( 'edit' ) );
        $order->set_date_completed( $current->get_date_completed( 'edit' ) );
    }
} );

add_action( 'woocommerce_after_order_object_save', function ( $order ) use ( &$mammart_cod_status_locks ) {
    $object_id = spl_object_id( $order );
    if ( isset( $mammart_cod_status_locks[ $object_id ] ) ) {
        mammart_release_workflow_lock( $mammart_cod_status_locks[ $object_id ] );
        unset( $mammart_cod_status_locks[ $object_id ] );
    }
} );

add_action( 'admin_notices', function () {
    $failed_order_id = get_transient( 'mammart_cod_stock_error_' . get_current_user_id() );
    if ( $failed_order_id ) {
        delete_transient( 'mammart_cod_stock_error_' . get_current_user_id() );
        echo '<div class="notice notice-error is-dismissible"><p>';
        echo '<strong>Không thể duyệt đơn COD #' . esc_html( $failed_order_id ) . ':</strong> Sản phẩm trong đơn hiện không đủ tồn kho. Đơn đã được giữ lại ở trạng thái Chờ xác nhận.';
        echo '</p></div>';
    }
} );

// 2.5. Hoàn tồn kho 1 lần duy nhất khi đơn bị Hủy / Chờ hoàn tiền
function mammart_restock_order_once( $order ) {
    if ( ! $order || 'yes' === $order->get_meta( '_mammart_stock_restocked' ) ) {
        return;
    }

    if ( 'yes' !== $order->get_meta( '_mammart_stock_deducted' ) ) {
        return;
    }
    wc_increase_stock_levels( $order );
    $order->update_meta_data( '_mammart_stock_restocked', 'yes' );
    $order->add_order_note( '[TỒN KHO - HOÀN 1 LẦN] Đơn đã trừ tồn trước đó bị hủy -> Đã hoàn lại tồn kho 1 lần duy nhất.' );
    $order->save_meta_data();
}

add_action( 'woocommerce_order_status_cancelled', function ( $order_id, $order ) {
    mammart_restock_order_once( $order ? $order : wc_get_order( $order_id ) );
}, 20, 2 );

add_action( 'woocommerce_order_status_refund-pending', function ( $order_id, $order ) {
    mammart_restock_order_once( $order ? $order : wc_get_order( $order_id ) );
}, 20, 2 );

/**
 * =========================================================================
 * 2B. KHÓA SỬA ĐƠN ĐÃ ĐẶT Ở ADMIN (X5): CHẶN SỬA MÓN, SỐ LƯỢNG, PHÍ SHIP, ĐỊA CHỈ
 * =========================================================================
 */
add_filter( 'wc_order_is_editable', function ( $is_editable, $order ) {
    if ( ! $order ) {
        return $is_editable;
    }
    return in_array( $order->get_status(), array( 'auto-draft', 'checkout-draft' ), true );
}, 99, 2 );

// Both WooCommerce order editors run this hook before saving their metaboxes.
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( $order && ! $order->is_editable() ) {
        remove_action( 'woocommerce_process_shop_order_meta', 'WC_Meta_Box_Order_Items::save', 10 );
    }
}, 1 );

add_action( 'woocommerce_before_order_object_save', function ( $order ) {
    if ( ! doing_action( 'woocommerce_process_shop_order_meta' ) || ! $order->get_id() ) {
        return;
    }
    $stored = new WC_Order( $order->get_id() );
    if ( $stored->is_editable() ) {
        return;
    }
    $data = $stored->get_data();
    $order->set_address( $data['billing'], 'billing' );
    $order->set_address( $data['shipping'], 'shipping' );
    $order->set_customer_id( $data['customer_id'] );
    $order->set_payment_method( $data['payment_method'] );
    $order->set_payment_method_title( $data['payment_method_title'] );
    $order->set_transaction_id( $data['transaction_id'] );
    $order->set_date_created( $data['date_created'] );
}, 5 );

// Item operations in the admin editor use separate WooCommerce AJAX actions.
$mammart_item_edit_actions = array(
    'add_order_item', 'remove_order_item', 'save_order_items',
    'add_order_fee', 'add_order_shipping', 'add_order_tax', 'remove_order_tax',
    'add_coupon_discount', 'remove_order_coupon', 'calc_line_taxes',
);
foreach ( $mammart_item_edit_actions as $action ) {
    add_action( 'wp_ajax_woocommerce_' . $action, function () {
        if ( ! isset( $_POST['order_id'] ) || ! current_user_can( 'edit_shop_orders' ) ) {
            return;
        }
        $order = wc_get_order( absint( $_POST['order_id'] ) );
        if ( $order && ! $order->is_editable() ) {
            wp_send_json_error( array( 'error' => 'Đơn đã đặt, không thể sửa dòng hàng, phí hoặc giảm giá.' ) );
        }
    }, 1 );
}

add_action( 'admin_footer', function () {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'shop_order' ), true ) ) {
        return;
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var statusEl = document.getElementById('order_status');
        if (!statusEl) return;
        var st = statusEl.value || '';
        if (st && st !== 'wc-auto-draft' && st !== 'wc-checkout-draft') {
            document.querySelectorAll('#order_data .edit_address').forEach(function (btn) {
                btn.style.display = 'none';
            });
        }
    });
    </script>
    <?php
} );

/**
 * =========================================================================
 * 3. METABOX ADMIN: CỜ TỒN KHO, MỐC THỜI GIAN, HỦY KÈM LÝ DO & HOÀN TIỀN THỦ CÔNG
 * =========================================================================
 */
add_action( 'add_meta_boxes', function () {
    foreach ( array( 'woocommerce_page_wc-orders', 'shop_order' ) as $screen ) {
        add_meta_box(
            'mammart_order_workflow_box',
            'Mầm Mart: Kiểm Soát Tồn Kho, Hủy & Đối Soát',
            'mammart_render_admin_workflow_metabox',
            $screen,
            'side',
            'high'
        );
    }
} );

function mammart_can_record_manual_refund( $order ) {
    $payment_status = $order->get_meta( '_mammart_payment_status' );
    return mammart_is_sepay_payment_method( $order->get_payment_method() )
        && ! $order->get_meta( '_mammart_refunded_at' )
        && (float) $order->get_meta( '_mammart_refund_amount' ) > 0
        && ( ( $order->has_status( 'refund-pending' ) && in_array( $payment_status, array( 'Paid', 'Refund_Pending' ), true ) )
            || ( $order->has_status( 'cancelled' ) && 'Refund_Pending' === $payment_status ) );
}

function mammart_render_admin_workflow_metabox( $post_or_order ) {
    $order = is_a( $post_or_order, 'WC_Order' ) ? $post_or_order : wc_get_order( $post_or_order->ID );
    if ( ! $order ) {
        return;
    }

    wp_nonce_field( 'mammart_admin_workflow_save', 'mammart_admin_workflow_nonce' );

    $is_deducted         = ( 'yes' === $order->get_meta( '_mammart_stock_deducted' ) );
    $is_restocked        = ( 'yes' === $order->get_meta( '_mammart_stock_restocked' ) );
    $manual_reconcile    = ( 'yes' === $order->get_meta( '_mammart_manual_reconcile' ) );
    $packing_started_at  = $order->get_meta( '_mammart_packing_started_at' );
    $completed_at        = $order->get_meta( '_mammart_completed_at' );
    $cancelled_at        = $order->get_meta( '_mammart_cancelled_at' );
    $refund_amount       = $order->get_meta( '_mammart_refund_amount' );
    $refunded_at         = $order->get_meta( '_mammart_refunded_at' );
    $refund_reference    = $order->get_meta( '_mammart_refund_reference' );
    $cancel_reason       = $order->get_meta( '_mammart_cancel_reason' );
    $cancelled_by        = $order->get_meta( '_mammart_cancelled_by' );
    $cancelled_by_labels = array( 'admin' => 'Admin', 'customer' => 'Khách hàng', 'system' => 'Hệ thống' );
    ?>
    <div style="font-size:13px; line-height:1.5;">
        <p style="margin-bottom:6px;">
            <strong>Cờ tồn kho:</strong><br>
            - Đã trừ tồn (1 lần): <strong><?php echo $is_deducted ? '✅ Có' : '⏳ Chưa trừ'; ?></strong><br>
            - Đã hoàn tồn (1 lần): <strong><?php echo $is_restocked ? '✅ Đã xử lý' : '— Chưa'; ?></strong>
        </p>

        <p style="margin-bottom:6px; font-size:12px; color:#50575e;">
            <strong>Mốc thời gian xử lý:</strong><br>
            - Bắt đầu đóng gói: <code><?php echo esc_html( $packing_started_at ?: 'Chưa bắt đầu' ); ?></code><br>
            <?php if ( $completed_at ) : ?>
                - Hoàn thành: <code><?php echo esc_html( $completed_at ); ?></code><br>
            <?php endif; ?>
            <?php if ( $cancelled_at ) : ?>
                - Thời điểm hủy: <code><?php echo esc_html( $cancelled_at ); ?></code><br>
            <?php endif; ?>
        </p>

        <?php if ( $manual_reconcile ) : ?>
            <div style="padding:8px; margin:8px 0; background:#fcf0f1; border-left:3px solid #d63638;">
                <strong>⚠️ CỜ ĐỐI SOÁT THỦ CÔNG:</strong><br>
                Tiền SePay về muộn sau khi đơn đã Cancelled (quá 24h) hoặc sai số tiền. Không tự mở lại đơn — Admin kiểm tra hoàn tiền thủ công.
            </div>
        <?php endif; ?>

        <?php if ( $refund_amount || $manual_reconcile || $order->has_status( 'refund-pending' ) ) : ?>
            <div style="padding:8px; margin:8px 0; background:#f6f7f7; border-left:3px solid #2271b1;">
                <strong>Thông tin hoàn tiền thủ công:</strong><br>
                <?php if ( $refunded_at ) : ?>
                    - Số tiền đã hoàn: <strong><?php echo wp_kses_post( wc_price( $refund_amount ) ); ?></strong><br>
                    - Thời gian hoàn: <code><?php echo esc_html( $refunded_at ); ?></code><br>
                    - Mã GD hoàn: <code><?php echo esc_html( $refund_reference ?: 'N/A' ); ?></code>
                <?php elseif ( mammart_can_record_manual_refund( $order ) ) : ?>
                    <label style="display:block; margin-top:4px;">Số tiền hoàn (đ):</label>
                    <input type="number" step="1" name="mammart_refund_amount_input" value="<?php echo esc_attr( $refund_amount ? $refund_amount : $order->get_total() ); ?>" style="width:100%; margin-bottom:4px;">
                    <label style="display:block;">Mã giao dịch hoàn tiền:</label>
                    <input type="text" name="mammart_refund_reference_input" value="<?php echo esc_attr( $refund_reference ); ?>" placeholder="VD: REF26112901" style="width:100%; margin-bottom:6px;">
                    <label>
                        <input type="checkbox" name="mammart_confirm_manual_refund" value="yes">
                        Xác nhận đã hoàn tiền thủ công
                    </label>
                <?php else : ?>
                    <p>Đối soát giao dịch trước khi xác nhận số tiền hoàn.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <hr>

        <?php if ( $cancel_reason ) : ?>
            <div style="padding:8px; background:#fff8e5; border-left:3px solid #ffb900;">
                <strong>Người hủy:</strong> <?php echo esc_html( $cancelled_by_labels[ $cancelled_by ] ?? 'Chưa xác định' ); ?><br>
                <strong>Lý do hủy:</strong> <?php echo esc_html( $cancel_reason ); ?>
            </div>
        <?php elseif ( ! in_array( $order->get_status(), array( 'cancelled', 'refund-pending', 'completed' ), true ) ) : ?>
            <p style="margin-bottom:6px;"><strong>Admin hủy đơn & ghi lý do:</strong></p>
            <p style="margin-bottom:6px;">
                <label>
                    <input type="checkbox" name="mammart_admin_do_cancel" value="yes">
                    Xác nhận hủy đơn này khi bấm Cập nhật
                </label>
            </p>
            <p style="margin-bottom:4px;">
                <input type="text" name="mammart_admin_cancel_reason" placeholder="Nhập lý do hủy đơn..." style="width:100%;">
            </p>
        <?php endif; ?>
    </div>
    <?php
}

function mammart_record_manual_refund( $order, $amount, $reference ) {
    $expected = (float) $order->get_meta( '_mammart_refund_amount' );
    if ( ! mammart_can_record_manual_refund( $order ) || ! is_numeric( $amount ) || (float) $amount !== $expected ) {
        return false;
    }

    $now_iso = current_time( 'c' );
    $order->update_meta_data( '_mammart_refund_reference', $reference );
    $order->update_meta_data( '_mammart_refunded_at', $now_iso );
    $order->update_meta_data( '_mammart_payment_status', 'Refunded' );
    $order->save_meta_data();
    $order->add_order_note( sprintf(
        '[HOÀN TIỀN THỦ CÔNG] Đã hoàn %s lúc %s (Mã GD hoàn: %s).',
        wp_strip_all_tags( wc_price( $expected ) ),
        $now_iso,
        $reference ?: 'N/A'
    ) );
    return true;
}

add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
    $refund = 'yes' === ( $_POST['mammart_confirm_manual_refund'] ?? '' );
    $cancel = 'yes' === ( $_POST['mammart_admin_do_cancel'] ?? '' );
    if ( ! ( $refund || $cancel ) || ! current_user_can( 'edit_shop_order', $order_id )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mammart_admin_workflow_nonce'] ?? '' ) ), 'mammart_admin_workflow_save' ) ) {
        return;
    }

    $lock = mammart_acquire_workflow_lock( 'order:' . $order_id );
    if ( ! $lock ) {
        WC_Admin_Meta_Boxes::add_error( 'Đơn đang được cập nhật. Vui lòng thử lại.' );
        return;
    }

    try {
        $order = new WC_Order( $order_id );
        if ( ! $order->get_id() ) {
            return;
        }

        if ( $refund ) {
            if ( $order->get_meta( '_mammart_refunded_at' ) ) {
                return;
            }
            $raw_amount = $_POST['mammart_refund_amount_input'] ?? '';
            $amount = is_string( $raw_amount ) ? wp_unslash( $raw_amount ) : '';
            $reference = sanitize_text_field( wp_unslash( $_POST['mammart_refund_reference_input'] ?? '' ) );
            if ( ! mammart_record_manual_refund( $order, $amount, $reference ) ) {
                WC_Admin_Meta_Boxes::add_error( 'Chỉ xác nhận khoản hoàn đã đối soát và đúng số tiền cần hoàn.' );
            }
            return;
        }

        if ( $order->has_status( array( 'cancelled', 'completed', 'refunded', 'refund-pending' ) ) ) {
            return;
        }
        $reason = sanitize_text_field( wp_unslash( $_POST['mammart_admin_cancel_reason'] ?? '' ) );
        mammart_cancel_workflow_order( $order, $reason ?: 'Admin hủy đơn trên trang quản trị', 'admin' );
    } finally {
        mammart_release_workflow_lock( $lock );
    }
}, 50 );

/**
 * =========================================================================
 * 4. TRANG "ĐƠN HÀNG CỦA TÔI" (X4) & KHÁCH TỰ HỦY TRƯỚC KHI ĐÓNG GÓI
 * =========================================================================
 */
function mammart_cancel_workflow_order( $order, $reason, $actor ) {
    $order->update_meta_data( '_mammart_cancel_reason', $reason );
    $order->update_meta_data( '_mammart_cancelled_by', $actor );

    if ( mammart_is_sepay_payment_method( $order->get_payment_method() ) && 'Paid' === mammart_order_payment_status( $order ) ) {
        $refund_total = $order->get_total();
        $order->update_meta_data( '_mammart_payment_status', 'Refund_Pending' );
        $order->update_meta_data( '_mammart_refund_amount', $refund_total );
        $order->update_status(
            'refund-pending',
            sprintf( 'Hủy đơn, chờ hoàn 100%% tổng thanh toán (%s), gồm phí giao. Lý do: %s', wp_strip_all_tags( wc_price( $refund_total ) ), $reason )
        );
        return true;
    }

    $order->update_status( 'cancelled', 'Hủy đơn. Lý do: ' . $reason );
    return false;
}

function mammart_can_customer_cancel_order( $order ) {
    if ( ! $order ) {
        return false;
    }
    return ! $order->get_meta( '_mammart_packing_started_at' )
        && $order->has_status( array( 'pending', 'on-hold', 'cod-awaiting', 'confirmed' ) );
}

add_filter( 'woocommerce_valid_order_statuses_for_cancel', function ( $statuses, $order ) {
    if ( ! $order ) {
        return $statuses;
    }
    $pm = $order->get_payment_method();
    return ( 'cod' === $pm || mammart_is_sepay_payment_method( $pm ) ) ? array() : $statuses;
}, 10, 2 );

function mammart_customer_cancel_reasons() {
    return array(
        'Đổi ý / Không còn nhu cầu mua',
        'Đặt nhầm sản phẩm hoặc sai số lượng',
        'Muốn thay đổi địa chỉ / số điện thoại nhận hàng',
        'Muốn đổi phương thức thanh toán khác',
        'Lý do khác',
    );
}

// Hiển thị rõ trạng thái, payment_method chuẩn và các mốc thời gian trên trang Chi tiết đơn của khách
add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
    if ( ! is_user_logged_in() || (int) $order->get_user_id() !== get_current_user_id() ) {
        return;
    }

    $pm_norm            = function_exists( 'mammart_normalize_payment_method' ) ? mammart_normalize_payment_method( $order->get_payment_method() ) : $order->get_payment_method();
    $pm_labels          = array(
        'cod'           => 'Thanh toán khi nhận hàng (COD)',
        'sepay'         => 'Chuyển khoản ngân hàng (SePay)',
        'mammart_sepay' => 'Chuyển khoản ngân hàng (SePay)',
    );
    $pm_display         = $pm_labels[ $pm_norm ] ?? ( $order->get_payment_method_title() ?: $pm_norm );
    $pay_status_raw     = mammart_order_payment_status( $order );
    $pay_status_labels  = array(
        'Paid'           => 'Đã thanh toán',
        'Unpaid'         => 'Chưa thanh toán',
        'Unpaid_Partial' => 'Thanh toán thiếu',
        'Refund_Pending' => 'Chờ hoàn tiền',
        'Refunded'       => 'Đã hoàn tiền',
    );
    $pay_status         = function_exists( 'mammart_account_order_payment_status' )
        ? mammart_account_order_payment_status( $order )
        : ( $pay_status_labels[ $pay_status_raw ] ?? $pay_status_raw );
    $packing_started_at = $order->get_meta( '_mammart_packing_started_at' );
    $completed_at       = $order->get_meta( '_mammart_completed_at' );
    $cancelled_at       = $order->get_meta( '_mammart_cancelled_at' );
    $refunded_at        = $order->get_meta( '_mammart_refunded_at' );
    $refund_ref         = $order->get_meta( '_mammart_refund_reference' );

    echo '<div style="margin-top:20px; padding:16px; border:1px solid #dcdcde; border-radius:8px; background:#ffffff;">';
    echo '<h3 style="margin-top:0; margin-bottom:10px;">Thông tin xử lý & Thanh toán đơn hàng</h3>';
    echo '<ul style="margin:0; padding-left:18px; line-height:1.7;">';
    // B08: đơn đã ghi nhận hoàn thủ công vẫn giữ status refund-pending, nên hiển thị theo mốc hoàn tiền.
    if ( $refunded_at && $order->has_status( 'refund-pending' ) ) {
        $status_label = 'Đã hoàn tiền';
    } elseif ( function_exists( 'mammart_account_order_fulfillment_status' ) ) {
        $status_label = mammart_account_order_fulfillment_status( $order );
    } else {
        $status_label = wc_get_order_status_name( $order->get_status() );
    }
    echo '<li><strong>Trạng thái đơn hàng:</strong> ' . esc_html( $status_label ) . '</li>';
    echo '<li><strong>Phương thức thanh toán:</strong> ' . esc_html( $pm_display ) . ' — Trạng thái thanh toán: <strong>' . esc_html( $pay_status ) . '</strong></li>';
    echo '<li><strong>Thời điểm bắt đầu đóng gói:</strong> ' . ( $packing_started_at ? '<code>' . esc_html( $packing_started_at ) . '</code>' : '<em>Chưa bắt đầu đóng gói</em>' ) . '</li>';
    if ( $completed_at ) {
        echo '<li><strong>Thời điểm hoàn thành:</strong> <code>' . esc_html( $completed_at ) . '</code></li>';
    }
    if ( $cancelled_at ) {
        echo '<li><strong>Thời điểm hủy đơn:</strong> <code>' . esc_html( $cancelled_at ) . '</code></li>';
    }
    if ( $refunded_at ) {
        echo '<li><strong>Đã hoàn tiền thủ công lúc:</strong> <code>' . esc_html( $refunded_at ) . '</code> (Mã GD hoàn: <code>' . esc_html( $refund_ref ?: 'N/A' ) . '</code>)</li>';
    }
    echo '</ul>';
    echo '</div>';
}, 5 );

add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
    if ( ! is_user_logged_in() || (int) $order->get_user_id() !== get_current_user_id() ) {
        return;
    }

    $saved_reason = $order->get_meta( '_mammart_cancel_reason' );
    if ( $saved_reason ) {
        echo '<div style="padding:14px; background:#fff8e5; border-left:4px solid #ffb900; margin-top:16px;">';
        echo '<strong>Lý do hủy đơn:</strong> ' . esc_html( $saved_reason );
        if ( $order->has_status( 'refund-pending' ) ) {
            $refunded_at = $order->get_meta( '_mammart_refunded_at' );
            if ( $refunded_at ) {
                // B08: đã hoàn đủ thì không còn báo "đang xử lý".
                $refund_amount = $order->get_meta( '_mammart_refund_amount' );
                echo '<br><em>Trạng thái hoàn tiền: Đã hoàn 100% tổng thanh toán (' . wp_kses_post( wc_price( $refund_amount ? $refund_amount : $order->get_total() ) ) . ') lúc ' . esc_html( $refunded_at ) . '.</em>';
            } else {
                echo '<br><em>Trạng thái hoàn tiền: Mầm Mart đang xử lý hoàn 100% tổng thanh toán (' . wp_kses_post( wc_price( $order->get_total() ) ) . ', bao gồm cả phí vận chuyển).</em>';
            }
        }
        echo '</div>';
        return;
    }

    if ( ! mammart_can_customer_cancel_order( $order ) ) {
        if ( in_array( $order->get_status(), array( 'processing', 'shipping' ), true ) ) {
            echo '<p style="margin-top:16px; padding:12px; background:#f6f7f7; border-left:4px solid #72aee6; color:#1d2327;">';
            echo '<em>Đơn hàng đã chuyển sang giai đoạn Đang đóng gói / Đang giao hàng nên không thể tự hủy trực tuyến. Vui lòng liên hệ Mầm Mart nếu cần hỗ trợ.</em>';
            echo '</p>';
        }
        return;
    }
    ?>
    <div style="margin-top:24px; padding:18px; border:1px solid #dcdcde; border-radius:8px; background:#f9f9f9;">
        <h3 style="margin-top:0;">Hủy đơn hàng</h3>
        <p>Đơn hàng của bạn <strong>chưa bắt đầu đóng gói</strong> nên bạn có thể yêu cầu hủy ngay bên dưới:</p>
        <form method="post">
            <?php wp_nonce_field( 'mammart_customer_cancel_' . $order->get_id(), 'mammart_cancel_nonce' ); ?>
            <input type="hidden" name="mammart_cancel_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">

            <p style="margin-bottom:12px;">
                <label for="mammart_cancel_reason"><strong>Lý do hủy đơn (bắt buộc):</strong></label><br>
                <select name="mammart_cancel_reason" id="mammart_cancel_reason" required style="width:100%; max-width:440px; padding:8px; margin-top:6px;">
                    <option value="">-- Chọn lý do hủy đơn --</option>
                    <?php foreach ( mammart_customer_cancel_reasons() as $reason ) : ?>
                        <option value="<?php echo esc_attr( $reason ); ?>"><?php echo esc_html( $reason ); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>

            <button type="submit" name="mammart_submit_cancel" class="button" style="background:#d63638; color:#fff; border:none; padding:10px 18px; border-radius:4px; cursor:pointer;" onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                Xác nhận hủy đơn hàng
            </button>
        </form>
    </div>
    <?php
}, 15 );

add_action( 'template_redirect', function () {
    if ( ! isset( $_POST['mammart_submit_cancel'], $_POST['mammart_cancel_order_id'] ) ) {
        return;
    }

    $order_id = absint( $_POST['mammart_cancel_order_id'] );
    if ( ! is_user_logged_in() || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mammart_cancel_nonce'] ?? '' ) ), 'mammart_customer_cancel_' . $order_id ) ) {
        wc_add_notice( 'Phiên làm việc hết hạn, vui lòng thử lại.', 'error' );
        return;
    }

    $reason = sanitize_text_field( wp_unslash( $_POST['mammart_cancel_reason'] ?? '' ) );
    if ( ! in_array( $reason, mammart_customer_cancel_reasons(), true ) ) {
        wc_add_notice( 'Vui lòng chọn lý do hủy đơn hàng.', 'error' );
        return;
    }

    $lock = mammart_acquire_workflow_lock( 'order:' . $order_id );
    if ( ! $lock ) {
        wc_add_notice( 'Đơn đang được cập nhật. Vui lòng thử lại.', 'error' );
        return;
    }

    try {
        $order = wc_get_order( $order_id );
        if ( ! $order || (int) $order->get_user_id() !== get_current_user_id() ) {
            wc_add_notice( 'Không tìm thấy đơn hàng hợp lệ.', 'error' );
            return;
        }

        if ( ! mammart_can_customer_cancel_order( $order ) ) {
            wc_add_notice( 'Đơn hàng hiện không thể tự hủy.', 'error' );
            return;
        }

        $refund_pending = mammart_cancel_workflow_order( $order, $reason, 'customer' );
        wc_add_notice( $refund_pending
            ? 'Đã hủy đơn hàng. Yêu cầu hoàn tiền 100% (bao gồm phí vận chuyển) đã được chuyển cho cửa hàng.'
            : 'Đã hủy đơn hàng thành công.', 'success' );
    } finally {
        mammart_release_workflow_lock( $lock );
    }

    wp_safe_redirect( $order->get_view_order_url() );
    exit;
} );

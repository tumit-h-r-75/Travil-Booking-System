<?php
if (!defined('ABSPATH')) exit;

// 1. AJAX Action to Process Booking (Saves all client required metadata)
add_action('wp_ajax_tbs_process_checkout', 'tbs_process_checkout_ajax');
add_action('wp_ajax_nopriv_tbs_process_checkout', 'tbs_process_checkout_ajax');

function tbs_process_checkout_ajax() {
    $product_id = get_option('tbs_woo_product_id', 0);
    if (!$product_id || !class_exists('WooCommerce')) {
        wp_send_json_error('WooCommerce missing or Product ID not set.');
    }

    $total_fare = floatval($_POST['total_fare']);
    
    // Core Data Sync to completely align with client requirements 
    $booking_data = array(
        'tbs_custom_price' => $total_fare,
        'pax_name'         => sanitize_text_field($_POST['pax_name']),
        'pax_mobile'       => sanitize_text_field($_POST['pax_mobile']),
        'pax_email'        => sanitize_text_field($_POST['pax_email']),
        'fw_date'          => sanitize_text_field($_POST['fw_date']),
        'fw_service'       => sanitize_text_field($_POST['fw_service']),
        'trip_type'        => sanitize_text_field($_POST['trip_type']),
        'flight_no'        => sanitize_text_field($_POST['flight_no']),
        'flight_time'      => sanitize_text_field($_POST['flight_time']),
        'pickup_suburb'    => sanitize_text_field($_POST['pickup_suburb']),
        'drop_suburb'      => sanitize_text_field($_POST['drop_suburb']),
        'return_pickup'    => sanitize_text_field($_POST['return_pickup']),
        'return_drop'      => sanitize_text_field($_POST['return_drop']),
        'pax_adults'       => intval($_POST['pax_adults']),
        'pax_children'     => intval($_POST['pax_children']),
        'pax_toddlers'     => intval($_POST['pax_toddlers']),
        'luggage_count'    => intval($_POST['luggage_count']),
    );

    WC()->cart->empty_cart();
    WC()->cart->add_to_cart($product_id, 1, 0, array(), $booking_data);

    wp_send_json_success(array('redirect_url' => wc_get_checkout_url()));
}

// 2. Override Price in Cart
add_action('woocommerce_before_calculate_totals', 'tbs_custom_cart_price', 10, 1);
function tbs_custom_cart_price($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;
    foreach ($cart->get_cart() as $cart_item) {
        if (isset($cart_item['tbs_custom_price'])) {
            $cart_item['data']->set_price($cart_item['tbs_custom_price']);
        }
    }
}

// 3. Show Meta in Cart/Checkout (Dynamic Visibility for Customer)
add_filter('woocommerce_get_item_data', 'tbs_display_cart_item_meta', 10, 2);
function tbs_display_cart_item_meta($item_data, $cart_item) {
    if (isset($cart_item['pax_name'])) {
        $item_data[] = array('name' => 'Passenger', 'value' => $cart_item['pax_name']);
        $item_data[] = array('name' => 'Mobile', 'value' => $cart_item['pax_mobile']);
        $item_data[] = array('name' => 'Journey Date', 'value' => $cart_item['fw_date']);
        $item_data[] = array('name' => 'Trip Type', 'value' => ucfirst($cart_item['trip_type']));
        $item_data[] = array('name' => 'Flight Details', 'value' => $cart_item['flight_no'] . ' (Departs: ' . $cart_item['flight_time'] . ')');
        $item_data[] = array('name' => 'Route Corridor', 'value' => $cart_item['pickup_suburb'] . ' ➔ ' . $cart_item['drop_suburb']);
        
        if ($cart_item['trip_type'] === 'return') {
            $item_data[] = array('name' => 'Return Corridor', 'value' => $cart_item['return_pickup'] . ' ➔ ' . $cart_item['return_drop']);
        }
        
        $item_data[] = array('name' => 'Total Passengers', 'value' => sprintf('Adults: %d, Kids: %d, Toddlers: %d', $cart_item['pax_adults'], $cart_item['pax_children'], $cart_item['pax_toddlers']));
        $item_data[] = array('name' => 'Excess Suitcases', 'value' => $cart_item['luggage_count'] . ' items');
    }
    return $item_data;
}

// 4. Save to Order Backend (Renders perfectly inside Admin WooCommerce Order Screen)
add_action('woocommerce_checkout_create_order_line_item', 'tbs_add_order_item_meta', 10, 4);
function tbs_add_order_item_meta($item, $cart_item_key, $values, $order) {
    if (isset($values['pax_name'])) {
        $item->add_meta_data('Passenger Name', $values['pax_name']);
        $item->add_meta_data('Mobile', $values['pax_mobile']);
        $item->add_meta_data('Email', $values['pax_email']);
        $item->add_meta_data('Journey Date', $values['fw_date']);
        $item->add_meta_data('Trip Type', ucfirst($values['trip_type']));
        $item->add_meta_data('Flight Number', $values['flight_no']);
        $item->add_meta_data('Flight Departure Time', $values['flight_time']);
        $item->add_meta_data('Pickup Suburb Corridor', $values['pickup_suburb']);
        $item->add_meta_data('Drop Suburb Corridor', $values['drop_suburb']);
        
        if ($values['trip_type'] === 'return') {
            $item->add_meta_data('Return Pickup Stop', $values['return_pickup']);
            $item->add_meta_data('Return Drop Stop', $values['return_drop']);
        }
        
        $item->add_meta_data('Pax Matrix Breakdown', sprintf('Adults: %d | Children: %d | Toddlers: %d', $values['pax_adults'], $values['pax_children'], $values['pax_toddlers']));
        $item->add_meta_data('Suitcases Logged', $values['luggage_count']);
    }
}
<?php

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$existing = wc_get_orders([
    'limit' => 1,
    'meta_key' => '_commerce_insights_demo_order',
    'meta_value' => '1',
    'return' => 'ids',
]);

if ($existing !== []) {
    $order = wc_get_order($existing[0]);
    if ($order instanceof WC_Order) {
        echo $order->get_id()."\n";
        exit(0);
    }
}

$productId = wc_get_product_id_by_sku('CI-DEMO-CAMISETA');
$product = wc_get_product($productId);
if (!$product instanceof WC_Product) {
    fwrite(STDERR, "Demo product not found.\n");
    exit(1);
}

$order = wc_create_order([
    'status' => 'processing',
    'created_via' => 'commerce-insights-demo',
]);

$order->add_product($product, 1);
$order->set_currency('BRL');
$order->set_billing_first_name('Ana');
$order->set_billing_last_name('Silva');
$order->set_billing_email('ana.silva@example.test');
$order->set_billing_phone('11999990000');
$order->set_billing_address_1('Rua Exemplo 100');
$order->set_billing_city('Sao Paulo');
$order->set_billing_state('SP');
$order->set_billing_postcode('01310100');
$order->set_billing_country('BR');
$order->set_payment_method('cod');
$order->set_payment_method_title('Pagamento na entrega');
$order->update_meta_data('_billing_cpf', '52998224725');
$order->update_meta_data('_commerce_insights_demo_order', '1');
$order->calculate_totals();
$order->save();

echo $order->get_id()."\n";

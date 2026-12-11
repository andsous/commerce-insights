<?php

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$shirtId = wc_get_product_id_by_sku('CI-DEMO-CAMISETA');
$mugId = wc_get_product_id_by_sku('CI-DEMO-CANECA');
$shirt = wc_get_product($shirtId);
$mug = wc_get_product($mugId);
if (!$shirt instanceof WC_Product || !$mug instanceof WC_Product) {
    fwrite(STDERR, "Demo products not found.\n");
    exit(1);
}

$order = wc_create_order([
    'status' => 'processing',
    'created_via' => 'commerce-insights-webhook-test',
]);

$order->add_product($shirt, 1);
$order->add_product($mug, 2);
$order->set_currency('BRL');
$order->set_billing_first_name('Bruno');
$order->set_billing_last_name('Costa');
$order->set_billing_email('bruno.costa@example.test');
$order->set_billing_phone('11988887777');
$order->set_billing_address_1('Rua Exemplo 200');
$order->set_billing_city('Sao Paulo');
$order->set_billing_state('SP');
$order->set_billing_postcode('01310100');
$order->set_billing_country('BR');
$order->set_payment_method('cod');
$order->set_payment_method_title('Pagamento na entrega');
$order->set_customer_note('Pedido de integracao');
$order->update_meta_data('_billing_cpf', '11144477735');
$order->calculate_totals();
$order->save();

echo $order->get_id()."\n";

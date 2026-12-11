<?php

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

update_option('timezone_string', 'America/Sao_Paulo');
update_option('woocommerce_store_address', 'Rua Exemplo 100');
update_option('woocommerce_store_city', 'Sao Paulo');
update_option('woocommerce_default_country', 'BR:SP');
update_option('woocommerce_store_postcode', '01310100');
update_option('woocommerce_currency', 'BRL');
update_option('woocommerce_price_thousand_sep', '.');
update_option('woocommerce_price_decimal_sep', ',');
update_option('woocommerce_price_num_decimals', '2');
update_option('woocommerce_calc_taxes', 'no');
update_option('woocommerce_ship_to_countries', 'disabled');
update_option('woocommerce_enable_guest_checkout', 'yes');
update_option('woocommerce_coming_soon', 'no');
update_option('woocommerce_task_list_hidden', 'yes');
update_option('woocommerce_task_list_complete', 'yes');
update_option('woocommerce_allowed_countries', 'specific');
update_option('woocommerce_specific_allowed_countries', ['BR']);
update_option('woocommerce_default_customer_address', 'base');

if (function_exists('wc_get_container')) {
    WC_Install::create_pages();
}

$checkoutId = (int) get_option('woocommerce_checkout_page_id');
if ($checkoutId > 0) {
    wp_update_post([
        'ID' => $checkoutId,
        'post_content' => '[woocommerce_checkout]',
    ]);
}

$cartId = (int) get_option('woocommerce_cart_page_id');
if ($cartId > 0) {
    wp_update_post([
        'ID' => $cartId,
        'post_content' => '[woocommerce_cart]',
    ]);
}

$cod = get_option('woocommerce_cod_settings', []);
if (!is_array($cod)) {
    $cod = [];
}
$cod['enabled'] = 'yes';
$cod['title'] = 'Pagamento na entrega';
$cod['description'] = 'Pagamento offline para a loja de demonstração.';
update_option('woocommerce_cod_settings', $cod);

$bacs = get_option('woocommerce_bacs_settings', []);
if (!is_array($bacs)) {
    $bacs = [];
}
$bacs['enabled'] = 'no';
update_option('woocommerce_bacs_settings', $bacs);

$zone = new WC_Shipping_Zone(0);
$methods = $zone->get_shipping_methods();
$hasFree = false;
foreach ($methods as $method) {
    if ('free_shipping' === $method->id) {
        $hasFree = true;
        break;
    }
}
if (!$hasFree) {
    $zone->add_shipping_method('free_shipping');
}

$products = [
    ['sku' => 'CI-DEMO-CAMISETA', 'name' => 'Camiseta Demo', 'price' => '79.90'],
    ['sku' => 'CI-DEMO-CANECA', 'name' => 'Caneca Demo', 'price' => '39.90'],
];

foreach ($products as $spec) {
    $existing = wc_get_product_id_by_sku($spec['sku']);
    if ($existing) {
        continue;
    }

    $product = new WC_Product_Simple();
    $product->set_name($spec['name']);
    $product->set_sku($spec['sku']);
    $product->set_regular_price($spec['price']);
    $product->set_catalog_visibility('visible');
    $product->set_status('publish');
    $product->set_manage_stock(false);
    $product->set_virtual(false);
    $product->set_sold_individually(false);
    $product->save();
}

echo "Store configuration applied.\n";

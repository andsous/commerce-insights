<?php

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$orderId = (int) (getenv('WC_ORDER_ID') ?: 0);
if ($orderId < 1) {
    fwrite(STDERR, "WC_ORDER_ID is required.\n");
    exit(1);
}

$order = wc_get_order($orderId);
if (!$order instanceof WC_Order) {
    fwrite(STDERR, "Order not found.\n");
    exit(1);
}

$dataStore = WC_Data_Store::load('webhook');
foreach ($dataStore->get_webhooks_ids('active') as $id) {
    $webhook = wc_get_webhook($id);
    if (!$webhook instanceof WC_Webhook) {
        continue;
    }
    if (!in_array($webhook->get_topic(), ['order.created', 'order.updated'], true)) {
        continue;
    }
    $webhook->deliver($orderId);
    echo 'delivered topic='.$webhook->get_topic().' order='.$orderId.PHP_EOL;
}

<?php

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$secret = getenv('WOOCOMMERCE_WEBHOOK_SECRET');
if (!is_string($secret) || '' === $secret) {
    fwrite(STDERR, "WOOCOMMERCE_WEBHOOK_SECRET is not configured.\n");
    exit(1);
}

$url = 'http://nginx/api/v1/webhooks/woocommerce';
$topics = ['order.created', 'order.updated'];
$existing = [];
$dataStore = WC_Data_Store::load('webhook');

foreach ($dataStore->get_webhooks_ids() as $id) {
    $webhook = wc_get_webhook($id);
    if (!$webhook instanceof WC_Webhook) {
        continue;
    }
    $existing[$webhook->get_delivery_url().'|'.$webhook->get_topic()] = $webhook;
}

$userId = (int) (get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0] ?? 1);

foreach ($topics as $topic) {
    $key = $url.'|'.$topic;
    if (isset($existing[$key])) {
        $webhook = $existing[$key];
        $webhook->set_secret($secret);
        $webhook->set_status('active');
        $webhook->save();
        echo 'webhook_updated topic='.$topic.' id='.$webhook->get_id().PHP_EOL;
        continue;
    }

    $webhook = new WC_Webhook();
    $webhook->set_name('Commerce Insights '.$topic);
    $webhook->set_user_id($userId);
    $webhook->set_topic($topic);
    $webhook->set_delivery_url($url);
    $webhook->set_secret($secret);
    $webhook->set_api_version('wp_api_v3');
    $webhook->set_status('active');
    $webhook->save();
    echo 'webhook_created topic='.$topic.' id='.$webhook->get_id().PHP_EOL;
}

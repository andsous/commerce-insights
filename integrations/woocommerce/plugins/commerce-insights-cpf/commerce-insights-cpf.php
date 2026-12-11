<?php

/**
 * Plugin Name: Commerce Insights CPF
 * Description: Adds a required CPF field to WooCommerce checkout and stores it on the order.
 * Version: 1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

add_filter('woocommerce_checkout_fields', static function (array $fields): array {
    $fields['billing']['billing_cpf'] = [
        'type' => 'text',
        'label' => 'CPF',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 25,
        'custom_attributes' => [
            'inputmode' => 'numeric',
            'maxlength' => '14',
        ],
    ];

    return $fields;
});

add_action('woocommerce_checkout_create_order', static function (WC_Order $order, array $data): void {
    $raw = '';

    if (isset($data['billing_cpf']) && is_string($data['billing_cpf'])) {
        $raw = $data['billing_cpf'];
    } elseif (isset($_POST['billing_cpf']) && is_string($_POST['billing_cpf'])) {
        $raw = wp_unslash($_POST['billing_cpf']);
    }

    $digits = preg_replace('/\D+/', '', $raw) ?? '';

    if (11 === strlen($digits)) {
        $order->update_meta_data('_billing_cpf', $digits);
    }
}, 10, 2);

add_action('woocommerce_admin_order_data_after_billing_address', static function (WC_Order $order): void {
    $cpf = (string) $order->get_meta('_billing_cpf');

    if ('' === $cpf) {
        return;
    }

    echo '<p><strong>CPF:</strong> '.esc_html($cpf).'</p>';
});

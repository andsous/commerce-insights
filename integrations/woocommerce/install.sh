#!/bin/sh
set -eu

WP="wp --path=/var/www/html"
i=0

until $WP core is-installed; do
    i=$((i + 1))
    if [ "$i" -gt 40 ]; then
        echo "WordPress did not become ready in time." >&2
        exit 1
    fi

    if [ -f /var/www/html/wp-includes/version.php ] && [ -f /var/www/html/wp-config.php ]; then
        $WP core install \
            --url="${WORDPRESS_URL}" \
            --title="${WORDPRESS_TITLE}" \
            --admin_user="${WORDPRESS_ADMIN_USER}" \
            --admin_password="${WORDPRESS_ADMIN_PASSWORD}" \
            --admin_email="${WORDPRESS_ADMIN_EMAIL}" \
            --skip-email \
            || true
    fi

    echo "Waiting for WordPress..."
    sleep 5
done

$WP option update home "${WORDPRESS_URL}"
$WP option update siteurl "${WORDPRESS_URL}"
$WP option update timezone_string "America/Sao_Paulo"
$WP rewrite structure '/%postname%/' --hard

# Image tag changes do not replace files already in wordpress_data.
$WP core update --version=7.2.0 --force
$WP core update-db

# Install without --activate: WooCommerce 11 CLI hooks query tables that do not exist yet.
$WP plugin install woocommerce --version=11.3.2 --force
$WP plugin activate woocommerce || true
$WP eval 'if (!class_exists("WooCommerce")) { require_once WP_PLUGIN_DIR."/woocommerce/woocommerce.php"; } if (class_exists("WC_Install")) { WC_Install::install(); }'
$WP plugin activate woocommerce

$WP plugin activate commerce-insights-cpf
$WP plugin is-active woocommerce
$WP plugin is-active commerce-insights-cpf

$WP eval-file /opt/commerce-insights/setup-store.php
$WP eval-file /opt/commerce-insights/setup-webhooks.php
$WP eval-file /opt/commerce-insights/run-action-scheduler.php
$WP eval-file /opt/commerce-insights/create-demo-order.php >/tmp/demo-order-id.txt
ORDER_ID="$(tr -d '[:space:]' </tmp/demo-order-id.txt)"

echo "WooCommerce is installed and active."
echo "Demo order id: ${ORDER_ID}"

$WP eval "
\$order = wc_get_order(${ORDER_ID});
if (!\$order) { fwrite(STDERR, \"Order not found\n\"); exit(1); }
\$cpf = (string) \$order->get_meta('_billing_cpf');
if (\$cpf === '') { fwrite(STDERR, \"CPF meta missing\n\"); exit(1); }
echo 'cpf_meta=_billing_cpf present=yes'.PHP_EOL;
"

if [ "${SKIP_API_PROBE:-}" = "1" ]; then
    echo "Skipping Symfony probe."
    exit 0
fi

echo "Probing Symfony via WordPress HTTP API..."
$WP eval '
$response = wp_remote_get("http://nginx/api/health", ["timeout" => 10]);
if (is_wp_error($response)) {
    fwrite(STDERR, $response->get_error_message().PHP_EOL);
    exit(1);
}
$code = (int) wp_remote_retrieve_response_code($response);
$body = (string) wp_remote_retrieve_body($response);
echo "symfony_status=".$code.PHP_EOL;
echo "symfony_body=".$body.PHP_EOL;
if (200 !== $code) {
    exit(1);
}
'

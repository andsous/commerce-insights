#!/bin/sh
set -eu

WP="wp --allow-root --path=/var/www/html"

until $WP core is-installed; do
    echo "Waiting for WordPress core files..."
    sleep 3
    if $WP core is-installed 2>/dev/null; then
        break
    fi
    if [ -f /var/www/html/wp-includes/version.php ] && ! $WP core is-installed; then
        $WP core install \
            --url="${WORDPRESS_URL}" \
            --title="${WORDPRESS_TITLE}" \
            --admin_user="${WORDPRESS_ADMIN_USER}" \
            --admin_password="${WORDPRESS_ADMIN_PASSWORD}" \
            --admin_email="${WORDPRESS_ADMIN_EMAIL}" \
            --skip-email
        break
    fi
done

$WP plugin install woocommerce --activate --force
$WP plugin is-active woocommerce
echo "WooCommerce plugin is installed and active."

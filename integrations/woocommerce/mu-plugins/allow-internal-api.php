<?php

/**
 * Plugin Name: Commerce Insights internal API allowlist
 * Description: Allows the WordPress HTTP API to reach only the demo Symfony nginx service.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

add_filter('http_request_host_is_external', static function (bool $allow, string $host): bool {
    return $allow || 'nginx' === strtolower($host);
}, 10, 2);

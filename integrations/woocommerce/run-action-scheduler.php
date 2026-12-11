<?php

if (!function_exists('as_get_scheduled_actions')) {
    fwrite(STDERR, "Action Scheduler is not available.\n");
    exit(1);
}

$pending = as_get_scheduled_actions([
    'hook' => 'woocommerce_deliver_webhook_async',
    'status' => ActionScheduler_Store::STATUS_PENDING,
    'per_page' => 50,
    'orderby' => 'date',
], 'ids');

echo 'pending_webhook_actions='.count($pending).PHP_EOL;

if (function_exists('as_run_queue')) {
    as_run_queue();
} else {
    do_action('action_scheduler_run_queue', 'WP CLI');
}

$pendingAfter = as_get_scheduled_actions([
    'hook' => 'woocommerce_deliver_webhook_async',
    'status' => ActionScheduler_Store::STATUS_PENDING,
    'per_page' => 50,
], 'ids');
echo 'pending_webhook_actions_after='.count($pendingAfter).PHP_EOL;

<?php

declare(strict_types=1);

namespace App\WooCommerce;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class WooCommerceWebhookAuthenticator
{
    public function __construct(
        #[Autowire('%env(default::WOOCOMMERCE_WEBHOOK_SECRET)%')]
        private readonly string $secret,
    ) {
    }

    public function isAuthentic(string $rawBody, ?string $providedSignature): bool
    {
        if ('' === $this->secret || !\is_string($providedSignature) || '' === $providedSignature) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $rawBody, $this->secret, true));

        return hash_equals($expected, $providedSignature);
    }

    /**
     * WooCommerce 9.8.5 activation ping posts only `webhook_id={id}` via wp_safe_remote_post,
     * without signature headers. This body is not a commercial JSON payload.
     */
    public function isActivationPing(string $rawBody): bool
    {
        return 1 === preg_match('/^webhook_id=\d+$/', $rawBody);
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Purchase\Application\ProcessPurchase;
use App\WooCommerce\InvalidWooCommercePayload;
use App\WooCommerce\WooCommerceOrderMapper;
use App\WooCommerce\WooCommerceWebhookAuthenticator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class WooCommerceWebhookController
{
    public function __construct(
        private readonly WooCommerceOrderMapper $mapper,
        private readonly ProcessPurchase $processPurchase,
        private readonly WooCommerceWebhookAuthenticator $authenticator,
    ) {
    }

    #[Route('/api/v1/webhooks/woocommerce', name: 'api_webhooks_woocommerce', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();

        if ($this->authenticator->isActivationPing($rawBody)) {
            return new JsonResponse(['message' => 'Webhook ativo.'], 200);
        }

        if (!$this->authenticator->isAuthentic($rawBody, $request->headers->get('X-WC-Webhook-Signature'))) {
            return new JsonResponse(['message' => 'Não autorizado.'], 401);
        }

        try {
            $decoded = json_decode($rawBody, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['message' => 'O corpo da requisição deve ser um JSON válido.'], 400);
        }

        if (!\is_array($decoded) || array_is_list($decoded)) {
            return new JsonResponse(['message' => 'O corpo da requisição deve ser um objeto JSON.'], 400);
        }

        $topic = (string) $request->headers->get('X-WC-Webhook-Topic');
        if (!\in_array($topic, ['order.created', 'order.updated'], true)) {
            return new JsonResponse(['message' => 'Evento ignorado.'], 200);
        }

        /** @var array<string, mixed> $decoded */
        if (!$this->mapper->isEligibleStatus($decoded)) {
            return new JsonResponse(['message' => 'Pedido ignorado.'], 200);
        }

        try {
            ($this->processPurchase)($this->mapper->map($decoded));
        } catch (InvalidWooCommercePayload) {
            return new JsonResponse(['message' => 'Os dados do pedido são inválidos.'], 422);
        } catch (\Throwable) {
            return new JsonResponse(['message' => 'Falha ao processar o pedido.'], 500);
        }

        return new JsonResponse(['message' => 'Pedido processado.'], 200);
    }
}

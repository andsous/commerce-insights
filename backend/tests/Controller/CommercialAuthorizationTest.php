<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticationTestTrait;
use App\Tests\Support\CpfFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CommercialAuthorizationTest extends WebTestCase
{
    use AuthenticationTestTrait;

    /**
     * @return list<string>
     */
    private static function commercialGetPaths(): array
    {
        return [
            '/api/v1/purchases',
            '/api/v1/purchases/1',
            '/api/v1/analytics/overview',
            '/api/v1/analytics/customers',
            '/api/v1/analytics/products',
            '/api/v1/analytics/timeline',
        ];
    }

    public function testAnonymousGetIsRejected(): void
    {
        $client = static::createClient();
        foreach (self::commercialGetPaths() as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(401, $path);
            $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame('Não autorizado.', $body['message']);
            self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        }
    }

    public function testAuthenticatedGetIsAllowed(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        foreach ([
            '/api/v1/purchases',
            '/api/v1/analytics/overview',
            '/api/v1/analytics/customers',
            '/api/v1/analytics/products',
            '/api/v1/analytics/timeline',
        ] as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(200, $path);
            self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'), $path);
        }
    }

    public function testApiKeyDoesNotGrantCommercialGet(): void
    {
        $client = static::createClient();
        $apiKey = getenv('API_KEY');
        self::assertIsString($apiKey);
        foreach (self::commercialGetPaths() as $path) {
            $client->request('GET', $path, server: ['HTTP_X_API_KEY' => $apiKey]);
            self::assertResponseStatusCodeSame(401, $path);
        }
    }

    public function testSessionDoesNotBypassApiKey(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('POST', '/api/v1/purchases', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{}');
        self::assertResponseStatusCodeSame(401);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Não autorizado.', $body['message']);
    }

    public function testSessionDoesNotBypassWebhookHmac(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('POST', '/api/v1/webhooks/woocommerce', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.created',
        ], content: '{"id":1}');
        self::assertResponseStatusCodeSame(401);
    }

    public function testPostPurchasesWithApiKeyDoesNotRequireSession(): void
    {
        $client = static::createClient();
        $apiKey = getenv('API_KEY');
        self::assertIsString($apiKey);
        $reference = 'AUTH-POST-'.bin2hex(random_bytes(6));
        $payload = [
            'reference' => $reference,
            'amount' => '10.00',
            'discount' => '0.00',
            'purchased_at' => '2026-01-15T14:30:00Z',
            'customer' => [
                'name' => 'Ana Silva',
                'email' => 'ana.silva@example.test',
                'cpf' => CpfFactory::valid(random_int(100000000, 999999998)),
            ],
            'items' => [
                ['name' => 'Item '.$reference, 'quantity' => 1, 'unit_price' => '10.00'],
            ],
        ];
        $client->request('POST', '/api/v1/purchases', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_KEY' => $apiKey,
        ], content: json_encode($payload, \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
    }

    public function testWebhookPingRemainsPublic(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/webhooks/woocommerce', server: [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        ], content: 'webhook_id=12');
        self::assertResponseStatusCodeSame(200);
    }

    public function testHealthRemainsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/health');
        self::assertResponseStatusCodeSame(200);
    }
}

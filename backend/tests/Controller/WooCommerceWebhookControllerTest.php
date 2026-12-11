<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Product\Entity\Product;
use App\Purchase\Application\ProcessPurchase;
use App\Purchase\Entity\Purchase;
use App\Tests\Support\CpfFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WooCommerceWebhookControllerTest extends WebTestCase
{
    public function testValidSignatureProcessesProcessingOrder(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $cpf = CpfFactory::valid(random_int(100000000, 999999998));
        $payload = $this->orderPayload($orderId, $cpf, 'processing');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($payload, 'order.created'), content: $payload);

        self::assertResponseStatusCodeSame(200);
        $purchase = $this->findPurchase('WC-'.$orderId);
        self::assertNotNull($purchase);
        self::assertSame('woocommerce', $purchase->getSource());
        self::assertSame('159.70', $purchase->getAmount());
        self::assertSame('0.00', $purchase->getDiscount());
        self::assertSame($cpf, $purchase->getCustomer()->getCpf());
        self::assertCount(2, $purchase->getItems());
        self::assertSame('79.90', $purchase->getItems()[0]->getUnitPrice());
        self::assertSame('39.90', $purchase->getItems()[1]->getUnitPrice());
        self::assertSame(2, $purchase->getItems()[1]->getQuantity());
    }

    public function testCompletedOrderIsProcessed(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $payload = $this->orderPayload($orderId, CpfFactory::valid(random_int(100000000, 999999998)), 'completed');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($payload, 'order.updated'), content: $payload);

        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($this->findPurchase('WC-'.$orderId));
    }

    public function testIneligibleStatusIsIgnoredWithoutPersistence(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $payload = $this->orderPayload($orderId, CpfFactory::valid(random_int(100000000, 999999998)), 'pending');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($payload), content: $payload);

        self::assertResponseStatusCodeSame(200);
        self::assertNull($this->findPurchase('WC-'.$orderId));
    }

    public function testInvalidSignatureIsRejected(): void
    {
        $client = static::createClient();
        $payload = $this->orderPayload(1, CpfFactory::valid(529982247), 'processing');
        $server = $this->signedServer($payload);
        $server['HTTP_X_WC_WEBHOOK_SIGNATURE'] = base64_encode('invalid');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $server, content: $payload);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMissingSignatureIsRejected(): void
    {
        $client = static::createClient();
        $payload = $this->orderPayload(1, CpfFactory::valid(529982247), 'processing');
        $server = $this->signedServer($payload);
        unset($server['HTTP_X_WC_WEBHOOK_SIGNATURE']);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $server, content: $payload);

        self::assertResponseStatusCodeSame(401);
    }

    public function testTamperedBodyIsRejected(): void
    {
        $client = static::createClient();
        $payload = $this->orderPayload(1, CpfFactory::valid(529982247), 'processing');
        $server = $this->signedServer($payload);
        $tampered = str_replace('159.70', '1.00', $payload);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $server, content: $tampered);

        self::assertResponseStatusCodeSame(401);
    }

    public function testApiKeyDoesNotAuthorizeWebhook(): void
    {
        $client = static::createClient();
        $payload = $this->orderPayload(1, CpfFactory::valid(529982247), 'processing');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: [
            'HTTP_X_API_KEY' => 'test-purchase-api-key',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.created',
        ], content: $payload);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAuthenticatedMalformedJsonReturns400(): void
    {
        $client = static::createClient();
        $body = '{not-json';

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($body), content: $body);

        self::assertResponseStatusCodeSame(400);
        self::assertSame('O corpo da requisição deve ser um JSON válido.', json_decode($client->getResponse()->getContent() ?: '', true)['message'] ?? null);
    }

    public function testPingHasNoSideEffects(): void
    {
        $client = static::createClient();
        $body = 'webhook_id=12';
        $countBefore = $this->entityManager()->getRepository(Purchase::class)->count([]);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        ], content: $body);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($countBefore, $this->entityManager()->getRepository(Purchase::class)->count([]));
    }

    public function testPingDoesNotBypassCommercialAuthentication(): void
    {
        $client = static::createClient();
        $payload = $this->orderPayload(1, CpfFactory::valid(529982247), 'processing');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'action.woocommerce_webhook_ping',
            'HTTP_X_WC_WEBHOOK_RESOURCE' => 'action',
            'HTTP_X_WC_WEBHOOK_EVENT' => 'woocommerce_webhook_ping',
        ], content: $payload);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMissingCpfReturns422(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $decoded = json_decode($this->orderPayload($orderId, CpfFactory::valid(529982247), 'processing'), true, 512, \JSON_THROW_ON_ERROR);
        $decoded['meta_data'] = [];
        $payload = json_encode($decoded, \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($payload), content: $payload);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findPurchase('WC-'.$orderId));
    }

    public function testIncompatibleCurrencyReturns422(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $decoded = json_decode($this->orderPayload($orderId, CpfFactory::valid(529982247), 'processing'), true, 512, \JSON_THROW_ON_ERROR);
        $decoded['currency'] = 'USD';
        $payload = json_encode($decoded, \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($payload), content: $payload);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findPurchase('WC-'.$orderId));
    }

    public function testResendAndLaterUpdatePreserveOriginalPurchase(): void
    {
        $client = static::createClient();
        $orderId = random_int(800000, 899999);
        $cpf = CpfFactory::valid(random_int(100000000, 999999998));
        $created = $this->orderPayload($orderId, $cpf, 'processing');

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($created, 'order.created'), content: $created);
        self::assertResponseStatusCodeSame(200);
        $original = $this->findPurchase('WC-'.$orderId);
        self::assertNotNull($original);
        $originalId = $original->getId();
        $originalAmount = $original->getAmount();

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($created, 'order.created'), content: $created);
        self::assertResponseStatusCodeSame(200);

        $updatedDecoded = json_decode($created, true, 512, \JSON_THROW_ON_ERROR);
        $updatedDecoded['status'] = 'completed';
        $updatedDecoded['total'] = '1.00';
        $updatedDecoded['discount_total'] = '50.00';
        $updatedDecoded['billing']['first_name'] = 'Outro';
        $updatedDecoded['customer_note'] = 'nao deve persistir';
        $updatedDecoded['line_items'] = [['name' => 'Produto Extra', 'quantity' => 9, 'subtotal' => '9.00']];
        $updated = json_encode($updatedDecoded, \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/v1/webhooks/woocommerce', server: $this->signedServer($updated, 'order.updated'), content: $updated);
        self::assertResponseStatusCodeSame(200);

        $this->entityManager()->clear();
        $preserved = $this->findPurchase('WC-'.$orderId);
        self::assertNotNull($preserved);
        self::assertSame($originalId, $preserved->getId());
        self::assertSame($originalAmount, $preserved->getAmount());
        self::assertSame('0.00', $preserved->getDiscount());
        self::assertSame($cpf, $preserved->getCustomer()->getCpf());
        self::assertCount(2, $preserved->getItems());
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => 'WC-'.$orderId]));
        self::assertSame(0, $this->entityManager()->getRepository(Product::class)->count(['normalizedName' => Product::normalizeName('Produto Extra')]));
    }

    public function testUsesProcessPurchaseService(): void
    {
        self::bootKernel();
        self::assertInstanceOf(ProcessPurchase::class, static::getContainer()->get(ProcessPurchase::class));
    }

    /**
     * @return array<string, string>
     */
    private function signedServer(string $body, string $topic = 'order.created', string $resource = 'order', string $event = 'created'): array
    {
        $secret = getenv('WOOCOMMERCE_WEBHOOK_SECRET');
        self::assertIsString($secret);

        return [
            'CONTENT_TYPE' => str_starts_with($body, 'webhook_id=') ? 'application/x-www-form-urlencoded' : 'application/json',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
            'HTTP_X_WC_WEBHOOK_TOPIC' => $topic,
            'HTTP_X_WC_WEBHOOK_RESOURCE' => $resource,
            'HTTP_X_WC_WEBHOOK_EVENT' => $event,
        ];
    }

    private function orderPayload(int $orderId, string $cpf, string $status, string $total = '159.70', string $discount = '0.00'): string
    {
        return json_encode([
            'id' => $orderId,
            'status' => $status,
            'currency' => 'BRL',
            'total' => $total,
            'discount_total' => $discount,
            'date_created_gmt' => '2026-12-11T14:30:00',
            'customer_note' => 'Pedido de integracao',
            'billing' => [
                'first_name' => 'Bruno',
                'last_name' => 'Costa',
                'email' => 'bruno.costa.'.$orderId.'@example.test',
            ],
            'meta_data' => [
                ['key' => '_billing_cpf', 'value' => $cpf],
            ],
            'line_items' => [
                ['name' => 'Camiseta Demo '.$orderId, 'quantity' => 1, 'subtotal' => '79.90'],
                ['name' => 'Caneca Demo '.$orderId, 'quantity' => 2, 'subtotal' => '79.80'],
            ],
        ], \JSON_THROW_ON_ERROR);
    }

    private function findPurchase(string $reference): ?Purchase
    {
        return $this->entityManager()->getRepository(Purchase::class)->findOneBy(['referenceCode' => $reference]);
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}

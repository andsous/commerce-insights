<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Entity\Purchase;
use App\Tests\Support\CpfFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PurchaseControllerTest extends WebTestCase
{
    public function testPostCreatesPurchase(): void
    {
        $client = static::createClient();
        $reference = 'HTTP-'.bin2hex(random_bytes(8));
        $payload = $this->validPayload($reference, CpfFactory::valid(random_int(100000000, 999999998)));

        $client->request('POST', '/api/v1/purchases', server: $this->apiServer(), content: json_encode($payload, \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(201);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame($reference, $body['reference']);
        self::assertSame('199.90', $body['amount']);
        self::assertSame('10.00', $body['discount']);
        self::assertSame('api', $body['source']);
        self::assertSame($payload['customer']['cpf'], $body['customer']['cpf']);
        self::assertSame('189.90', $body['items'][0]['unit_price']);
        self::assertIsString($body['id']);
        self::assertDoesNotMatchRegularExpression('/[0-9]+\.[0-9]+e/i', $client->getResponse()->getContent() ?: '');
    }

    public function testPostDuplicateReferenceReturnsOriginalPurchase(): void
    {
        $client = static::createClient();
        $reference = 'HTTP-DUP-'.bin2hex(random_bytes(8));
        $originalCpf = CpfFactory::valid(random_int(100000000, 999999998));
        $firstPayload = $this->validPayload($reference, $originalCpf);
        $client->request('POST', '/api/v1/purchases', server: $this->apiServer(), content: json_encode($firstPayload, \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $created = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);

        $alteredCpf = CpfFactory::valid(random_int(100000000, 999999998));
        $altered = $this->validPayload($reference, $alteredCpf);
        $altered['amount'] = '1.00';
        $altered['notes'] = 'nao deve persistir';
        $altered['items'][0]['name'] = 'Produto fantasma '.$reference;
        $client->request('POST', '/api/v1/purchases', server: $this->apiServer(), content: json_encode($altered, \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(200);
        $duplicate = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($created['id'], $duplicate['id']);
        self::assertSame('199.90', $duplicate['amount']);
        self::assertSame($created['notes'], $duplicate['notes']);
        self::assertSame($originalCpf, $duplicate['customer']['cpf']);
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => $reference]));
        self::assertSame(1, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $originalCpf]));
        self::assertSame(0, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $alteredCpf]));
        self::assertSame(0, $this->entityManager()->getRepository(Product::class)->count(['normalizedName' => Product::normalizeName('Produto fantasma '.$reference)]));
    }

    public function testPostRejectsInvalidCpfAndNumericMoney(): void
    {
        $client = static::createClient();
        $payload = $this->validPayload('HTTP-INV-'.bin2hex(random_bytes(8)), '123.456.789-01');
        $payload['amount'] = 199.9;
        $client->request('POST', '/api/v1/purchases', server: $this->apiServer(), content: json_encode($payload, \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(422);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Os dados informados são inválidos.', $body['message']);
        $messages = array_map(static fn (array $violation): string => $violation['message'], $body['violations']);
        self::assertContains('O CPF do cliente é inválido.', $messages);
        self::assertContains('O valor da compra deve ser informado como texto decimal.', $messages);
    }

    public function testPostRejectsInvalidJson(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/purchases', server: $this->apiServer(), content: '{');

        self::assertResponseStatusCodeSame(400);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('O corpo da requisição deve ser um JSON válido.', $body['message']);
    }

    public function testPostWithoutApiKeyIsUnauthorized(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/purchases', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{}');

        self::assertResponseStatusCodeSame(401);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Não autorizado.', $body['message']);
    }

    public function testPostWithInvalidApiKeyIsUnauthorized(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/purchases', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_KEY' => 'invalid-api-key',
        ], content: '{}');

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(string $reference, string $cpf): array
    {
        return [
            'reference' => $reference,
            'amount' => '199.90',
            'discount' => '10.00',
            'purchased_at' => '2026-01-15T14:30:00Z',
            'notes' => 'Primeira compra',
            'customer' => [
                'name' => 'Ana Silva',
                'email' => 'ana.silva@example.test',
                'cpf' => $cpf,
            ],
            'items' => [
                [
                    'name' => 'Teclado '.$reference,
                    'quantity' => 1,
                    'unit_price' => '189.90',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function apiServer(): array
    {
        $apiKey = getenv('API_KEY');
        self::assertIsString($apiKey);
        self::assertNotSame('', $apiKey);

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_KEY' => $apiKey,
        ];
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}

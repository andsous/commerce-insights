<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Entity\Purchase;
use App\Purchase\Http\CpfMask;
use App\Tests\Support\AuthenticationTestTrait;
use App\Tests\Support\CpfFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PurchaseQueryControllerTest extends WebTestCase
{
    use AuthenticationTestTrait;

    public function testListReturnsContractWithMaskedCpfAndNoItems(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $reference = 'HTTP-Q4-'.bin2hex(random_bytes(6));
        $cpf = CpfFactory::valid(random_int(100000000, 999999998));
        $this->persistPurchase($reference, $cpf, 'Cliente Lista', [2, 1]);

        $client->request('GET', '/api/v1/purchases', ['referenceCode' => $reference]);
        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(['data', 'pagination'], array_keys($body));
        self::assertSame(1, $body['pagination']['total']);
        self::assertSame(20, $body['pagination']['limit']);
        self::assertSame(1, $body['pagination']['page']);
        $row = $body['data'][0];
        self::assertSame($reference, $row['referenceCode']);
        self::assertSame('120.00', $row['amount']);
        self::assertSame(3, $row['totalQuantity']);
        self::assertSame(CpfMask::mask($cpf), $row['customer']['cpf']);
        self::assertArrayNotHasKey('items', $row);
        self::assertArrayNotHasKey('notes', $row);
        self::assertDoesNotMatchRegularExpression('/[0-9]+\.[0-9]+e/i', $client->getResponse()->getContent() ?: '');
    }

    public function testShowReturnsDetailWithProductSnapshots(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $reference = 'HTTP-Q4D-'.bin2hex(random_bytes(6));
        $cpf = CpfFactory::valid(random_int(100000000, 999999998));
        $id = $this->persistPurchase($reference, $cpf, 'Cliente Detalhe', [1, 4]);

        $client->request('GET', '/api/v1/purchases/'.$id);
        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($reference, $body['referenceCode']);
        self::assertSame('Observação histórica', $body['notes']);
        self::assertSame(CpfMask::mask($cpf), $body['customer']['cpf']);
        self::assertCount(2, $body['items']);
        self::assertSame('Item 0 '.$reference, $body['items'][0]['productName']);
        self::assertSame(4, $body['items'][1]['quantity']);
        self::assertSame('15.50', $body['items'][1]['unitPrice']);
    }

    public function testShowUnknownPurchaseReturns404(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/purchases/999999999');
        self::assertResponseStatusCodeSame(404);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Compra não encontrada.', $body['message']);
    }

    public function testInvalidQueryParametersReturn422(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/purchases', [
            'customerCpf' => '123.456.789-01',
            'amountMin' => '20.00',
            'amountMax' => '10.00',
            'dateFrom' => '2026-06-10',
            'dateTo' => '2026-06-01',
            'limit' => '101',
            'sort' => 'unknown',
        ]);
        self::assertResponseStatusCodeSame(422);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        $fields = array_column($body['violations'], 'field');
        self::assertContains('customerCpf', $fields);
        self::assertContains('amountMin', $fields);
        self::assertContains('dateFrom', $fields);
        self::assertContains('limit', $fields);
        self::assertContains('sort', $fields);
    }

    public function testEmptyListIsValid(): void
    {
        $client = static::createClient();
        $this->authenticateClient($client);
        $client->request('GET', '/api/v1/purchases', ['referenceCode' => 'HTTP-Q4-NONE-'.bin2hex(random_bytes(4))]);
        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent() ?: '', true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame([], $body['data']);
        self::assertSame(0, $body['pagination']['total']);
        self::assertSame(0, $body['pagination']['totalPages']);
    }

    /**
     * @param list<int> $quantities
     */
    private function persistPurchase(string $reference, string $cpf, string $name, array $quantities): string
    {
        $entityManager = $this->entityManager();
        $customer = new Customer($name, $reference.'@example.test', $cpf);
        $purchase = new Purchase(
            $reference,
            $customer,
            '120.00',
            '5.00',
            new \DateTimeImmutable('2026-06-01 12:00:00', new \DateTimeZone('UTC')),
            'api',
            'Observação histórica',
        );

        $entityManager->persist($customer);
        foreach ($quantities as $index => $quantity) {
            $productName = 'Item '.$index.' '.$reference;
            $product = new Product($productName);
            $entityManager->persist($product);
            $purchase->addItem($product, $quantity, '15.50', $productName);
        }

        $entityManager->persist($purchase);
        $entityManager->flush();
        self::assertNotNull($purchase->getId());

        return $purchase->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}

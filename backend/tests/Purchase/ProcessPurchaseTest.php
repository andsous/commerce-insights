<?php

declare(strict_types=1);

namespace App\Tests\Purchase;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\ProcessPurchase;
use App\Purchase\Application\PurchaseItemCommand;
use App\Purchase\Entity\Purchase;
use App\Tests\Persistence\DatabaseTestCase;
use App\Tests\Support\CpfFactory;

final class ProcessPurchaseTest extends DatabaseTestCase
{
    public function testPersistsValidPurchaseWithoutUsingFloat(): void
    {
        $cpf = CpfFactory::valid(529982247);
        $result = $this->processPurchase()($this->command('REF-PROC-1', $cpf, 'Teclado PROC-1', '199.9', '10'));

        self::assertTrue($result->created);
        self::assertNotNull($result->purchase->getId());
        self::assertSame('199.90', $result->purchase->getAmount());
        self::assertSame('10.00', $result->purchase->getDiscount());
        self::assertSame('189.90', $result->purchase->getItems()[0]->getUnitPrice());
        self::assertSame('api', $result->purchase->getSource());
        self::assertSame($cpf, $result->purchase->getCustomer()->getCpf());
    }

    public function testPersistsWooCommerceSourceFromCommand(): void
    {
        $cpf = CpfFactory::valid(256789013);
        $command = new CreatePurchaseCommand(
            'WC-900001',
            '79.90',
            '0.00',
            new \DateTimeImmutable('2026-12-11T14:30:00Z'),
            'Bruno Costa',
            'bruno.costa@example.test',
            $cpf,
            [new PurchaseItemCommand('Camiseta Demo', 1, '79.90')],
            null,
            'woocommerce',
        );

        $result = $this->processPurchase()($command);

        self::assertTrue($result->created);
        self::assertSame('woocommerce', $result->purchase->getSource());
        self::assertSame('WC-900001', $result->purchase->getReferenceCode());
    }

    public function testDuplicateReferenceIsIgnoredAndOriginalIsPreserved(): void
    {
        $process = $this->processPurchase();
        $originalCpf = CpfFactory::valid(111444777);
        $first = $process($this->command('REF-PROC-DUP', $originalCpf, 'Teclado', '199.90', '10.00'));
        $second = $process(new CreatePurchaseCommand(
            'REF-PROC-DUP',
            '1.00',
            '0.00',
            new \DateTimeImmutable('2026-03-01T00:00:00Z'),
            'Outro Nome',
            'outro@example.test',
            CpfFactory::valid(390533447),
            [new PurchaseItemCommand('Outro Produto', 9, '1.00')],
            'alterado',
        ));

        self::assertTrue($first->created);
        self::assertFalse($second->created);
        self::assertSame($first->purchase->getId(), $second->purchase->getId());
        self::assertSame('199.90', $second->purchase->getAmount());
        self::assertSame('10.00', $second->purchase->getDiscount());
        self::assertSame($originalCpf, $second->purchase->getCustomer()->getCpf());
        self::assertSame('Primeira compra', $second->purchase->getNotes());
        self::assertCount(1, $second->purchase->getItems());
        self::assertSame('Teclado', $second->purchase->getItems()[0]->getProductName());
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => 'REF-PROC-DUP']));
        self::assertSame(1, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $originalCpf]));
        self::assertSame(0, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => Customer::normalizeCpf(CpfFactory::valid(390533447))]));
        self::assertSame(0, $this->entityManager()->getRepository(Product::class)->count(['normalizedName' => Product::normalizeName('Outro Produto')]));
    }

    public function testDistinctPurchasesShareCustomerAndProduct(): void
    {
        $process = $this->processPurchase();
        $cpf = CpfFactory::valid(256789013);
        $first = $process($this->command('REF-PROC-SHARE-A', $cpf, 'Cabo Compartilhado'));
        $second = $process(new CreatePurchaseCommand(
            'REF-PROC-SHARE-B',
            '80.00',
            '0.00',
            new \DateTimeImmutable('2026-01-16T10:00:00Z'),
            'Nome Alterado',
            'outro.email@example.test',
            $cpf,
            [new PurchaseItemCommand('  cabo   compartilhado ', 2, '40.00')],
            null,
        ));

        self::assertTrue($first->created);
        self::assertTrue($second->created);
        self::assertNotSame($first->purchase->getId(), $second->purchase->getId());
        self::assertSame($first->purchase->getCustomer()->getId(), $second->purchase->getCustomer()->getId());
        self::assertSame($first->purchase->getItems()[0]->getProduct()->getId(), $second->purchase->getItems()[0]->getProduct()->getId());
        self::assertSame(1, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $cpf]));
        self::assertSame(1, $this->entityManager()->getRepository(Product::class)->count(['normalizedName' => 'cabo compartilhado']));
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => 'REF-PROC-SHARE-A']));
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => 'REF-PROC-SHARE-B']));
    }

    public function testReusesCustomerByCpfAndProductByNormalizedName(): void
    {
        $cpf = CpfFactory::valid(847562910);
        $this->entityManager()->persist(new Customer('Ana Original', 'ana.original@example.test', $cpf));
        $this->entityManager()->persist(new Product('  Teclado   Reuso  '));
        $this->entityManager()->flush();

        $masked = substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);
        $result = $this->processPurchase()($this->command('REF-PROC-REUSE', $masked, 'teclado reuso'));

        self::assertTrue($result->created);
        self::assertSame('Ana Original', $result->purchase->getCustomer()->getName());
        self::assertSame('ana.original@example.test', $result->purchase->getCustomer()->getEmail());
        self::assertSame('teclado reuso', $result->purchase->getItems()[0]->getProductName());
        self::assertSame('Teclado   Reuso', $result->purchase->getItems()[0]->getProduct()->getName());
        self::assertSame(1, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $cpf]));
        self::assertSame(1, $this->entityManager()->getRepository(Product::class)->count(['normalizedName' => 'teclado reuso']));
    }

    private function processPurchase(): ProcessPurchase
    {
        $service = static::getContainer()->get(ProcessPurchase::class);
        self::assertInstanceOf(ProcessPurchase::class, $service);

        return $service;
    }

    private function command(
        string $reference,
        string $cpf,
        string $productName,
        string $amount = '199.9',
        string $discount = '10',
    ): CreatePurchaseCommand {
        return new CreatePurchaseCommand(
            $reference,
            $amount,
            $discount,
            new \DateTimeImmutable('2026-01-15T14:30:00Z'),
            'Ana Silva',
            'ana.silva@example.test',
            $cpf,
            [new PurchaseItemCommand($productName, 1, '189.90')],
            'Primeira compra',
        );
    }
}

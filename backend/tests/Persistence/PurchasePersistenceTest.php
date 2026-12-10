<?php

declare(strict_types=1);

namespace App\Tests\Persistence;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Entity\Purchase;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;

final class PurchasePersistenceTest extends DatabaseTestCase
{
    public function testPersistPurchaseWithMultipleItemsAndRelationships(): void
    {
        $customer = new Customer('Ana Silva', ' ana.silva@example.test ', '123.456.789-01');
        $keyboard = new Product('  Teclado   Mecânico  ');
        $mouse = new Product('Mouse');

        $purchasedAt = new \DateTimeImmutable('2026-01-15 14:30:00', new \DateTimeZone('UTC'));
        $purchase = new Purchase('REF-1001', $customer, '199.90', '10.00', $purchasedAt, 'api', 'Primeira compra');
        $purchase->addItem($keyboard, 1, '150.00');
        $purchase->addItem($mouse, 2, '24.95');

        $this->entityManager()->persist($customer);
        $this->entityManager()->persist($keyboard);
        $this->entityManager()->persist($mouse);
        $this->entityManager()->persist($purchase);
        $this->entityManager()->flush();

        $purchaseId = $purchase->getId();
        self::assertNotNull($purchaseId);
        self::assertSame('12345678901', $customer->getCpf());
        self::assertSame('ana.silva@example.test', $customer->getEmail());
        self::assertSame('teclado mecânico', $keyboard->getNormalizedName());
        self::assertSame('Teclado   Mecânico', $keyboard->getName());

        $this->entityManager()->clear();

        $reloaded = $this->entityManager()->find(Purchase::class, $purchaseId);
        self::assertInstanceOf(Purchase::class, $reloaded);
        self::assertSame('REF-1001', $reloaded->getReferenceCode());
        self::assertSame('199.90', $reloaded->getAmount());
        self::assertSame('10.00', $reloaded->getDiscount());
        self::assertSame('api', $reloaded->getSource());
        self::assertSame('Primeira compra', $reloaded->getNotes());
        self::assertSame('12345678901', $reloaded->getCustomer()->getCpf());
        self::assertCount(2, $reloaded->getItems());

        $names = array_map(static fn ($item) => $item->getProductName(), $reloaded->getItems());
        self::assertContains('Teclado   Mecânico', $names);
        self::assertContains('Mouse', $names);

        foreach ($reloaded->getItems() as $item) {
            self::assertNotNull($item->getProduct()->getId());
            self::assertSame($reloaded->getId(), $item->getPurchase()->getId());
        }
    }

    public function testReferenceCodeMustBeUnique(): void
    {
        $this->persistPurchase('REF-DUP', '11111111111', 'Produto A');

        $customer = new Customer('Outro', 'outro@example.test', '22222222222');
        $product = new Product('Produto B');
        $purchase = new Purchase(
            'REF-DUP',
            $customer,
            '10.00',
            '0.00',
            new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            'api',
        );
        $purchase->addItem($product, 1, '10.00');

        $this->entityManager()->persist($customer);
        $this->entityManager()->persist($product);
        $this->entityManager()->persist($purchase);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager()->flush();
    }

    public function testCustomerCpfMustBeUnique(): void
    {
        $this->entityManager()->persist(new Customer('Um', 'um@example.test', '33333333333'));
        $this->entityManager()->flush();

        $this->entityManager()->persist(new Customer('Dois', 'dois@example.test', '333.333.333-33'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager()->flush();
    }

    public function testNormalizedProductNameMustBeUnique(): void
    {
        $this->entityManager()->persist(new Product('Cabo USB'));
        $this->entityManager()->flush();

        $this->entityManager()->persist(new Product('  cabo    usb '));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager()->flush();
    }

    public function testMonetaryValuesArePersistedAsDecimalStrings(): void
    {
        $purchase = $this->persistPurchase('REF-MONEY', '44444444444', 'Headset');
        $this->entityManager()->clear();

        $reloaded = $this->entityManager()->find(Purchase::class, $purchase->getId());
        self::assertInstanceOf(Purchase::class, $reloaded);
        self::assertSame('50.50', $reloaded->getAmount());
        self::assertSame('0.50', $reloaded->getDiscount());
        self::assertSame('25.25', $reloaded->getItems()[0]->getUnitPrice());
    }

    public function testQuantityMustBeGreaterThanZero(): void
    {
        $purchase = $this->persistPurchase('REF-QTY', '55555555555', 'Webcam');
        $productId = $purchase->getItems()[0]->getProduct()->getId();
        self::assertNotNull($productId);

        $this->expectException(DbalException::class);
        $this->entityManager()->getConnection()->insert('purchase_items', [
            'purchase_id' => $purchase->getId(),
            'product_id' => $productId,
            'product_name' => 'Webcam',
            'quantity' => 0,
            'unit_price' => '10.00',
        ], [
            'purchase_id' => Types::BIGINT,
            'product_id' => Types::BIGINT,
            'quantity' => Types::INTEGER,
            'unit_price' => Types::DECIMAL,
        ]);
    }

    public function testMonetaryValuesMustBeNonNegative(): void
    {
        $customer = new Customer('Eva', 'eva@example.test', '66666666666');
        $this->entityManager()->persist($customer);
        $this->entityManager()->flush();

        $this->expectException(DbalException::class);
        $this->entityManager()->getConnection()->insert('purchases', [
            'customer_id' => $customer->getId(),
            'reference_code' => 'REF-NEG',
            'amount' => '-1.00',
            'discount' => '0.00',
            'purchased_at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            'notes' => null,
            'source' => 'api',
            'created_at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ], [
            'customer_id' => Types::BIGINT,
            'amount' => Types::DECIMAL,
            'discount' => Types::DECIMAL,
            'purchased_at' => Types::DATETIMETZ_IMMUTABLE,
            'created_at' => Types::DATETIMETZ_IMMUTABLE,
        ]);
    }

    public function testPurchaseItemRequiresExistingProduct(): void
    {
        $purchase = $this->persistPurchase('REF-FK', '77777777777', 'Monitor');

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->entityManager()->getConnection()->insert('purchase_items', [
            'purchase_id' => $purchase->getId(),
            'product_id' => '999999999',
            'product_name' => 'Inexistente',
            'quantity' => 1,
            'unit_price' => '1.00',
        ], [
            'purchase_id' => Types::BIGINT,
            'product_id' => Types::BIGINT,
            'quantity' => Types::INTEGER,
            'unit_price' => Types::DECIMAL,
        ]);
    }

    public function testCustomerWithPurchasesCannotBeDeleted(): void
    {
        $purchase = $this->persistPurchase('REF-DEL', '88888888888', 'Hub USB');
        $customerId = $purchase->getCustomer()->getId();

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->entityManager()->getConnection()->delete('customers', ['id' => $customerId], ['id' => Types::BIGINT]);
    }

    private function persistPurchase(string $reference, string $cpf, string $productName): Purchase
    {
        $customer = new Customer('Cliente '.$cpf, $cpf.'@example.test', $cpf);
        $product = new Product($productName);
        $purchase = new Purchase(
            $reference,
            $customer,
            '50.50',
            '0.50',
            new \DateTimeImmutable('2026-02-01 10:00:00', new \DateTimeZone('UTC')),
            'api',
        );
        $purchase->addItem($product, 2, '25.25');

        $this->entityManager()->persist($customer);
        $this->entityManager()->persist($product);
        $this->entityManager()->persist($purchase);
        $this->entityManager()->flush();

        return $purchase;
    }
}

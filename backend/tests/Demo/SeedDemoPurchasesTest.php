<?php

declare(strict_types=1);

namespace App\Tests\Demo;

use App\Customer\Entity\Customer;
use App\Demo\DemoPurchaseFactory;
use App\Demo\SeedDemoPurchases;
use App\Product\Entity\Product;
use App\Purchase\Entity\Purchase;
use App\Tests\Persistence\DatabaseTestCase;
use App\Tests\Support\CpfFactory;

final class SeedDemoPurchasesTest extends DatabaseTestCase
{
    public function testSeedsOnceAndPreservesExistingPurchases(): void
    {
        $existing = $this->persistExistingPurchase();
        $asOf = new \DateTimeImmutable('2026-12-11 00:00:00', new \DateTimeZone('America/Sao_Paulo'));
        $seed = $this->seed();

        $first = $seed($asOf);
        $second = $seed($asOf);

        self::assertSame(DemoPurchaseFactory::PURCHASE_COUNT, $first->created);
        self::assertSame(0, $first->skipped);
        self::assertSame(0, $second->created);
        self::assertSame(DemoPurchaseFactory::PURCHASE_COUNT, $second->skipped);

        $purchases = $this->entityManager()->getRepository(Purchase::class);
        self::assertSame(1, $purchases->count(['referenceCode' => 'DEMO-000001']));
        self::assertSame(1, $purchases->count(['referenceCode' => 'DEMO-000200']));
        self::assertSame(1, $purchases->count(['referenceCode' => $existing->getReferenceCode()]));
        self::assertSame(
            DemoPurchaseFactory::PURCHASE_COUNT,
            (int) $this->entityManager()->createQueryBuilder()
                ->select('COUNT(purchase.id)')
                ->from(Purchase::class, 'purchase')
                ->where('purchase.referenceCode LIKE :prefix')
                ->setParameter('prefix', 'DEMO-%')
                ->getQuery()
                ->getSingleScalarResult(),
        );

        $this->entityManager()->refresh($existing);
        self::assertSame('KEEP-WC-16', $existing->getReferenceCode());
        self::assertSame('159.70', $existing->getAmount());
        self::assertSame('0.00', $existing->getDiscount());
        self::assertSame('woocommerce', $existing->getSource());
        self::assertSame('Pedido de integracao', $existing->getNotes());

        $demo = $purchases->findOneBy(['referenceCode' => 'DEMO-000001']);
        self::assertInstanceOf(Purchase::class, $demo);
        $gross = '0.00';

        foreach ($demo->getItems() as $item) {
            /** @var numeric-string $unitPrice */
            $unitPrice = $item->getUnitPrice();
            $gross = bcadd($gross, bcmul($unitPrice, (string) $item->getQuantity(), 2), 2);
        }

        /** @var numeric-string $amount */
        $amount = $demo->getAmount();
        /** @var numeric-string $discount */
        $discount = $demo->getDiscount();
        self::assertSame($gross, bcadd($amount, $discount, 2));
        self::assertSame('api', $demo->getSource());
    }

    private function seed(): SeedDemoPurchases
    {
        $service = static::getContainer()->get(SeedDemoPurchases::class);
        self::assertInstanceOf(SeedDemoPurchases::class, $service);

        return $service;
    }

    private function persistExistingPurchase(): Purchase
    {
        $customer = new Customer('Bruno Costa', 'bruno.costa@example.test', CpfFactory::valid(256789013));
        $shirt = new Product('Camiseta Demo');
        $mug = new Product('Caneca Demo');
        $purchase = new Purchase(
            'KEEP-WC-16',
            $customer,
            '159.70',
            '0.00',
            new \DateTimeImmutable('2026-12-11T11:38:00Z'),
            'woocommerce',
            'Pedido de integracao',
        );
        $purchase->addItem($shirt, 1, '79.90');
        $purchase->addItem($mug, 2, '39.90');

        $this->entityManager()->persist($customer);
        $this->entityManager()->persist($shirt);
        $this->entityManager()->persist($mug);
        $this->entityManager()->persist($purchase);
        $this->entityManager()->flush();

        return $purchase;
    }
}

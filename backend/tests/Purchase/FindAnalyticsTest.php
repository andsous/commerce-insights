<?php

declare(strict_types=1);

namespace App\Tests\Purchase;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Application\FindAnalytics;
use App\Purchase\Entity\Purchase;
use App\Purchase\Http\ListPurchasesQuery;
use App\Tests\Persistence\DatabaseTestCase;
use App\Tests\Support\CpfFactory;
use Symfony\Component\HttpFoundation\Request;

final class FindAnalyticsTest extends DatabaseTestCase
{
    private string $prefix;
    private FindAnalytics $analytics;
    private Product $productX;
    private Product $productY;
    private Customer $customerA;
    private Customer $customerB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prefix = 'A5-'.bin2hex(random_bytes(4));
        $service = static::getContainer()->get(FindAnalytics::class);
        self::assertInstanceOf(FindAnalytics::class, $service);
        $this->analytics = $service;

        $this->customerA = new Customer('Cliente Alfa '.$this->prefix, 'alfa-'.$this->prefix.'@example.test', CpfFactory::valid(random_int(100000000, 999999998)));
        $this->customerB = new Customer('Cliente Beta '.$this->prefix, 'beta-'.$this->prefix.'@example.test', CpfFactory::valid(random_int(100000000, 999999998)));
        $this->productX = new Product('Produto X '.$this->prefix);
        $this->productY = new Product('Produto Y '.$this->prefix);
        $this->entityManager()->persist($this->customerA);
        $this->entityManager()->persist($this->customerB);
        $this->entityManager()->persist($this->productX);
        $this->entityManager()->persist($this->productY);

        $purchase1 = $this->purchase($this->prefix.'-1', $this->customerA, '100.00', '10.00', '2026-03-10 12:00:00');
        $purchase1->addItem($this->productX, 2, '30.00');
        $purchase1->addItem($this->productY, 1, '50.00');

        $purchase2 = $this->purchase($this->prefix.'-2', $this->customerA, '50.50', '0.50', '2026-03-11 15:00:00');
        $purchase2->addItem($this->productX, 1, '50.50');

        $purchase3 = $this->purchase($this->prefix.'-3', $this->customerB, '20.00', '0.00', '2026-03-12 18:00:00');
        $purchase3->addItem($this->productX, 1, '10.00');
        $purchase3->addItem($this->productX, 1, '10.00');

        $this->entityManager()->persist($purchase1);
        $this->entityManager()->persist($purchase2);
        $this->entityManager()->persist($purchase3);
        $this->entityManager()->flush();
    }

    public function testOverviewComputesAllIndicatorsIndependently(): void
    {
        $overview = $this->analytics->overview($this->period());

        self::assertSame(3, $overview['purchaseCount']);
        self::assertSame(2, $overview['customerCount']);
        self::assertSame(6, $overview['totalQuantity']);
        self::assertSame('170.50', $overview['totalPurchaseAmount']);
        self::assertSame('56.83', $overview['averagePurchaseAmount']);
        self::assertSame('10.50', $overview['totalDiscount']);
        self::assertSame('3.50', $overview['averageDiscount']);
        self::assertSame('180.50', $overview['totalProductAmount']);
        self::assertSame('30.08', $overview['averageProductAmount']);
    }

    public function testOverviewWithoutPurchasesReturnsZeros(): void
    {
        $overview = $this->analytics->overview($this->query([
            'dateFrom' => '1990-01-01',
            'dateTo' => '1990-01-01',
        ]));

        self::assertSame(0, $overview['purchaseCount']);
        self::assertSame(0, $overview['customerCount']);
        self::assertSame(0, $overview['totalQuantity']);
        self::assertSame('0.00', $overview['totalPurchaseAmount']);
        self::assertSame('0.00', $overview['averagePurchaseAmount']);
        self::assertSame('0.00', $overview['totalDiscount']);
        self::assertSame('0.00', $overview['averageDiscount']);
        self::assertSame('0.00', $overview['totalProductAmount']);
        self::assertSame('0.00', $overview['averageProductAmount']);
    }

    public function testCustomersAggregateNetTotalsWithoutCpf(): void
    {
        $result = $this->analytics->customers($this->period());

        self::assertSame(2, $result->total);
        self::assertSame($this->customerA->getId(), (string) $result->rows[0]['customer_id']);
        self::assertSame(2, (int) $result->rows[0]['purchase_count']);
        self::assertSame('150.50', (string) $result->rows[0]['total_purchase_amount']);
        self::assertSame('75.25', (string) $result->rows[0]['average_purchase_amount']);
        self::assertSame($this->customerB->getId(), (string) $result->rows[1]['customer_id']);
        self::assertSame(1, (int) $result->rows[1]['purchase_count']);
        self::assertSame('20.00', (string) $result->rows[1]['total_purchase_amount']);
        self::assertArrayNotHasKey('cpf', $result->rows[0]);
        self::assertArrayNotHasKey('email', $result->rows[0]);
    }

    public function testProductsUseDistinctPurchasesAndRepeatedItems(): void
    {
        $result = $this->analytics->products($this->period());

        self::assertSame(2, $result->total);
        self::assertSame($this->productX->getId(), (string) $result->rows[0]['product_id']);
        self::assertSame(3, (int) $result->rows[0]['purchase_count']);
        self::assertSame(5, (int) $result->rows[0]['total_quantity']);
        self::assertSame('130.50', (string) $result->rows[0]['total_purchase_amount']);
        self::assertSame('43.50', (string) $result->rows[0]['average_purchase_amount']);
        self::assertSame($this->productY->getId(), (string) $result->rows[1]['product_id']);
        self::assertSame(1, (int) $result->rows[1]['purchase_count']);
        self::assertSame(1, (int) $result->rows[1]['total_quantity']);
        self::assertSame('50.00', (string) $result->rows[1]['total_purchase_amount']);
        self::assertSame('50.00', (string) $result->rows[1]['average_purchase_amount']);
    }

    public function testCustomersAndProductsPagination(): void
    {
        $page1 = $this->analytics->customers($this->query([
            'dateFrom' => '2026-03-10',
            'dateTo' => '2026-03-12',
            'page' => '1',
            'limit' => '1',
        ]));
        $page2 = $this->analytics->customers($this->query([
            'dateFrom' => '2026-03-10',
            'dateTo' => '2026-03-12',
            'page' => '2',
            'limit' => '1',
        ]));

        self::assertSame(2, $page1->total);
        self::assertSame(2, $page1->totalPages());
        self::assertCount(1, $page1->rows);
        self::assertSame($this->customerA->getId(), (string) $page1->rows[0]['customer_id']);
        self::assertSame($this->customerB->getId(), (string) $page2->rows[0]['customer_id']);
    }

    public function testDateFilterUsesSaoPauloInclusiveEnd(): void
    {
        $edgeIn = $this->purchase($this->prefix.'-IN', $this->customerB, '1.00', '0.00', '2026-03-11 02:59:00');
        $edgeOut = $this->purchase($this->prefix.'-OUT', $this->customerB, '1.00', '0.00', '2026-03-11 03:00:00');
        $edgeIn->addItem($this->productY, 1, '1.00');
        $edgeOut->addItem($this->productY, 1, '1.00');
        $this->entityManager()->persist($edgeIn);
        $this->entityManager()->persist($edgeOut);
        $this->entityManager()->flush();

        $overview = $this->analytics->overview($this->query([
            'dateFrom' => '2026-03-10',
            'dateTo' => '2026-03-10',
        ]));

        self::assertSame(2, $overview['purchaseCount']);
        self::assertSame('101.00', $overview['totalPurchaseAmount']);
    }

    public function testTimelineGroupsBySaoPauloDay(): void
    {
        $rows = $this->analytics->timeline($this->period());
        $days = array_map(static function (array $row): string {
            $day = $row['day'];
            if ($day instanceof \DateTimeInterface) {
                return $day->format('Y-m-d');
            }

            return substr((string) $day, 0, 10);
        }, $rows);

        self::assertSame(['2026-03-10', '2026-03-11', '2026-03-12'], $days);
        self::assertSame(1, (int) $rows[0]['purchase_count']);
        self::assertSame('100.00', (string) $rows[0]['total_amount']);
        self::assertSame('10.00', (string) $rows[0]['total_discount']);
    }

    public function testTimelineDefaultsToLastThirtySaoPauloDays(): void
    {
        $recent = $this->purchase($this->prefix.'-RECENT', $this->customerB, '7.00', '1.00', (new \DateTimeImmutable('-2 days', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        $old = $this->purchase($this->prefix.'-OLD', $this->customerB, '9.00', '0.00', (new \DateTimeImmutable('-40 days', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        $recent->addItem($this->productY, 1, '7.00');
        $old->addItem($this->productY, 1, '9.00');
        $this->entityManager()->persist($recent);
        $this->entityManager()->persist($old);
        $this->entityManager()->flush();

        $query = ListPurchasesQuery::fromAnalyticsRequest(new Request(), false);
        $query->applyDefaultTimelineWindow();
        $rows = $this->analytics->timeline($query);
        $amounts = array_map(static fn (array $row): string => (string) $row['total_amount'], $rows);

        self::assertContains('7.00', $amounts);
        self::assertNotContains('9.00', $amounts);
    }

    /**
     * @param array<string, string> $params
     */
    private function query(array $params): ListPurchasesQuery
    {
        return ListPurchasesQuery::fromAnalyticsRequest(new Request($params), true);
    }

    private function period(): ListPurchasesQuery
    {
        return $this->query([
            'dateFrom' => '2026-03-10',
            'dateTo' => '2026-03-12',
        ]);
    }

    private function purchase(string $reference, Customer $customer, string $amount, string $discount, string $purchasedAtUtc): Purchase
    {
        return new Purchase(
            $reference,
            $customer,
            $amount,
            $discount,
            new \DateTimeImmutable($purchasedAtUtc, new \DateTimeZone('UTC')),
            'api',
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Purchase;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Application\FindPurchases;
use App\Purchase\Entity\Purchase;
use App\Purchase\Http\ListPurchasesQuery;
use App\Tests\Persistence\DatabaseTestCase;
use App\Tests\Support\CpfFactory;
use Symfony\Component\HttpFoundation\Request;

final class FindPurchasesTest extends DatabaseTestCase
{
    private string $prefix;
    private string $sharedCpf;
    private FindPurchases $findPurchases;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prefix = 'Q4-'.bin2hex(random_bytes(4));
        $this->sharedCpf = CpfFactory::valid(random_int(100000000, 999999998));
        $service = static::getContainer()->get(FindPurchases::class);
        self::assertInstanceOf(FindPurchases::class, $service);
        $this->findPurchases = $service;

        $this->persistPurchase($this->prefix.'-A', $this->sharedCpf, 'Ana Query', 'ana.query@example.test', '199.90', '2026-06-01 12:00:00', [1, 2]);
        $this->persistPurchase($this->prefix.'-B', CpfFactory::valid(random_int(100000000, 999999998)), 'Bruno Filter', 'bruno.filter@example.test', '50.00', '2026-06-02 15:00:00', [1]);
        $this->persistPurchase($this->prefix.'-C', $this->sharedCpf, 'Ana Query', 'ana.query@example.test', '80.00', '2026-06-03 18:00:00', [3]);
        $this->persistPurchase($this->prefix.'-%', CpfFactory::valid(random_int(100000000, 999999998)), 'Joao 50% Promo', 'joao.percent@example.test', '10.00', '2026-05-01 10:00:00', [1]);
    }

    public function testListReturnsPurchasesWithoutDuplicatingMultiItemRows(): void
    {
        $result = $this->findPurchases->list($this->query(['referenceCode' => $this->prefix.'-A']));

        self::assertSame(1, $result->total);
        self::assertCount(1, $result->rows);
        self::assertSame('3', (string) $result->rows[0]['total_quantity']);
        self::assertSame('199.90', (string) $result->rows[0]['amount']);
    }

    public function testFilterByExactReference(): void
    {
        $result = $this->findPurchases->list($this->query(['referenceCode' => $this->prefix.'-B']));
        self::assertSame(1, $result->total);
        self::assertSame($this->prefix.'-B', $result->rows[0]['reference_code']);
    }

    public function testFilterByPartialCustomerNameIsCaseInsensitive(): void
    {
        $result = $this->findPurchases->list($this->query(['customerName' => 'ana q']));
        self::assertGreaterThanOrEqual(2, $result->total);
        foreach ($result->rows as $row) {
            if (str_starts_with((string) $row['reference_code'], $this->prefix)) {
                self::assertSame('Ana Query', $row['customer_name']);
            }
        }
    }

    public function testFilterByPartialCustomerEmailIsCaseInsensitive(): void
    {
        $result = $this->findPurchases->list($this->query(['customerEmail' => 'BRUNO.FILTER']));
        $refs = array_column($result->rows, 'reference_code');
        self::assertContains($this->prefix.'-B', $refs);
    }

    public function testFilterByNormalizedCpf(): void
    {
        $masked = substr($this->sharedCpf, 0, 3).'.'.substr($this->sharedCpf, 3, 3).'.'.substr($this->sharedCpf, 6, 3).'-'.substr($this->sharedCpf, 9, 2);
        $result = $this->findPurchases->list($this->query(['customerCpf' => $masked]));
        $refs = array_values(array_filter(array_column($result->rows, 'reference_code'), fn ($ref) => str_starts_with((string) $ref, $this->prefix)));
        sort($refs);
        self::assertSame([$this->prefix.'-A', $this->prefix.'-C'], $refs);
    }

    public function testFilterByAmountInterval(): void
    {
        $result = $this->findPurchases->list($this->query([
            'customerName' => 'Query',
            'amountMin' => '80.00',
            'amountMax' => '199.90',
        ]));
        $refs = array_column($result->rows, 'reference_code');
        self::assertContains($this->prefix.'-A', $refs);
        self::assertContains($this->prefix.'-C', $refs);
        self::assertNotContains($this->prefix.'-B', $refs);
    }

    public function testDateFiltersUseSaoPauloCivilDayExclusiveEnd(): void
    {
        $this->persistPurchase($this->prefix.'-EDGE-IN', CpfFactory::valid(random_int(100000000, 999999998)), 'Edge In', 'edge.in@example.test', '1.00', '2026-06-02 02:59:00', [1]);
        $this->persistPurchase($this->prefix.'-EDGE-OUT', CpfFactory::valid(random_int(100000000, 999999998)), 'Edge Out', 'edge.out@example.test', '1.00', '2026-06-02 03:00:00', [1]);

        $result = $this->findPurchases->list($this->query([
            'dateFrom' => '2026-06-01',
            'dateTo' => '2026-06-01',
        ]));
        $refs = array_column($result->rows, 'reference_code');
        self::assertContains($this->prefix.'-A', $refs);
        self::assertContains($this->prefix.'-EDGE-IN', $refs);
        self::assertNotContains($this->prefix.'-EDGE-OUT', $refs);
        self::assertNotContains($this->prefix.'-B', $refs);
    }

    public function testCombinedFilters(): void
    {
        $result = $this->findPurchases->list($this->query([
            'customerCpf' => $this->sharedCpf,
            'amountMin' => '100.00',
            'dateFrom' => '2026-06-01',
            'dateTo' => '2026-06-01',
        ]));
        self::assertSame(1, $result->total);
        self::assertSame($this->prefix.'-A', $result->rows[0]['reference_code']);
    }

    public function testLikeMetacharactersAreEscaped(): void
    {
        $percent = $this->findPurchases->list($this->query(['customerName' => '50%']));
        self::assertContains($this->prefix.'-%', array_column($percent->rows, 'reference_code'));

        $wildcard = $this->findPurchases->list($this->query(['customerName' => '%']));
        $refs = array_column($wildcard->rows, 'reference_code');
        self::assertContains($this->prefix.'-%', $refs);
        self::assertNotContains($this->prefix.'-A', $refs);
    }

    public function testPaginationAndDefaultSort(): void
    {
        $page1 = $this->findPurchases->list($this->query(['customerName' => 'Query', 'page' => '1', 'limit' => '1']));
        $page2 = $this->findPurchases->list($this->query(['customerName' => 'Query', 'page' => '2', 'limit' => '1']));

        self::assertSame(2, $page1->total);
        self::assertSame(2, $page1->totalPages());
        self::assertSame($this->prefix.'-C', $page1->rows[0]['reference_code']);
        self::assertSame($this->prefix.'-A', $page2->rows[0]['reference_code']);
    }

    public function testSortByAmountAscending(): void
    {
        $result = $this->findPurchases->list($this->query([
            'customerName' => 'Query',
            'sort' => 'amount:asc',
        ]));
        self::assertSame(['80.00', '199.90'], array_map(strval(...), array_column($result->rows, 'amount')));
    }

    public function testEmptyResult(): void
    {
        $result = $this->findPurchases->list($this->query(['referenceCode' => $this->prefix.'-NONE']));
        self::assertSame(0, $result->total);
        self::assertSame([], $result->rows);
        self::assertSame(0, $result->totalPages());
    }

    public function testFindReturnsItemsSnapshot(): void
    {
        $listed = $this->findPurchases->list($this->query(['referenceCode' => $this->prefix.'-A']));
        $purchase = $this->findPurchases->find((string) $listed->rows[0]['id']);
        self::assertInstanceOf(Purchase::class, $purchase);
        self::assertCount(2, $purchase->getItems());
        self::assertSame('Item 0 '.$this->prefix.'-A', $purchase->getItems()[0]->getProductName());
    }

    public function testFindUnknownIdReturnsNull(): void
    {
        self::assertNull($this->findPurchases->find('999999999'));
    }

    /**
     * @param array<string, string> $params
     */
    private function query(array $params): ListPurchasesQuery
    {
        return ListPurchasesQuery::fromRequest(new Request($params));
    }

    /**
     * @param list<int> $quantities
     */
    private function persistPurchase(
        string $reference,
        string $cpf,
        string $name,
        string $email,
        string $amount,
        string $purchasedAtUtc,
        array $quantities,
    ): void {
        $customer = $this->entityManager()->getRepository(Customer::class)->findOneBy(['cpf' => $cpf]);
        if (!$customer instanceof Customer) {
            $customer = new Customer($name, $email, $cpf);
            $this->entityManager()->persist($customer);
        }

        $purchase = new Purchase(
            $reference,
            $customer,
            $amount,
            '0.00',
            new \DateTimeImmutable($purchasedAtUtc, new \DateTimeZone('UTC')),
            'api',
            null,
        );

        foreach ($quantities as $index => $quantity) {
            $productName = 'Item '.$index.' '.$reference;
            $product = new Product($productName);
            $this->entityManager()->persist($product);
            $purchase->addItem($product, $quantity, '10.00', $productName);
        }

        $this->entityManager()->persist($purchase);
        $this->entityManager()->flush();
    }
}

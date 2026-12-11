<?php

declare(strict_types=1);

namespace App\Purchase\Application;

use App\Purchase\Http\ListPurchasesQuery;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

final class FindAnalytics
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return array<string, int|string>
     */
    public function overview(ListPurchasesQuery $query): array
    {
        $purchaseRow = $this->purchaseAggregates($query);
        $itemRow = $this->itemAggregates($query);

        $purchaseCount = (int) ($purchaseRow['purchase_count'] ?? 0);
        $totalQuantity = (int) ($itemRow['total_quantity'] ?? 0);

        return [
            'purchaseCount' => $purchaseCount,
            'totalPurchaseAmount' => $this->money($purchaseRow['total_amount'] ?? null),
            'averagePurchaseAmount' => $this->money($purchaseRow['average_amount'] ?? null),
            'totalDiscount' => $this->money($purchaseRow['total_discount'] ?? null),
            'averageDiscount' => $this->money($purchaseRow['average_discount'] ?? null),
            'totalProductAmount' => $this->money($itemRow['total_product_amount'] ?? null),
            'averageProductAmount' => $this->money($itemRow['average_product_amount'] ?? null),
            'totalQuantity' => $totalQuantity,
            'customerCount' => (int) ($purchaseRow['customer_count'] ?? 0),
        ];
    }

    public function customers(ListPurchasesQuery $query): PurchaseListResult
    {
        $countBuilder = $this->connection()->createQueryBuilder()
            ->select('COUNT(*)')
            ->from('('.$this->customerSelect($query)->getSQL().')', 'grouped');
        $this->bindDateParameters($countBuilder, $query);
        $total = (int) $countBuilder->fetchOne();

        $listBuilder = $this->customerSelect($query)
            ->orderBy('total_purchase_amount', 'DESC')
            ->addOrderBy('customer_id', 'DESC')
            ->setMaxResults($query->limit())
            ->setFirstResult(($query->page() - 1) * $query->limit());
        $this->bindDateParameters($listBuilder, $query);

        return new PurchaseListResult(array_values($listBuilder->fetchAllAssociative()), $total, $query->page(), $query->limit());
    }

    public function products(ListPurchasesQuery $query): PurchaseListResult
    {
        $countBuilder = $this->connection()->createQueryBuilder()
            ->select('COUNT(*)')
            ->from('('.$this->productSelect($query)->getSQL().')', 'grouped');
        $this->bindDateParameters($countBuilder, $query);
        $total = (int) $countBuilder->fetchOne();

        $listBuilder = $this->productSelect($query)
            ->orderBy('total_purchase_amount', 'DESC')
            ->addOrderBy('product_id', 'DESC')
            ->setMaxResults($query->limit())
            ->setFirstResult(($query->page() - 1) * $query->limit());
        $this->bindDateParameters($listBuilder, $query);

        return new PurchaseListResult(array_values($listBuilder->fetchAllAssociative()), $total, $query->page(), $query->limit());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function timeline(ListPurchasesQuery $query): array
    {
        $builder = $this->connection()->createQueryBuilder()
            ->select(
                "(p.purchased_at AT TIME ZONE 'America/Sao_Paulo')::date AS day",
                'COUNT(*) AS purchase_count',
                'ROUND(COALESCE(SUM(p.amount), 0), 2) AS total_amount',
                'ROUND(COALESCE(SUM(p.discount), 0), 2) AS total_discount',
            )
            ->from('purchases', 'p')
            ->groupBy('day')
            ->orderBy('day', 'ASC');
        $this->applyDateFilters($builder, $query);
        $this->bindDateParameters($builder, $query);

        return array_values($builder->fetchAllAssociative());
    }

    /**
     * @return array<string, mixed>
     */
    private function purchaseAggregates(ListPurchasesQuery $query): array
    {
        $builder = $this->connection()->createQueryBuilder()
            ->select(
                'COUNT(*) AS purchase_count',
                'COUNT(DISTINCT p.customer_id) AS customer_count',
                'ROUND(COALESCE(SUM(p.amount), 0), 2) AS total_amount',
                'ROUND(COALESCE(SUM(p.discount), 0), 2) AS total_discount',
                'CASE WHEN COUNT(*) = 0 THEN 0 ELSE ROUND(SUM(p.amount) / COUNT(*), 2) END AS average_amount',
                'CASE WHEN COUNT(*) = 0 THEN 0 ELSE ROUND(SUM(p.discount) / COUNT(*), 2) END AS average_discount',
            )
            ->from('purchases', 'p');
        $this->applyDateFilters($builder, $query);
        $this->bindDateParameters($builder, $query);
        $row = $builder->fetchAssociative();

        return false === $row ? [] : $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function itemAggregates(ListPurchasesQuery $query): array
    {
        $builder = $this->connection()->createQueryBuilder()
            ->select(
                'COALESCE(SUM(i.quantity), 0) AS total_quantity',
                'ROUND(COALESCE(SUM(i.quantity * i.unit_price), 0), 2) AS total_product_amount',
                'CASE WHEN COALESCE(SUM(i.quantity), 0) = 0 THEN 0 ELSE ROUND(SUM(i.quantity * i.unit_price) / SUM(i.quantity), 2) END AS average_product_amount',
            )
            ->from('purchase_items', 'i')
            ->innerJoin('i', 'purchases', 'p', 'p.id = i.purchase_id');
        $this->applyDateFilters($builder, $query);
        $this->bindDateParameters($builder, $query);
        $row = $builder->fetchAssociative();

        return false === $row ? [] : $row;
    }

    private function customerSelect(ListPurchasesQuery $query): QueryBuilder
    {
        $builder = $this->connection()->createQueryBuilder()
            ->select(
                'c.id AS customer_id',
                'c.name AS customer_name',
                'COUNT(*) AS purchase_count',
                'ROUND(SUM(p.amount), 2) AS total_purchase_amount',
                'ROUND(SUM(p.amount) / COUNT(*), 2) AS average_purchase_amount',
            )
            ->from('purchases', 'p')
            ->innerJoin('p', 'customers', 'c', 'c.id = p.customer_id')
            ->groupBy('c.id')
            ->addGroupBy('c.name');
        $this->applyDateFilters($builder, $query);

        return $builder;
    }

    private function productSelect(ListPurchasesQuery $query): QueryBuilder
    {
        $builder = $this->connection()->createQueryBuilder()
            ->select(
                'pr.id AS product_id',
                'pr.name AS product_name',
                'COUNT(DISTINCT i.purchase_id) AS purchase_count',
                'COALESCE(SUM(i.quantity), 0) AS total_quantity',
                'ROUND(SUM(i.quantity * i.unit_price), 2) AS total_purchase_amount',
                'ROUND(SUM(i.quantity * i.unit_price) / COUNT(DISTINCT i.purchase_id), 2) AS average_purchase_amount',
            )
            ->from('purchase_items', 'i')
            ->innerJoin('i', 'purchases', 'p', 'p.id = i.purchase_id')
            ->innerJoin('i', 'products', 'pr', 'pr.id = i.product_id')
            ->groupBy('pr.id')
            ->addGroupBy('pr.name');
        $this->applyDateFilters($builder, $query);

        return $builder;
    }

    private function applyDateFilters(QueryBuilder $builder, ListPurchasesQuery $query): void
    {
        if (null !== $query->dateFromUtc()) {
            $builder->andWhere('p.purchased_at >= :dateFrom');
        }

        if (null !== $query->dateToUtcExclusive()) {
            $builder->andWhere('p.purchased_at < :dateTo');
        }
    }

    private function bindDateParameters(QueryBuilder $builder, ListPurchasesQuery $query): void
    {
        $dateFrom = $query->dateFromUtc();
        if (null !== $dateFrom) {
            $builder->setParameter('dateFrom', $dateFrom, Types::DATETIMETZ_IMMUTABLE);
        }

        $dateTo = $query->dateToUtcExclusive();
        if (null !== $dateTo) {
            $builder->setParameter('dateTo', $dateTo, Types::DATETIMETZ_IMMUTABLE);
        }
    }

    private function money(mixed $value): string
    {
        if (null === $value || '' === $value) {
            return '0.00';
        }

        $normalized = (string) $value;
        if (1 !== preg_match('/^-?(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/', $normalized) && 1 !== preg_match('/^-?\d+(?:\.\d+)?$/', $normalized)) {
            return '0.00';
        }

        // @phpstan-ignore-next-line argument.type
        return bcadd($normalized, '0', 2);
    }

    private function connection(): \Doctrine\DBAL\Connection
    {
        return $this->entityManager->getConnection();
    }
}

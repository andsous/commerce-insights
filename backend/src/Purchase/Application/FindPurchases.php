<?php

declare(strict_types=1);

namespace App\Purchase\Application;

use App\Purchase\Entity\Purchase;
use App\Purchase\Http\ListPurchasesQuery;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

final class FindPurchases
{
    private const SORT_COLUMNS = [
        'purchasedAt' => 'p.purchased_at',
        'amount' => 'p.amount',
        'id' => 'p.id',
        'referenceCode' => 'p.reference_code',
    ];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function list(ListPurchasesQuery $query): PurchaseListResult
    {
        $parameters = $this->parameters($query);
        $types = $this->parameterTypes($query);

        $countBuilder = $this->baseQuery();
        $this->applyFilters($countBuilder, $query);
        $total = (int) $countBuilder
            ->select('COUNT(p.id)')
            ->setParameters($parameters, $types)
            ->fetchOne();

        [$sortField, $sortDirection] = $query->sortClause();
        $listBuilder = $this->baseQuery()
            ->select(
                'p.id',
                'p.reference_code',
                'p.amount',
                'p.discount',
                'p.purchased_at',
                'p.source',
                'c.id AS customer_id',
                'c.name AS customer_name',
                'c.email AS customer_email',
                'c.cpf AS customer_cpf',
                'COALESCE(SUM(i.quantity), 0) AS total_quantity',
            )
            ->leftJoin('p', 'purchase_items', 'i', 'i.purchase_id = p.id')
            ->groupBy('p.id')
            ->addGroupBy('c.id');
        $this->applyFilters($listBuilder, $query);

        $rows = $listBuilder
            ->orderBy(self::SORT_COLUMNS[$sortField], $sortDirection)
            ->addOrderBy('p.id', 'id' === $sortField ? $sortDirection : 'DESC')
            ->setMaxResults($query->limit())
            ->setFirstResult(($query->page() - 1) * $query->limit())
            ->setParameters($parameters, $types)
            ->fetchAllAssociative();

        return new PurchaseListResult(array_values($rows), $total, $query->page(), $query->limit());
    }

    public function find(string $id): ?Purchase
    {
        $purchase = $this->entityManager->createQueryBuilder()
            ->select('p', 'c', 'i')
            ->from(Purchase::class, 'p')
            ->innerJoin('p.customer', 'c')
            ->leftJoin('p.items', 'i')
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $purchase instanceof Purchase ? $purchase : null;
    }

    private function baseQuery(): QueryBuilder
    {
        return $this->entityManager->getConnection()->createQueryBuilder()
            ->from('purchases', 'p')
            ->innerJoin('p', 'customers', 'c', 'c.id = p.customer_id');
    }

    private function applyFilters(QueryBuilder $builder, ListPurchasesQuery $query): void
    {
        if (\is_string($query->referenceCode) && '' !== $query->referenceCode) {
            $builder->andWhere('p.reference_code = :referenceCode');
        }

        if (\is_string($query->customerName) && '' !== $query->customerName) {
            $builder->andWhere("LOWER(c.name) LIKE LOWER(:customerName) ESCAPE E'\\\\'");
        }

        if (\is_string($query->customerEmail) && '' !== $query->customerEmail) {
            $builder->andWhere("LOWER(c.email) LIKE LOWER(:customerEmail) ESCAPE E'\\\\'");
        }

        if (null !== $query->normalizedCpf()) {
            $builder->andWhere('c.cpf = :customerCpf');
        }

        if (null !== $query->dateFromUtc()) {
            $builder->andWhere('p.purchased_at >= :dateFrom');
        }

        if (null !== $query->dateToUtcExclusive()) {
            $builder->andWhere('p.purchased_at < :dateTo');
        }

        if (\is_string($query->amountMin) && '' !== $query->amountMin) {
            $builder->andWhere('p.amount >= :amountMin');
        }

        if (\is_string($query->amountMax) && '' !== $query->amountMax) {
            $builder->andWhere('p.amount <= :amountMax');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function parameters(ListPurchasesQuery $query): array
    {
        $parameters = [];

        if (\is_string($query->referenceCode) && '' !== $query->referenceCode) {
            $parameters['referenceCode'] = $query->referenceCode;
        }

        if (\is_string($query->customerName) && '' !== $query->customerName) {
            $parameters['customerName'] = '%'.$this->escapeLike($query->customerName).'%';
        }

        if (\is_string($query->customerEmail) && '' !== $query->customerEmail) {
            $parameters['customerEmail'] = '%'.$this->escapeLike($query->customerEmail).'%';
        }

        $cpf = $query->normalizedCpf();
        if (null !== $cpf) {
            $parameters['customerCpf'] = $cpf;
        }

        $dateFrom = $query->dateFromUtc();
        if (null !== $dateFrom) {
            $parameters['dateFrom'] = $dateFrom;
        }

        $dateTo = $query->dateToUtcExclusive();
        if (null !== $dateTo) {
            $parameters['dateTo'] = $dateTo;
        }

        if (\is_string($query->amountMin) && '' !== $query->amountMin) {
            $parameters['amountMin'] = $query->amountMin;
        }

        if (\is_string($query->amountMax) && '' !== $query->amountMax) {
            $parameters['amountMax'] = $query->amountMax;
        }

        return $parameters;
    }

    /**
     * @return array<string, string>
     */
    private function parameterTypes(ListPurchasesQuery $query): array
    {
        $types = [];

        if (null !== $query->dateFromUtc()) {
            $types['dateFrom'] = Types::DATETIMETZ_IMMUTABLE;
        }

        if (null !== $query->dateToUtcExclusive()) {
            $types['dateTo'] = Types::DATETIMETZ_IMMUTABLE;
        }

        if (\is_string($query->amountMin) && '' !== $query->amountMin) {
            $types['amountMin'] = Types::DECIMAL;
        }

        if (\is_string($query->amountMax) && '' !== $query->amountMax) {
            $types['amountMax'] = Types::DECIMAL;
        }

        return $types;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}

<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Purchase\Application\PurchaseListResult;

final class AnalyticsResponse
{
    /**
     * @return array{data: list<array<string, mixed>>, pagination: array{page: int, limit: int, total: int, totalPages: int}}
     */
    public static function customers(PurchaseListResult $result): array
    {
        $data = [];

        foreach ($result->rows as $row) {
            $data[] = [
                'customerId' => (string) $row['customer_id'],
                'customerName' => (string) $row['customer_name'],
                'purchaseCount' => (int) $row['purchase_count'],
                'totalPurchaseAmount' => self::money($row['total_purchase_amount'] ?? null),
                'averagePurchaseAmount' => self::money($row['average_purchase_amount'] ?? null),
            ];
        }

        return [
            'data' => $data,
            'pagination' => [
                'page' => $result->page,
                'limit' => $result->limit,
                'total' => $result->total,
                'totalPages' => $result->totalPages(),
            ],
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, pagination: array{page: int, limit: int, total: int, totalPages: int}}
     */
    public static function products(PurchaseListResult $result): array
    {
        $data = [];

        foreach ($result->rows as $row) {
            $data[] = [
                'productId' => (string) $row['product_id'],
                'productName' => (string) $row['product_name'],
                'purchaseCount' => (int) $row['purchase_count'],
                'totalQuantity' => (int) $row['total_quantity'],
                'totalPurchaseAmount' => self::money($row['total_purchase_amount'] ?? null),
                'averagePurchaseAmount' => self::money($row['average_purchase_amount'] ?? null),
            ];
        }

        return [
            'data' => $data,
            'pagination' => [
                'page' => $result->page,
                'limit' => $result->limit,
                'total' => $result->total,
                'totalPages' => $result->totalPages(),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{data: list<array<string, mixed>>}
     */
    public static function timeline(array $rows): array
    {
        $data = [];

        foreach ($rows as $row) {
            $day = $row['day'];
            if ($day instanceof \DateTimeInterface) {
                $date = $day->format('Y-m-d');
            } else {
                $date = substr((string) $day, 0, 10);
            }

            $data[] = [
                'date' => $date,
                'purchaseCount' => (int) $row['purchase_count'],
                'totalPurchaseAmount' => self::money($row['total_amount'] ?? null),
                'totalDiscount' => self::money($row['total_discount'] ?? null),
            ];
        }

        return ['data' => $data];
    }

    private static function money(mixed $value): string
    {
        if (null === $value || '' === $value) {
            return '0.00';
        }

        // @phpstan-ignore-next-line argument.type
        return bcadd((string) $value, '0', 2);
    }
}

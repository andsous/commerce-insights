<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Purchase\Application\PurchaseListResult;
use App\Purchase\Entity\Purchase;

final class PurchaseReadResponse
{
    /**
     * @return array{data: list<array<string, mixed>>, pagination: array{page: int, limit: int, total: int, totalPages: int}}
     */
    public static function collection(PurchaseListResult $result): array
    {
        $data = [];

        foreach ($result->rows as $row) {
            $purchasedAt = $row['purchased_at'];
            if (!$purchasedAt instanceof \DateTimeInterface) {
                $purchasedAt = new \DateTimeImmutable((string) $purchasedAt, new \DateTimeZone('UTC'));
            }

            $data[] = [
                'id' => (string) $row['id'],
                'referenceCode' => (string) $row['reference_code'],
                'customer' => [
                    'id' => (string) $row['customer_id'],
                    'name' => (string) $row['customer_name'],
                    'email' => (string) $row['customer_email'],
                    'cpf' => CpfMask::mask((string) $row['customer_cpf']),
                ],
                'amount' => (string) $row['amount'],
                'discount' => (string) $row['discount'],
                'purchasedAt' => \DateTimeImmutable::createFromInterface($purchasedAt)
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->format(\DateTimeInterface::ATOM),
                'totalQuantity' => (int) $row['total_quantity'],
                'source' => (string) $row['source'],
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
     * @return array<string, mixed>
     */
    public static function detail(Purchase $purchase): array
    {
        $customer = $purchase->getCustomer();
        $items = [];

        foreach ($purchase->getItems() as $item) {
            $items[] = [
                'productName' => $item->getProductName(),
                'quantity' => $item->getQuantity(),
                'unitPrice' => $item->getUnitPrice(),
            ];
        }

        return [
            'id' => $purchase->getId(),
            'referenceCode' => $purchase->getReferenceCode(),
            'amount' => $purchase->getAmount(),
            'discount' => $purchase->getDiscount(),
            'purchasedAt' => $purchase->getPurchasedAt()
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format(\DateTimeInterface::ATOM),
            'notes' => $purchase->getNotes(),
            'source' => $purchase->getSource(),
            'customer' => [
                'id' => $customer->getId(),
                'name' => $customer->getName(),
                'email' => $customer->getEmail(),
                'cpf' => CpfMask::mask($customer->getCpf()),
            ],
            'items' => $items,
        ];
    }
}

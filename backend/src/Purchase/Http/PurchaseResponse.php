<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Purchase\Entity\Purchase;

final class PurchaseResponse
{
    /**
     * @return array<string, mixed>
     */
    public static function fromPurchase(Purchase $purchase): array
    {
        $customer = $purchase->getCustomer();
        $items = [];

        foreach ($purchase->getItems() as $item) {
            $items[] = [
                'product_name' => $item->getProductName(),
                'quantity' => $item->getQuantity(),
                'unit_price' => $item->getUnitPrice(),
            ];
        }

        return [
            'id' => $purchase->getId(),
            'reference' => $purchase->getReferenceCode(),
            'amount' => $purchase->getAmount(),
            'discount' => $purchase->getDiscount(),
            'purchased_at' => $purchase->getPurchasedAt()
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format(\DateTimeInterface::ATOM),
            'notes' => $purchase->getNotes(),
            'source' => $purchase->getSource(),
            'customer' => [
                'id' => $customer->getId(),
                'name' => $customer->getName(),
                'email' => $customer->getEmail(),
                'cpf' => $customer->getCpf(),
            ],
            'items' => $items,
        ];
    }
}

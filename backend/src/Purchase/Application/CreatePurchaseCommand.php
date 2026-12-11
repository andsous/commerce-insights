<?php

declare(strict_types=1);

namespace App\Purchase\Application;

final readonly class CreatePurchaseCommand
{
    /**
     * @param list<PurchaseItemCommand> $items
     */
    public function __construct(
        public string $reference,
        public string $amount,
        public string $discount,
        public \DateTimeImmutable $purchasedAt,
        public string $customerName,
        public string $customerEmail,
        public string $customerCpf,
        public array $items,
        public ?string $notes,
        public string $source = 'api',
    ) {
    }
}

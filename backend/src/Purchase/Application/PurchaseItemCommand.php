<?php

declare(strict_types=1);

namespace App\Purchase\Application;

final readonly class PurchaseItemCommand
{
    public function __construct(
        public string $name,
        public int $quantity,
        public string $unitPrice,
    ) {
    }
}

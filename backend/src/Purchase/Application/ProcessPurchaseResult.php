<?php

declare(strict_types=1);

namespace App\Purchase\Application;

use App\Purchase\Entity\Purchase;

final readonly class ProcessPurchaseResult
{
    public function __construct(
        public Purchase $purchase,
        public bool $created,
    ) {
    }
}

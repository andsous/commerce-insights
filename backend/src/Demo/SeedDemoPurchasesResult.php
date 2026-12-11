<?php

declare(strict_types=1);

namespace App\Demo;

final readonly class SeedDemoPurchasesResult
{
    public function __construct(
        public int $created,
        public int $skipped,
    ) {
    }
}

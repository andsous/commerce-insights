<?php

declare(strict_types=1);

namespace App\Purchase\Application;

final readonly class PurchaseListResult
{
    /**
     * @param list<array<string, mixed>> $rows
     */
    public function __construct(
        public array $rows,
        public int $total,
        public int $page,
        public int $limit,
    ) {
    }

    public function totalPages(): int
    {
        if (0 === $this->total) {
            return 0;
        }

        return (int) ceil($this->total / $this->limit);
    }
}

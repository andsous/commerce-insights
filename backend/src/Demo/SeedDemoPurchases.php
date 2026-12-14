<?php

declare(strict_types=1);

namespace App\Demo;

use App\Purchase\Application\ProcessPurchase;

final class SeedDemoPurchases
{
    public function __construct(private readonly ProcessPurchase $processPurchase)
    {
    }

    public function __invoke(\DateTimeImmutable $asOf): SeedDemoPurchasesResult
    {
        $created = 0;
        $skipped = 0;

        foreach (DemoPurchaseFactory::commands($asOf) as $command) {
            $result = ($this->processPurchase)($command);

            if ($result->created) {
                ++$created;
            } else {
                ++$skipped;
            }
        }

        return new SeedDemoPurchasesResult($created, $skipped);
    }
}

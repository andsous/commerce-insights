<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\Routing\Attribute\Route;

#[When('test')]
final class TestInternalErrorController
{
    #[Route('/api/v1/_test/internal-error', name: 'api_test_internal_error', methods: ['GET'])]
    public function __invoke(): never
    {
        throw new \RuntimeException('internal-path /var/www/html APP_SECRET=must-not-leak DATABASE_URL=postgresql://');
    }
}

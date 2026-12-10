<?php

declare(strict_types=1);

namespace App\Tests\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class DatabaseTestCase extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager()->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager()->getConnection();

        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        if ($this->entityManager()->isOpen()) {
            $this->entityManager()->close();
        }

        parent::tearDown();
        self::ensureKernelShutdown();
    }

    protected function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Demo;

use App\Command\SeedDemoPurchasesCommand;
use App\Demo\SeedDemoPurchases;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedDemoPurchasesCommandTest extends KernelTestCase
{
    public function testRejectsNonDevelopmentEnvironments(): void
    {
        self::bootKernel();
        $seed = static::getContainer()->get(SeedDemoPurchases::class);
        self::assertInstanceOf(SeedDemoPurchases::class, $seed);

        foreach (['test', 'prod'] as $environment) {
            $tester = new CommandTester(new SeedDemoPurchasesCommand($seed, $environment));
            $status = $tester->execute([]);

            self::assertSame(Command::FAILURE, $status);
            self::assertStringContainsString('ambiente de desenvolvimento', $tester->getDisplay());
        }
    }

    public function testRejectsInvalidReferenceDate(): void
    {
        self::bootKernel();
        $seed = static::getContainer()->get(SeedDemoPurchases::class);
        self::assertInstanceOf(SeedDemoPurchases::class, $seed);

        $tester = new CommandTester(new SeedDemoPurchasesCommand($seed, 'dev'));
        $status = $tester->execute(['--as-of' => '11-12-2026']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('YYYY-MM-DD', $tester->getDisplay());
    }
}

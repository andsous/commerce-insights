<?php

declare(strict_types=1);

namespace App\Tests\Purchase;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\ProcessPurchase;
use App\Purchase\Application\PurchaseItemCommand;
use App\Purchase\Entity\Purchase;
use App\Tests\Support\CpfFactory;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProcessPurchaseIntegrityTest extends KernelTestCase
{
    public function testFailureRollsBackCustomerProductAndPurchase(): void
    {
        self::bootKernel();
        $cpf = CpfFactory::valid(random_int(100000000, 999999998));
        $productName = 'Rollback '.bin2hex(random_bytes(4));
        $reference = 'REF-ROLLBACK-'.bin2hex(random_bytes(4));

        try {
            $this->processPurchase()(new CreatePurchaseCommand(
                $reference,
                '10.00',
                '0.00',
                new \DateTimeImmutable('2026-01-15T14:30:00Z'),
                'Cliente Rollback',
                'rollback@example.test',
                $cpf,
                [new PurchaseItemCommand($productName, 0, '10.00')],
                null,
            ));
            self::fail('Quantity zero must be rejected by the database.');
        } catch (\Throwable) {
        }

        $entityManager = $this->entityManager();
        self::assertSame(0, $entityManager->getRepository(Purchase::class)->count(['referenceCode' => $reference]));
        self::assertSame(0, $entityManager->getRepository(Customer::class)->count(['cpf' => $cpf]));
        self::assertSame(0, $entityManager->getRepository(Product::class)->count(['normalizedName' => Product::normalizeName($productName)]));
    }

    public function testConcurrentSameReferenceUsesIndependentConnections(): void
    {
        self::bootKernel();
        $params = $this->entityManager()->getConnection()->getParams();
        $connectionA = DriverManager::getConnection($params);
        $connectionB = DriverManager::getConnection($params);
        $pidA = $connectionA->fetchOne('SELECT pg_backend_pid()');
        $pidB = $connectionB->fetchOne('SELECT pg_backend_pid()');
        $connectionA->close();
        $connectionB->close();
        self::assertNotSame($pidA, $pidB);

        $reference = 'REF-RACE-'.bin2hex(random_bytes(6));
        $cpfA = CpfFactory::valid(random_int(100000000, 999999998));
        $cpfB = CpfFactory::valid(random_int(100000000, 999999998));
        $outputs = $this->runWorkers([
            $this->workerPayload($reference, $cpfA, 'Produto A '.$reference, '50.00', 'primeiro'),
            $this->workerPayload($reference, $cpfB, 'Produto B '.$reference, '99.00', 'segundo'),
        ]);

        $createdCount = \count(array_filter(array_column($outputs, 'created')));
        self::assertLessThanOrEqual(1, $createdCount);
        self::assertSame(1, $this->entityManager()->getRepository(Purchase::class)->count(['referenceCode' => $reference]));
        $purchase = $this->entityManager()->getRepository(Purchase::class)->findOneBy(['referenceCode' => $reference]);
        self::assertInstanceOf(Purchase::class, $purchase);
        self::assertContains($purchase->getAmount(), ['50.00', '99.00']);
        self::assertContains($purchase->getNotes(), ['primeiro', 'segundo']);
        self::assertCount(1, $purchase->getItems());
        self::assertSame(1, $this->entityManager()->getRepository(Customer::class)->count(['cpf' => $purchase->getCustomer()->getCpf()]));
        self::assertSame(0, $this->entityManager()->getRepository(Customer::class)->count([
            'cpf' => $purchase->getCustomer()->getCpf() === $cpfA ? $cpfB : $cpfA,
        ]));
    }

    private function processPurchase(): ProcessPurchase
    {
        $service = static::getContainer()->get(ProcessPurchase::class);
        self::assertInstanceOf(ProcessPurchase::class, $service);

        return $service;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    /**
     * @param list<array<string, mixed>> $payloads
     *
     * @return list<array<string, mixed>>
     */
    private function runWorkers(array $payloads): array
    {
        $processes = [];
        $files = [];

        foreach ($payloads as $payload) {
            $file = tempnam(sys_get_temp_dir(), 'ppw');
            self::assertIsString($file);
            file_put_contents($file, json_encode($payload, \JSON_THROW_ON_ERROR));
            $files[] = $file;
            $pipes = [];
            $process = proc_open(
                [\PHP_BINARY, \dirname(__DIR__).'/Support/concurrent-purchase-worker.php', $file],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                \dirname(__DIR__, 2),
            );
            self::assertIsResource($process);
            $processes[] = ['process' => $process, 'pipes' => $pipes];
        }

        $outputs = [];

        foreach ($processes as $index => $running) {
            $stdout = stream_get_contents($running['pipes'][1]);
            stream_get_contents($running['pipes'][2]);
            fclose($running['pipes'][1]);
            fclose($running['pipes'][2]);
            $exitCode = proc_close($running['process']);
            unlink($files[$index]);
            self::assertSame(0, $exitCode);
            self::assertIsString($stdout);
            $decoded = json_decode($stdout, true, 512, \JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            $outputs[] = $decoded;
        }

        return $outputs;
    }

    /**
     * @return array<string, mixed>
     */
    private function workerPayload(string $reference, string $cpf, string $productName, string $amount, string $notes): array
    {
        return [
            'reference' => $reference,
            'amount' => $amount,
            'discount' => '0.00',
            'purchasedAt' => '2026-01-15T14:30:00Z',
            'customerName' => 'Cliente '.$cpf,
            'customerEmail' => $cpf.'@example.test',
            'customerCpf' => $cpf,
            'productName' => $productName,
            'quantity' => 1,
            'unitPrice' => $amount,
            'notes' => $notes,
        ];
    }
}

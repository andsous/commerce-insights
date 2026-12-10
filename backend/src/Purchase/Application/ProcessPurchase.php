<?php

declare(strict_types=1);

namespace App\Purchase\Application;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use App\Purchase\Entity\Purchase;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

final class ProcessPurchase
{
    private const SOURCE_API = 'api';
    private const MAX_ATTEMPTS = 3;

    public function __construct(private readonly ManagerRegistry $doctrine)
    {
    }

    public function __invoke(CreatePurchaseCommand $command): ProcessPurchaseResult
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; ++$attempt) {
            $entityManager = $this->entityManager();
            $existing = $this->findByReference($entityManager, $command->reference);

            if (null !== $existing) {
                return new ProcessPurchaseResult($existing, false);
            }

            try {
                $entityManager->beginTransaction();
                $purchase = $this->persistNew($entityManager, $command);
                $entityManager->flush();
                $entityManager->commit();

                return new ProcessPurchaseResult($purchase, true);
            } catch (UniqueConstraintViolationException) {
                $this->abortAttempt($entityManager);
            } catch (\Throwable $exception) {
                $this->abortAttempt($entityManager);

                throw $exception;
            }
        }

        $existing = $this->findByReference($this->entityManager(), $command->reference);

        if (null !== $existing) {
            return new ProcessPurchaseResult($existing, false);
        }

        throw new \RuntimeException('Unable to persist purchase after concurrent writes.');
    }

    private function persistNew(EntityManagerInterface $entityManager, CreatePurchaseCommand $command): Purchase
    {
        $customer = $this->findOrCreateCustomer($entityManager, $command);
        $purchase = new Purchase(
            $command->reference,
            $customer,
            $this->normalizeMoney($command->amount),
            $this->normalizeMoney($command->discount),
            $command->purchasedAt,
            self::SOURCE_API,
            $command->notes,
        );

        foreach ($command->items as $item) {
            $product = $this->findOrCreateProduct($entityManager, $item->name);
            $purchase->addItem(
                $product,
                $item->quantity,
                $this->normalizeMoney($item->unitPrice),
                $item->name,
            );
        }

        $entityManager->persist($purchase);

        return $purchase;
    }

    private function findOrCreateCustomer(EntityManagerInterface $entityManager, CreatePurchaseCommand $command): Customer
    {
        $cpf = Customer::normalizeCpf($command->customerCpf);
        $existing = $entityManager->getRepository(Customer::class)->findOneBy(['cpf' => $cpf]);

        if (null !== $existing) {
            return $existing;
        }

        $customer = new Customer($command->customerName, $command->customerEmail, $cpf);
        $entityManager->persist($customer);

        return $customer;
    }

    private function findOrCreateProduct(EntityManagerInterface $entityManager, string $name): Product
    {
        $normalizedName = Product::normalizeName($name);
        $existing = $entityManager->getRepository(Product::class)->findOneBy(['normalizedName' => $normalizedName]);

        if (null !== $existing) {
            return $existing;
        }

        $product = new Product($name);
        $entityManager->persist($product);

        return $product;
    }

    private function findByReference(EntityManagerInterface $entityManager, string $reference): ?Purchase
    {
        return $entityManager->getRepository(Purchase::class)->findOneBy(['referenceCode' => $reference]);
    }

    private function abortAttempt(EntityManagerInterface $entityManager): void
    {
        if ($entityManager->getConnection()->isTransactionActive()) {
            $entityManager->rollback();
        }

        $this->doctrine->resetManager();
    }

    private function entityManager(): EntityManagerInterface
    {
        $manager = $this->doctrine->getManager();

        if (!$manager instanceof EntityManagerInterface) {
            throw new \RuntimeException('Expected Doctrine ORM entity manager.');
        }

        return $manager;
    }

    private function normalizeMoney(string $value): string
    {
        if (1 !== preg_match('/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/', $value)) {
            throw new \InvalidArgumentException('Monetary value must be a non-negative decimal string.');
        }

        // @phpstan-ignore argument.type (regex guarantees a decimal numeric-string)
        return bcadd($value, '0', 2);
    }
}

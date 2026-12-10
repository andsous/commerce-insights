<?php

declare(strict_types=1);

namespace App\Customer\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'customers')]
#[ORM\UniqueConstraint(name: 'uniq_customers_cpf', columns: ['cpf'])]
#[ORM\Index(name: 'idx_customers_email', columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
class Customer
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::BIGINT)]
    private ?string $id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 255)]
    private string $email;

    #[ORM\Column(length: 11)]
    private string $cpf;

    #[ORM\Column(name: 'created_at', type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $name, string $email, string $cpf)
    {
        $this->name = trim($name);
        $this->email = self::normalizeEmail($email);
        $this->cpf = self::normalizeCpf($cpf);

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getCpf(): string
    {
        return $this->cpf;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public static function normalizeCpf(string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', $cpf) ?? '';

        if (11 !== \strlen($digits)) {
            throw new \InvalidArgumentException('CPF must contain 11 digits.');
        }

        return $digits;
    }

    public static function isValidCpf(string $cpf): bool
    {
        $digits = preg_replace('/\D+/', '', $cpf) ?? '';

        if (11 !== \strlen($digits) || 1 === preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }

        for ($length = 9; $length < 11; ++$length) {
            $sum = 0;

            for ($index = 0; $index < $length; ++$index) {
                $sum += (int) $digits[$index] * (($length + 1) - $index);
            }

            $expected = ((10 * $sum) % 11) % 10;

            if ((int) $digits[$length] !== $expected) {
                return false;
            }
        }

        return true;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}

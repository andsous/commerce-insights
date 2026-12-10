<?php

declare(strict_types=1);

namespace App\Purchase\Entity;

use App\Customer\Entity\Customer;
use App\Product\Entity\Product;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'purchases')]
#[ORM\UniqueConstraint(name: 'uniq_purchases_reference_code', columns: ['reference_code'])]
#[ORM\Index(name: 'idx_purchases_purchased_at', columns: ['purchased_at'])]
#[ORM\Index(name: 'idx_purchases_amount', columns: ['amount'])]
#[ORM\Index(name: 'idx_purchases_customer_id', columns: ['customer_id'])]
#[ORM\HasLifecycleCallbacks]
class Purchase
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::BIGINT)]
    private ?string $id = null;

    #[ORM\Column(name: 'reference_code', length: 64)]
    private string $referenceCode;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'fk_purchases_customer')]
    private Customer $customer;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2)]
    private string $amount;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2)]
    private string $discount;

    #[ORM\Column(name: 'purchased_at', type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $purchasedAt;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes;

    #[ORM\Column(length: 32)]
    private string $source;

    #[ORM\Column(name: 'created_at', type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, PurchaseItem>
     */
    #[ORM\OneToMany(targetEntity: PurchaseItem::class, mappedBy: 'purchase', cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct(
        string $referenceCode,
        Customer $customer,
        string $amount,
        string $discount,
        \DateTimeImmutable $purchasedAt,
        string $source,
        ?string $notes = null,
    ) {
        $this->referenceCode = $referenceCode;
        $this->customer = $customer;
        $this->amount = $amount;
        $this->discount = $discount;
        $this->purchasedAt = $purchasedAt;
        $this->source = $source;
        $this->notes = $notes;
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function addItem(Product $product, int $quantity, string $unitPrice, ?string $productName = null): void
    {
        $snapshot = $productName ?? $product->getName();
        $this->items->add(new PurchaseItem($this, $product, $snapshot, $quantity, $unitPrice));
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getReferenceCode(): string
    {
        return $this->referenceCode;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function getDiscount(): string
    {
        return $this->discount;
    }

    public function getPurchasedAt(): \DateTimeImmutable
    {
        return $this->purchasedAt;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return list<PurchaseItem>
     */
    public function getItems(): array
    {
        return $this->items->getValues();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}

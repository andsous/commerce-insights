<?php

declare(strict_types=1);

namespace App\Purchase\Entity;

use App\Product\Entity\Product;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'purchase_items')]
#[ORM\Index(name: 'idx_purchase_items_purchase_id', columns: ['purchase_id'])]
#[ORM\Index(name: 'idx_purchase_items_product_id', columns: ['product_id'])]
class PurchaseItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::BIGINT)]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Purchase::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'purchase_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'fk_purchase_items_purchase')]
    private Purchase $purchase;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'fk_purchase_items_product')]
    private Product $product;

    #[ORM\Column(name: 'product_name', length: 255)]
    private string $productName;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column(name: 'unit_price', type: Types::DECIMAL, precision: 14, scale: 2)]
    private string $unitPrice;

    public function __construct(
        Purchase $purchase,
        Product $product,
        string $productName,
        int $quantity,
        string $unitPrice,
    ) {
        $this->purchase = $purchase;
        $this->product = $product;
        $this->productName = $productName;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getPurchase(): Purchase
    {
        return $this->purchase;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): string
    {
        return $this->unitPrice;
    }
}

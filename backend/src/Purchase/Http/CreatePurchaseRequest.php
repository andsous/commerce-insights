<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\PurchaseItemCommand;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class CreatePurchaseRequest
{
    /**
     * @param list<PurchaseItemPayload>|mixed $items
     */
    public function __construct(
        #[Assert\NotBlank(message: 'A referência é obrigatória.')]
        #[Assert\Type(type: 'string', message: 'A referência deve ser um texto.')]
        #[Assert\Length(max: 64, maxMessage: 'A referência deve ter no máximo {{ limit }} caracteres.')]
        public mixed $reference,
        #[Assert\NotBlank(message: 'O valor da compra deve ser informado como texto decimal.')]
        #[Assert\Type(type: 'string', message: 'O valor da compra deve ser informado como texto decimal.')]
        #[Assert\Regex(
            pattern: '/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/',
            message: 'O valor da compra deve ser um decimal não negativo com até duas casas.',
        )]
        public mixed $amount,
        #[Assert\NotBlank(message: 'O desconto deve ser informado como texto decimal.')]
        #[Assert\Type(type: 'string', message: 'O desconto deve ser informado como texto decimal.')]
        #[Assert\Regex(
            pattern: '/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/',
            message: 'O desconto deve ser um decimal não negativo com até duas casas.',
        )]
        public mixed $discount,
        #[Assert\NotBlank(message: 'A data da compra é obrigatória.')]
        #[Assert\Type(type: 'string', message: 'A data da compra deve ser um texto ISO-8601.')]
        public mixed $purchasedAt,
        #[Assert\NotNull(message: 'Os dados do cliente são obrigatórios.')]
        #[Assert\Type(type: CustomerPayload::class, message: 'Os dados do cliente são inválidos.')]
        #[Assert\Valid]
        public mixed $customer,
        #[Assert\Type(type: 'array', message: 'Os itens devem ser uma lista.')]
        #[Assert\Count(min: 1, minMessage: 'A compra deve conter ao menos um item.')]
        #[Assert\All([new Assert\Type(type: PurchaseItemPayload::class)])]
        #[Assert\Valid]
        public mixed $items,
        #[Assert\Type(type: 'string', message: 'As observações devem ser um texto.')]
        public mixed $notes = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $customer = $data['customer'] ?? null;
        $items = $data['items'] ?? null;
        $payloads = [];

        if (\is_array($items)) {
            foreach ($items as $item) {
                $payloads[] = \is_array($item) ? PurchaseItemPayload::fromArray($item) : $item;
            }
        }

        return new self(
            $data['reference'] ?? null,
            $data['amount'] ?? null,
            $data['discount'] ?? null,
            $data['purchased_at'] ?? null,
            \is_array($customer) ? CustomerPayload::fromArray($customer) : $customer,
            \is_array($items) ? $payloads : $items,
            $data['notes'] ?? null,
        );
    }

    public function toCommand(): CreatePurchaseCommand
    {
        if (
            !\is_string($this->reference)
            || !\is_string($this->amount)
            || !\is_string($this->discount)
            || !\is_string($this->purchasedAt)
            || !$this->customer instanceof CustomerPayload
            || !\is_array($this->items)
            || !\is_string($this->customer->name)
            || !\is_string($this->customer->email)
            || !\is_string($this->customer->cpf)
        ) {
            throw new \LogicException('Validated purchase request has unexpected types.');
        }

        $purchasedAt = new \DateTimeImmutable($this->purchasedAt);
        $itemCommands = [];

        foreach ($this->items as $item) {
            if (!$item instanceof PurchaseItemPayload || !\is_string($item->name) || !\is_int($item->quantity) || !\is_string($item->unitPrice)) {
                throw new \LogicException('Validated purchase item has unexpected types.');
            }

            $itemCommands[] = new PurchaseItemCommand($item->name, $item->quantity, $item->unitPrice);
        }

        $notes = null;

        if (\is_string($this->notes)) {
            $trimmed = trim($this->notes);
            $notes = '' === $trimmed ? null : $this->notes;
        }

        return new CreatePurchaseCommand(
            $this->reference,
            $this->amount,
            $this->discount,
            $purchasedAt->setTimezone(new \DateTimeZone('UTC')),
            $this->customer->name,
            $this->customer->email,
            $this->customer->cpf,
            $itemCommands,
            $notes,
        );
    }

    #[Assert\Callback]
    public function validatePurchasedAt(ExecutionContextInterface $context): void
    {
        if (!\is_string($this->purchasedAt) || '' === trim($this->purchasedAt)) {
            return;
        }

        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $this->purchasedAt)) {
            $context->buildViolation('A data da compra deve estar em ISO-8601 UTC.')
                ->atPath('purchasedAt')
                ->addViolation();

            return;
        }

        try {
            new \DateTimeImmutable($this->purchasedAt);
        } catch (\Exception) {
            $context->buildViolation('A data da compra é inválida.')
                ->atPath('purchasedAt')
                ->addViolation();
        }
    }
}

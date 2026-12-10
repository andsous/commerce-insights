<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use Symfony\Component\Validator\Constraints as Assert;

final class PurchaseItemPayload
{
    public function __construct(
        #[Assert\NotBlank(message: 'O nome do produto é obrigatório.')]
        #[Assert\Type(type: 'string', message: 'O nome do produto deve ser um texto.')]
        #[Assert\Length(max: 255, maxMessage: 'O nome do produto deve ter no máximo {{ limit }} caracteres.')]
        public mixed $name,
        #[Assert\NotNull(message: 'A quantidade do item é obrigatória.')]
        #[Assert\Type(type: 'integer', message: 'A quantidade do item deve ser um número inteiro.')]
        #[Assert\Positive(message: 'A quantidade do item deve ser maior que zero.')]
        public mixed $quantity,
        #[Assert\NotBlank(message: 'O preço unitário deve ser informado como texto decimal.')]
        #[Assert\Type(type: 'string', message: 'O preço unitário deve ser informado como texto decimal.')]
        #[Assert\Regex(
            pattern: '/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/',
            message: 'O preço unitário deve ser um decimal não negativo com até duas casas.',
        )]
        public mixed $unitPrice,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'] ?? null,
            $data['quantity'] ?? null,
            $data['unit_price'] ?? null,
        );
    }
}

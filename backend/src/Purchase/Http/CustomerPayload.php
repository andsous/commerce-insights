<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Customer\Entity\Customer;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class CustomerPayload
{
    public function __construct(
        #[Assert\NotBlank(message: 'O nome do cliente é obrigatório.')]
        #[Assert\Type(type: 'string', message: 'O nome do cliente deve ser um texto.')]
        #[Assert\Length(max: 255, maxMessage: 'O nome do cliente deve ter no máximo {{ limit }} caracteres.')]
        public mixed $name,
        #[Assert\NotBlank(message: 'O e-mail do cliente é obrigatório.')]
        #[Assert\Type(type: 'string', message: 'O e-mail do cliente deve ser um texto.')]
        #[Assert\Email(message: 'O e-mail do cliente é inválido.')]
        #[Assert\Length(max: 255, maxMessage: 'O e-mail do cliente deve ter no máximo {{ limit }} caracteres.')]
        public mixed $email,
        #[Assert\NotBlank(message: 'O CPF do cliente é obrigatório.')]
        #[Assert\Type(type: 'string', message: 'O CPF do cliente deve ser um texto.')]
        public mixed $cpf,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'] ?? null,
            $data['email'] ?? null,
            $data['cpf'] ?? null,
        );
    }

    #[Assert\Callback]
    public function validateCpf(ExecutionContextInterface $context): void
    {
        if (!\is_string($this->cpf) || '' === trim($this->cpf)) {
            return;
        }

        if (!Customer::isValidCpf($this->cpf)) {
            $context->buildViolation('O CPF do cliente é inválido.')
                ->atPath('cpf')
                ->addViolation();
        }
    }
}

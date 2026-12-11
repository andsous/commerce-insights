<?php

declare(strict_types=1);

namespace App\Purchase\Http;

use App\Customer\Entity\Customer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ListPurchasesQuery
{
    public const DEFAULT_PAGE = 1;
    public const DEFAULT_LIMIT = 20;
    public const MAX_LIMIT = 100;

    private const MONEY_PATTERN = '/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/';
    private const SORT_FIELDS = ['purchasedAt', 'amount', 'id', 'referenceCode'];

    public function __construct(
        public mixed $referenceCode = null,
        public mixed $customerName = null,
        public mixed $customerEmail = null,
        public mixed $customerCpf = null,
        public mixed $dateFrom = null,
        public mixed $dateTo = null,
        public mixed $amountMin = null,
        public mixed $amountMax = null,
        public mixed $page = self::DEFAULT_PAGE,
        public mixed $limit = self::DEFAULT_LIMIT,
        public mixed $sort = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $query = $request->query->all();

        return new self(
            $query['referenceCode'] ?? null,
            $query['customerName'] ?? null,
            $query['customerEmail'] ?? null,
            $query['customerCpf'] ?? null,
            $query['dateFrom'] ?? null,
            $query['dateTo'] ?? null,
            $query['amountMin'] ?? null,
            $query['amountMax'] ?? null,
            \array_key_exists('page', $query) ? $query['page'] : self::DEFAULT_PAGE,
            \array_key_exists('limit', $query) ? $query['limit'] : self::DEFAULT_LIMIT,
            $query['sort'] ?? null,
        );
    }

    public static function fromAnalyticsRequest(Request $request, bool $paginate = true): self
    {
        $query = $request->query->all();
        $filtered = [
            'dateFrom' => $query['dateFrom'] ?? null,
            'dateTo' => $query['dateTo'] ?? null,
        ];

        if ($paginate) {
            if (\array_key_exists('page', $query)) {
                $filtered['page'] = $query['page'];
            }
            if (\array_key_exists('limit', $query)) {
                $filtered['limit'] = $query['limit'];
            }
        }

        return self::fromRequest(new Request($filtered));
    }

    public function applyDefaultTimelineWindow(): void
    {
        $hasFrom = \is_string($this->dateFrom) && '' !== $this->dateFrom;
        $hasTo = \is_string($this->dateTo) && '' !== $this->dateTo;

        if ($hasFrom || $hasTo) {
            return;
        }

        $today = new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo'));
        $this->dateFrom = $today->modify('-29 days')->format('Y-m-d');
        $this->dateTo = $today->format('Y-m-d');
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $this->assertOptionalString($context, $this->referenceCode, 'referenceCode', 'A referência deve ser um texto.', 64);
        $this->assertOptionalString($context, $this->customerName, 'customerName', 'O nome do cliente deve ser um texto.', 255);
        $this->assertOptionalString($context, $this->customerEmail, 'customerEmail', 'O e-mail do cliente deve ser um texto.', 255);

        if (null !== $this->customerCpf && '' !== $this->customerCpf) {
            if (!\is_string($this->customerCpf)) {
                $context->buildViolation('O CPF deve ser um texto.')->atPath('customerCpf')->addViolation();
            } elseif (!Customer::isValidCpf($this->customerCpf)) {
                $context->buildViolation('O CPF do cliente é inválido.')->atPath('customerCpf')->addViolation();
            }
        }

        $this->assertMoney($context, $this->amountMin, 'amountMin', 'O valor mínimo');
        $this->assertMoney($context, $this->amountMax, 'amountMax', 'O valor máximo');

        if (\is_string($this->amountMin) && \is_string($this->amountMax) && 1 === preg_match(self::MONEY_PATTERN, $this->amountMin) && 1 === preg_match(self::MONEY_PATTERN, $this->amountMax)) {
            // @phpstan-ignore-next-line argument.type
            if (1 === bccomp($this->amountMin, $this->amountMax, 2)) {
                $context->buildViolation('O valor mínimo não pode ser maior que o valor máximo.')->atPath('amountMin')->addViolation();
            }
        }

        $from = $this->parseBoundary($context, $this->dateFrom, 'dateFrom', false);
        $to = $this->parseBoundary($context, $this->dateTo, 'dateTo', true);

        if ($from instanceof \DateTimeImmutable && $to instanceof \DateTimeImmutable && $from >= $to) {
            $context->buildViolation('A data inicial deve ser anterior à data final.')->atPath('dateFrom')->addViolation();
        }

        if (!$this->isPositiveInt($this->page)) {
            $context->buildViolation('A página deve ser um inteiro maior ou igual a 1.')->atPath('page')->addViolation();
        }

        if (!$this->isPositiveInt($this->limit) || (int) $this->limit > self::MAX_LIMIT) {
            $context->buildViolation('O limite deve ser um inteiro entre 1 e 100.')->atPath('limit')->addViolation();
        }

        if (null !== $this->sort && '' !== $this->sort) {
            if (!\is_string($this->sort) || null === $this->parsedSort()) {
                $context->buildViolation('A ordenação informada não é permitida.')->atPath('sort')->addViolation();
            }
        }
    }

    public function page(): int
    {
        return (int) $this->page;
    }

    public function limit(): int
    {
        return (int) $this->limit;
    }

    public function normalizedCpf(): ?string
    {
        if (!\is_string($this->customerCpf) || '' === $this->customerCpf) {
            return null;
        }

        return Customer::normalizeCpf($this->customerCpf);
    }

    public function dateFromUtc(): ?\DateTimeImmutable
    {
        return $this->boundaryToUtc($this->dateFrom, false);
    }

    public function dateToUtcExclusive(): ?\DateTimeImmutable
    {
        return $this->boundaryToUtc($this->dateTo, true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function sortClause(): array
    {
        return $this->parsedSort() ?? ['purchasedAt', 'DESC'];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function parsedSort(): ?array
    {
        if (!\is_string($this->sort) || '' === $this->sort) {
            return null;
        }

        $field = $this->sort;
        $direction = 'DESC';

        if (str_starts_with($field, '-')) {
            $field = substr($field, 1);
            $direction = 'DESC';
        } elseif (str_contains($field, ':')) {
            [$field, $rawDirection] = explode(':', $field, 2);
            $direction = strtoupper($rawDirection);
        }

        if (!\in_array($field, self::SORT_FIELDS, true) || !\in_array($direction, ['ASC', 'DESC'], true)) {
            return null;
        }

        return [$field, $direction];
    }

    private function assertOptionalString(ExecutionContextInterface $context, mixed $value, string $path, string $message, int $maxLength): void
    {
        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            $context->buildViolation($message)->atPath($path)->addViolation();

            return;
        }

        if (mb_strlen($value) > $maxLength) {
            $context->buildViolation($message)->atPath($path)->addViolation();
        }
    }

    private function assertMoney(ExecutionContextInterface $context, mixed $value, string $path, string $label): void
    {
        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value) || 1 !== preg_match(self::MONEY_PATTERN, $value)) {
            $context->buildViolation($label.' deve ser um decimal não negativo informado como texto.')->atPath($path)->addViolation();
        }
    }

    private function isPositiveInt(mixed $value): bool
    {
        if (\is_int($value)) {
            return $value >= 1;
        }

        return \is_string($value) && 1 === preg_match('/^[1-9]\d*$/', $value);
    }

    private function parseBoundary(ExecutionContextInterface $context, mixed $value, string $path, bool $endOfDay): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_string($value)) {
            $context->buildViolation('A data deve ser um texto.')->atPath($path)->addViolation();

            return null;
        }

        $parsed = $this->boundaryToUtc($value, $endOfDay);

        if (!$parsed instanceof \DateTimeImmutable) {
            $context->buildViolation('A data é inválida.')->atPath($path)->addViolation();
        }

        return $parsed;
    }

    private function boundaryToUtc(mixed $value, bool $exclusiveEnd): ?\DateTimeImmutable
    {
        if (!\is_string($value) || '' === $value) {
            return null;
        }

        $saoPaulo = new \DateTimeZone('America/Sao_Paulo');

        if (1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $saoPaulo);
            if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $value) {
                return null;
            }

            if ($exclusiveEnd) {
                $date = $date->modify('+1 day');
            }

            return $date->setTimezone(new \DateTimeZone('UTC'));
        }

        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $value)) {
            return null;
        }

        try {
            return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone('UTC'));
        } catch (\Exception) {
            return null;
        }
    }
}

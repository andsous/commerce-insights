<?php

declare(strict_types=1);

namespace App\WooCommerce;

use App\Customer\Entity\Customer;
use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\PurchaseItemCommand;

final class WooCommerceOrderMapper
{
    private const MONEY_PATTERN = '/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/';

    /**
     * @param array<string, mixed> $payload
     */
    public function map(array $payload): CreatePurchaseCommand
    {
        $orderId = $payload['id'] ?? null;
        if (!\is_int($orderId) && !(\is_string($orderId) && 1 === preg_match('/^[1-9]\d*$/', $orderId))) {
            throw new InvalidWooCommercePayload('O identificador do pedido é inválido.');
        }

        $currency = $payload['currency'] ?? null;
        if ('BRL' !== $currency) {
            throw new InvalidWooCommercePayload('Somente pedidos em BRL são aceitos.');
        }

        $amount = $this->requireMoney($payload['total'] ?? null, 'O valor total do pedido é inválido.');
        $discount = $this->requireMoney($payload['discount_total'] ?? '0.00', 'O desconto do pedido é inválido.');
        $purchasedAt = $this->parsePurchasedAt($payload['date_created_gmt'] ?? null);
        $billing = $payload['billing'] ?? null;
        if (!\is_array($billing)) {
            throw new InvalidWooCommercePayload('Os dados de cobrança do pedido são inválidos.');
        }

        $firstName = \is_string($billing['first_name'] ?? null) ? trim($billing['first_name']) : '';
        $lastName = \is_string($billing['last_name'] ?? null) ? trim($billing['last_name']) : '';
        $name = trim($firstName.' '.$lastName);
        if ('' === $name) {
            throw new InvalidWooCommercePayload('O nome do cliente é obrigatório.');
        }

        $email = $billing['email'] ?? null;
        if (!\is_string($email) || '' === trim($email) || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidWooCommercePayload('O e-mail do cliente é inválido.');
        }

        $cpf = $this->extractCpf($payload);
        if (!Customer::isValidCpf($cpf)) {
            throw new InvalidWooCommercePayload('O CPF do cliente é inválido.');
        }

        $lineItems = $payload['line_items'] ?? null;
        if (!\is_array($lineItems) || [] === $lineItems) {
            throw new InvalidWooCommercePayload('O pedido deve conter ao menos um item.');
        }

        $items = [];
        foreach ($lineItems as $lineItem) {
            if (!\is_array($lineItem)) {
                throw new InvalidWooCommercePayload('Os itens do pedido são inválidos.');
            }
            $items[] = $this->mapItem($lineItem);
        }

        $notes = $payload['customer_note'] ?? null;
        if (\is_string($notes)) {
            $notes = '' === trim($notes) ? null : $notes;
        } else {
            $notes = null;
        }

        return new CreatePurchaseCommand(
            'WC-'.(string) $orderId,
            $amount,
            $discount,
            $purchasedAt,
            $name,
            $email,
            $cpf,
            $items,
            $notes,
            'woocommerce',
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function isEligibleStatus(array $payload): bool
    {
        $status = $payload['status'] ?? null;

        return \is_string($status) && \in_array($status, ['processing', 'completed'], true);
    }

    /**
     * @param array<string, mixed> $lineItem
     */
    private function mapItem(array $lineItem): PurchaseItemCommand
    {
        $name = $lineItem['name'] ?? null;
        if (!\is_string($name) || '' === trim($name)) {
            throw new InvalidWooCommercePayload('O nome do produto é obrigatório.');
        }

        $quantity = $lineItem['quantity'] ?? null;
        if (\is_string($quantity) && 1 === preg_match('/^[1-9]\d*$/', $quantity)) {
            $quantity = (int) $quantity;
        }
        if (!\is_int($quantity) || $quantity < 1) {
            throw new InvalidWooCommercePayload('A quantidade do item deve ser maior que zero.');
        }

        $subtotal = $this->requireMoney($lineItem['subtotal'] ?? null, 'O subtotal do item é inválido.');
        $unitPrice = bcdiv($subtotal, (string) $quantity, 8);
        $twoPlaces = bcadd($unitPrice, '0', 2);
        $recomputed = bcmul($twoPlaces, (string) $quantity, 2);

        // @phpstan-ignore argument.type (regex in requireMoney guarantees a decimal numeric-string)
        if (0 !== bccomp($recomputed, $subtotal, 2)) {
            throw new InvalidWooCommercePayload('O preço unitário bruto não pode ser representado com duas casas sem alterar o subtotal.');
        }

        return new PurchaseItemCommand($name, $quantity, $twoPlaces);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractCpf(array $payload): string
    {
        $meta = $payload['meta_data'] ?? null;
        if (!\is_array($meta)) {
            return '';
        }

        foreach ($meta as $entry) {
            if (!\is_array($entry)) {
                continue;
            }
            if ('_billing_cpf' !== ($entry['key'] ?? null)) {
                continue;
            }
            $value = $entry['value'] ?? '';

            return \is_string($value) || \is_int($value) ? (string) $value : '';
        }

        return '';
    }

    private function parsePurchasedAt(mixed $value): \DateTimeImmutable
    {
        if (!\is_string($value) || '' === trim($value)) {
            throw new InvalidWooCommercePayload('A data do pedido é inválida.');
        }

        try {
            if (1 === preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/', $value)) {
                $date = new \DateTimeImmutable(str_replace(' ', 'T', $value), new \DateTimeZone('UTC'));
            } else {
                $date = new \DateTimeImmutable($value);
            }
        } catch (\Exception) {
            throw new InvalidWooCommercePayload('A data do pedido é inválida.');
        }

        return $date->setTimezone(new \DateTimeZone('UTC'));
    }

    private function requireMoney(mixed $value, string $message): string
    {
        if (\is_int($value)) {
            $value = (string) $value;
        }
        if (!\is_string($value) || 1 !== preg_match(self::MONEY_PATTERN, $value)) {
            throw new InvalidWooCommercePayload($message);
        }

        // @phpstan-ignore argument.type (regex guarantees a decimal numeric-string)
        return bcadd($value, '0', 2);
    }
}

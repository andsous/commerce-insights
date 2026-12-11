<?php

declare(strict_types=1);

namespace App\Demo;

use App\Customer\Entity\Customer;
use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\PurchaseItemCommand;

final class DemoPurchaseFactory
{
    public const PURCHASE_COUNT = 200;
    public const CUSTOMER_COUNT = 40;
    public const PRODUCT_COUNT = 25;
    public const HISTORY_DAYS = 90;
    public const REFERENCE_PREFIX = 'DEMO-';

    /**
     * @return list<CreatePurchaseCommand>
     */
    public static function commands(\DateTimeImmutable $asOf): array
    {
        $origin = $asOf->setTimezone(new \DateTimeZone('America/Sao_Paulo'))->setTime(0, 0, 0);
        $commands = [];

        for ($index = 0; $index < self::PURCHASE_COUNT; ++$index) {
            $commands[] = self::purchase($index, $origin);
        }

        return $commands;
    }

    private static function purchase(int $index, \DateTimeImmutable $origin): CreatePurchaseCommand
    {
        $customer = self::CUSTOMERS[$index % self::CUSTOMER_COUNT];
        $itemCount = 1 + ($index % 3);
        $items = [];
        $gross = '0.00';

        for ($offset = 0; $offset < $itemCount; ++$offset) {
            $product = self::PRODUCTS[($index + $offset * 7) % self::PRODUCT_COUNT];
            $quantity = 1 + (($index + $offset) % 4);
            $items[] = new PurchaseItemCommand($product[0], $quantity, $product[1]);
            $line = bcmul($product[1], (string) $quantity, 2);
            $gross = bcadd($gross, $line, 2);
        }

        $discount = '0.00';

        if (0 === $index % 4) {
            $basisPoints = (string) (500 + (intdiv($index, 4) % 3) * 500);
            $discount = bcdiv(bcmul($gross, $basisPoints, 2), '10000', 2);
        }

        if (1 === bccomp($discount, $gross, 2)) {
            $discount = '0.00';
        }

        $notes = null;

        if (0 === $index % 9) {
            $notes = self::NOTES[$index % \count(self::NOTES)];
        }

        return new CreatePurchaseCommand(
            sprintf('%s%06d', self::REFERENCE_PREFIX, $index + 1),
            bcsub($gross, $discount, 2),
            $discount,
            self::purchasedAt($index, $origin),
            $customer[0],
            $customer[1].'@example.com',
            self::cpf($index % self::CUSTOMER_COUNT),
            $items,
            $notes,
            'api',
        );
    }

    private static function purchasedAt(int $index, \DateTimeImmutable $origin): \DateTimeImmutable
    {
        $bucket = $index % 10;
        $dayOffset = match (true) {
            $bucket < 4 => $index % 14,
            $bucket < 7 => 14 + ($index % 31),
            default => 45 + ($index % 45),
        };

        $hour = 9 + ($index % 10);
        $minute = ($index * 17) % 60;
        $second = ($index * 5) % 60;

        return $origin
            ->modify(sprintf('-%d days', $dayOffset))
            ->setTime($hour, $minute, $second)
            ->setTimezone(new \DateTimeZone('UTC'));
    }

    private static function cpf(int $index): string
    {
        $nine = str_pad((string) (180000000 + $index * 7919), 9, '0', STR_PAD_LEFT);
        $first = self::cpfCheckDigit($nine, 10);
        $second = self::cpfCheckDigit($nine.$first, 11);
        $cpf = $nine.$first.$second;

        if (!Customer::isValidCpf($cpf)) {
            throw new \LogicException('Demo CPF generation produced an invalid document.');
        }

        return $cpf;
    }

    private static function cpfCheckDigit(string $digits, int $weightStart): string
    {
        $sum = 0;
        $length = \strlen($digits);

        for ($position = 0; $position < $length; ++$position) {
            $sum += (int) $digits[$position] * ($weightStart - $position);
        }

        return (string) (((10 * $sum) % 11) % 10);
    }

    /**
     * @var list<array{0: string, 1: string}>
     */
    private const CUSTOMERS = [
        ['Ana Souza', 'ana.souza'],
        ['Bruno Costa', 'bruno.costa'],
        ['Carla Mendes', 'carla.mendes'],
        ['Diego Almeida', 'diego.almeida'],
        ['Elisa Martins', 'elisa.martins'],
        ['Fábio Nunes', 'fabio.nunes'],
        ['Gabriela Rocha', 'gabriela.rocha'],
        ['Henrique Dias', 'henrique.dias'],
        ['Isabela Freitas', 'isabela.freitas'],
        ['João Barros', 'joao.barros'],
        ['Karina Lopes', 'karina.lopes'],
        ['Lucas Teixeira', 'lucas.teixeira'],
        ['Marina Azevedo', 'marina.azevedo'],
        ['Nicolas Pires', 'nicolas.pires'],
        ['Olivia Castro', 'olivia.castro'],
        ['Paulo Henrique', 'paulo.henrique'],
        ['Queila Ramos', 'queila.ramos'],
        ['Rafael Pinto', 'rafael.pinto'],
        ['Sofia Cardoso', 'sofia.cardoso'],
        ['Tiago Moreira', 'tiago.moreira'],
        ['Úrsula Vieira', 'ursula.vieira'],
        ['Vitor Campos', 'vitor.campos'],
        ['Wanda Ferreira', 'wanda.ferreira'],
        ['Xavier Moura', 'xavier.moura'],
        ['Yasmin Duarte', 'yasmin.duarte'],
        ['Zeca Antunes', 'zeca.antunes'],
        ['Beatriz Sampaio', 'beatriz.sampaio'],
        ['Caio Farias', 'caio.farias'],
        ['Daniela Prado', 'daniela.prado'],
        ['Eduardo Lemos', 'eduardo.lemos'],
        ['Fernanda Brito', 'fernanda.brito'],
        ['Gustavo Tavares', 'gustavo.tavares'],
        ['Helena Correia', 'helena.correia'],
        ['Igor Batista', 'igor.batista'],
        ['Júlia Peixoto', 'julia.peixoto'],
        ['Leandro Cunha', 'leandro.cunha'],
        ['Melissa Andrade', 'melissa.andrade'],
        ['Nathan Silveira', 'nathan.silveira'],
        ['Otávio Rezende', 'otavio.rezende'],
        ['Patrícia Gomes', 'patricia.gomes'],
    ];

    /**
     * @var list<array{0: string, 1: string}>
     */
    private const PRODUCTS = [
        ['Caderno universitário 200 folhas', '24.90'],
        ['Caneta esferográfica azul', '3.50'],
        ['Mochila executiva 20L', '189.00'],
        ['Camiseta algodão básica', '49.90'],
        ['Garrafa térmica 750ml', '79.90'],
        ['Fone de ouvido intra-auricular', '59.00'],
        ['Mouse sem fio', '89.90'],
        ['Teclado compacto', '129.00'],
        ['Agenda 2026', '34.90'],
        ['Kit de marcadores permanentes', '22.50'],
        ['Cafeteira elétrica 15 xícaras', '219.90'],
        ['Pacote de café torrado 500g', '32.80'],
        ['Caneca cerâmica 300ml', '39.90'],
        ['Caderno de desenho A4', '27.00'],
        ['Estojo escolar triplo', '45.50'],
        ['Luminária de mesa LED', '99.00'],
        ['Pendrive 64GB', '69.90'],
        ['Carregador USB-C 30W', '119.00'],
        ['Cadeira de escritório ergonômica', '899.00'],
        ['Suporte para notebook', '149.90'],
        ['Papel sulfite A4 500 folhas', '28.90'],
        ['Grampeador metálico', '41.00'],
        ['Fita adesiva transparente', '8.90'],
        ['Organizador de mesa', '64.50'],
        ['Livro de gestão comercial', '78.00'],
    ];

    /**
     * @var list<string>
     */
    private const NOTES = [
        'Cliente solicitou nota simplificada.',
        'Entrega combinada para o período da tarde.',
        'Pedido recorrente do contrato interno.',
        'Incluir brinde de papelaria na próxima compra.',
        'Pagamento antecipado registrado no caixa.',
    ];
}

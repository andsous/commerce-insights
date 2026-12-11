<?php

declare(strict_types=1);

namespace App\Command;

use App\Demo\SeedDemoPurchases;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:demo:seed',
    description: 'Gera compras demonstrativas para avaliação do Commerce Insights.',
)]
final class SeedDemoPurchasesCommand extends Command
{
    public function __construct(
        private readonly SeedDemoPurchases $seedDemoPurchases,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'as-of',
            null,
            InputOption::VALUE_REQUIRED,
            'Data de referência (YYYY-MM-DD) no fuso America/Sao_Paulo.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ('dev' !== $this->environment) {
            $io->error('Este comando só pode ser executado no ambiente de desenvolvimento.');

            return Command::FAILURE;
        }

        try {
            $asOf = $this->resolveAsOf($input->getOption('as-of'));
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $result = ($this->seedDemoPurchases)($asOf);

        $io->success(sprintf(
            'Compras demonstrativas processadas. Criadas: %d. Já existentes: %d.',
            $result->created,
            $result->skipped,
        ));

        return Command::SUCCESS;
    }

    private function resolveAsOf(mixed $value): \DateTimeImmutable
    {
        $timezone = new \DateTimeZone('America/Sao_Paulo');

        if (null === $value || '' === $value) {
            return new \DateTimeImmutable('today', $timezone);
        }

        if (!\is_string($value) || 1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new \InvalidArgumentException('Informe a data de referência no formato YYYY-MM-DD.');
        }

        $asOf = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value.' 00:00:00', $timezone);

        if (false === $asOf || $asOf->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('A data de referência é inválida.');
        }

        return $asOf;
    }
}

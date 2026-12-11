<?php

declare(strict_types=1);

namespace App\Command;

use App\Auth\Application\CreateUser;
use App\Auth\Exception\DuplicateUserEmail;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:user:create',
    description: 'Cria um usuário local para o Commerce Insights.',
)]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly CreateUser $createUser,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$input->isInteractive()) {
            $io->error('Este comando só pode ser executado de forma interativa.');

            return Command::FAILURE;
        }

        $name = $io->ask('Nome');
        $email = $io->ask('E-mail');
        $password = $io->askHidden('Senha');
        $confirmation = $io->askHidden('Confirme a senha');

        if (!\is_string($password) || !\is_string($confirmation) || $password !== $confirmation) {
            $io->error('A confirmação da senha não confere.');

            return Command::FAILURE;
        }

        try {
            $user = ($this->createUser)(
                \is_string($name) ? $name : '',
                \is_string($email) ? $email : '',
                $password,
            );
        } catch (DuplicateUserEmail|\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Usuário %s criado.', $user->getEmail()));

        return Command::SUCCESS;
    }
}

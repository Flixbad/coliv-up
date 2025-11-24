<?php

namespace App\Command;

use App\Service\EmailService;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-email',
    description: 'Test l\'envoi d\'un email'
)]
class TestEmailCommand extends Command
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Adresse email de test');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        $io->title('Test d\'envoi d\'email');

        // Créer un utilisateur de test
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName('Test');
        $user->setLastName('User');
        $user->setRoles(['ROLE_USER']);

        try {
            $io->info('Envoi de l\'email de bienvenue...');
            $this->emailService->sendWelcomeEmail($user);
            $io->success('Email envoyé avec succès !');
            $io->note('Vérifiez MailHog : http://localhost:8025');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'envoi : ' . $e->getMessage());
            $io->error('Trace : ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}


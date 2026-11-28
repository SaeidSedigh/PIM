<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWSProvider\JWSProviderInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:generate-api-token',
    description: 'Generates a long-lived JWT for API consumers (e.g. WooCommerce sync).',
)]
final class GenerateApiTokenCommand extends Command
{
    private const DEFAULT_TTL_DAYS = 365;

    public function __construct(
        private readonly JWSProviderInterface $jwsProvider,
        private readonly I_UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('username', null, InputOption::VALUE_OPTIONAL, 'API username', 'shop-api')
            ->addOption('ttl-days', null, InputOption::VALUE_OPTIONAL, 'Token lifetime in days', self::DEFAULT_TTL_DAYS)
            ->addOption('base-url', null, InputOption::VALUE_OPTIONAL, 'Base URL for the test command', 'http://127.0.0.1:8000');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $username = (string) $input->getOption('username');
        $ttlDays  = max(1, (int) $input->getOption('ttl-days'));
        $baseUrl  = rtrim((string) $input->getOption('base-url'), '/');

        // Find or create the API user
        $user = $this->users->findOneByUsername($username);

        if ($user === null) {
            $ws = $this->em->getRepository(M_Workstation::class)->findOneBy([]);
            if ($ws === null) {
                $io->error('No workstation exists. Run `app:seed-demo` first.');
                return Command::FAILURE;
            }

            $user = new M_User();
            $user->setUsername($username);
            $user->setPassword($this->hasher->hashPassword($user, bin2hex(random_bytes(32))));
            $user->assignWorkstation($ws);
            $user->setIsActive(true);
            $this->em->persist($user);
            $this->em->flush();

            $io->writeln(sprintf(
                'Created API user <comment>%s</comment> in workstation <comment>%s</comment>.',
                $username,
                $ws->getName(),
            ));
        } else {
            $io->writeln(sprintf('Using existing user <comment>%s</comment>.', $username));
        }

        // Sign the payload
        $now = time();
        $expiresAt = $now + ($ttlDays * 86400);

        $payload = [
            'username' => $user->getUserIdentifier(),
            'roles'    => $user->getRoles(),
            'iat'      => $now,
            'exp'      => $expiresAt,
        ];

        $signed = $this->jwsProvider->create($payload);
        $token  = $signed->getToken();

        $io->success('Token generated.');
        $io->writeln('');
        $io->writeln('<comment>Copy this into WooCommerce → PIM Sync → Bearer Token:</comment>');
        $io->writeln('');
        $io->writeln($token);
        $io->writeln('');
        $io->writeln(sprintf('<comment>Valid until:</comment> %s', date('Y-m-d H:i:s', $expiresAt)));
        $io->writeln(sprintf('<comment>Test it:</comment> curl -H "Authorization: Bearer $TOKEN" %s/api/products', $baseUrl));

        return Command::SUCCESS;
    }
}
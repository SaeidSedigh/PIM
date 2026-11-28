<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\User\Entity\M_User;
use App\Domain\User\Enum\E_WorkstationRole;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed-demo', description: 'Seeds 2 workstations and 3 users for filter testing.')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->em->getRepository(M_Workstation::class)->count([]) > 0) {
            $io->error('Workstations already exist. Refusing to seed.');
            return Command::FAILURE;
        }

        // -------- Workstation A --------
        $wsA = new M_Workstation();
        $wsA->rename('ACME GmbH');
        $this->em->persist($wsA);
        $this->em->flush();

        $alice = new M_User();
        $alice->setUsername('alice');
        $alice->setPassword($this->hasher->hashPassword($alice, 'alice1234'));
        $alice->addRole(E_WorkstationRole::God);       // head of ACME
        $alice->assignWorkstation($wsA);
        $this->em->persist($alice);
        $this->em->flush();
        $wsA->assignHead($alice);
        $this->em->flush();

        $bob = new M_User();
        $bob->setUsername('bob');
        $bob->setPassword($this->hasher->hashPassword($bob, 'bob12345'));
        $bob->addRole(E_WorkstationRole::PimAdmin);    // sub-user under ACME
        $bob->assignWorkstation($wsA);
        $this->em->persist($bob);
        $this->em->flush();

        // -------- Workstation B --------
        $wsB = new M_Workstation();
        $wsB->rename('Beta Corp');
        $this->em->persist($wsB);
        $this->em->flush();

        $carol = new M_User();
        $carol->setUsername('carol');
        $carol->setPassword($this->hasher->hashPassword($carol, 'carol123'));
        $carol->addRole(E_WorkstationRole::God);
        $carol->assignWorkstation($wsB);
        $this->em->persist($carol);
        $this->em->flush();
        $wsB->assignHead($carol);
        $this->em->flush();

        $io->success('Seeded: WS#A=ACME (alice head, bob sub), WS#B=Beta (carol head).');

        return Command::SUCCESS;
    }
}
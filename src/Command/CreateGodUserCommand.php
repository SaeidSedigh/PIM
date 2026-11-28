<?php 
declare(strict_types=1);
namespace App\Command;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use App\Security\Entity\GodUser;


#[AsCommand(name: 'app:create-god-user')]
class CreateGodUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,      // default EM – not used here
        private readonly ManagerRegistry $registry,
        private readonly UserPasswordHasherInterface $hasher,
    ) { parent::__construct(); }

    protected function execute(InputInterface $in, OutputInterface $out): int
    {
        $em = $this->registry->getManager('security');     // SQLite EM
        $god = new GodUser();
        $god->setUsername('god');
        $god->setPassword($this->hasher->hashPassword($god, 'Asd123321'));
        $em->persist($god);
        $em->flush();
        $out->writeln('<info>God user created in var/security.db</info>');
        return Command::SUCCESS;
    }
}
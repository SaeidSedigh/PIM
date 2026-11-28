<?php

declare(strict_types=1);

namespace App\Command;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductStatusHistory;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed-products', description: 'Creates 3 test products for workflow verification.')]
final class SeedProductsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly I_UserRepository $users,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $alice = $this->users->findOneByUsername('alice');
        if ($alice === null) {
            $io->error('Run app:seed-demo first — alice is not present.');
            return Command::FAILURE;
        }

        $ws = $alice->getWorkstation();
        if ($ws === null) {
            $io->error('alice has no workstation.');
            return Command::FAILURE;
        }

        foreach (['TEST-001', 'TEST-002', 'TEST-003'] as $code) {
            $p = new M_Product();
            $p->assignOwningWorkstation($ws);
            $p->setCreatedByUser($alice);
            $p->setInternalProductCode($code);

            $this->em->persist($p);
            $this->em->flush();

            // Initial history row
            $h = new M_ProductStatusHistory();
            $h->setProduct($p);
            $h->setFromStatus(null);
            $h->setToStatus(E_ProductStatus::Draft);
            $h->setChangedBy($alice);
            $this->em->persist($h);
        }

        $this->em->flush();
        $io->success('3 products created in DRAFT under alice\'s workstation.');
        return Command::SUCCESS;
    }
}
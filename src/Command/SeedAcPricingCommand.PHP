<?php

declare(strict_types=1);

namespace App\Command;

use App\PIM\Domain\Entity\Pricing\M_PriceList;
use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;
use App\PIM\Domain\Enum\Pricing\E_VatType;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use App\PIM\Domain\Repository\I_TradeItemRepository;
use App\Domain\User\Repository\I_UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed-ac-pricing', description: 'Adds EUR/GBP price lists and prices+VAT to the AC Syndicate trade items.')]
final class SeedAcPricingCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly I_UserRepository $users,
        private readonly I_TradeItemRepository $tradeItems,
    ) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $alice = $this->users->findOneByUsername('alice');
        if ($alice === null) { $io->error('Run app:seed-demo first.'); return Command::FAILURE; }
        $ws = $alice->getWorkstation();
        if ($ws === null) { $io->error('Alice has no workstation.'); return Command::FAILURE; }
        $wsId = (int) $ws->getId();

        // 1 — Price lists
        $io->section('Creating price lists…');
        $eur = $this->findOrCreatePriceList($wsId, 'EUR_DEFAULT', 'EUR Default', 'EUR', true, null);
        $gbp = $this->findOrCreatePriceList($wsId, 'GBP_DEFAULT', 'GBP Default', 'GBP', false, 'GB');
        $io->writeln('  EUR_DEFAULT (default), GBP_DEFAULT');

        // 2 — Find trade items
        $io->section('Locating AC trade items…');
        $codes = ['ACS-PC-STD' => 59.99, 'ACS-PC-DLX' => 79.99, 'ACS-PC-GLD' => 99.99];
        $gbpPrices = ['ACS-PC-STD' => 49.99, 'ACS-PC-DLX' => 64.99, 'ACS-PC-GLD' => 84.99];

        foreach ($codes as $code => $eurNet) {
            $item = $this->findTradeItemByCode($code);
            if ($item === null) {
                $io->warning(sprintf('Trade item %s not found. Run app:seed-digital-product first.', $code));
                continue;
            }

            // 3 — EUR price
            if ($item->getPriceFor($eur) === null) {
                $price = new M_TradeItemPrice();
                $price->setTradeItem($item);
                $price->setPriceList($eur);
                $price->setNetPrice(number_format($eurNet, 4, '.', ''));
                // UK-style VAT in EUR zone: 20%
                $price->setGrossPrice(number_format($eurNet * 1.20, 4, '.', ''));
                $price->setSuggestedPrice(number_format($eurNet, 4, '.', ''));
                $item->addPrice($price);
                $this->em->persist($price);
            }

            // 4 — GBP price
            if ($item->getPriceFor($gbp) === null) {
                $price = new M_TradeItemPrice();
                $price->setTradeItem($item);
                $price->setPriceList($gbp);
                $price->setNetPrice(number_format($gbpPrices[$code], 4, '.', ''));
                $price->setGrossPrice(number_format($gbpPrices[$code] * 1.20, 4, '.', ''));
                $item->addPrice($price);
                $this->em->persist($price);
            }

            // 5 — VAT rates
            $this->upsertVat($item, 'FR', 'STANDARD', 20.00, E_VatType::Standard);
            $this->upsertVat($item, 'DE', 'STANDARD', 19.00, E_VatType::Standard);
            $this->upsertVat($item, 'GB', 'STANDARD', 20.00, E_VatType::Standard);
            $this->upsertVat($item, 'LU', 'REDUCED', 3.00, E_VatType::Reduced);

            $io->writeln(sprintf('  %s: EUR %s, GBP %s, VAT FR/DE/GB/LU', $code, $eurNet, $gbpPrices[$code]));
        }

        $this->em->flush();

        $io->success('Pricing seeded. Open any AC trade item to verify.');
        return Command::SUCCESS;
    }

    private function findOrCreatePriceList(int $wsId, string $code, string $name, string $currency, bool $isDefault, ?string $countryCode): M_PriceList
    {
        $existing = $this->em->getRepository(M_PriceList::class)->findOneBy(['code' => $code]);
        if ($existing !== null) { return $existing; }
        $ws = $this->em->find(\App\Platform\Domain\Workstation\Entity\M_Workstation::class, $wsId);
        $pl = new M_PriceList();
        $pl->assignOwningWorkstation($ws);
        $pl->setCode($code);
        $pl->setName($name);
        $pl->setCurrency($currency);
        $pl->setCountryCode($countryCode);
        $pl->setIsDefault($isDefault);
        $this->em->persist($pl);
        $this->em->flush();
        return $pl;
    }

    private function findTradeItemByCode(string $code): ?M_TradeItem
    {
        return $this->em->getRepository(M_TradeItem::class)->findOneBy(['internalCode' => $code]);
    }

    private function upsertVat(M_TradeItem $item, string $country, string $vatCode, float $rate, E_VatType $type): void
    {
        $existing = $item->getVatRateFor($country);
        if ($existing !== null) {
            $existing->setVatRate($rate);
            $existing->setVatType($type);
            return;
        }
        $vat = new M_TradeItemVat();
        $vat->setTradeItem($item);
        $vat->setCountryCode($country);
        $vat->setVatCode($vatCode);
        $vat->setVatRate($rate);
        $vat->setVatType($type);
        $item->addVatRate($vat);
        $this->em->persist($vat);
    }
}
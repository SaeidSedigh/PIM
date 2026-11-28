<?php

declare(strict_types=1);

namespace App\Command;

use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Enum\Asset\E_AssetSourceType;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\PIM\Domain\Entity\Brand\M_Brand;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Entity\Category\M_CategoryTranslation;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassDefinition;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureTranslation;
use App\PIM\Domain\Entity\CustomClass\M_CustomValue;
use App\PIM\Domain\Entity\CustomClass\M_CustomValueTranslation;
use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Repository\I_CustomClassRepository;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;
use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductSeo;
use App\PIM\Domain\Entity\Product\M_ProductTranslation;
use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;
use App\PIM\Domain\Enum\TradeItem\E_DeliveryTimeUom;
use App\PIM\Domain\Repository\I_TradeItemRepository;
use App\PIM\Infrastructure\Workflow\ProductPublishPreconditionChecker;
use App\PIM\Infrastructure\Workflow\ProductTransition;
use App\PIM\Infrastructure\Workflow\ProductWorkflowService;
use App\Domain\User\Repository\I_UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-digital-product',
    description: 'Creates "Assassin\'s Creed Syndicate for PC" with 3 trade items, custom features, translations, SEO and media — walks workflow to PUBLISHED.',
)]
final class SeedDigitalProductCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly I_UserRepository $users,
        private readonly I_ManufacturerRepository $manufacturers,
        private readonly I_BrandRepository $brands,
        private readonly I_CategoryRepository $categories,
        private readonly I_ProductRepository $products,
        private readonly I_CustomClassRepository $classes,
        private readonly I_CustomFeatureRepository $features,
        private readonly I_CustomClassAttachmentRepository $attachments,
        private readonly I_TradeItemRepository $tradeItems,
        private readonly ProductWorkflowService $workflow,
        private readonly ProductPublishPreconditionChecker $preconditions,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $alice = $this->users->findOneByUsername('alice');
        if ($alice === null) {
            $io->error('Alice not found. Run `php bin/console app:seed-demo` first.');
            return Command::FAILURE;
        }
        $ws = $alice->getWorkstation();
        if ($ws === null) {
            $io->error('Alice is not assigned to a workstation.');
            return Command::FAILURE;
        }
        $wsId = (int) $ws->getId();

        if ($this->products->findOneByCode($wsId, 'ACS-PC-2024') !== null) {
            $io->warning('Product ACS-PC-2024 already exists in this workstation. Nothing to do.');
            return Command::SUCCESS;
        }

        $io->section('Creating master data…');
        $manufacturer = $this->findOrCreateManufacturer($wsId, 'Ubisoft', 'FR');
        $io->writeln(sprintf('  Manufacturer: %s', $manufacturer->getName()));

        $brand = $this->findOrCreateBrand($wsId, "Assassin's Creed", $manufacturer);
        $io->writeln(sprintf('  Brand: %s', $brand->getName()));

        $categories = $this->ensureCategoryTree($wsId);
        $io->writeln(sprintf('  Categories: %s', implode(' → ', array_map(fn ($c) => $c->getCode(), $categories))));

        $class = $this->findOrCreateDigitalGameClass($wsId);
        $io->writeln(sprintf('  Custom class: %s (%d features)', $class->getCode(), $class->getFeatures()->count()));

        $io->section('Creating product…');
        $product = $this->createProduct($ws, $manufacturer, $brand, end($categories));
        $io->writeln(sprintf('  Product: %s (status: %s)', $product->getInternalProductCode(), $product->getStatus()->value));

        $this->addTranslations($product);
        $io->writeln('  Translations: en, de, fr');

        $this->addSeo($product);
        $io->writeln('  SEO: 3 slugs (en, de, fr)');

        $this->addImages($ws, $product);
        $io->writeln('  Media: 2 images (1 primary)');

        $this->attachAndFillCustomFeatures($class, $product);
        $io->writeln('  Custom features: all 8 filled');

        $io->section('Walking product workflow…');
        $this->workflow->apply($product, ProductTransition::SUBMIT, $alice);
        $io->writeln('  submit    → IN_REVIEW');
        $this->workflow->apply($product, ProductTransition::APPROVE, $alice);
        $io->writeln('  approve   → APPROVED');
        $this->preconditions->check($product);
        $this->workflow->apply($product, ProductTransition::PUBLISH, $alice);
        $io->writeln('  publish   → PUBLISHED ✓');

        $io->section('Creating 3 trade items…');
        $tradeItems = $this->createTradeItems($product);
        foreach ($tradeItems as $t) {
            $io->writeln(sprintf('  %s — %s', $t->getInternalCode(), $t->getDisplayTitle()));
        }

        $io->success('Done. Product + 3 trade items are now PUBLISHED and orderable.');

        $io->table(
            ['Entity', 'Value'],
            [
                ['Product code',    $product->getInternalProductCode()],
                ['Product status',  $product->getStatus()->value],
                ['Product GTIN',    $product->getProductGtin()],
                ['Trade items',     implode(', ', array_map(fn (M_TradeItem $t) => $t->getInternalCode(), $tradeItems))],
                ['Custom class',    $class->getCode()],
                ['Primary image',   $product->getPrimaryImage()?->getSourceUrl() ?? '—'],
            ],
        );

        $io->text([
            'Next: open the panel and inspect the product:',
            '  http://127.0.0.1:8000/system/panel/products',
            '',
            'Log in as alice / alice1234.',
        ]);

        return Command::SUCCESS;
    }

    /* -----------------------------------------------------------------------
     * Master data
     * --------------------------------------------------------------------- */

    private function findOrCreateManufacturer(int $wsId, string $name, string $countryCode): M_Manufacturer
    {
        $existing = $this->manufacturers->findOneByName($wsId, $name);
        echo $existing;
        throw new \DomainException('Invalid status.');
        if ($existing !== null) {
            return $existing;
        }
        $ws = $this->em->find(\App\Domain\Workstation\Entity\M_Workstation::class, $wsId);
        $m = new M_Manufacturer();
        $m->assignOwningWorkstation($ws);
        $m->setName($name);
        $m->setCountryCode($countryCode);
        $this->em->persist($m);
        $this->em->flush();
        return $m;
    }

    private function findOrCreateBrand(int $wsId, string $name, M_Manufacturer $manufacturer): M_Brand
    {
        $existing = $this->brands->findOneByName($wsId, $name);
        if ($existing !== null) {
            return $existing;
        }
        $ws = $this->em->find(\App\Domain\Workstation\Entity\M_Workstation::class, $wsId);
        $b = new M_Brand();
        $b->assignOwningWorkstation($ws);
        $b->setName($name);
        $b->setManufacturer($manufacturer);
        $this->em->persist($b);
        $this->em->flush();
        return $b;
    }

    /** @return M_Category[] path from root to leaf */
    private function ensureCategoryTree(int $wsId): array
    {
        $ws = $this->em->find(\App\Domain\Workstation\Entity\M_Workstation::class, $wsId);

        $spec = [
            ['VIDEO_GAMES', 'Video Games', null],
            ['PC_GAMES', 'PC Games', 'VIDEO_GAMES'],
            ['ACTION_ADVENTURE', 'Action & Adventure', 'PC_GAMES'],
        ];

        $result = [];
        foreach ($spec as [$code, $name, $parentCode]) {
            $existing = $this->categories->findOneByCode($wsId, $code);
            if ($existing !== null) {
                $result[] = $existing;
                continue;
            }
            $c = new M_Category();
            $c->assignOwningWorkstation($ws);
            $c->setCode($code);
            $t = new M_CategoryTranslation();
            $t->setLanguage('en');
            $t->setName($name);
            $c->addTranslation($t);
            $this->em->persist($c);
            $this->em->flush();

            if ($parentCode === null) {
                $c->makeRoot();
            } else {
                $parent = $this->categories->findOneByCode($wsId, $parentCode);
                $c->attachTo($parent);
            }
            $this->em->flush();
            $result[] = $c;
        }

        return $result;
    }

    private function findOrCreateDigitalGameClass(int $wsId): M_CustomClassDefinition
    {
        $existing = $this->classes->findOneByCode($wsId, 'DIGITAL_GAME');
        if ($existing !== null) {
            return $existing;
        }

        $ws = $this->em->find(\App\Domain\Workstation\Entity\M_Workstation::class, $wsId);

        $class = new M_CustomClassDefinition();
        $class->assignOwningWorkstation($ws);
        $class->setCode('DIGITAL_GAME');
        $class->setName('Digital Game');
        $class->setDescription('Attributes specific to digital game licenses.');

        // Feature spec: [code, label, type, unit, required, sort, values[]|null]
        $specs = [
            ['SIZE_OF_FILE',        'Size of file',         E_CustomFeatureType::Numeric,     'GB', true,  10, null],
            ['NUMBER_OF_PLAYERS',   'Number of players',    E_CustomFeatureType::Numeric,     null, true,  20, null],
            ['RELEASE_DATE',        'Release date',         E_CustomFeatureType::Date,        null, true,  30, null],
            ['PLATFORM',            'Platform',             E_CustomFeatureType::AlphaNumeric, null, false, 40, [
                ['pc', 'PC'], ['ps5', 'PlayStation 5'], ['ps4', 'PlayStation 4'],
                ['xsx', 'Xbox Series X|S'], ['xone', 'Xbox One'],
            ]],
            ['GENRE',               'Genre',                E_CustomFeatureType::MultiSelect, null, false, 50, [
                ['action', 'Action'], ['adventure', 'Adventure'], ['open_world', 'Open World'],
                ['stealth', 'Stealth'], ['historical', 'Historical'],
            ]],
            ['DRM',                 'DRM',                  E_CustomFeatureType::AlphaNumeric, null, false, 60, [
                ['ubisoft_connect', 'Ubisoft Connect'], ['steam', 'Steam'],
                ['epic', 'Epic Games Store'], ['gog', 'GOG'],
            ]],
            ['AGE_RATING',          'Age rating',           E_CustomFeatureType::AlphaNumeric, null, false, 70, [
                ['pegi_3', 'PEGI 3'], ['pegi_7', 'PEGI 7'], ['pegi_12', 'PEGI 12'],
                ['pegi_16', 'PEGI 16'], ['pegi_18', 'PEGI 18'],
            ]],
            ['INTERFACE_LANGUAGES', 'Interface languages',  E_CustomFeatureType::MultiSelect, null, false, 80, [
                ['en', 'English'], ['de', 'German'], ['fr', 'French'], ['es', 'Spanish'],
                ['it', 'Italian'], ['ru', 'Russian'], ['pl', 'Polish'],
            ]],
        ];

        foreach ($specs as [$code, $label, $type, $unit, $required, $sort, $values]) {
            $f = new M_CustomFeature();
            $f->setCode($code);
            $f->setType($type);
            $f->setUnitCode($unit);
            $f->setSortOrder($sort);
            $f->setIsRequired($required);

            $ft = new M_CustomFeatureTranslation();
            $ft->setLanguage('en');
            $ft->setLabel($label);
            $f->addTranslation($ft);

            if ($values !== null) {
                foreach ($values as $i => [$vCode, $vLabel]) {
                    $cv = new M_CustomValue();
                    $cv->setCode($vCode);
                    $cv->setSortOrder($i * 10);
                    $cvt = new M_CustomValueTranslation();
                    $cvt->setLanguage('en');
                    $cvt->setLabel($vLabel);
                    $cv->addTranslation($cvt);
                    $f->addValue($cv);
                }
            }

            $class->addFeature($f);
        }

        $this->em->persist($class);
        $this->em->flush();
        return $class;
    }

    /* -----------------------------------------------------------------------
     * Product
     * --------------------------------------------------------------------- */

    private function createProduct(
        \App\Domain\Workstation\Entity\M_Workstation $ws,
        M_Manufacturer $manufacturer,
        M_Brand $brand,
        M_Category $category,
    ): M_Product {
        $product = new M_Product();
        $product->assignOwningWorkstation($ws);
        $product->setInternalProductCode('ACS-PC-2024');
        $product->setProductType(E_ProductType::Regular);
        $product->setProductKind(E_ProductKind::Licence);   // digital license
        $product->setProductGtin('3307216005468');
        $product->setExternalProductId('UBI-ACS-PC-STD');
        $product->setManufacturerProductCode('UBI-ACS-001');
        $product->setProductStartDate(new \DateTimeImmutable('2015-11-19'));
        $product->setManufacturer($manufacturer);
        $product->setBrand($brand);

        $product->addCategory($category, 10);

        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }

    private function addTranslations(M_Product $product): void
    {
        $translations = [
            'en' => [
                'title' => "Assassin's Creed Syndicate — Standard Edition",
                'short' => 'London, 1868. Take control of the streets as Jacob and Evie Frye.',
                'long' => 'Assassin\'s Creed Syndicate takes you to Victorian London, where twin assassins Jacob and Evie Frye fight to free the city from Templar control during the Industrial Revolution.',
            ],
            'de' => [
                'title' => 'Assassin\'s Creed Syndicate — Standard Edition',
                'short' => 'London, 1868. Übernimmt als Jacob und Evie Frye die Kontrolle über die Straßen.',
                'long' => 'Assassin\'s Creed Syndicate entführt dich ins viktorianische London, wo die Zwillinge Jacob und Evie Frye die Stadt während der Industriellen Revolution von den Templern befreien.',
            ],
            'fr' => [
                'title' => 'Assassin\'s Creed Syndicate — Édition Standard',
                'short' => 'Londres, 1868. Prenez le contrôle des rues avec Jacob et Evie Frye.',
                'long' => 'Assassin\'s Creed Syndicate vous emmène dans le Londres victorien, où les jumeaux Jacob et Evie Frye libèrent la ville du contrôle des Templiers pendant la Révolution industrielle.',
            ],
        ];

        foreach ($translations as $lang => $data) {
            $t = new M_ProductTranslation();
            $t->setLanguage($lang);
            $t->setTitle($data['title']);
            $t->setShortDescription($data['short']);
            $t->setLongDescription($data['long']);
            $product->addTranslation($t);
        }

        $this->em->flush();
    }

    private function addSeo(M_Product $product): void
    {
        $slugs = [
            'en' => 'assassins-creed-syndicate-standard-edition',
            'de' => 'assassins-creed-syndicate-standard-edition-de',
            'fr' => 'assassins-creed-syndicate-edition-standard',
        ];

        foreach ($slugs as $lang => $slug) {
            $seo = new M_ProductSeo();
            $seo->setLanguage($lang);
            $seo->setSlug($slug);
            $seo->setSeoTitle($lang === 'en'
                ? "Assassin's Creed Syndicate — Standard Edition | Buy on PC"
                : null);
            $product->addSeo($seo);
        }

        $this->em->flush();
    }

    private function addImages(\App\Domain\Workstation\Entity\M_Workstation $ws, M_Product $product): void
    {
        $images = [
            ['https://picsum.photos/seed/acs-cover/800/1066', 'Assassin\'s Creed Syndicate cover art', true],
            ['https://picsum.photos/seed/acs-screenshot/1200/675', 'Victorian London screenshot', false],
        ];

        $sort = 0;
        foreach ($images as [$url, $alt, $isPrimary]) {
            $asset = new M_Asset();
            $asset->assignOwningWorkstation($ws);
            $asset->setType(E_AssetType::Image);
            $asset->setSourceType(E_AssetSourceType::Url);
            $asset->setSourceUrl($url);
            $asset->setMimeType('image/jpeg');
            $asset->setSortOrder($sort++);
            $asset->setIsPrimary($isPrimary);

            $t = new \App\DAM\Domain\Asset\Entity\M_AssetTranslation();
            $t->setLanguage('en');
            $t->setAltText($alt);
            $asset->addTranslation($t);

            $product->addAsset($asset);
            $this->em->persist($asset);
        }

        $this->em->flush();
    }

    /* -----------------------------------------------------------------------
     * Custom features
     * --------------------------------------------------------------------- */

    private function attachAndFillCustomFeatures(M_CustomClassDefinition $class, M_Product $product): void
    {
        $attachment = new M_CustomClassAttachment();
        $attachment->setCustomClass($class);
        $attachment->setProduct($product);
        $product->addCustomClassAttachment($attachment);
        $this->em->persist($attachment);
        $this->em->flush();

        // Fill values by feature code
        $this->fillNumeric($attachment, 'SIZE_OF_FILE', '45.5');
        $this->fillNumeric($attachment, 'NUMBER_OF_PLAYERS', '1');
        $this->fillDate($attachment, 'RELEASE_DATE', '2015-11-19');
        $this->fillCoded($attachment, 'PLATFORM', 'pc');
        $this->fillMulti($attachment, 'GENRE', ['action', 'adventure', 'open_world', 'stealth']);
        $this->fillCoded($attachment, 'DRM', 'ubisoft_connect');
        $this->fillCoded($attachment, 'AGE_RATING', 'pegi_18');
        $this->fillMulti($attachment, 'INTERFACE_LANGUAGES', ['en', 'de', 'fr', 'es', 'it', 'pl']);

        $this->em->flush();
    }

    private function fillNumeric(M_CustomClassAttachment $a, string $featureCode, string $value): void
    {
        $feature = $this->requireFeature($a, $featureCode);
        $v = $a->ensureValueFor($feature);
        $v->setValueForType(E_CustomFeatureType::Numeric, $value);
    }

    private function fillDate(M_CustomClassAttachment $a, string $featureCode, string $isoDate): void
    {
        $feature = $this->requireFeature($a, $featureCode);
        $v = $a->ensureValueFor($feature);
        $v->setValueForType(E_CustomFeatureType::Date, new \DateTimeImmutable($isoDate));
    }

    private function fillCoded(M_CustomClassAttachment $a, string $featureCode, string $codedValueCode): void
    {
        $feature = $this->requireFeature($a, $featureCode);
        $cv = $feature->getValueByCode($codedValueCode)
            ?? throw new \RuntimeException(sprintf('Coded value "%s" not found for feature "%s".', $codedValueCode, $featureCode));
        $v = $a->ensureValueFor($feature);
        $v->setCodedValue($cv);
    }

    /** @param string[] $codedValueCodes */
    private function fillMulti(M_CustomClassAttachment $a, string $featureCode, array $codedValueCodes): void
    {
        $feature = $this->requireFeature($a, $featureCode);
        $ids = [];
        foreach ($codedValueCodes as $code) {
            $cv = $feature->getValueByCode($code)
                ?? throw new \RuntimeException(sprintf('Coded value "%s" not found for feature "%s".', $code, $featureCode));
            $ids[] = (int) $cv->getId();
        }
        $v = $a->ensureValueFor($feature);
        $v->setCodedValueIds($ids);
    }

    private function requireFeature(M_CustomClassAttachment $a, string $code): M_CustomFeature
    {
        $f = $a->getCustomClass()->getFeatureByCode($code);
        if ($f === null) {
            throw new \RuntimeException(sprintf('Feature "%s" not found on class "%s".', $code, $a->getCustomClass()->getCode()));
        }
        return $f;
    }

    /* -----------------------------------------------------------------------
     * Trade items
     * --------------------------------------------------------------------- */

    /** @return M_TradeItem[] */
    private function createTradeItems(M_Product $product): array
    {
        $specs = [
            [
                'code'  => 'ACS-PC-STD',
                'title' => 'Standard Edition',
                'gtin'  => '3307216005475',
            ],
            [
                'code'  => 'ACS-PC-DLX',
                'title' => 'Deluxe Edition',
                'gtin'  => '3307216005482',
            ],
            [
                'code'  => 'ACS-PC-GLD',
                'title' => 'Gold Edition',
                'gtin'  => '3307216005499',
            ],
        ];

        $items = [];
        foreach ($specs as $spec) {
            $t = new M_TradeItem();
            $t->setProduct($product);
            $t->setInternalCode($spec['code']);
            $t->setGtin($spec['gtin']);
            $t->setIsOrderable(true);
            $t->setMakeToStock(false);         // digital — no stock
            $t->setMinimumOrderQuantity('1');
            $t->setOrderUom('license');
            // Digital delivery: instant (0–1 hours)
            $t->setDeliveryTime(0, 1, E_DeliveryTimeUom::Hour);
            $t->setStartDate(new \DateTimeImmutable('2015-11-19'));

            $trans = new M_TradeItemTranslation();
            $trans->setLanguage('en');
            $trans->setTitle("Assassin's Creed Syndicate — {$spec['title']}");
            $t->addTranslation($trans);

            $product->addTradeItem($t);
            $this->em->persist($t);

            $items[] = $t;
        }

        $this->em->flush();

        // Publish all trade items (product is already PUBLISHED)
        foreach ($items as $t) {
            $t->setStatus(\App\PIM\Domain\Product\Enum\E_ProductStatus::Published);
        }
        $this->em->flush();

        return $items;
    }
}
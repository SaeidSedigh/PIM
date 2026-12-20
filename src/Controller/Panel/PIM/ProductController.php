<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;


use App\DAM\Application\Command\Asset\AddProductImageByUrlCommand;
use App\DAM\Application\Command\Asset\RemoveAssetCommand;
use App\DAM\Application\Command\Asset\SetPrimaryAssetCommand;
use App\DAM\Application\Command\Asset\UploadProductAssetCommand;
use App\DAM\Application\CommandHandler\Asset\AddProductImageByUrlHandler;
use App\DAM\Application\CommandHandler\Asset\RemoveAssetHandler;
use App\DAM\Application\CommandHandler\Asset\SetPrimaryAssetHandler;
use App\DAM\Application\CommandHandler\Asset\UploadProductAssetHandler;


use App\DAM\Application\Query\Asset\GetProductAssetsQuery;
use App\DAM\Application\QueryHandler\Asset\GetProductAssetsHandler;

use App\PIM\Application\Query\Channel\ListChannelsQuery;
use App\PIM\Application\Query\Channel\ListProductChannelStatesQuery;
use App\PIM\Application\QueryHandler\Channel\ListChannelsHandler;
use App\PIM\Application\QueryHandler\Channel\ListProductChannelStatesHandler;

use App\PIM\Application\Service\AdvancedSearch\ProductSearchFilterParser;

use App\PIM\Application\Command\Application\BulkAction\BulkUpsertTranslationCommand;
use App\PIM\Application\Command\Application\BulkAction\BulkWorkflowCommand;
use App\PIM\Application\Command\Application\CsvImport\ImportProductsFromCsvCommand;
use App\PIM\Application\Command\ProductTranslation\DeleteProductTranslationCommand;
use App\PIM\Application\Command\ProductTranslation\UpsertProductTranslationCommand;
use App\PIM\Application\Command\ProductStatusHistory\ApproveProductCommand;
use App\PIM\Application\Command\ProductStatusHistory\ArchiveProductCommand;
use App\PIM\Application\Command\ProductStatusHistory\PublishProductCommand;
use App\PIM\Application\Command\ProductStatusHistory\RejectProductCommand;
use App\PIM\Application\Command\ProductStatusHistory\SubmitProductForReviewCommand;
use App\PIM\Application\Command\ProductStatusHistory\UnpublishProductCommand;
use App\PIM\Application\Command\ProductCategory\AssignCategoryToProductCommand;
use App\PIM\Application\Command\ProductCategory\RemoveCategoryFromProductCommand;
use App\PIM\Application\Command\ProductCategory\SetPrimaryCategoryCommand;
use App\PIM\Application\Command\Product\CreateProductCommand;
use App\PIM\Application\Command\Product\UpdateProductCommand;

use App\PIM\Application\CommandHandler\Application\BulkAction\BulkUpsertTranslationHandler;
use App\PIM\Application\CommandHandler\Application\BulkAction\BulkWorkflowHandler;
use App\PIM\Application\CommandHandler\Application\CsvImport\ImportProductsFromCsvHandler;
use App\PIM\Application\CommandHandler\ProductTranslation\DeleteProductTranslationHandler;
use App\PIM\Application\CommandHandler\ProductTranslation\UpsertProductTranslationHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\ApproveProductHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\ArchiveProductHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\PublishProductHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\RejectProductHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\UnpublishProductHandler;
use App\PIM\Application\CommandHandler\ProductStatusHistory\SubmitProductForReviewHandler;
use App\PIM\Application\CommandHandler\Product\CreateProductHandler;
use App\PIM\Application\CommandHandler\Product\UpdateProductHandler;
use App\PIM\Application\CommandHandler\ProductCategory\AssignCategoryToProductHandler;
use App\PIM\Application\CommandHandler\ProductCategory\SetPrimaryCategoryHandler;
use App\PIM\Application\CommandHandler\ProductCategory\RemoveCategoryFromProductHandler;

use App\PIM\Application\Query\Application\AdvancedSearch\ExportProductsCsvQuery;
use App\PIM\Application\Query\ProductTranslation\GetProductTranslationsQuery;
use App\PIM\Application\Query\Product\GetProductQuery;
use App\PIM\Application\Query\Product\ListProductsQuery;
use App\PIM\Application\Query\ProductStatusHistory\GetProductStatusHistoryQuery;
use App\PIM\Application\Query\CustomClass\GetProductCustomAttachmentsQuery;
use App\PIM\Application\Query\CustomClass\ListCustomClassesQuery;
use App\PIM\Application\Query\TradeItem\ListTradeItemsForProductQuery;
use App\PIM\Application\Query\Etim\ListEtimClassesForProductQuery;

use App\PIM\Application\QueryHandler\Application\AdvancedSearch\ExportProductsCsvHandler;
use App\PIM\Application\QueryHandler\Product\GetProductHandler;
use App\PIM\Application\QueryHandler\Product\ListProductsHandler;
use App\PIM\Application\QueryHandler\ProductStatusHistory\GetProductStatusHistoryHandler;
use App\PIM\Application\QueryHandler\ProductTranslate\GetProductTranslationsHandler;
use App\PIM\Application\QueryHandler\CustomClass\GetProductCustomAttachmentsHandler;
use App\PIM\Application\QueryHandler\CustomClass\ListCustomClassesHandler;
use App\PIM\Application\QueryHandler\TradeItem\ListTradeItemsForProductHandler;
use App\PIM\Application\QueryHandler\Etim\ListEtimClassesForProductHandler;

use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Enum\Product\E_TranslationStatus;
use App\PIM\Domain\Entity\Product\Language\LanguageList;

use App\PIM\Infrastructure\Workflow\ProductTransition;
use App\Domain\User\Entity\M_User;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

use Doctrine\ORM\EntityManagerInterface;
#[Route('/system/panel/products')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProductController extends AbstractController
{
    public function __construct(
        private readonly ListProductsHandler $listProducts,
        private readonly GetProductHandler $getProduct,
        private readonly I_CategoryRepository $categories,
        private readonly I_ManufacturerRepository $manufacturers,
        private readonly I_BrandRepository $brands,
        private readonly EntityManagerInterface $em,   // ← add this
    ) {}

    #[Route('', name: 'panel_products_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $statusFilter = array_filter(
            (array) $request->query->all('status'),
            fn ($s) => E_ProductStatus::tryFrom((string) $s) !== null,
        );

        return $this->render('panel/pim/product/index.html.twig', [
            'items' => ($this->listProducts)(new ListProductsQuery(
                statuses: array_map(fn (string $s) => E_ProductStatus::from($s), $statusFilter),
                categoryIds: array_map('intval', (array) $request->query->all('category')),
                manufacturerId: $request->query->getInt('manufacturer') ?: null,
                brandId: $request->query->getInt('brand') ?: null,
                search: $request->query->get('search'),
            )),
            'allStatuses' => E_ProductStatus::cases(),
            'categories' => $this->categories->findAllOrdered(),
            'manufacturers' => $this->manufacturers->findAllOrdered(),
            'brands' => $this->brands->findAllOrdered(),
            'filters' => [
                'status' => $statusFilter,
                'category' => (array) $request->query->all('category'),
                'manufacturer' => $request->query->getInt('manufacturer'),
                'brand' => $request->query->getInt('brand'),
                'search' => (string) $request->query->get('search', ''),
            ],
        ]);
    }

    #[Route('/new', name: 'panel_products_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateProductHandler $create): Response
    {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $form = $this->defaultForm();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-product', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $form = $this->readForm($request);

            try {
                $id = ($create)(new CreateProductCommand(
                    workstationId: $wsId,
                    actorUserId: (int) $user->getId(),
                    internalProductCode: $form['code'],
                    productType: $form['productType'],
                    productKind: $form['productKind'],
                    manufacturerId: $form['manufacturerId'],
                    brandId: $form['brandId'],
                    externalProductId: $form['externalProductId'],
                    manufacturerProductCode: $form['manufacturerProductCode'],
                    productGtin: $form['gtin'],
                    weight: $form['weight'],
                    weightUom: $form['weightUom'],
                    width: $form['width'],
                    height: $form['height'],
                    depth: $form['depth'],
                    dimensionUom: $form['dimensionUom'],
                    volume: $form['volume'],
                    volumeUom: $form['volumeUom'],
                    productStartDate: $form['productStartDate'],
                    isTemplate: $form['isTemplate'],
                ));
                $this->addFlash('success', 'Product created.');
                return $this->redirectToRoute('panel_products_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/product/new.html.twig', [
            'error' => $error,
            'form' => $form,
            'manufacturers' => $this->manufacturers->findActiveOrdered(),
            'brands' => $this->brands->findAllOrdered(null, true),
            'types' => E_ProductType::cases(),
            'kinds' => E_ProductKind::cases(),
        ]);
    }

    #[Route('/{id}/edit', name: 'panel_products_edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, UpdateProductHandler $update): Response
    {
        $detail = ($this->getProduct)(new GetProductQuery($id));
        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit-product' . $id, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $f = $this->readForm($request);
            $user = $this->getUser();

            try {
                ($update)(new UpdateProductCommand(
                    actorUserId: (int) $user->getId(),
                    productId: $id,
                    productType: $f['productType'],
                    productKind: $f['productKind'],
                    manufacturerId: $f['manufacturerId'],
                    brandId: $f['brandId'],
                    externalProductId: $f['externalProductId'],
                    manufacturerProductCode: $f['manufacturerProductCode'],
                    productGtin: $f['gtin'],
                    weight: $f['weight'],
                    weightUom: $f['weightUom'],
                    width: $f['width'],
                    height: $f['height'],
                    depth: $f['depth'],
                    dimensionUom: $f['dimensionUom'],
                    volume: $f['volume'],
                    volumeUom: $f['volumeUom'],
                    productStartDate: $f['productStartDate'],
                    isTemplate: $f['isTemplate'],
                    productRohs: $request->request->getBoolean('product_rohs'),
                    productCeMark: $request->request->getBoolean('product_ce_mark'),
                    productSds: $request->request->getBoolean('product_sds'),
                    productContainsBatteries: $request->request->getBoolean('product_contains_batteries'),
                    productReach: $request->request->getBoolean('product_reach'),
                ));
                $this->addFlash('success', 'Product updated.');
                return $this->redirectToRoute('panel_products_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
                $detail = ($this->getProduct)(new GetProductQuery($id)); // reload
            }
        }

        return $this->render('panel/pim/product/edit.html.twig', [
            'error' => $error,
            'product' => $detail,
            'manufacturers' => $this->manufacturers->findActiveOrdered(),
            'brands' => $this->brands->findAllOrdered(null, true),
            'types' => E_ProductType::cases(),
            'kinds' => E_ProductKind::cases(),
        ]);
    }

    #[Route('/{id}', name: 'panel_products_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, 
    GetProductStatusHistoryHandler $history,
    GetProductTranslationsHandler $getTranslations,
    GetProductAssetsHandler $getAssets,
    GetProductCustomAttachmentsHandler $getFeatures,
    ListCustomClassesHandler $listClasses,
    ListTradeItemsForProductHandler $listTradeItems,
    ListProductChannelStatesHandler $listChannelStates,     // ← new
    ListChannelsHandler $listChannels,                       // ← new
    ListEtimClassesForProductHandler $listEtimClasses,
    ): Response {
        $detail = ($this->getProduct)(new GetProductQuery($id));
        
        return $this->render('panel/pim/product/show.html.twig', [
            'product' => $detail,
            'history' => ($history)(new GetProductStatusHistoryQuery($id)),
            'allowed' => ProductTransition::allowedFrom(E_ProductStatus::from($detail->status)),
            'allCategories' => $this->categories->findAllOrdered(),
            'translationTab' => ($getTranslations)(new GetProductTranslationsQuery($id)),
            'assets' => ($getAssets)(new GetProductAssetsQuery($id)),
            'customAttachments' => ($getFeatures)(new GetProductCustomAttachmentsQuery($id)),
            'availableClasses' => ($listClasses)(new ListCustomClassesQuery(false)),
            'tradeItems' => ($listTradeItems)(new ListTradeItemsForProductQuery($id)),
            'channelStates' => ($listChannelStates)(new ListProductChannelStatesQuery($id)),
            'availableChannels' => ($listChannels)(new ListChannelsQuery(true)),
            'etimClasses' => ($listEtimClasses)(new ListEtimClassesForProductQuery($id)),   // ← new
        ]);
    }

    // ---- Category management ----

    #[Route('/{id}/categories/add', name: 'panel_products_category_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function categoryAdd(int $id, Request $request, AssignCategoryToProductHandler $assign): Response
    {
        if (!$this->isCsrfTokenValid('cat-add' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($assign)(new AssignCategoryToProductCommand($id, (int) $request->request->get('category_id')));
            $this->addFlash('success', 'Category assigned.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    #[Route('/{id}/categories/{cid}/remove', name: 'panel_products_category_remove', methods: ['POST'], requirements: ['id' => '\d+', 'cid' => '\d+'])]
    public function categoryRemove(int $id, int $cid, Request $request, RemoveCategoryFromProductHandler $remove): Response
    {
        if (!$this->isCsrfTokenValid('cat-rm' . $id . '-' . $cid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($remove)(new RemoveCategoryFromProductCommand($id, $cid));
            $this->addFlash('success', 'Category removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    #[Route('/{id}/categories/{cid}/primary', name: 'panel_products_category_primary', methods: ['POST'], requirements: ['id' => '\d+', 'cid' => '\d+'])]
    public function categoryPrimary(int $id, int $cid, Request $request, SetPrimaryCategoryHandler $setPrimary): Response
    {
        if (!$this->isCsrfTokenValid('cat-prim' . $id . '-' . $cid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($setPrimary)(new SetPrimaryCategoryCommand($id, $cid));
            $this->addFlash('success', 'Primary category set.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    // ---- Workflow (unchanged signatures from Epic 5) ----

    #[Route('/{id}/submit', name: 'panel_products_submit', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function submit(int $id, Request $request, SubmitProductForReviewHandler $handle): Response
    {
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle) {
            ($handle)(new SubmitProductForReviewCommand($id, (int) $actor->getId()));
        }, 'Submitted for review.');
    }

    #[Route('/{id}/approve', name: 'panel_products_approve', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function approve(int $id, Request $request, ApproveProductHandler $handle): Response
    {
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle) {
            ($handle)(new ApproveProductCommand($id, (int) $actor->getId()));
        }, 'Approved.');
    }

    #[Route('/{id}/reject', name: 'panel_products_reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reject(int $id, Request $request, RejectProductHandler $handle): Response
    {
        $note = (string) $request->request->get('note', '');
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle, $note) {
            ($handle)(new RejectProductCommand($id, (int) $actor->getId(), $note));
        }, 'Rejected.');
    }

    #[Route('/{id}/publish', name: 'panel_products_publish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function publish(int $id, Request $request, PublishProductHandler $handle): Response
    {
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle) {
            ($handle)(new PublishProductCommand($id, (int) $actor->getId()));
        }, 'Published.');
    }

    #[Route('/{id}/unpublish', name: 'panel_products_unpublish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function unpublish(int $id, Request $request, UnpublishProductHandler $handle): Response
    {
        $republish = $request->request->getBoolean('republish');
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle, $republish) {
            ($handle)(new UnpublishProductCommand($id, (int) $actor->getId(), $republish));
        }, $republish ? 'Republished.' : 'Unpublished.');
    }

    #[Route('/{id}/archive', name: 'panel_products_archive', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function archive(int $id, Request $request, ArchiveProductHandler $handle): Response
    {
        return $this->runWorkflow($id, $request, function (M_User $actor) use ($id, $handle) {
            ($handle)(new ArchiveProductCommand($id, (int) $actor->getId()));
        }, 'Archived.');
    }

    // ---- Translations ----

    #[Route('/{id}/translations/{lang}/edit', name: 'panel_products_translation_edit',
        methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'lang' => '[a-z]{2}(-[A-Z]{2})?'])]
    public function translationEdit(
        int $id,
        string $lang,
        Request $request,
        GetProductTranslationsHandler $getTranslations,
        UpsertProductTranslationHandler $upsert,
    ): Response {
        $tab = ($getTranslations)(new GetProductTranslationsQuery($id));
        $existing = $tab->translations[$lang] ?? null;
        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit-trans-' . $id . '-' . $lang, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }

            $r = $request->request;
            $title = (string) $r->get('title', '');
            $slugRaw = trim((string) $r->get('slug', ''));
            $slug = $slugRaw !== '' ? $slugRaw : \App\PIM\Domain\Entity\Product\M_ProductSeo::slugify($title);

            try {
                ($upsert)(new UpsertProductTranslationCommand(
                    productId: $id,
                    language: $lang,
                    title: $title,
                    subtitle: $r->get('subtitle') ?: null,
                    shortDescription: $r->get('short_description') ?: null,
                    longDescription: $r->get('long_description') ?: null,
                    marketingText: $r->get('marketing_text') ?: null,
                    webText: $r->get('web_text') ?: null,
                    translationStatus: E_TranslationStatus::tryFrom((string) $r->get('translation_status'))
                        ?? E_TranslationStatus::Draft,
                    slug: $slug,
                    seoTitle: $r->get('seo_title') ?: null,
                    seoDescription: $r->get('seo_description') ?: null,
                    seoKeywords: $r->get('seo_keywords') ?: null,
                ));
                $this->addFlash('success', sprintf('Translation (%s) saved.', LanguageList::label($lang)));
                return $this->redirectToRoute('panel_products_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/product/translation_edit.html.twig', [
            'productId' => $id,
            'lang' => $lang,
            'langLabel' => LanguageList::label($lang),
            'translation' => $existing,
            'error' => $error,
            'statuses' => E_TranslationStatus::cases(),
        ]);
    }

    #[Route('/{id}/translations/{lang}/delete', name: 'panel_products_translation_delete',
        methods: ['POST'], requirements: ['id' => '\d+', 'lang' => '[a-z]{2}(-[A-Z]{2})?'])]
    public function translationDelete(
        int $id,
        string $lang,
        Request $request,
        DeleteProductTranslationHandler $delete,
    ): Response {
        if (!$this->isCsrfTokenValid('del-trans-' . $id . '-' . $lang, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteProductTranslationCommand($id, $lang));
            $this->addFlash('success', sprintf('Translation (%s) deleted.', LanguageList::label($lang)));
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }
    
    
    // ---- Media (assets) ----

    #[Route('/{id}/assets/{aid}/remove', name: 'panel_products_asset_remove',
        methods: ['POST'], requirements: ['id' => '\d+', 'aid' => '\d+'])]
    public function assetRemove(int $id, int $aid, Request $request, RemoveAssetHandler $remove): Response
    {
        if (!$this->isCsrfTokenValid('asset-remove' . $id . '-' . $aid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($remove)(new RemoveAssetCommand($aid));
            $this->addFlash('success', 'Image removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    #[Route('/{id}/assets/{aid}/primary', name: 'panel_products_asset_primary',
        methods: ['POST'], requirements: ['id' => '\d+', 'aid' => '\d+'])]
    public function assetPrimary(int $id, int $aid, Request $request, SetPrimaryAssetHandler $setPrimary): Response
    {
        if (!$this->isCsrfTokenValid('asset-primary' . $id . '-' . $aid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($setPrimary)(new SetPrimaryAssetCommand($id, $aid));
            $this->addFlash('success', 'Primary image updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }
    
    // ---- ============= ----
    // ---- Bulk workflow ----
    // ---- ============= ----

    #[Route('/bulk', name: 'panel_products_bulk', methods: ['POST'])]
    public function bulk(Request $request, BulkWorkflowHandler $bulk): Response
    {
        if (!$this->isCsrfTokenValid('bulk-products', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        /** @var M_User $actor */
        $actor = $this->getUser();
        $productIds = array_map('intval', (array) $request->request->all('product_ids'));
        $transition = (string) $request->request->get('transition', '');
        $note = $request->request->get('note') ?: null;

        if ($productIds === []) {
            $this->addFlash('error', 'No products selected.');
            return $this->redirectToRoute('panel_products_index');
        }

        try {
            $result = ($bulk)(new BulkWorkflowCommand(
                productIds: $productIds,
                transitionKey: $transition,
                actorUserId: (int) $actor->getId(),
                note: $note,
            ));

            $this->addFlash('success', sprintf(
                '%d product(s) processed successfully, %d failed.',
                $result->succeeded(),
                $result->failed(),
            ));

            if ($result->failed() > 0) {
                $this->addFlash('error', 'Failures: ' . implode(' | ', array_map(
                    fn ($r) => $r->productCode . ': ' . $r->error,
                    $result->failures(),
                )));
            }
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Bulk action failed: ' . $e->getMessage());
        }

        return $this->redirectToRoute('panel_products_index');
    }

    // ---- Bulk translation ----

    #[Route('/bulk-translation', name: 'panel_products_bulk_translation', methods: ['GET', 'POST'])]
    public function bulkTranslation(Request $request, BulkUpsertTranslationHandler $bulk): Response
    {
        $productIds = array_map('intval', (array) $request->request->all('product_ids'))
            ?: array_map('intval', (array) $request->query->all('product_ids'));

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('bulk-translation', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            try {
                $result = ($bulk)(new BulkUpsertTranslationCommand(
                    productIds: $productIds,
                    language: (string) $request->request->get('language', 'en'),
                    title: (string) $request->request->get('title', ''),
                    shortDescription: $request->request->get('short_description') ?: null,
                    overwrite: $request->request->getBoolean('overwrite'),
                ));
                $this->addFlash('success', sprintf(
                    '%d translation(s) saved, %d failed.',
                    $result->succeeded(),
                    $result->failed(),
                ));
                if ($result->failed() > 0) {
                    $this->addFlash('error', 'Failures: ' . implode(' | ', array_map(
                        fn ($r) => $r->productCode . ': ' . $r->error,
                        $result->failures(),
                    )));
                }
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Bulk translation failed: ' . $e->getMessage());
            }
            return $this->redirectToRoute('panel_products_index');
        }

        if ($productIds === []) {
            $this->addFlash('error', 'No products selected.');
            return $this->redirectToRoute('panel_products_index');
        }

        return $this->render('panel/pim/product/bulk_translation.html.twig', [
            'productIds' => $productIds,
            'count' => count($productIds),
        ]);
    }

    // ---- CSV export ----
    #[Route('/export', name: 'panel_products_export', methods: ['GET'])]
    public function export(Request $request, ExportProductsCsvHandler $export, ProductSearchFilterParser $parser): Response
    {
        $parsed = $parser->parse($request->query->get('search'));

        $statusFilter = array_filter(
            (array) $request->query->all('status'),
            fn ($s) => E_ProductStatus::tryFrom((string) $s) !== null,
        );

        $rows = ($export)(new ExportProductsCsvQuery(
            statuses: $parsed->statuses ?: array_map(fn (string $s) => E_ProductStatus::from($s), $statusFilter),
            categoryIds: array_map('intval', (array) $request->query->all('category')),
            manufacturerId: $request->query->getInt('manufacturer') ?: null,
            manufacturerName: $parsed->manufacturerName,
            brandId: $request->query->getInt('brand') ?: null,
            brandName: $parsed->brandName,
            search: $parsed->freeText,
            gtin: $parsed->gtin,
        ));

        $filename = sprintf('products-%s.csv', date('Ymd-His'));
        $response = new StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }

    // ---- CSV import ----

    #[Route('/import', name: 'panel_products_import', methods: ['GET', 'POST'])]
    public function import(Request $request, ImportProductsFromCsvHandler $import): Response
    {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $report = null;
        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('import-products', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }

            $file = $request->files->get('csv_file');
            if ($file === null || !$file->isValid()) {
                $error = 'Please upload a CSV file.';
            } else {
                try {
                    $report = ($import)(new ImportProductsFromCsvCommand(
                        workstationId: $wsId,
                        actorUserId: (int) $user->getId(),
                        csvPath: $file->getPathname(),
                    ));
                    $this->addFlash('success', sprintf(
                        'Import finished: %d imported, %d skipped.',
                        $report['imported'],
                        $report['skipped'],
                    ));
                } catch (\Throwable $e) {
                    $error = 'Import failed: ' . $e->getMessage();
                }
            }
        }

        return $this->render('panel/pim/product/import.html.twig', [
            'report' => $report,
            'error' => $error,
        ]);
    }

    // ---- ASSET UPLOADER ----
    #[Route('/{id}/assets/add', name: 'panel_products_asset_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function assetAdd(
        int $id,
        Request $request,
        AddProductImageByUrlHandler $addByUrl,
        UploadProductAssetHandler $upload,
    ): Response {
        if (!$this->isCsrfTokenValid('asset-add' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        // Pull the whole translations[...] tree from the POST body.
        $rawTranslations = $request->request->all('translations');
        $translations    = [];

        foreach ($rawTranslations as $locale => $fields) {
            if (!is_string($locale) || !is_array($fields)) {
                continue;
            }
            $alt   = trim((string) ($fields['alt']         ?? ''));
            $title = trim((string) ($fields['title']       ?? ''));
            $desc  = trim((string) ($fields['description'] ?? ''));

            if ($alt === '' && $title === '' && $desc === '') {
                continue;   // nothing to write for this locale
            }

            $translations[$locale] = [
                'alt'         => $alt   !== '' ? $alt   : null,
                'title'       => $title !== '' ? $title : null,
                'description' => $desc  !== '' ? $desc  : null,
            ];
        }

        $setPrimary = $request->request->getBoolean('set_as_primary');
        $sourceType = (string) $request->request->get('source_type', 'upload');

        try {
            if ($sourceType === 'url') {
                $url = trim((string) $request->request->get('source_url', ''));
                if ($url === '') {
                    throw new \DomainException('Image URL is required.');
                }

                ($addByUrl)(new AddProductImageByUrlCommand(
                    productId:    $id,
                    sourceUrl:    $url,
                    translations: $translations,
                    setAsPrimary: $setPrimary,
                ));
                $this->addFlash('success', 'Image added.');
            } else {
                $files = $request->files->get('files');
                if ($files === null) {
                    throw new \DomainException('No files selected.');
                }
                if (!is_array($files)) {
                    $files = [$files];
                }
                $files = array_values(array_filter(
                    $files,
                    static fn ($f) => $f !== null && $f->getError() !== UPLOAD_ERR_NO_FILE,
                ));
                if ($files === []) {
                    throw new \DomainException('No files selected.');
                }

                $result = ($upload)(new UploadProductAssetCommand(
                    productId:    $id,
                    files:        $files,
                    translations: $translations,
                    setAsPrimary: $setPrimary,
                ));

                if ($result['uploaded'] > 0) {
                    $this->addFlash('success', sprintf('%d file(s) uploaded.', $result['uploaded']));
                }
                foreach ($result['errors'] as $err) {
                    $this->addFlash('error', $err);
                }
            }
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }
    
    // ---- Helpers ----

    private function runWorkflow(int $id, Request $request, callable $fn, string $success): Response
    {
        if (!$this->isCsrfTokenValid('workflow-' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        try {
            /** @var M_User $actor */
            $actor = $this->getUser();
            $fn($actor);
            $this->addFlash('success', $success);
        } catch (\DomainException|\Symfony\Component\Security\Core\Exception\AccessDeniedException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    /** @return array<string, mixed> */
    private function defaultForm(): array
    {
        return [
            'code' => '', 'productType' => E_ProductType::Regular, 'productKind' => E_ProductKind::Physical,
            'manufacturerId' => null, 'brandId' => null,
            'externalProductId' => '', 'manufacturerProductCode' => '', 'gtin' => '',
            'weight' => '', 'weightUom' => 'kg',
            'width' => '', 'height' => '', 'depth' => '', 'dimensionUom' => 'mm',
            'volume' => '', 'volumeUom' => 'l',
            'productStartDate' => null, 'isTemplate' => false,
        ];
    }

    private function readForm(Request $request): array
    {
        $r = $request->request;
        $startDate = $r->get('product_start_date');

        return [
            'code' => strtoupper(trim((string) $r->get('code', ''))),

            'productType' => E_ProductType::tryFrom((string) $r->get('product_type')) ?? E_ProductType::Regular,
            'productKind' => E_ProductKind::tryFrom((string) $r->get('product_kind')) ?? E_ProductKind::Physical,

            'manufacturerId' => $this->readNullableInt($r, 'manufacturer_id'),
            'brandId'        => $this->readNullableInt($r, 'brand_id'),

            'externalProductId'       => trim((string) $r->get('external_product_id', '')) ?: null,
            'manufacturerProductCode' => trim((string) $r->get('manufacturer_product_code', '')) ?: null,
            'gtin'                    => trim((string) $r->get('product_gtin', '')) ?: null,

            'weight'       => trim((string) $r->get('product_weight', '')) ?: null,
            'weightUom'    => trim((string) $r->get('product_weight_uom', '')) ?: null,
            'width'        => trim((string) $r->get('product_width', '')) ?: null,
            'height'       => trim((string) $r->get('product_height', '')) ?: null,
            'depth'        => trim((string) $r->get('product_depth', '')) ?: null,
            'dimensionUom' => trim((string) $r->get('product_dimension_uom', '')) ?: null,
            'volume'       => trim((string) $r->get('product_volume', '')) ?: null,
            'volumeUom'    => trim((string) $r->get('product_volume_uom', '')) ?: null,

            'productStartDate' => $this->readNullableDate($startDate, 'product_start_date'),

            'isTemplate' => $this->readBoolean($r, 'is_template'),
        ];
    }

    /**
     * Nullable FK reader. Absent / "" → null. Non-numeric → 400 (never a
     * silent 0, which would point at a non-existent workstation/manufacturer).
     */
    private function readNullableInt(InputBag $bag, string $key): ?int
    {
        $value = $bag->get($key);
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return $value;
        }
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^-?\d+$/', $trimmed)) {
            throw new BadRequestException(sprintf(
                'Invalid %s: expected an integer or empty, got "%s".',
                $key,
                $trimmed,
            ));
        }
        return (int) $trimmed;
    }

    /**
     * Nullable date reader. Absent / "" → null. Invalid date → 400 instead of
     * letting DateTimeImmutable throw a raw Exception mid-request.
     */
    private function readNullableDate(mixed $value, string $key): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable((string) $value);
        } catch (\Exception) {
            throw new BadRequestException(sprintf('Invalid %s: not a valid date.', $key));
        }
    }

    /**
     * Checkbox reader. Absent, "", "0", 0, false → false. "1", "on", "true",
     * 1, true → true. Anything else → 400.
     */
    private function readBoolean(InputBag $bag, string $key): bool
    {
        if (!$bag->has($key)) {
            return false;
        }
        $value = $bag->get($key);
        return match (true) {
            is_bool($value)                       => $value,
            in_array($value, [1, '1', 'on', 'true'], true)  => true,
            in_array($value, [0, '0', '', 'false'], true)  => false,
            default => throw new BadRequestException(sprintf(
                'Invalid %s: expected a boolean, got "%s".',
                $key,
                (string) $value,
            )),
        };
    }
}
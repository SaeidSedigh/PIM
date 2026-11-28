<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\TradeItem\CreateTradeItemCommand;
use App\PIM\Application\Command\TradeItem\DeleteTradeItemCommand;
use App\PIM\Application\Command\TradeItem\SetTradeItemStatusCommand;
use App\PIM\Application\Command\TradeItem\UpdateTradeItemCommand;
use App\PIM\Application\Command\TradeItem\UpsertTradeItemTranslationCommand;
use App\PIM\Application\CommandHandler\TradeItem\CreateTradeItemHandler;
use App\PIM\Application\CommandHandler\TradeItem\DeleteTradeItemHandler;
use App\PIM\Application\CommandHandler\TradeItem\SetTradeItemStatusHandler;
use App\PIM\Application\CommandHandler\TradeItem\UpdateTradeItemHandler;
use App\PIM\Application\CommandHandler\TradeItem\UpsertTradeItemTranslationHandler;
use App\PIM\Application\Query\TradeItem\GetTradeItemQuery;
use App\PIM\Application\Query\TradeItem\ListTradeItemsForProductQuery;
use App\PIM\Application\QueryHandler\TradeItem\GetTradeItemHandler;
use App\PIM\Application\QueryHandler\TradeItem\ListTradeItemsForProductHandler;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Enum\TradeItem\E_DeliveryTimeUom;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;

use App\PIM\Application\Query\Pricing\ListPriceListsQuery;
use App\PIM\Application\Query\Pricing\ListTradeItemPricesQuery;
use App\PIM\Application\Query\Pricing\ListTradeItemVatsQuery;
use App\PIM\Application\QueryHandler\Pricing\ListPriceListsHandler;
use App\PIM\Application\QueryHandler\Pricing\ListTradeItemPricesHandler;
use App\PIM\Application\QueryHandler\Pricing\ListTradeItemVatsHandler;
use App\PIM\Domain\Enum\Pricing\E_VatType;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/products/{pid}/trade-items', requirements: ['pid' => '\d+'])]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class TradeItemController extends AbstractController
{
    public function __construct(private readonly I_ProductRepository $products) {}

    #[Route('', name: 'panel_trade_items_index', methods: ['GET'])]
    public function index(int $pid, ListTradeItemsForProductHandler $list): Response
    {
        $product = $this->products->findOneById($pid)
            ?? throw $this->createNotFoundException('Product not found.');

        return $this->render('panel/pim/tradeitem/index.html.twig', [
            'product' => $product,
            'items' => ($list)(new ListTradeItemsForProductQuery($pid)),
        ]);
    }

    #[Route('/new', name: 'panel_trade_items_new', methods: ['GET', 'POST'])]
    public function create(int $pid, Request $request, CreateTradeItemHandler $create): Response
    {
        $product = $this->products->findOneById($pid)
            ?? throw $this->createNotFoundException('Product not found.');

        $error = null;
        $form = ['code' => '', 'title' => '', 'gtin' => '', 'weight' => '', 'weight_uom' => 'kg',
                 'width' => '', 'height' => '', 'depth' => '', 'dimension_uom' => 'mm',
                 'min_order_qty' => '', 'order_multiple' => '', 'order_uom' => 'pcs',
                 'is_orderable' => true, 'make_to_stock' => true];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-trade-item' . $pid, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }

            $r = $request->request;
            $form = [
                'code' => trim((string) $r->get('code', '')),
                'title' => trim((string) $r->get('title', '')),
                'gtin' => trim((string) $r->get('gtin', '')),
                'weight' => trim((string) $r->get('weight', '')),
                'weight_uom' => trim((string) $r->get('weight_uom', '')),
                'width' => trim((string) $r->get('width', '')),
                'height' => trim((string) $r->get('height', '')),
                'depth' => trim((string) $r->get('depth', '')),
                'dimension_uom' => trim((string) $r->get('dimension_uom', '')),
                'min_order_qty' => trim((string) $r->get('min_order_qty', '')),
                'order_multiple' => trim((string) $r->get('order_multiple', '')),
                'order_uom' => trim((string) $r->get('order_uom', '')),
                'is_orderable' => $r->getBoolean('is_orderable'),
                'make_to_stock' => $r->getBoolean('make_to_stock'),
            ];

            try {
                $deliveryTimeUom = null;
                if ($r->get('delivery_time_uom')) {
                    $deliveryTimeUom = E_DeliveryTimeUom::tryFrom((string) $r->get('delivery_time_uom'));
                }

                $id = ($create)(new CreateTradeItemCommand(
                    productId: $pid,
                    internalCode: $form['code'],
                    gtin: $form['gtin'] !== '' ? $form['gtin'] : null,
                    weight: $form['weight'] !== '' ? $form['weight'] : null,
                    weightUom: $form['weight_uom'] !== '' ? $form['weight_uom'] : null,
                    width: $form['width'] !== '' ? $form['width'] : null,
                    height: $form['height'] !== '' ? $form['height'] : null,
                    depth: $form['depth'] !== '' ? $form['depth'] : null,
                    dimensionUom: $form['dimension_uom'] !== '' ? $form['dimension_uom'] : null,
                    minimumOrderQuantity: $form['min_order_qty'] !== '' ? $form['min_order_qty'] : null,
                    orderMultiple: $form['order_multiple'] !== '' ? $form['order_multiple'] : null,
                    orderUom: $form['order_uom'] !== '' ? $form['order_uom'] : null,
                    deliveryTimeMin: $r->get('delivery_time_min') ? (int) $r->get('delivery_time_min') : null,
                    deliveryTimeMax: $r->get('delivery_time_max') ? (int) $r->get('delivery_time_max') : null,
                    deliveryTimeUom: $deliveryTimeUom,
                    isOrderable: $form['is_orderable'],
                    makeToStock: $form['make_to_stock'],
                    title: $form['title'] !== '' ? $form['title'] : null,
                ));
                $this->addFlash('success', 'Trade item created.');
                return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/tradeitem/new.html.twig', [
            'product' => $product,
            'error' => $error,
            'form' => $form,
            'deliveryUoms' => E_DeliveryTimeUom::cases(),
        ]);
    }

    #[Route('/{id}', name: 'panel_trade_items_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $pid, int $id, 
    GetTradeItemHandler $get,
    ListTradeItemPricesHandler $listPrices,
    ListTradeItemVatsHandler $listVats,
    ListPriceListsHandler $listPriceLists): Response
    {
        $item = ($get)(new GetTradeItemQuery($id));
        if ($item->productId !== $pid) {
            throw $this->createNotFoundException();
        }

        return $this->render('panel/pim/tradeitem/show.html.twig', [
            'detail' => $item,
            'allowedStatuses' => M_TradeItem::ALLOWED_STATUSES,
            'prices' => ($listPrices)(new ListTradeItemPricesQuery($id)),
            'vats' => ($listVats)(new ListTradeItemVatsQuery($id)),
            'priceLists' => ($listPriceLists)(new ListPriceListsQuery(true)),
            'vatTypes' => E_VatType::cases(),
        ]);
    }

    #[Route('/{id}/edit', name: 'panel_trade_items_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(int $pid, int $id, Request $request, GetTradeItemHandler $get, UpdateTradeItemHandler $update): Response
    {
        $detail = ($get)(new GetTradeItemQuery($id));
        if ($detail->productId !== $pid) {
            throw $this->createNotFoundException();
        }

        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit-trade-item' . $id, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }

            $r = $request->request;
            try {
                $deliveryTimeUom = null;
                if ($r->get('delivery_time_uom')) {
                    $deliveryTimeUom = E_DeliveryTimeUom::tryFrom((string) $r->get('delivery_time_uom'));
                }

                ($update)(new UpdateTradeItemCommand(
                    tradeItemId: $id,
                    externalId: $r->get('external_id') ?: null,
                    gtin: $r->get('gtin') ?: null,
                    supplierCode: $r->get('supplier_code') ?: null,
                    weight: $r->get('weight') ?: null,
                    weightUom: $r->get('weight_uom') ?: null,
                    width: $r->get('width') ?: null,
                    height: $r->get('height') ?: null,
                    depth: $r->get('depth') ?: null,
                    dimensionUom: $r->get('dimension_uom') ?: null,
                    volume: $r->get('volume') ?: null,
                    volumeUom: $r->get('volume_uom') ?: null,
                    minimumOrderQuantity: $r->get('min_order_qty') ?: null,
                    orderMultiple: $r->get('order_multiple') ?: null,
                    orderUom: $r->get('order_uom') ?: null,
                    deliveryTimeMin: $r->get('delivery_time_min') ? (int) $r->get('delivery_time_min') : null,
                    deliveryTimeMax: $r->get('delivery_time_max') ? (int) $r->get('delivery_time_max') : null,
                    deliveryTimeUom: $deliveryTimeUom,
                    isOrderable: $r->getBoolean('is_orderable'),
                    makeToStock: $r->getBoolean('make_to_stock'),
                    isCuttable: $r->getBoolean('is_cuttable'),
                    packageTypeCode: $r->get('package_type_code') ?: null,
                    packages: $r->get('packages') ? (int) $r->get('packages') : null,
                    packagingStackable: $r->get('packaging_stackable') ? (int) $r->get('packaging_stackable') : null,
                    packageFragile: $r->getBoolean('package_fragile'),
                    packageBestBefore: $r->getBoolean('package_best_before'),
                ));
                $this->addFlash('success', 'Trade item updated.');
                return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
                $detail = ($get)(new GetTradeItemQuery($id));
            }
        }

        return $this->render('panel/pim/tradeitem/edit.html.twig', [
            'detail' => $detail,
            'error' => $error,
            'deliveryUoms' => E_DeliveryTimeUom::cases(),
        ]);
    }

    #[Route('/{id}/status', name: 'panel_trade_items_status', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function setStatus(int $pid, int $id, Request $request, SetTradeItemStatusHandler $setStatus): Response
    {
        if (!$this->isCsrfTokenValid('status-trade-item' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $status = E_ProductStatus::tryFrom((string) $request->request->get('status', ''));
            if ($status === null) {
                throw new \DomainException('Invalid status.');
            }
            ($setStatus)(new SetTradeItemStatusCommand($id, $status));
            $this->addFlash('success', 'Status updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $id]);
    }

    #[Route('/{id}/delete', name: 'panel_trade_items_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $pid, int $id, Request $request, DeleteTradeItemHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-trade-item' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteTradeItemCommand($id));
            $this->addFlash('success', 'Trade item deleted.');
            return $this->redirectToRoute('panel_trade_items_index', ['pid' => $pid]);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $id]);
        }
    }

    #[Route('/{id}/translations/{lang}', name: 'panel_trade_items_translation_edit',
        methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'lang' => '[a-z]{2}(-[A-Z]{2})?'])]
    public function translationEdit(int $pid, int $id, string $lang, Request $request, GetTradeItemHandler $get, UpsertTradeItemTranslationHandler $upsert): Response
    {
        $detail = ($get)(new GetTradeItemQuery($id));
        if ($detail->productId !== $pid) {
            throw $this->createNotFoundException();
        }

        $existing = $detail->translations[$lang] ?? null;
        $error = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit-trade-item-trans' . $id . '-' . $lang, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            try {
                ($upsert)(new UpsertTradeItemTranslationCommand(
                    tradeItemId: $id,
                    language: $lang,
                    title: (string) $request->request->get('title', ''),
                    shortDescription: $request->request->get('short_description') ?: null,
                    longDescription: $request->request->get('long_description') ?: null,
                    marketingText: $request->request->get('marketing_text') ?: null,
                    webText: $request->request->get('web_text') ?: null,
                ));
                $this->addFlash('success', 'Translation saved.');
                return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/tradeitem/translation_edit.html.twig', [
            'detail' => $detail,
            'lang' => $lang,
            'existing' => $existing,
            'error' => $error,
        ]);
    }
}
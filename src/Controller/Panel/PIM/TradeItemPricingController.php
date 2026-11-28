<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Pricing\DeleteTradeItemPriceCommand;
use App\PIM\Application\Command\Pricing\DeleteTradeItemVatCommand;
use App\PIM\Application\Command\Pricing\UpsertTradeItemPriceCommand;
use App\PIM\Application\Command\Pricing\UpsertTradeItemVatCommand;
use App\PIM\Application\CommandHandler\Pricing\DeleteTradeItemPriceHandler;
use App\PIM\Application\CommandHandler\Pricing\DeleteTradeItemVatHandler;
use App\PIM\Application\CommandHandler\Pricing\UpsertTradeItemPriceHandler;
use App\PIM\Application\CommandHandler\Pricing\UpsertTradeItemVatHandler;
use App\PIM\Domain\Enum\Pricing\E_VatType;
use App\PIM\Domain\Repository\I_TradeItemRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/products/{pid}/trade-items/{tid}/pricing', requirements: ['pid' => '\d+', 'tid' => '\d+'])]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class TradeItemPricingController extends AbstractController
{
    public function __construct(private readonly I_TradeItemRepository $tradeItems) {}

    #[Route('/price/upsert', name: 'panel_trade_item_price_upsert', methods: ['POST'])]
    public function upsertPrice(int $pid, int $tid, Request $request, UpsertTradeItemPriceHandler $upsert): Response
    {
        if (!$this->isCsrfTokenValid('upsert-price' . $tid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $startRaw = $request->request->get('start_date');
            $endRaw = $request->request->get('end_date');
            ($upsert)(new UpsertTradeItemPriceCommand(
                tradeItemId: $tid,
                priceListId: (int) $request->request->get('price_list_id', 0),
                netPrice: $request->request->get('net_price') ?: null,
                grossPrice: $request->request->get('gross_price') ?: null,
                suggestedPrice: $request->request->get('suggested_price') ?: null,
                externalPriceId: $request->request->get('external_price_id') ?: null,
                startDate: $startRaw ? new \DateTimeImmutable((string) $startRaw) : null,
                endDate: $endRaw ? new \DateTimeImmutable((string) $endRaw) : null,
                priceOnRequest: $request->request->getBoolean('price_on_request'),
            ));
            $this->addFlash('success', 'Price saved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $tid]);
    }

    #[Route('/price/{priceId}/delete', name: 'panel_trade_item_price_delete', methods: ['POST'], requirements: ['priceId' => '\d+'])]
    public function deletePrice(int $pid, int $tid, int $priceId, Request $request, DeleteTradeItemPriceHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-price' . $priceId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteTradeItemPriceCommand($priceId));
            $this->addFlash('success', 'Price removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $tid]);
    }

    #[Route('/vat/upsert', name: 'panel_trade_item_vat_upsert', methods: ['POST'])]
    public function upsertVat(int $pid, int $tid, Request $request, UpsertTradeItemVatHandler $upsert): Response
    {
        if (!$this->isCsrfTokenValid('upsert-vat' . $tid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($upsert)(new UpsertTradeItemVatCommand(
                tradeItemId: $tid,
                countryCode: (string) $request->request->get('country_code', ''),
                vatCode: (string) $request->request->get('vat_code', 'STANDARD'),
                vatRate: (string) $request->request->get('vat_rate', '0'),
                vatType: E_VatType::tryFrom((string) $request->request->get('vat_type')) ?? E_VatType::Standard,
            ));
            $this->addFlash('success', 'VAT rate saved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $tid]);
    }

    #[Route('/vat/{country}/delete', name: 'panel_trade_item_vat_delete', methods: ['POST'], requirements: ['country' => '[A-Za-z]{2}'])]
    public function deleteVat(int $pid, int $tid, string $country, Request $request, DeleteTradeItemVatHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-vat' . $tid . $country, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteTradeItemVatCommand($tid, strtoupper($country)));
            $this->addFlash('success', 'VAT rate removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_trade_items_show', ['pid' => $pid, 'id' => $tid]);
    }
}
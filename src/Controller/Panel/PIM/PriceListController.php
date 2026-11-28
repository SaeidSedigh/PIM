<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Pricing\CreatePriceListCommand;
use App\PIM\Application\Command\Pricing\DeletePriceListCommand;
use App\PIM\Application\Command\Pricing\UpdatePriceListCommand;
use App\PIM\Application\CommandHandler\Pricing\CreatePriceListHandler;
use App\PIM\Application\CommandHandler\Pricing\DeletePriceListHandler;
use App\PIM\Application\CommandHandler\Pricing\UpdatePriceListHandler;
use App\PIM\Application\Query\Pricing\ListPriceListsQuery;
use App\PIM\Application\Query\Channel\ListChannelsQuery;
use App\PIM\Application\QueryHandler\Pricing\ListPriceListsHandler;
use App\PIM\Application\QueryHandler\Channel\ListChannelsHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/price-lists')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class PriceListController extends AbstractController
{
    #[Route('', name: 'panel_price_lists_index', methods: ['GET'])]
    public function index(ListPriceListsHandler $list): Response
    {
        return $this->render('panel/pim/pricelist/index.html.twig', [
            'items' => ($list)(new ListPriceListsQuery()),
        ]);
    }

    #[Route('/new', name: 'panel_price_lists_new', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        CreatePriceListHandler $create,
        ListChannelsHandler $listChannels,
    ): Response {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $form = ['code' => '', 'name' => '', 'currency' => 'EUR', 'country' => '', 'channel_id' => 0, 'is_default' => false];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-price-list', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $form = [
                'code' => trim((string) $request->request->get('code', '')),
                'name' => trim((string) $request->request->get('name', '')),
                'currency' => trim((string) $request->request->get('currency', 'EUR')),
                'country' => trim((string) $request->request->get('country_code', '')),
                'channel_id' => (int) $request->request->get('channel_id', 0),
                'is_default' => $request->request->getBoolean('is_default'),
            ];
            try {
                $id = ($create)(new CreatePriceListCommand(
                    workstationId: $wsId,
                    code: $form['code'],
                    name: $form['name'],
                    currency: $form['currency'],
                    countryCode: $form['country'] !== '' ? $form['country'] : null,
                    channelId: $form['channel_id'] > 0 ? $form['channel_id'] : null,
                    isDefault: $form['is_default'],
                ));
                $this->addFlash('success', 'Price list created.');
                return $this->redirectToRoute('panel_price_lists_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/pricelist/new.html.twig', [
            'error' => $error,
            'form' => $form,
            'channels' => ($listChannels)(new ListChannelsQuery(true)),
        ]);
    }

    #[Route('/{id}', name: 'panel_price_lists_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, ListPriceListsHandler $list, ListChannelsHandler $listChannels): Response
    {
        $all = ($list)(new ListPriceListsQuery());
        $item = null;
        foreach ($all as $l) {
            if ($l->id === $id) { $item = $l; break; }
        }
        if ($item === null) {
            throw $this->createNotFoundException();
        }

        return $this->render('panel/pim/pricelist/show.html.twig', [
            'item' => $item,
            'channels' => ($listChannels)(new ListChannelsQuery(true)),
        ]);
    }

    #[Route('/{id}/update', name: 'panel_price_lists_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, UpdatePriceListHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-price-list' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $channelId = (int) $request->request->get('channel_id', 0);
            ($update)(new UpdatePriceListCommand(
                priceListId: $id,
                name: (string) $request->request->get('name', ''),
                countryCode: $request->request->get('country_code') ?: null,
                channelId: $channelId > 0 ? $channelId : null,
                isDefault: $request->request->getBoolean('is_default'),
                isActive: $request->request->getBoolean('is_active'),
            ));
            $this->addFlash('success', 'Price list updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_price_lists_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'panel_price_lists_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, DeletePriceListHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-price-list' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeletePriceListCommand($id));
            $this->addFlash('success', 'Price list deleted.');
            return $this->redirectToRoute('panel_price_lists_index');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('panel_price_lists_show', ['id' => $id]);
        }
    }
}
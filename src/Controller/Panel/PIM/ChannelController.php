<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Channel\CreateChannelCommand;
use App\PIM\Application\Command\Channel\DeleteChannelCommand;
use App\PIM\Application\Command\Channel\UpdateChannelCommand;
use App\PIM\Application\CommandHandler\Channel\CreateChannelHandler;
use App\PIM\Application\CommandHandler\Channel\DeleteChannelHandler;
use App\PIM\Application\CommandHandler\Channel\UpdateChannelHandler;
use App\PIM\Application\Query\Channel\ListChannelsQuery;
use App\PIM\Application\QueryHandler\Channel\ListChannelsHandler;
use App\PIM\Domain\Enum\Channel\E_ChannelType;
use App\Domain\User\Entity\M_User;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/channels')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ChannelController extends AbstractController
{
    #[Route('', name: 'panel_channels_index', methods: ['GET'])]
    public function index(ListChannelsHandler $list): Response
    {
        return $this->render('panel/pim/channel/index.html.twig', [
            'items' => ($list)(new ListChannelsQuery()),
        ]);
    }

    #[Route('/new', name: 'panel_channels_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateChannelHandler $create): Response
    {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) throw $this->createNotFoundException('No workstation.');

        $error = null;
        $form = ['code' => '', 'name' => '', 'type' => 'WEB', 'base_url' => '', 'sort_order' => 0];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-channel', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $form = [
                'code' => trim((string) $request->request->get('code', '')),
                'name' => trim((string) $request->request->get('name', '')),
                'type' => (string) $request->request->get('type', 'WEB'),
                'base_url' => trim((string) $request->request->get('base_url', '')),
                'sort_order' => (int) $request->request->get('sort_order', 0),
            ];
            try {
                $id = ($create)(new CreateChannelCommand(
                    workstationId: $wsId,
                    code: $form['code'],
                    name: $form['name'],
                    type: E_ChannelType::from($form['type']),
                    baseUrl: $form['base_url'] !== '' ? $form['base_url'] : null,
                    sortOrder: $form['sort_order'],
                ));
                $this->addFlash('success', 'Channel created.');
                return $this->redirectToRoute('panel_channels_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/channel/new.html.twig', [
            'error' => $error, 'form' => $form, 'types' => E_ChannelType::cases(),
        ]);
    }

    #[Route('/{id}', name: 'panel_channels_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, ListChannelsHandler $list): Response
    {
        $all = ($list)(new ListChannelsQuery());
        $item = null;
        foreach ($all as $c) {
            if ($c->id === $id) { $item = $c; break; }
        }
        if ($item === null) throw $this->createNotFoundException();

        return $this->render('panel/pim/channel/show.html.twig', [
            'item' => $item,
            'types' => E_ChannelType::cases(),
        ]);
    }

    #[Route('/{id}/update', name: 'panel_channels_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, UpdateChannelHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-channel' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($update)(new UpdateChannelCommand(
                channelId: $id,
                name: (string) $request->request->get('name', ''),
                type: E_ChannelType::from((string) $request->request->get('type', 'WEB')),
                baseUrl: $request->request->get('base_url') ?: null,
                sortOrder: (int) $request->request->get('sort_order', 0),
                isActive: $request->request->getBoolean('is_active'),
            ));
            $this->addFlash('success', 'Channel updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_channels_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'panel_channels_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, DeleteChannelHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-channel' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteChannelCommand($id));
            $this->addFlash('success', 'Channel deleted.');
            return $this->redirectToRoute('panel_channels_index');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('panel_channels_show', ['id' => $id]);
        }
    }
}
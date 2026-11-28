<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Service\Channel\Message\SyncProductToChannelMessage;
use App\PIM\Domain\Entity\Sync\M_SyncDlq;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use App\Domain\User\Entity\M_User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/sync-dlq')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class SyncDlqController extends AbstractController
{
    public function __construct(
        private readonly I_SyncDlqRepository $dlq,
        private readonly MessageBusInterface $bus,
    ) {}

    #[Route('', name: 'panel_sync_dlq_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panel/pim/syncdlq/index.html.twig', [
            'open' => $this->dlq->findAllOpen(),
            'recent' => $this->dlq->findAll(50),
        ]);
    }

    #[Route('/{id}', name: 'panel_sync_dlq_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        $entry = $this->dlq->findOneById($id)
            ?? throw $this->createNotFoundException();

        return $this->render('panel/pim/syncdlq/show.html.twig', [
            'entry' => $entry,
            'payloadJson' => json_encode($entry->getPayload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }

    #[Route('/{id}/retry', name: 'panel_sync_dlq_retry', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function retry(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('retry-dlq' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $entry = $this->dlq->findOneById($id)
            ?? throw $this->createNotFoundException();

        $this->bus->dispatch(new SyncProductToChannelMessage(
            (int) $entry->getProduct()->getId(),
            (int) $entry->getChannel()->getId(),
            isRetry: true,
        ));
        $this->addFlash('success', 'Retry dispatched.');

        return $this->redirectToRoute('panel_sync_dlq_show', ['id' => $id]);
    }

    #[Route('/{id}/resolve', name: 'panel_sync_dlq_resolve', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function resolve(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('resolve-dlq' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $entry = $this->dlq->findOneById($id)
            ?? throw $this->createNotFoundException();

        /** @var M_User $user */
        $user = $this->getUser();
        $entry->resolve($user);
        $this->dlq->save($entry);

        $this->addFlash('success', 'DLQ entry marked as resolved (manually dismissed).');
        return $this->redirectToRoute('panel_sync_dlq_index');
    }

    #[Route('/{id}/delete', name: 'panel_sync_dlq_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-dlq' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $entry = $this->dlq->findOneById($id)
            ?? throw $this->createNotFoundException();

        $this->dlq->remove($entry);
        $this->addFlash('success', 'DLQ entry deleted permanently.');
        return $this->redirectToRoute('panel_sync_dlq_index');
    }
}
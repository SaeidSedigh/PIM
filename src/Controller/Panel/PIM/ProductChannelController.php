<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Channel\PublishProductToChannelCommand;
use App\PIM\Application\Command\Channel\UnpublishProductFromChannelCommand;
use App\PIM\Application\CommandHandler\Channel\PublishProductToChannelHandler;
use App\PIM\Application\CommandHandler\Channel\UnpublishProductFromChannelHandler;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/products/{pid}/channels', requirements: ['pid' => '\d+'])]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProductChannelController extends AbstractController
{
    #[Route('/{channelId}/publish', name: 'panel_products_channels_publish', methods: ['POST'], requirements: ['channelId' => '\d+'])]
    public function publish(int $pid, int $channelId, Request $request,
     PublishProductToChannelHandler $publish): Response
    {
        if (!$this->isCsrfTokenValid('publish-channel' . $pid . '-' . $channelId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($publish)(new PublishProductToChannelCommand($pid, $channelId));
            $this->addFlash('success', 'Product queued for sync on this channel.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }

    #[Route('/{channelId}/unpublish', name: 'panel_products_channels_unpublish', methods: ['POST'], requirements: ['channelId' => '\d+'])]
    public function unpublish(int $pid, int $channelId, Request $request, UnpublishProductFromChannelHandler $unpublish): Response
    {
        if (!$this->isCsrfTokenValid('unpublish-channel' . $pid . '-' . $channelId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($unpublish)(new UnpublishProductFromChannelCommand($pid, $channelId));
            $this->addFlash('success', 'Product removed from this channel.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }
}
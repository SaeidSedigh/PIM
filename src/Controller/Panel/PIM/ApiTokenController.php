<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\Domain\Entity\User\M_User;

use App\PIM\Application\Command\ApiToken\CreateApiTokenCommand;
use App\PIM\Application\Command\ApiToken\RevokeApiTokenCommand;
use App\PIM\Application\CommandHandler\ApiToken\CreateApiTokenHandler;
use App\PIM\Application\CommandHandler\ApiToken\RevokeApiTokenHandler;
use App\PIM\Application\Query\ApiToken\ListApiTokensQuery;
use App\PIM\Application\QueryHandler\ApiToken\ListApiTokensHandler;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/api-tokens')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ApiTokenController extends AbstractController
{
    #[Route('', name: 'panel_api_tokens_index', methods: ['GET'])]
    public function index(ListApiTokensHandler $list): Response
    {
        return $this->render('panel/pim/ApiToken/index.html.twig', [
            'tokens' => ($list)(new ListApiTokensQuery()),
        ]);
    }

    #[Route('/new', name: 'panel_api_tokens_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateApiTokenHandler $create): Response
    {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $name = '';
        $ttlDays = 365;
        $created = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-api-token', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $name = trim((string) $request->request->get('name', ''));
            $ttlDays = (int) $request->request->get('ttl_days', 365);

            try {
                $created = ($create)(new CreateApiTokenCommand(
                    workstationId: $wsId,
                    userId: (int) $user->getId(),
                    name: $name,
                    ttlDays: $ttlDays,
                ));
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/ApiToken/new.html.twig', [
            'error' => $error,
            'name' => $name,
            'ttlDays' => $ttlDays,
            'created' => $created,
        ]);
    }

    #[Route('/{id}/revoke', name: 'panel_api_tokens_revoke', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function revoke(int $id, Request $request, RevokeApiTokenHandler $revoke): Response
    {
        if (!$this->isCsrfTokenValid('revoke-api-token' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($revoke)(new RevokeApiTokenCommand($id));
            $this->addFlash('success', 'Token revoked. It stops working immediately.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_api_tokens_index');
    }
}
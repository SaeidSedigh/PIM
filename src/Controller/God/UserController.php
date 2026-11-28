<?php

declare(strict_types=1);

namespace App\Controller\God;

use App\Application\User\Command\CreateHeadUserCommand;
use App\Application\User\Command\ToggleUserActiveCommand;
use App\Application\User\CommandHandler\CreateHeadUserHandler;
use App\Application\User\CommandHandler\ToggleUserActiveHandler;
use App\Application\User\Query\ListHeadsQuery;
use App\Application\User\QueryHandler\ListHeadsHandler;
use App\Form\CreateHeadUserType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/god/users')]
#[IsGranted('ROLE_GOD')]
final class UserController extends AbstractController
{
    #[Route('', name: 'god_users_index', methods: ['GET'])]
    public function index(ListHeadsHandler $listHeads): Response
    {
        return $this->render('god/users/index.html.twig', [
            'tree' => ($listHeads)(new ListHeadsQuery()),
        ]);
    }

    #[Route('/new', name: 'god_users_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateHeadUserHandler $create): Response
    {
        $form = $this->createForm(CreateHeadUserType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                ($create)(new CreateHeadUserCommand(
                    username: $form->get('username')->getData(),
                    plainPassword: $form->get('plainPassword')->getData(),
                ));
                $this->addFlash('success', 'Head user created.');
                return $this->redirectToRoute('god_users_index');
            } catch (\DomainException $e) {
                $form->addError(new \Symfony\Component\Form\FormError($e->getMessage()));
            }
        }

        return $this->render('god/users/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/toggle', name: 'god_users_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(int $id, Request $request, ToggleUserActiveHandler $toggle): Response
    {
        if (!$this->isCsrfTokenValid('toggle' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            ($toggle)(new ToggleUserActiveCommand(
                userId: $id,
                activate: $request->request->getBoolean('activate'),
            ));
            $this->addFlash('success', 'User state updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('god_users_index');
    }
}
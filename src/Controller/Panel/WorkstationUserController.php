<?php

declare(strict_types=1);

namespace App\Controller\Panel;

use App\Application\User\Service\UserManagementService;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;
use App\Form\CreateSubUserType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/users')]
#[IsGranted('WORKSTATION_USER_VIEW')]
final class WorkstationUserController extends AbstractController
{
    public function __construct(private readonly I_UserRepository $users) {}

    #[Route('', name: 'panel_users_index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var M_User $head */
        $head = $this->getUser();

        return $this->render('panel/users/index.html.twig', [
            'head' => $head,
            'subs' => $this->users->findSubUsersOf((int) $head->getId()),
        ]);
    }

    #[Route('/new', name: 'panel_users_new', methods: ['GET', 'POST'])]
    #[IsGranted('WORKSTATION_USER_CREATE')]
    public function create(Request $request, UserManagementService $service): Response
    {
        /** @var M_User $head */
        $head = $this->getUser();

        $form = $this->createForm(CreateSubUserType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $service->createSubUser(
                    $head,
                    $form->get('username')->getData(),
                    $form->get('plainPassword')->getData(),
                    $form->get('role')->getData(),
                );
                $this->addFlash('success', 'Sub-user created.');
                return $this->redirectToRoute('panel_users_index');
            } catch (\DomainException $e) {
                $form->addError(new \Symfony\Component\Form\FormError($e->getMessage()));
            }
        }

        return $this->render('panel/users/new.html.twig', ['form' => $form]);
    }
}
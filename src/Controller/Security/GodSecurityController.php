<?php

declare(strict_types=1);

namespace App\Controller\Security;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class GodSecurityController extends AbstractController
{
    #[Route('/system/god/login', name: 'god_login')]
    public function login(AuthenticationUtils $auth): Response
    {
        return $this->render('security/god_login.html.twig', [
            'last_username' => $auth->getLastUsername(),
            'error'         => $auth->getLastAuthenticationError(),
        ]);
    }

    #[Route('/system/god/logout', name: 'god_logout')]
    public function logout(): never
    {
        throw new \LogicException('Intercepted by the firewall.');
    }
}
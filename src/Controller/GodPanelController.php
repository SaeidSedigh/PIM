<?php
declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class GodPanelController extends AbstractController
{
    #[Route('/system/god/dashboard', name: 'godPanel_dashboard')]
    public function dashboard(): Response
    {
        return $this->render('panel/dashboard.html.twig', [
            'notifications' => [
                ['title' => 'some other oriental shi', 'body' => '342 products imported.'],
                ['title' => 'Low stock',       'body' => '7 trade items below threshold.'],
            ],
        ]);
    }
}
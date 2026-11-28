<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Manufacturer\CreateManufacturerCommand;
use App\PIM\Application\Command\Manufacturer\ToggleManufacturerCommand;
use App\PIM\Application\Command\Manufacturer\UpdateManufacturerCommand;

use App\PIM\Application\CommandHandler\Manufacturer\CreateManufacturerHandler;
use App\PIM\Application\CommandHandler\Manufacturer\ToggleManufacturerHandler;
use App\PIM\Application\CommandHandler\Manufacturer\UpdateManufacturerHandler;

use App\PIM\Application\Query\Manufacturer\GetManufacturerQuery;
use App\PIM\Application\Query\Manufacturer\ListManufacturersQuery;

use App\PIM\Application\QueryHandler\Manufacturer\GetManufacturerHandler;
use App\PIM\Application\QueryHandler\Manufacturer\ListManufacturersHandler;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/manufacturers')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ManufacturerController extends AbstractController
{
    #[Route('', name: 'panel_manufacturers_index', methods: ['GET'])]
    public function index(ListManufacturersHandler $list): Response
    {
        return $this->render('panel/PIM/manufacturer/index.html.twig', [
            'items' => ($list)(new ListManufacturersQuery()),
        ]);
    }

    #[Route('/new', name: 'panel_manufacturers_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateManufacturerHandler $create): Response
    {
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $name = '';
        $countryCode = '';
        $externalId = '';

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-manufacturer', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $name = (string) $request->request->get('name', '');
            $countryCode = (string) $request->request->get('country_code', '');
            $externalId = (string) $request->request->get('external_id', '');

            try {
                $id = ($create)(new CreateManufacturerCommand(
                    workstationId: $wsId,
                    name: $name,
                    countryCode: $countryCode !== '' ? $countryCode : null,
                    externalId: $externalId !== '' ? $externalId : null,
                ));
                $this->addFlash('success', 'Manufacturer created.');
                return $this->redirectToRoute('panel_manufacturers_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/PIM/manufacturer/new.html.twig', [
            'error' => $error,
            'name' => $name,
            'countryCode' => $countryCode,
            'externalId' => $externalId,
        ]);
    }

    #[Route('/{id}', name: 'panel_manufacturers_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, GetManufacturerHandler $get): Response
    {
        return $this->render('panel/pim/manufacturer/show.html.twig', [
            'item' => ($get)(new GetManufacturerQuery($id)),
        ]);
    }

    #[Route('/{id}/update', name: 'panel_manufacturers_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, UpdateManufacturerHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-manufacturer' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($update)(new UpdateManufacturerCommand(
                manufacturerId: $id,
                name: (string) $request->request->get('name', ''),
                countryCode: $request->request->get('country_code') ?: null,
                externalId: $request->request->get('external_id') ?: null,
            ));
            $this->addFlash('success', 'Manufacturer updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_manufacturers_show', ['id' => $id]);
    }

    #[Route('/{id}/toggle', name: 'panel_manufacturers_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(int $id, Request $request, ToggleManufacturerHandler $toggle): Response
    {
        if (!$this->isCsrfTokenValid('toggle-manufacturer' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($toggle)(new ToggleManufacturerCommand(
                manufacturerId: $id,
                activate: $request->request->getBoolean('activate'),
            ));
            $this->addFlash('success', 'Manufacturer state updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_manufacturers_show', ['id' => $id]);
    }
}
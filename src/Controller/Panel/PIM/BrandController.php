<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;
use App\PIM\Application\Command\Brand\CreateBrandCommand;
use App\PIM\Application\Command\Brand\ToggleBrandCommand;
use App\PIM\Application\Command\Brand\UpdateBrandCommand;

use App\PIM\Application\CommandHandler\Brand\CreateBrandHandler;
use App\PIM\Application\CommandHandler\Brand\ToggleBrandHandler;
use App\PIM\Application\CommandHandler\Brand\UpdateBrandHandler;

use App\PIM\Application\Query\Brand\ListBrandsQuery;
use App\PIM\Application\Query\Brand\GetBrandQuery;
use App\PIM\Application\Query\Manufacturer\ListManufacturersQuery;

use App\PIM\Application\QueryHandler\Brand\GetBrandHandler;
use App\PIM\Application\QueryHandler\Brand\ListBrandsHandler;
use App\PIM\Application\QueryHandler\Manufacturer\ListManufacturersHandler;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/brands')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class BrandController extends AbstractController
{
    #[Route('', name: 'panel_brands_index', methods: ['GET'])]
    public function index(Request $request, ListBrandsHandler $list, ListManufacturersHandler $listMfrs): Response
    {
        $manufacturerId = $request->query->getInt('manufacturer', 0) ?: null;

        return $this->render('panel/pim/brand/index.html.twig', [
            'items' => ($list)(new ListBrandsQuery($manufacturerId)),
            'manufacturers' => ($listMfrs)(new ListManufacturersQuery()),
            'selectedManufacturerId' => $manufacturerId,
        ]);
    }

    #[Route('/new', name: 'panel_brands_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateBrandHandler $create, ListManufacturersHandler $listMfrs): Response
    {
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $manufacturers = ($listMfrs)(new ListManufacturersQuery(true));
        if ($manufacturers === []) {
            $this->addFlash('error', 'Create at least one active manufacturer first.');
            return $this->redirectToRoute('panel_manufacturers_new');
        }

        $error = null;
        $name = '';
        $manufacturerId = (int) $request->query->get('manufacturer', $manufacturers[0]->id);
        $logoUrl = '';

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-brand', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $name = (string) $request->request->get('name', '');
            $manufacturerId = (int) $request->request->get('manufacturer_id', 0);
            $logoUrl = (string) $request->request->get('logo_url', '');

            try {
                $id = ($create)(new CreateBrandCommand(
                    workstationId: $wsId,
                    name: $name,
                    manufacturerId: $manufacturerId,
                    logoUrl: $logoUrl !== '' ? $logoUrl : null,
                ));
                $this->addFlash('success', 'Brand created.');
                return $this->redirectToRoute('panel_brands_index', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('Panel/PIM/Brand/new.html.twig', [
            'error' => $error,
            'name' => $name,
            'manufacturerId' => $manufacturerId,
            'logoUrl' => $logoUrl,
            'manufacturers' => $manufacturers,
        ]);
    }
    
    #[Route('/{id}', name: 'panel_brands_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, GetBrandHandler $get, ListManufacturersHandler $listMfrs): Response
    {
        return $this->render('Panel/PIM/Brand/show.html.twig', [
            'item' => ($get)(new GetBrandQuery($id)),
            'manufacturers' => ($listMfrs)(new ListManufacturersQuery()),
        ]);
    }

    #[Route('/{id}/update', name: 'panel_brands_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, UpdateBrandHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-brand' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($update)(new UpdateBrandCommand(
                brandId: $id,
                name: (string) $request->request->get('name', ''),
                manufacturerId: (int) $request->request->get('manufacturer_id', 0),
                logoUrl: $request->request->get('logo_url') ?: null,
            ));
            $this->addFlash('success', 'Brand updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_brands_index', ['id' => $id]);
    }

    #[Route('/{id}/toggle', name: 'panel_brands_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(int $id, Request $request, ToggleBrandHandler $toggle): Response
    {
        if (!$this->isCsrfTokenValid('toggle-brand' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($toggle)(new ToggleBrandCommand(
                brandId: $id,
                activate: $request->request->getBoolean('activate'),
            ));
            $this->addFlash('success', 'Brand state updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_brands_index', ['id' => $id]);
    }
}
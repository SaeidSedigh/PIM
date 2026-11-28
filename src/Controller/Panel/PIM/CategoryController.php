<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Category\CreateCategoryCommand;
use App\PIM\Application\Command\Category\DeleteCategoryCommand;
use App\PIM\Application\Command\Category\MoveCategoryCommand;
use App\PIM\Application\Command\Category\RenameCategoryCommand;
use App\PIM\Application\Command\Category\ToggleCategoryActiveCommand;
use App\PIM\Application\CommandHandler\Category\CreateCategoryHandler;
use App\PIM\Application\CommandHandler\Category\DeleteCategoryHandler;
use App\PIM\Application\CommandHandler\Category\MoveCategoryHandler;
use App\PIM\Application\CommandHandler\Category\RenameCategoryHandler;
use App\PIM\Application\CommandHandler\Category\ToggleCategoryActiveHandler;
use App\PIM\Application\Query\Category\GetCategoryQuery;
use App\PIM\Application\Query\Category\GetCategoryTreeQuery;
use App\PIM\Application\Query\Category\ListCategoriesQuery;
use App\PIM\Application\QueryHandler\Category\GetCategoryHandler;
use App\PIM\Application\QueryHandler\Category\GetCategoryTreeHandler;
use App\PIM\Application\QueryHandler\Category\ListCategoriesHandler;
use App\Domain\User\Entity\M_User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/categories')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class CategoryController extends AbstractController
{
    #[Route('', name: 'panel_categories_index', methods: ['GET'])]
    public function index(GetCategoryTreeHandler $getTree): Response
    {
        return $this->render('panel/pim/category/index.html.twig', [
            'tree' => ($getTree)(new GetCategoryTreeQuery()),
        ]);
    }

    #[Route('/new', name: 'panel_categories_new', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        CreateCategoryHandler $create,
        ListCategoriesHandler $listAll,
    ): Response {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $code = '';
        $name = '';
        $parentId = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-category', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $code = (string) $request->request->get('code', '');
            $name = (string) $request->request->get('name', '');
            $parentRaw = $request->request->get('parent_id');
            $parentId = $parentRaw !== '' && $parentRaw !== null ? (int) $parentRaw : null;

            try {
                $id = ($create)(new CreateCategoryCommand(
                    workstationId: $wsId,
                    code: $code,
                    parentId: $parentId,
                    language: 'en',
                    name: $name,
                ));
                $this->addFlash('success', 'Category created.');
                return $this->redirectToRoute('panel_categories_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/category/new.html.twig', [
            'error' => $error,
            'code' => $code,
            'name' => $name,
            'parentId' => $parentId,
            'allCategories' => ($listAll)(new ListCategoriesQuery()),
        ]);
    }

    #[Route('/{id}', name: 'panel_categories_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, GetCategoryHandler $get, ListCategoriesHandler $listAll): Response
    {
        return $this->render('panel/pim/category/show.html.twig', [
            'detail' => ($get)(new GetCategoryQuery($id)),
            'allCategories' => ($listAll)(new ListCategoriesQuery()),
        ]);
    }

    #[Route('/{id}/rename', name: 'panel_categories_rename', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function rename(int $id, Request $request, RenameCategoryHandler $rename): Response
    {
        if (!$this->isCsrfTokenValid('rename-cat' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($rename)(new RenameCategoryCommand(
                categoryId: $id,
                language: (string) ($request->request->get('language') ?: 'en'),
                name: (string) $request->request->get('name', ''),
                description: $request->request->get('description') ?: null,
                slug: $request->request->get('slug') ?: null,
            ));
            $this->addFlash('success', 'Category updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_categories_show', ['id' => $id]);
    }

    #[Route('/{id}/move', name: 'panel_categories_move', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function move(int $id, Request $request, MoveCategoryHandler $move): Response
    {
        if (!$this->isCsrfTokenValid('move-cat' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            $parentRaw = $request->request->get('new_parent_id');
            ($move)(new MoveCategoryCommand(
                categoryId: $id,
                newParentId: $parentRaw !== '' && $parentRaw !== null ? (int) $parentRaw : null,
                newSortOrder: (int) $request->request->get('new_sort_order', 0),
            ));
            $this->addFlash('success', 'Category moved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_categories_show', ['id' => $id]);
    }

    #[Route('/{id}/toggle', name: 'panel_categories_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(int $id, Request $request, ToggleCategoryActiveHandler $toggle): Response
    {
        if (!$this->isCsrfTokenValid('toggle-cat' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($toggle)(new ToggleCategoryActiveCommand(
                categoryId: $id,
                activate: $request->request->getBoolean('activate'),
            ));
            $this->addFlash('success', 'Category state updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_categories_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'panel_categories_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, DeleteCategoryHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-cat' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($delete)(new DeleteCategoryCommand($id));
            $this->addFlash('success', 'Category deleted.');
            return $this->redirectToRoute('panel_categories_index');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('panel_categories_show', ['id' => $id]);
        }
    }
}
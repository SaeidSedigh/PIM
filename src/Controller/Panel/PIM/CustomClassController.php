<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\CustomClass\AddFeatureToClassCommand;
use App\PIM\Application\Command\CustomClass\AddValueToFeatureCommand;
use App\PIM\Application\Command\CustomClass\CreateCustomClassCommand;
use App\PIM\Application\Command\CustomClass\DeleteCustomClassCommand;
use App\PIM\Application\Command\CustomClass\RemoveFeatureFromClassCommand;
use App\PIM\Application\Command\CustomClass\RemoveValueFromFeatureCommand;
use App\PIM\Application\Command\CustomClass\UpdateCustomClassCommand;
use App\PIM\Application\Command\CustomClass\UpdateFeatureCommand;
use App\PIM\Application\CommandHandler\CustomClass\AddFeatureToClassHandler;
use App\PIM\Application\CommandHandler\CustomClass\AddValueToFeatureHandler;
use App\PIM\Application\CommandHandler\CustomClass\CreateCustomClassHandler;
use App\PIM\Application\CommandHandler\CustomClass\DeleteCustomClassHandler;
use App\PIM\Application\CommandHandler\CustomClass\RemoveFeatureFromClassHandler;
use App\PIM\Application\CommandHandler\CustomClass\RemoveValueFromFeatureHandler;
use App\PIM\Application\CommandHandler\CustomClass\UpdateCustomClassHandler;
use App\PIM\Application\CommandHandler\CustomClass\UpdateFeatureHandler;
use App\PIM\Application\Query\CustomClass\GetCustomClassQuery;
use App\PIM\Application\Query\CustomClass\ListCustomClassesQuery;
use App\PIM\Application\QueryHandler\CustomClass\GetCustomClassHandler;
use App\PIM\Application\QueryHandler\CustomClass\ListCustomClassesHandler;
use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;
use App\Domain\User\Entity\M_User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/custom-classes')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class CustomClassController extends AbstractController
{
    #[Route('', name: 'panel_custom_classes_index', methods: ['GET'])]
    public function index(Request $request, ListCustomClassesHandler $list): Response
    {
        return $this->render('panel/pim/CustomClass/index.html.twig', [
            'items' => ($list)(new ListCustomClassesQuery(
                includeDeprecated: $request->query->getBoolean('include_deprecated'),
            )),
            'includeDeprecated' => $request->query->getBoolean('include_deprecated'),
        ]);
    }

    #[Route('/new', name: 'panel_custom_classes_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateCustomClassHandler $create): Response
    {
        /** @var M_User $user */
        $user = $this->getUser();
        $wsId = $user->getWorkStationId();
        if ($wsId === null) {
            throw $this->createNotFoundException('You are not assigned to a workstation.');
        }

        $error = null;
        $code = '';
        $name = '';
        $description = '';

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new-custom-class', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $code = (string) $request->request->get('code', '');
            $name = (string) $request->request->get('name', '');
            $description = (string) $request->request->get('description', '');

            try {
                $id = ($create)(new CreateCustomClassCommand(
                    workstationId: $wsId,
                    code: $code,
                    name: $name,
                    description: $description !== '' ? $description : null,
                ));
                $this->addFlash('success', 'Custom class created.');
                return $this->redirectToRoute('panel_custom_classes_show', ['id' => $id]);
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('panel/pim/customclass/new.html.twig', [
            'error' => $error,
            'code' => $code,
            'name' => $name,
            'description' => $description,
        ]);
    }

    #[Route('/{id}', name: 'panel_custom_classes_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, GetCustomClassHandler $get): Response
    {
        return $this->render('panel/pim/customclass/show.html.twig', [
            'detail' => ($get)(new GetCustomClassQuery($id)),
            'allTypes' => E_CustomFeatureType::cases(),
        ]);
    }

    #[Route('/{id}/update', name: 'panel_custom_classes_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, UpdateCustomClassHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-custom-class' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($update)(new UpdateCustomClassCommand(
                classId: $id,
                name: (string) $request->request->get('name', ''),
                description: $request->request->get('description') ?: null,
                isDeprecated: $request->request->getBoolean('is_deprecated'),
            ));
            $this->addFlash('success', 'Custom class updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $id]);
    }

    #[Route('/{id}/delete', name: 'panel_custom_classes_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, DeleteCustomClassHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('delete-custom-class' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteCustomClassCommand($id));
            $this->addFlash('success', 'Custom class deleted.');
            return $this->redirectToRoute('panel_custom_classes_index');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('panel_custom_classes_show', ['id' => $id]);
        }
    }

    // ---- Features ----

    #[Route('/{id}/features/add', name: 'panel_custom_classes_feature_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function featureAdd(int $id, Request $request, AddFeatureToClassHandler $add): Response
    {
        if (!$this->isCsrfTokenValid('add-feature' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($add)(new AddFeatureToClassCommand(
                classId: $id,
                code: (string) $request->request->get('code', ''),
                label: (string) $request->request->get('label', ''),
                type: E_CustomFeatureType::from((string) $request->request->get('type', 'A')),
                unitCode: $request->request->get('unit_code') ?: null,
                helpText: $request->request->get('help_text') ?: null,
                sortOrder: (int) $request->request->get('sort_order', 0),
                isRequired: $request->request->getBoolean('is_required'),
                isFilterable: $request->request->getBoolean('is_filterable'),
                isComparable: $request->request->getBoolean('is_comparable'),
            ));
            $this->addFlash('success', 'Feature added.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $id]);
    }

    #[Route('/features/{fid}/update', name: 'panel_custom_features_update', methods: ['POST'], requirements: ['fid' => '\d+'])]
    public function featureUpdate(int $fid, Request $request, UpdateFeatureHandler $update): Response
    {
        if (!$this->isCsrfTokenValid('update-feature' . $fid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        // We need to redirect back to the parent class; resolve via handler later.
        // For MVP: take class_id from hidden input on the form.
        $classId = (int) $request->request->get('class_id', 0);
        try {
            ($update)(new UpdateFeatureCommand(
                featureId: $fid,
                label: (string) $request->request->get('label', ''),
                type: E_CustomFeatureType::from((string) $request->request->get('type', 'A')),
                unitCode: $request->request->get('unit_code') ?: null,
                helpText: $request->request->get('help_text') ?: null,
                sortOrder: (int) $request->request->get('sort_order', 0),
                isRequired: $request->request->getBoolean('is_required'),
                isFilterable: $request->request->getBoolean('is_filterable'),
                isComparable: $request->request->getBoolean('is_comparable'),
            ));
            $this->addFlash('success', 'Feature updated.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $classId]);
    }

    #[Route('/features/{fid}/remove', name: 'panel_custom_features_remove', methods: ['POST'], requirements: ['fid' => '\d+'])]
    public function featureRemove(int $fid, Request $request, RemoveFeatureFromClassHandler $remove): Response
    {
        if (!$this->isCsrfTokenValid('remove-feature' . $fid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $classId = (int) $request->request->get('class_id', 0);
        try {
            ($remove)(new RemoveFeatureFromClassCommand($fid));
            $this->addFlash('success', 'Feature removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $classId]);
    }

    // ---- Values (only for coded features) ----

    #[Route('/features/{fid}/values/add', name: 'panel_custom_features_values_add', methods: ['POST'], requirements: ['fid' => '\d+'])]
    public function valueAdd(int $fid, Request $request, AddValueToFeatureHandler $add): Response
    {
        if (!$this->isCsrfTokenValid('add-value' . $fid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $classId = (int) $request->request->get('class_id', 0);
        try {
            ($add)(new AddValueToFeatureCommand(
                featureId: $fid,
                code: (string) $request->request->get('code', ''),
                label: (string) $request->request->get('label', ''),
                sortOrder: (int) $request->request->get('sort_order', 0),
            ));
            $this->addFlash('success', 'Allowed value added.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $classId]);
    }

    #[Route('/values/{vid}/remove', name: 'panel_custom_values_remove', methods: ['POST'], requirements: ['vid' => '\d+'])]
    public function valueRemove(int $vid, Request $request, RemoveValueFromFeatureHandler $remove): Response
    {
        if (!$this->isCsrfTokenValid('remove-value' . $vid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $classId = (int) $request->request->get('class_id', 0);
        try {
            ($remove)(new RemoveValueFromFeatureCommand($vid));
            $this->addFlash('success', 'Allowed value removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_custom_classes_show', ['id' => $classId]);
    }
}
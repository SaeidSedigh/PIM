<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\Etim\AddEtimFeatureCommand;
use App\PIM\Application\Command\Etim\AttachEtimClassCommand;
use App\PIM\Application\Command\Etim\DeleteEtimFeatureCommand;
use App\PIM\Application\Command\Etim\DetachEtimClassCommand;
use App\PIM\Application\Command\Etim\FillEtimFeatureValueCommand;

use App\PIM\Application\CommandHandler\Etim\AddEtimFeatureHandler;
use App\PIM\Application\CommandHandler\Etim\AttachEtimClassHandler;
use App\PIM\Application\CommandHandler\Etim\DeleteEtimFeatureHandler;
use App\PIM\Application\CommandHandler\Etim\DetachEtimClassHandler;
use App\PIM\Application\CommandHandler\Etim\FillEtimFeatureValueHandler;

use App\PIM\Domain\Enum\Etim\E_EtimClassType;
use App\PIM\Domain\Enum\Etim\E_EtimFeatureType;

use App\PIM\Domain\Repository\I_EtimClassRepository;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/products/{pid}/etim', requirements: ['pid' => '\d+'])]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class EtimController extends AbstractController
{
    public function __construct(
        private readonly I_EtimClassRepository $classes,
        private readonly I_EtimFeatureRepository $features,
    ) {}

    #[Route('/attach', name: 'panel_products_etim_attach', methods: ['POST'])]
    public function attach(int $pid, Request $request, AttachEtimClassHandler $attach): Response
    {
        if (!$this->isCsrfTokenValid('etim-attach' . $pid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($attach)(new AttachEtimClassCommand(
                productId: $pid,
                classCode: (string) $request->request->get('class_code', ''),
                classType: E_EtimClassType::tryFrom((string) $request->request->get('class_type', 'REGULAR')) ?? E_EtimClassType::Regular,
                release: (string) $request->request->get('release', ''),
                classVersion: (int) $request->request->get('class_version', 1),
                groupCode: (string) $request->request->get('group_code', ''),
                classDescription: (string) $request->request->get('class_description', ''),
                groupDescription: (string) $request->request->get('group_description', ''),
            ));
            $this->addFlash('success', 'ETIM class attached.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }

    #[Route('/{cid}/detach', name: 'panel_products_etim_detach', methods: ['POST'], requirements: ['cid' => '\d+'])]
    public function detach(int $pid, int $cid, Request $request, DetachEtimClassHandler $detach): Response
    {
        if (!$this->isCsrfTokenValid('etim-detach' . $cid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($detach)(new DetachEtimClassCommand($cid));
            $this->addFlash('success', 'ETIM class removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }

    #[Route('/{cid}/features/add', name: 'panel_products_etim_feature_add', methods: ['POST'], requirements: ['cid' => '\d+'])]
    public function addFeature(int $pid, int $cid, Request $request, AddEtimFeatureHandler $add): Response
    {
        if (!$this->isCsrfTokenValid('etim-add-feature' . $cid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $codedValuesRaw = (string) $request->request->get('coded_values', '');
            $codedValues = [];
            if ($codedValuesRaw !== '') {
                foreach (preg_split('/\r?\n/', $codedValuesRaw) as $line) {
                    $line = trim($line);
                    if ($line === '') { continue; }
                    if (str_contains($line, '=')) {
                        [$code, $desc] = explode('=', $line, 2);
                        $codedValues[strtoupper(trim($code))] = trim($desc);
                    } else {
                        $codedValues[strtoupper($line)] = $line;
                    }
                }
            }

            ($add)(new AddEtimFeatureCommand(
                etimClassId: $cid,
                featureCode: (string) $request->request->get('feature_code', ''),
                featureType: E_EtimFeatureType::tryFrom((string) $request->request->get('feature_type', 'A')) ?? E_EtimFeatureType::Alphanumeric,
                featureDescription: (string) $request->request->get('feature_description', ''),
                unitCode: $request->request->get('unit_code') ?: null,
                unitDescription: $request->request->get('unit_description') ?: null,
                unitAbbreviation: $request->request->get('unit_abbreviation') ?: null,
                sortOrder: (int) $request->request->get('sort_order', 0),
                codedValues: $codedValues,
            ));
            $this->addFlash('success', 'Feature added.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }

    #[Route('/features/{fid}/fill', name: 'panel_products_etim_feature_fill', methods: ['POST'], requirements: ['fid' => '\d+'])]
    public function fillFeature(int $pid, int $fid, Request $request, FillEtimFeatureValueHandler $fill): Response
    {
        if (!$this->isCsrfTokenValid('etim-fill' . $fid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $isNa = $request->request->getBoolean('not_applicable');
            $feature = $this->features->findOneById($fid)
                ?? throw new \DomainException('Feature not found.');

            $value = null;
            if (!$isNa) {
                $type = $feature->getFeatureType();
                if ($type->isRange()) {
                    $value = [
                        'min' => $request->request->get('value_min') ?: null,
                        'max' => $request->request->get('value_max') ?: null,
                    ];
                } elseif ($type === E_EtimFeatureType::MultiSelect) {
                    $value = array_map('strval', (array) $request->request->all('value_multi'));
                } elseif ($type->isBoolean()) {
                    $raw = $request->request->get('value_bool');
                    $value = $raw === '' ? null : (bool) $raw;
                } else {
                    $value = $request->request->get('value');
                }
            }

            ($fill)(new FillEtimFeatureValueCommand(
                etimFeatureId: $fid,
                value: $value,
                notApplicable: $isNa,
            ));
            $this->addFlash('success', 'Feature value saved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }

    #[Route('/features/{fid}/delete', name: 'panel_products_etim_feature_delete', methods: ['POST'], requirements: ['fid' => '\d+'])]
    public function deleteFeature(int $pid, int $fid, Request $request, DeleteEtimFeatureHandler $delete): Response
    {
        if (!$this->isCsrfTokenValid('etim-delete-feature' . $fid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($delete)(new DeleteEtimFeatureCommand($fid));
            $this->addFlash('success', 'Feature removed.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $pid]);
    }
}
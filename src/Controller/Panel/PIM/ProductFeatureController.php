<?php

declare(strict_types=1);

namespace App\Controller\Panel\PIM;

use App\PIM\Application\Command\CustomClass\AttachClassToProductCommand;
use App\PIM\Application\Command\CustomClass\DetachClassFromProductCommand;
use App\PIM\Application\Command\CustomClass\SetProductFeatureValuesCommand;
use App\PIM\Application\CommandHandler\CustomClass\AttachClassToProductHandler;
use App\PIM\Application\CommandHandler\CustomClass\DetachClassFromProductHandler;
use App\PIM\Application\CommandHandler\CustomClass\SetProductFeatureValuesHandler;
use App\PIM\Application\Query\CustomClass\ListCustomClassesQuery;
use App\PIM\Application\QueryHandler\CustomClass\ListCustomClassesHandler;
use App\PIM\Domain\Repository\I_ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/panel/products/{id}/features', requirements: ['id' => '\d+'])]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProductFeatureController extends AbstractController
{
    public function __construct(private readonly I_ProductRepository $products) {}

    #[Route('/attach', name: 'panel_products_features_attach', methods: ['POST'])]
    public function attach(int $id, Request $request, AttachClassToProductHandler $attach, ListCustomClassesHandler $listClasses): Response
    {
        if (!$this->isCsrfTokenValid('attach-class' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($attach)(new AttachClassToProductCommand(
                productId: $id,
                classId: (int) $request->request->get('class_id', 0),
            ));
            $this->addFlash('success', 'Custom class attached.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    #[Route('/{aid}/detach', name: 'panel_products_features_detach', methods: ['POST'], requirements: ['aid' => '\d+'])]
    public function detach(int $id, int $aid, Request $request, DetachClassFromProductHandler $detach): Response
    {
        if (!$this->isCsrfTokenValid('detach-class' . $aid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            ($detach)(new DetachClassFromProductCommand($aid));
            $this->addFlash('success', 'Custom class detached.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }

    #[Route('/{aid}/values', name: 'panel_products_features_values', methods: ['POST'], requirements: ['aid' => '\d+'])]
    public function setValues(int $id, int $aid, Request $request, SetProductFeatureValuesHandler $setValues): Response
    {
        if (!$this->isCsrfTokenValid('set-values' . $aid, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $all = $request->request->all();
        $payload = [];

        // Form field convention: `feature_{fid}` for the value,
        // `not_applicable_{fid}` for the N/A checkbox.
        foreach ($all as $key => $value) {
            if (!preg_match('/^(?:feature|not_applicable)_(\d+)$/', $key, $m)) {
                continue;
            }
            $fid = (int) $m[1];
            $payload[$fid] ??= ['value' => null, 'not_applicable' => false];

            if (str_starts_with($key, 'not_applicable_')) {
                $payload[$fid]['not_applicable'] = (bool) $value;
            } else {
                $payload[$fid]['value'] = $value;
            }
        }

        // Handle range inputs — feature_{fid}_min / feature_{fid}_max
        foreach ($all as $key => $value) {
            if (!preg_match('/^feature_(\d+)_(min|max)$/', $key, $m)) {
                continue;
            }
            $fid = (int) $m[1];
            $payload[$fid] ??= ['value' => ['min' => null, 'max' => null], 'not_applicable' => false];
            if (!is_array($payload[$fid]['value'])) {
                $payload[$fid]['value'] = ['min' => null, 'max' => null];
            }
            $payload[$fid]['value'][$m[2]] = $value;
        }

        // Handle multi-select arrays — feature_{fid}[] comes in as array
        foreach ($all as $key => $value) {
            if (!preg_match('/^feature_(\d+)$/', $key, $m)) {
                continue;
            }
            if (is_array($value)) {
                $payload[(int) $m[1]]['value'] = array_map('intval', $value);
            }
        }

        try {
            ($setValues)(new SetProductFeatureValuesCommand($aid, $payload));
            $this->addFlash('success', 'Custom feature values saved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('panel_products_show', ['id' => $id]);
    }
}
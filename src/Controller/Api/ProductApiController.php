<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\PIM\Application\Query\Product\GetPublishedProductForApiQuery;
use App\PIM\Application\Query\Product\ListPublishedProductsForApiQuery;
use App\PIM\Application\QueryHandler\Product\GetPublishedProductForApiHandler;
use App\PIM\Application\QueryHandler\Product\ListPublishedProductsForApiHandler;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/products')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProductApiController extends AbstractController
{
    private const DEFAULT_PER_PAGE = 50;
    private const MAX_PER_PAGE = 200;
    public function __construct(
        private readonly ListPublishedProductsForApiHandler $listHandler,
        private readonly GetPublishedProductForApiHandler $getHandler,
    ) {}
    
    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function list(Request $request,
    ListPublishedProductsForApiQuery $query): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = min(
            self::MAX_PER_PAGE,
            max(1, $request->query->getInt('per_page', self::DEFAULT_PER_PAGE)),
        );

        $since = null;
        $sinceRaw = $request->query->get('updated_since');
        if ($sinceRaw !== null && $sinceRaw !== '') {
            try {
                $since = new \DateTimeImmutable((string) $sinceRaw);
            } catch (\Throwable) {
                return $this->json([
                    'error' => 'Invalid updated_since. Use ISO 8601 (e.g. 2026-11-01T00:00:00Z).',
                ], 400);
            }
        }

        $result = ($this->listHandler)(new ListPublishedProductsForApiQuery(
            page: $page,
            perPage: $perPage,
            updatedSince: $since,
        ));
        return $this->json($result);
    }

    #[Route('/{code}', name: 'api_products_single', methods: ['GET'], requirements: ['code' => '.+'])]
    public function single(string $code): JsonResponse
    {
        try {
            $view = ($this->getHandler)(new GetPublishedProductForApiQuery($code));
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        }

        return $this->json($view);
    }

    
}
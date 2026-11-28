<?php
namespace App\DAM\Application\Query\Asset;

final readonly class GetProductAssetsQuery
{
    public function __construct(public int $productId) {}
}
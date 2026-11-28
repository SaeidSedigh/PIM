<?php
namespace App\PIM\Application\Query\CustomClass;

final readonly class GetProductCustomAttachmentsQuery
{
    public function __construct(public int $productId) {}
}
<?php

// ListProductChannelStatesQuery.php
namespace App\PIM\Application\Query\Channel;

final readonly class ListProductChannelStatesQuery
{
    public function __construct(public int $productId) {}
}
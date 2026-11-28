<?php

namespace App\PIM\Application\Query\Channel;

final readonly class ListChannelsQuery
{
    public function __construct(public bool $onlyActive = false) {}
}
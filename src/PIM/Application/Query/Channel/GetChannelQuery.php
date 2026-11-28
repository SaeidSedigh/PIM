<?php
// GetChannelQuery.php
namespace App\PIM\Application\Query\Channel;

final readonly class GetChannelQuery
{
    public function __construct(public int $channelId) {}
}
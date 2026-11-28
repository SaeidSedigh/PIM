<?php
declare(strict_types=1);

namespace App\Infrastructure\Panel\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class Base64UrlExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('base64_url_encode', fn(string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=')),
            new TwigFilter('base64_url_decode', fn(string $s): string => (string) base64_decode(strtr($s, '-_', '+/'), true)),
        ];
    }
}
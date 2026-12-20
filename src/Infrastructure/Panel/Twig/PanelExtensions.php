<?php

declare(strict_types=1);

namespace App\Infrastructure\Panel\Twig;

use App\Application\Panel\Menu\MenuItem;
use App\Application\Panel\Menu\PanelMenuRegistry;
use App\Application\I18n\TranslationBankService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

use App\Application\I18n\Query\ListLanguagesQuery;
use App\Application\I18n\QueryHandler\ListLanguagesHandler;
use App\PIM\Domain\Entity\Product\Language\LanguageList;

final class PanelExtensions extends AbstractExtension
{
    private const ICONS = [
        'home'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        'box'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        'book'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
        'tag'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'cog'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    ];

    public function __construct(
        private readonly PanelMenuRegistry $registry,
        private readonly TranslationBankService $bank,
        private readonly ListLanguagesHandler $listLanguages,) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panel_menu', [$this->registry, 'all']),
            new TwigFunction('panel_icon', [$this, 'icon'], ['is_safe' => ['html']]),
            new TwigFunction('panel_menu_is_active', [$this, 'isActive']),
            new TwigFunction('panel_languages', [$this, 'languages']),
            new TwigFunction('asset_languages', [$this, 'assetLanguages'])
        ];
    }
    public function languages(): array { return $this->bank->allLanguages(); }
    
    public function icon(?string $name): string
    {
        return $name !== null ? (self::ICONS[$name] ?? '') : '';
    }

    public function isActive(MenuItem $item, string $currentRoute): bool
    {
        if ($item->route !== null && $item->route === $currentRoute) {
            return true;
        }

        foreach ($item->children as $child) {
            if ($this->isActive($child, $currentRoute)) {
                return true;
            }
        }

        return false;
    }

    public function assetLanguages(): array
    {
        $view = ($this->listLanguages)(new ListLanguagesQuery());
        $raw  = $view->languages;   // array<string, LanguageView>

        $ordered = [];
        $seen    = [];

        // 1. Known languages, in COMMON order
        foreach (array_keys(LanguageList::COMMON) as $code) {
            if (isset($raw[$code])) {
                $ordered[$code] = $raw[$code]->label ?? LanguageList::COMMON[$code];
                $seen[$code]    = true;
            }
        }

        // 2. Anything else the app added at runtime — appended alphabetically
        $extra = array_diff_key($raw, $seen);
        ksort($extra);
        foreach ($extra as $code => $view) {
            $ordered[$code] = $view->label ?? strtoupper((string) $code);
        }

        return $ordered;
    }
}
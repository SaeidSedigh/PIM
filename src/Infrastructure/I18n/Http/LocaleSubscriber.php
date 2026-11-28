<?php
declare(strict_types=1);

namespace App\Infrastructure\I18n\Http;

use App\Application\I18n\TranslationBankService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

final class LocaleSubscriber implements EventSubscriberInterface
{
    /** @var array<string, true> Guards against re-registering on persistent workers. */
    private array $registered = [];

    public function __construct(
        private readonly TranslationBankService $bank,
        private readonly TranslatorInterface $translator,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => [['onKernelRequest', 20]]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request   = $event->getRequest();
        $languages = $this->bank->allLanguages();
        $supported = array_keys($languages);

        $locale = $request->query->get('_locale')
            ?? ($request->hasSession() ? $request->getSession()->get('_locale') : null)
            ?? $request->getDefaultLocale();

        if (!in_array($locale, $supported, true)) {
            $locale = $request->getDefaultLocale();
        }

        $request->setLocale($locale);

        if ($request->hasSession() && $request->query->has('_locale')) {
            $request->getSession()->set('_locale', $locale);
        }

        // Register the translation bank for EVERY supported locale —
        // including fallbacks — so Symfony's fallback logic works too.
        $this->registerBankResources($supported);
    }

    /** @param list<string> $locales */
    private function registerBankResources(array $locales): void
    {
        if (!method_exists($this->translator, 'addResource')) {
            return;
        }

        $bankFile = $this->bank->getBankFile();

        foreach ($locales as $locale) {
            if (isset($this->registered[$locale])) {
                continue;
            }
            $this->translator->addResource('langbank', $bankFile, $locale, 'messages');
            $this->registered[$locale] = true;
        }
    }
}
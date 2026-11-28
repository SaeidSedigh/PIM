<?php
declare(strict_types=1);

namespace App\Controller\Panel\I18n;

use App\Application\I18n\Command\CreateTranslationTokenCommand;
use App\Application\I18n\Command\DeleteTranslationTokenCommand;
use App\Application\I18n\Command\UpdateTranslationTokenCommand;
use App\Application\I18n\CommandHandler\CreateTranslationTokenHandler;
use App\Application\I18n\CommandHandler\DeleteTranslationTokenHandler;
use App\Application\I18n\CommandHandler\UpdateTranslationTokenHandler;
use App\Application\I18n\Exception\TranslationBankException;
use App\Application\I18n\Query\GetTranslationTokenQuery;
use App\Application\I18n\Query\ListTranslationTokensQuery;
use App\Application\I18n\QueryHandler\GetTranslationTokenHandler;
use App\Application\I18n\QueryHandler\ListTranslationTokensHandler;
use App\Application\I18n\QueryHandler\ListLanguagesHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/god/i18n/translations', name: 'panel_i18n_translations_')]
#[IsGranted('ROLE_GOD')]
final class TranslationBankController extends AbstractController
{
    public function __construct(
        private readonly ListTranslationTokensHandler $listTokens,
        private readonly GetTranslationTokenHandler $getToken,
        private readonly CreateTranslationTokenHandler $createToken,
        private readonly UpdateTranslationTokenHandler $updateToken,
        private readonly DeleteTranslationTokenHandler $deleteToken,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $language = $request->query->get('language');
        if (!is_string($language) || $language === '') {
            $language = null;
        }

        $view = ($this->listTokens)(new ListTranslationTokensQuery(
            q: (string) $request->query->get('q', ''),
            language: $language,
        ));

        return $this->render('panel/i18n/translations/index.html.twig', [
            'view' => $view,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, ListLanguagesHandler $listLanguages): Response
    {
        $languages = ($listLanguages)(new \App\Application\I18n\Query\ListLanguagesQuery());

        if ($request->isMethod('POST')) {
            $command = new CreateTranslationTokenCommand(
                key: trim((string) $request->request->get('key', '')),
                translations: $this->extractTranslations($request, array_keys($languages->languages)),
                actorUserId: $this->getUser()?->getId(),
            );

            try {
                ($this->createToken)($command);
                $this->addFlash('success', sprintf('Token "%s" created.', $command->key));
                return $this->redirectToRoute('panel_i18n_translations_index');
            } catch (TranslationBankException $e) {
                return $this->render('panel/i18n/translations/edit.html.twig', [
                    'languages' => $languages->languages,
                    'form'      => ['key' => $command->key, 'translations' => $command->translations],
                    'isNew'     => true,
                    'error'     => $e->getMessage(),
                    'tokenKey'  => null,
                ]);
            }
        }

        return $this->render('panel/i18n/translations/edit.html.twig', [
            'languages' => $languages->languages,
            'form'      => ['key' => '', 'translations' => []],
            'isNew'     => true,
            'error'     => null,
            'tokenKey'  => null,
        ]);
    }

    #[Route('/{encodedKey}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['encodedKey' => '[A-Za-z0-9_-]+'])]
    public function edit(string $encodedKey, Request $request, ListLanguagesHandler $listLanguages): Response
    {
        $key  = self::decodeKey($encodedKey);
        $view = ($this->getToken)(new GetTranslationTokenQuery($key));

        if ($view === null) {
            throw $this->createNotFoundException(sprintf('Token "%s" not found.', $key));
        }

        $languages = ($listLanguages)(new \App\Application\I18n\Query\ListLanguagesQuery());

        if ($request->isMethod('POST')) {
            $command = new UpdateTranslationTokenCommand(
                originalKey: $key,
                key: trim((string) $request->request->get('key', '')),
                translations: $this->extractTranslations($request, array_keys($languages->languages)),
                actorUserId: $this->getUser()?->getId(),
            );

            try {
                ($this->updateToken)($command);
                $this->addFlash('success', sprintf('Token "%s" updated.', $command->key));
                return $this->redirectToRoute('panel_i18n_translations_index');
            } catch (TranslationBankException $e) {
                return $this->render('panel/i18n/translations/edit.html.twig', [
                    'languages' => $languages->languages,
                    'form'      => ['key' => $command->key, 'translations' => $command->translations],
                    'isNew'     => false,
                    'error'     => $e->getMessage(),
                    'tokenKey'  => $key,
                ]);
            }
        }

        return $this->render('panel/i18n/translations/edit.html.twig', [
            'languages' => $languages->languages,
            'form'      => ['key' => $view->key, 'translations' => $view->translations],
            'isNew'     => false,
            'error'     => null,
            'tokenKey'  => $view->key,
        ]);
    }

    #[Route('/{encodedKey}/delete', name: 'delete', methods: ['POST'], requirements: ['encodedKey' => '[A-Za-z0-9_-]+'])]
    public function delete(string $encodedKey, Request $request): Response
    {
        $key = self::decodeKey($encodedKey);

        if (!$this->isCsrfTokenValid('delete_token_' . $key, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            ($this->deleteToken)(new DeleteTranslationTokenCommand(
                key: $key,
                actorUserId: $this->getUser()?->getId(),
            ));
            $this->addFlash('success', sprintf('Token "%s" deleted.', $key));
        } catch (TranslationBankException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('panel_i18n_translations_index');
    }

    // -------------------------------------------------------------
    // HTTP parsing only — no business logic
    // -------------------------------------------------------------

    /** @param list<string> $languageCodes @return array<string, string> */
    private function extractTranslations(Request $request, array $languageCodes): array
    {
        $raw = $request->request->all('translations');
        $out = [];
        foreach ($languageCodes as $code) {
            $out[$code] = (string) ($raw[$code] ?? '');
        }
        return $out;
    }

    private static function decodeKey(string $encoded): string
    {
        return (string) base64_decode(strtr($encoded, '-_', '+/'), true);
    }
}
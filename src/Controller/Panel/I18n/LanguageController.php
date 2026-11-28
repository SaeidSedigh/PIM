<?php
declare(strict_types=1);

namespace App\Controller\Panel\I18n;

use App\Application\I18n\Command\AddLanguageCommand;
use App\Application\I18n\Command\RemoveLanguageCommand;
use App\Application\I18n\CommandHandler\AddLanguageHandler;
use App\Application\I18n\CommandHandler\RemoveLanguageHandler;
use App\Application\I18n\Exception\TranslationBankException;
use App\Application\I18n\Query\ListLanguagesQuery;
use App\Application\I18n\QueryHandler\ListLanguagesHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/system/god/i18n/languages', name: 'panel_i18n_languages_')]
#[IsGranted('ROLE_GOD')]
final class LanguageController extends AbstractController
{
    public function __construct(
        private readonly ListLanguagesHandler $listLanguages,
        private readonly AddLanguageHandler $addLanguage,
        private readonly RemoveLanguageHandler $removeLanguage,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panel/i18n/languages/index.html.twig', [
            'view' => ($this->listLanguages)(new ListLanguagesQuery()),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['POST'])]
    public function add(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('add_language', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            ($this->addLanguage)(new AddLanguageCommand(
                code: (string) $request->request->get('code', ''),
                label: (string) $request->request->get('label', ''),
                dir: (string) $request->request->get('dir', 'ltr'),
                flag: (string) $request->request->get('flag', ''),
                actorUserId: $this->getUser()?->getId(),
            ));
            $this->addFlash('success', 'Language added. Fill in the missing translations.');
        } catch (TranslationBankException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('panel_i18n_languages_index');
    }

    #[Route('/{code}/delete', name: 'delete', methods: ['POST'], requirements: ['code' => '[a-z]{2,8}(-[A-Za-z0-9]{2,8})?'])]
    public function delete(string $code, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_language_' . $code, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            ($this->removeLanguage)(new RemoveLanguageCommand(
                code: $code,
                actorUserId: $this->getUser()?->getId(),
            ));
            $this->addFlash('success', sprintf('Language "%s" removed from all tokens.', $code));
        } catch (TranslationBankException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('panel_i18n_languages_index');
    }
}
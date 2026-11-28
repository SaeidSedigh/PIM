<?php
declare(strict_types=1);

namespace App\Application\I18n;

use App\Application\I18n\Exception\TranslationBankException;

final class TranslationBankService
{
    public function __construct(
        private readonly string $bankFile,
        private readonly string $languagesFile,
        private readonly string $cacheDir,
    ) {}

    // =============================================================
    // TOKENS
    // =============================================================

    /** @return array<string, array<string, string>> */
    public function allTokens(): array
    {
        return $this->readJson($this->bankFile);
    }

    /** @return array<string, string>|null */
    public function findToken(string $key): ?array
    {
        $all = $this->allTokens();
        return $all[$key] ?? null;
    }

    public function hasToken(string $key): bool
    {
        return array_key_exists($key, $this->allTokens());
    }

    /**
     * @param array<string, string> $translations  e.g. ['en' => 'Welcome', 'fa' => 'خوش آمدید']
     */
    public function upsertToken(string $key, array $translations): void
    {
        $key = trim($key);
        if ($key === '') {
            throw new TranslationBankException('Translation key must not be empty.');
        }
        if (str_contains($key, '/')) {
            throw new TranslationBankException('Translation key must not contain "/".');
        }
        if (!preg_match('/^[A-Za-z0-9_.\-]+$/', $key)) {
            throw new TranslationBankException('Translation key may only contain letters, digits, "_", ".", "-".');
        }

        $all = $this->allTokens();

        $knownLanguages = array_keys($this->allLanguages());
        $sanitized      = [];
        foreach ($knownLanguages as $lang) {
            $sanitized[$lang] = (string) ($translations[$lang] ?? '');
        }

        $all[$key] = $sanitized;
        ksort($all);

        $this->writeJson($this->bankFile, $all);
        $this->clearTranslationCache();
        $this->syncDerivedFiles();
    }

    public function deleteToken(string $key): void
    {
        $all = $this->allTokens();
        if (!array_key_exists($key, $all)) {
            throw new TranslationBankException(sprintf('Token "%s" not found.', $key));
        }
        unset($all[$key]);
        $this->writeJson($this->bankFile, $all);
        $this->clearTranslationCache();
        $this->syncDerivedFiles();
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function search(string $query = '', ?string $language = null): array
    {
        $all   = $this->allTokens();
        $query = trim($query);

        if ($query === '' && $language === null) {
            return $all;
        }

        $out = [];
        foreach ($all as $key => $translations) {
            if ($query !== '') {
                $matches = str_contains($key, $query);
                if (!$matches) {
                    foreach ($translations as $value) {
                        if ($value !== '' && str_contains($value, $query)) {
                            $matches = true;
                            break;
                        }
                    }
                }
                if (!$matches) {
                    continue;
                }
            }

            if ($language !== null) {
                if (($translations[$language] ?? '') === '') {
                    continue;
                }
            }

            $out[$key] = $translations;
        }

        return $out;
    }

    // =============================================================
    // LANGUAGES
    // =============================================================

    /**
     * @return array<string, array{label: string, dir: string, flag: string}>
     */
    public function allLanguages(): array
    {
        return $this->readJson($this->languagesFile);
        
    }

    public function addLanguage(string $code, string $label, string $dir = 'ltr', string $flag = ''): void
    {
        $code = strtolower(trim($code));

        if (!preg_match('/^[a-z]{2,8}(-[A-Za-z0-9]{2,8})?$/', $code)) {
            throw new TranslationBankException('Invalid language code (use ISO 639-1, e.g. "en", "fa", "pt-BR").');
        }

        $dir = $dir === 'rtl' ? 'rtl' : 'ltr';
        $languages = $this->allLanguages();

        if (isset($languages[$code])) {
            throw new TranslationBankException(sprintf('Language "%s" already exists.', $code));
        }

        $languages[$code] = ['label' => $label, 'dir' => $dir, 'flag' => $flag];
        $this->writeJson($this->languagesFile, $languages);

        // Backfill the new language in every existing token.
        $all = $this->allTokens();
        foreach ($all as $key => $translations) {
            if (!array_key_exists($code, $translations)) {
                $all[$key][$code] = '';
            }
        }
        $this->writeJson($this->bankFile, $all);

        $this->clearTranslationCache();
        $this->syncDerivedFiles();
    }

    public function removeLanguage(string $code): void
    {
        $code = strtolower(trim($code));
        $languages = $this->allLanguages();

        if (!isset($languages[$code])) {
            throw new TranslationBankException(sprintf('Language "%s" not found.', $code));
        }

        if (count($languages) <= 1) {
            throw new TranslationBankException('Cannot remove the last remaining language.');
        }

        unset($languages[$code]);
        $this->writeJson($this->languagesFile, $languages);

        $all = $this->allTokens();
        foreach ($all as $key => $translations) {
            unset($all[$key][$code]);
        }
        $this->writeJson($this->bankFile, $all);

        $this->clearTranslationCache();
        $this->syncDerivedFiles();
    }

    // =============================================================
    // STATS (for the dashboard)
    // =============================================================

    /**
     * @return array<string, array{total: int, translated: int, percent: float}>
     */
    public function statsPerLanguage(): array
    {
        $tokens    = $this->allTokens();
        $languages = $this->allLanguages();
        $total     = count($tokens);

        $stats = [];
        foreach ($languages as $code => $meta) {
            $translated = 0;
            foreach ($tokens as $translations) {
                if (($translations[$code] ?? '') !== '') {
                    $translated++;
                }
            }
            $stats[$code] = [
                'label'      => $meta['label'],
                'total'      => $total,
                'translated' => $translated,
                'percent'    => $total === 0 ? 100.0 : round($translated / $total * 100, 1),
            ];
        }

        return $stats;
    }
    
    public function getBankFile(): string
    {
        return $this->bankFile;
    }
    // =============================================================
    // INTERNALS
    // =============================================================

    /** @return array<string, mixed> */
    private function readJson(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }
        $content = @file_get_contents($file);
        if ($content === false || trim($content) === '') {
            return [];
        }
        $data = json_decode($content, true);
        if (!is_array($data)) {
            throw new TranslationBankException(sprintf('Invalid JSON in "%s".', $file));
        }
        return $data;
    }

    /** @param array<string, mixed> $data */
    private function writeJson(string $file, array $data): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new TranslationBankException(sprintf('Cannot create directory "%s".', $dir));
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($json === false) {
            throw new TranslationBankException('Failed to encode JSON.');
        }

        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $json . PHP_EOL, LOCK_EX) === false) {
            throw new TranslationBankException(sprintf('Cannot write "%s".', $tmp));
        }
        if (!rename($tmp, $file)) {
            @unlink($tmp);
            throw new TranslationBankException(sprintf('Cannot move "%s" to "%s".', $tmp, $file));
        }
    }

    private function clearTranslationCache(): void
    {
        $dir = rtrim($this->cacheDir, '/') . '/translations';
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
    private function syncDerivedFiles(): void
    {
        $dir = dirname($this->bankFile);
        $all = $this->allTokens();

        foreach (array_keys($this->allLanguages()) as $locale) {
            $flat = [];
            foreach ($all as $key => $translations) {
                $value = (string) ($translations[$locale] ?? '');
                if ($value !== '') {
                    $flat[$key] = $value;
                }
            }
            ksort($flat);

            $json = json_encode($flat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                continue;
            }

            $path = sprintf('%s/messages.%s.json', $dir, $locale);
            $tmp  = $path . '.tmp.' . bin2hex(random_bytes(4));
            if (file_put_contents($tmp, $json . PHP_EOL, LOCK_EX) !== false) {
                @rename($tmp, $path);
            }
        }

        $this->clearTranslationCache();
    }
    public function syncNow(): void
    {
        $this->syncDerivedFiles();
    }
}
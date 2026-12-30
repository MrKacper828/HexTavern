<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class Translator
{
    public const DEFAULT_LOCALE = 'en';
    public const SUPPORTED_LOCALES = ['en', 'pl'];
    public const COOKIE_NAME = 'hextavern_lang';
    public const COOKIE_LIFETIME = 31536000;

    private string $locale;
    private string $translationsDir;

    /** @var array<string, array<string, mixed>> */
    private array $catalogs = [];

    /**
     * @param array<string, array<string, mixed>>|null $preloadedCatalogs
     */
    public function __construct(
        ?string $locale = null,
        ?string $translationsDir = null,
        ?array $preloadedCatalogs = null,
    ) {
        $this->locale = self::normalizeLocale($locale);
        $this->translationsDir = $translationsDir ?? dirname(__DIR__, 2) . '/translations';

        if ($preloadedCatalogs !== null) {
            foreach ($preloadedCatalogs as $code => $catalog) {
                $normalized = strtolower(trim((string) $code));
                if (self::isSupported($normalized) && is_array($catalog)) {
                    $this->catalogs[$normalized] = $catalog;
                }
            }
        }
    }

    public static function isSupported(string $locale): bool
    {
        return in_array(strtolower(trim($locale)), self::SUPPORTED_LOCALES, true);
    }

    public static function normalizeLocale(?string $locale): string
    {
        if ($locale === null) {
            return self::DEFAULT_LOCALE;
        }

        $normalized = strtolower(trim($locale));

        return self::isSupported($normalized) ? $normalized : self::DEFAULT_LOCALE;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public function trans(string $key, array $params = []): string
    {
        $value = $this->resolveString($this->locale, $key);

        if ($value === null && $this->locale !== self::DEFAULT_LOCALE) {
            $value = $this->resolveString(self::DEFAULT_LOCALE, $key);
        }

        if ($value === null) {
            return $key;
        }

        return $this->replaceParams($value, $params);
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public function choice(string $key, int $count, array $params = []): string
    {
        if (!array_key_exists('count', $params)) {
            $params['count'] = $count;
        }

        $form = $this->pluralForm($this->locale, $count);
        $value = $this->resolveString($this->locale, $key . '.' . $form);

        if ($value === null) {
            $fallbackForms = $this->locale === 'pl' ? ['many', 'other'] : ['other'];
            foreach ($fallbackForms as $fallbackForm) {
                $value = $this->resolveString($this->locale, $key . '.' . $fallbackForm);
                if ($value !== null) {
                    break;
                }
            }
        }

        if ($value === null && $this->locale !== self::DEFAULT_LOCALE) {
            $defaultForm = $this->pluralForm(self::DEFAULT_LOCALE, $count);
            $value = $this->resolveString(self::DEFAULT_LOCALE, $key . '.' . $defaultForm)
                ?? $this->resolveString(self::DEFAULT_LOCALE, $key . '.other');
        }

        if ($value === null) {
            return $key;
        }

        return $this->replaceParams($value, $params);
    }

    public function formatShortDate(DateTimeImmutable $date): string
    {
        $monthNumber = (int) $date->format('n');
        $monthLabel = $this->trans('common.months_short.' . $monthNumber);

        if ($monthLabel === 'common.months_short.' . $monthNumber) {
            return $date->format('d M Y');
        }

        return $date->format('d') . ' ' . $monthLabel . ' ' . $date->format('Y');
    }

    /**
     * @return array<string, mixed>
     */
    public function section(string $prefix): array
    {
        $base = $this->resolveArray(self::DEFAULT_LOCALE, $prefix) ?? [];

        if ($this->locale === self::DEFAULT_LOCALE) {
            return $base;
        }

        $localized = $this->resolveArray($this->locale, $prefix) ?? [];

        return array_replace_recursive($base, $localized);
    }

    private function pluralForm(string $locale, int $count): string
    {
        $abs = abs($count);

        if ($locale === 'pl') {
            if ($abs === 1) {
                return 'one';
            }

            $mod10 = $abs % 10;
            $mod100 = $abs % 100;
            if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
                return 'few';
            }

            return 'many';
        }

        return $abs === 1 ? 'one' : 'other';
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private function replaceParams(string $template, array $params): string
    {
        if ($params === []) {
            return $template;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements[':' . $name] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    private function resolveString(string $locale, string $key): ?string
    {
        $value = $this->lookup($locale, $key);

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveArray(string $locale, string $key): ?array
    {
        $value = $this->lookup($locale, $key);

        return is_array($value) ? $value : null;
    }

    private function lookup(string $locale, string $key): mixed
    {
        if ($key === '') {
            return null;
        }

        $current = $this->loadCatalog($locale);
        $segments = explode('.', $key);

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCatalog(string $locale): array
    {
        $normalized = self::normalizeLocale($locale);
        if (array_key_exists($normalized, $this->catalogs)) {
            return $this->catalogs[$normalized];
        }

        $filePath = $this->translationsDir . DIRECTORY_SEPARATOR . $normalized . '.php';
        if (!is_file($filePath)) {
            $this->catalogs[$normalized] = [];
            return [];
        }

        $loaded = require $filePath;
        $this->catalogs[$normalized] = is_array($loaded) ? $loaded : [];

        return $this->catalogs[$normalized];
    }
}

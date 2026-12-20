<?php

namespace App;

use Illuminate\Http\Request;

final class Language
{
    /**
     * Enabled language codes, English first.
     *
     * @return list<string>
     */
    public static function enabled(): array
    {
        $codes = config('app.languages');
        $codes = array_map('trim', is_array($codes) ? $codes : explode(',', (string) $codes));

        return array_values(array_unique(['en', ...array_intersect($codes, array_keys(config('app.locales')))]));
    }

    /**
     * Enabled translation languages: every enabled code except English.
     *
     * @return list<string>
     */
    public static function translations(): array
    {
        return array_values(array_diff(self::enabled(), ['en']));
    }

    public static function many(): bool
    {
        return count(self::enabled()) > 1;
    }

    public static function name(string $code): string
    {
        return config("app.locales.$code.name", strtoupper($code));
    }

    public static function dir(string $code): string
    {
        return config("app.locales.$code.dir", 'ltr');
    }

    /** Address prefix: English stays at the root, other languages add /code. */
    public static function prefix(string $code): string
    {
        return $code === 'en' ? '' : '/'.$code;
    }

    /** Cookie that remembers a visitor's choice. Plain text: it holds only a language code. */
    public const COOKIE = 'emwebe_lang';

    /** The remembered choice, otherwise the best browser language, otherwise English. */
    public static function preferred(Request $request): string
    {
        $remembered = $request->cookie(self::COOKIE);

        return in_array($remembered, self::enabled(), true) ? $remembered : $request->getPreferredLanguage(self::enabled());
    }

    /** Search engines and link previews always get the address they asked for. */
    public static function isCrawler(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|archiver|facebookexternalhit|embedly|preview|lighthouse/i', (string) $request->userAgent());
    }
}

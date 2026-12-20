<?php

namespace App;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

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

    /** Language of a partner country (countries.code); Greece is gr, its language el. */
    public static function forCountry(?string $country): string
    {
        $code = $country === 'gr' ? 'el' : (string) $country;

        return in_array($code, self::enabled(), true) ? $code : 'en';
    }

    /**
     * Run a callback, such as sending an email, in another language.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function using(?string $locale, Closure $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale(in_array($locale, self::enabled(), true) ? $locale : 'en');
        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    /** Translated text that may mark words with <strong> or <em>; everything else stays escaped. */
    public static function rich(string $key, array $replace = []): HtmlString
    {
        return new HtmlString(preg_replace('#&lt;(/?)(strong|em)&gt;#', '<$1$2>', e(__($key, $replace))));
    }

    /** Search engines and link previews always get the address they asked for. */
    public static function isCrawler(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|archiver|facebookexternalhit|embedly|preview|lighthouse/i', (string) $request->userAgent());
    }
}

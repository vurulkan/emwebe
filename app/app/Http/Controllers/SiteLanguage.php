<?php

namespace App\Http\Controllers;

use App\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Sets the visitor site language from the address prefix (/tr/...).
 * Unprefixed pages move to the remembered or browser language; prefixed pages never move.
 */
class SiteLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $prefix = $request->route('lang');
        if ($prefix !== null) {
            abort_unless(in_array($prefix, Language::translations(), true), 404);
            $request->route()->forgetParameter('lang');
            app()->setLocale($prefix);

            return $next($request);
        }
        app()->setLocale('en');
        $legacy = $request->query('lang');
        if (is_string($legacy) && in_array($legacy, Language::translations(), true)) {
            return $this->move($request, $legacy, 301);
        }
        // Detail pages find their own translation in PostController::read.
        if ($request->route('slug') === null && $request->isMethod('GET') && ! Language::isCrawler($request)) {
            $wanted = Language::preferred($request);
            if ($wanted !== 'en') {
                return $this->move($request, $wanted, 302);
            }
        }

        return $next($request);
    }

    private function move(Request $request, string $language, int $status)
    {
        $query = http_build_query(Arr::except($request->query(), 'lang'));

        return redirect(rtrim(Language::prefix($language).$request->getPathInfo(), '/').($query ? "?$query" : ''), $status)
            ->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept-Language, Cookie');
    }
}

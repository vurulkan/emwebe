<?php

namespace App\Http\Controllers;

use App\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Portal language: the account's choice, otherwise the remembered or browser language.
 * Sign-in pages accept ?lang=xx from their language links and remember it like the website.
 */
class PortalLanguage
{
    public function handle(Request $request, Closure $next)
    {
        // Signed-in pages use ?lang= for a post's language (/portal/new?translate=..&lang=..), not the interface.
        $chosen = $request->user() ? null : $request->query('lang');
        if (is_string($chosen) && in_array($chosen, Language::enabled(), true)) {
            Cookie::queue(Language::COOKIE, $chosen, 525600, httpOnly: false);
            $request->cookies->set(Language::COOKIE, $chosen);
        }
        app()->setLocale($request->user()?->preferredLocale() ?? Language::preferred($request));

        return $next($request);
    }
}

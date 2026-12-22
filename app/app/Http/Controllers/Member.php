<?php

namespace App\Http\Controllers;

use App\Maintenance;
use App\TwoFactor;
use Closure;
use Illuminate\Http\Request;

class Member
{
    public function handle(Request $r, Closure $next, string $role = 'any')
    {
        $user = $r->user();
        abort_unless($user->active && $user->email_verified_at && ($role !== 'admin' || $user->admin), 403);
        if ($user->isSiteTranslator() && ! $r->is('portal/translations', 'portal/translations/*', 'portal/account', 'portal/account/*')) {
            abort_unless($r->is('portal') && $r->isMethod('GET'), 403);

            return redirect('/portal/translations');
        }
        // Translators reach the media library only from the editor, to use a file or video in their language.
        $library = $r->is('portal/library', 'media/*') && ($r->expectsJson() || ! $r->is('portal/library') || $r->isMethod('POST'));
        if ($user->isTranslator() && ! $library && ! $r->is('portal/to-translate', 'portal/new', 'portal/posts', 'portal/posts/*', 'portal/activities', 'portal/account', 'portal/account/*')) {
            abort_unless($r->is('portal') && $r->isMethod('GET'), 403);

            return redirect('/portal/to-translate');
        }
        if (TwoFactor::requiredFor($user) && ! $user->two_factor_confirmed_at && ! $r->is('portal/account', 'portal/account/*')) {
            return redirect('/portal/account')->with('status', __('Set up two-factor sign-in to continue.'));
        }
        if ($r->isMethod('GET')) {
            Maintenance::runOnVisit();
        }

        return $next($r);
    }
}

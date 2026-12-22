<?php

namespace App\Http\Controllers;

use App\Language;
use App\Settings;
use App\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(Request $r): View
    {
        $user = $r->user();
        $pending = $r->session()->get('two_factor_pending');

        return view('account', [
            'mode' => Settings::twoFactor(),
            'enabled' => $user->two_factor_confirmed_at !== null,
            'required' => TwoFactor::requiredFor($user),
            'pending' => $pending,
            'uri' => $uri = $pending ? TwoFactor::uri($user->email, $pending) : null,
            'qr' => $uri ? TwoFactor::qr($uri) : null,
            'left' => count($user->two_factor_recovery ?? []),
        ]);
    }

    public function language(Request $r): RedirectResponse
    {
        $locale = $r->validate(['locale' => ['required', Rule::in(Language::enabled())]])['locale'];
        $r->user()->forceFill(['locale' => $locale])->save();
        Cookie::queue(Language::COOKIE, $locale, 525600, httpOnly: false);
        app()->setLocale($locale);

        // Account and the portal bar's language menu both post here; return to the page it came from.
        return back(fallback: '/portal/account')->with('status', __('Language saved.'));
    }

    public function start(Request $r): RedirectResponse
    {
        abort_if(Settings::twoFactor() === 'off', 403);
        $r->session()->put('two_factor_pending', TwoFactor::secret());

        return redirect('/portal/account#setup');
    }

    public function confirm(Request $r): RedirectResponse
    {
        $secret = $r->session()->get('two_factor_pending');
        abort_unless($secret && Settings::twoFactor() !== 'off', 409, __('Start the setup again.'));
        $r->validate(['code' => 'required|string|max:10']);
        if (! TwoFactor::verify($secret, (string) $r->string('code'), $r->user()->id)) {
            throw ValidationException::withMessages(['code' => __('That code did not match. Check that you added the key correctly and try the newest code.')]);
        }
        [$plain, $hashed] = TwoFactor::recoveryCodes();
        $r->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery' => $hashed, 'two_factor_confirmed_at' => now()])->save();
        $r->session()->forget('two_factor_pending');
        $this->signOutOtherSessions($r);

        return redirect('/portal/account')->with('recovery', $plain)->with('status', __('Two-factor sign-in is on.'));
    }

    public function recovery(Request $r): RedirectResponse
    {
        $this->checkPassword($r);
        abort_unless($r->user()->two_factor_confirmed_at, 409);
        [$plain, $hashed] = TwoFactor::recoveryCodes();
        $r->user()->forceFill(['two_factor_recovery' => $hashed])->save();

        return redirect('/portal/account')->with('recovery', $plain)->with('status', __('New recovery codes created. The old codes no longer work.'));
    }

    public function disable(Request $r): RedirectResponse
    {
        abort_if(TwoFactor::requiredFor($r->user()), 409, __('Two-factor sign-in is required for administrators.'));
        $this->checkPassword($r);
        $r->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();

        return redirect('/portal/account')->with('status', __('Two-factor sign-in is off.'));
    }

    public function cancel(Request $r): RedirectResponse
    {
        $r->session()->forget('two_factor_pending');

        return redirect('/portal/account');
    }

    private function checkPassword(Request $r): void
    {
        $r->validate(['password' => 'required|string']);
        if (! Hash::check((string) $r->string('password'), $r->user()->password)) {
            throw ValidationException::withMessages(['password' => __('Your password is not correct.')]);
        }
    }

    private function signOutOtherSessions(Request $r): void
    {
        DB::table('sessions')->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();
    }
}

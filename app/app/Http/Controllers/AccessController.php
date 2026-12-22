<?php

namespace App\Http\Controllers;

use App\Language;
use App\Models\User;
use App\Settings;
use App\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AccessController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $r->session()->forget('challenge');
        if (! Auth::validate($d + ['active' => true])) {
            return back()->withErrors(['email' => __('Check your email and password.')]);
        }
        $user = User::whereEmail($d['email'])->firstOrFail();
        if (! $user->email_verified_at) {
            return back()->withErrors(['email' => __('Use the link in your invitation email to set your password first.')]);
        }
        $fingerprint = hash('sha256', $user->password);
        if (TwoFactor::enabled($user)) {
            $r->session()->regenerate();
            $r->session()->put('challenge', ['type' => 'app', 'user' => $user->id, 'expires' => now()->getTimestamp() + 600, 'password' => $fingerprint, 'attempts' => 0]);

            return redirect('/verify');
        }
        if ($user->admin && Settings::emailCode()) {
            $code = (string) random_int(100000, 999999);
            $r->session()->regenerate();
            $r->session()->put('challenge', ['type' => 'email', 'user' => $user->id, 'code' => Hash::make($code), 'expires' => now()->getTimestamp() + 300, 'password' => $fingerprint]);
            try {
                Language::using($user->preferredLocale() ?? app()->getLocale(), fn () => Mail::raw(__('Your EmWeBe sign-in code is :code. It expires in five minutes.', ['code' => $code]), fn ($m) => $m->to($user->email)->subject(__('EmWeBe sign-in'))));
            } catch (Throwable $e) {
                report($e);
                $r->session()->forget('challenge');

                return back()->withErrors(['email' => __('We could not email your sign-in code. Ask the site administrator to check the mail settings.')]);
            }

            return redirect('/verify');
        }

        return $this->enter($user);
    }

    private function enter(User $user)
    {
        Auth::login($user);
        session()->regenerate();

        return redirect('/portal');
    }

    public function verify(Request $r)
    {
        $challenge = $r->session()->pull('challenge');
        $user = is_array($challenge) && $challenge['expires'] >= now()->getTimestamp() ? User::find($challenge['user']) : null;
        if ($user?->active && hash_equals($challenge['password'], hash('sha256', $user->password))) {
            $code = (string) $r->string('code');
            if ($challenge['type'] === 'email' && $user->admin && Hash::check($code, $challenge['code'])) {
                return $this->enter($user);
            }
            if ($challenge['type'] === 'app' && TwoFactor::enabled($user)) {
                if (TwoFactor::verify($user->two_factor_secret, $code, $user->id)) {
                    return $this->enter($user);
                }
                if (TwoFactor::useRecoveryCode($user, $code)) {
                    $left = count($user->two_factor_recovery ?? []);

                    return $this->enter($user)->with('status', __('You used a recovery code. :count left. Create new codes in Account if you are running low.', ['count' => $left]));
                }
                if (++$challenge['attempts'] < 5) {
                    $r->session()->put('challenge', $challenge);

                    return redirect('/verify')->withErrors(['code' => __('That code did not work. Check the time on your phone and try the newest code.')]);
                }
            }
        }

        return redirect('/login')->withErrors(['code' => __('Invalid or expired code. Sign in again.')]);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    public function forgot(Request $r)
    {
        $email = $r->validate(['email' => 'required|email']);
        Password::sendResetLink($email + ['active' => true]);

        return back()->with('status', __('If your account is active, check your email.'));
    }

    public function reset(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|min:12|max:72|confirmed']);
        $result = DB::transaction(function () use ($data) {
            User::whereEmail($data['email'])->lockForUpdate()->first();

            return Password::reset($data + ['active' => true], function (User $user, $password) {
                $user->password = $password;
                $user->email_verified_at = now();
                $user->setRememberToken(Str::random(60));
                $user->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            });
        });

        return $result === Password::PASSWORD_RESET ? redirect('/login')->with('status', __('Password saved. Sign in to continue.')) : back()->withErrors(['email' => __($result)]);
    }

    public function people()
    {
        return view('people', [
            'people' => User::whereNull('deleted_at')->orderByDesc('active')->orderByDesc('admin')->orderBy('name')->get(),
            'schools' => DB::table('schools')->join('countries', 'countries.id', '=', 'schools.country_id')->orderBy('city')->get(['schools.*', 'countries.code']),
            'members' => DB::table('memberships')->get()->groupBy('user_id'),
        ]);
    }

    public function invite(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:254|unique:users', 'role' => ['required', Rule::in(Language::many() ? ['admin', 'teacher', 'translator', 'post_translator'] : ['admin', 'teacher'])], 'schools' => 'required_if:role,teacher|array', 'schools.*' => 'integer|distinct|exists:schools,id', 'languages' => 'required_if:role,translator|array', 'languages.*' => ['distinct', Rule::in(Language::translations())], 'locale' => ['nullable', Rule::in(Language::enabled())]], ['schools.required_if' => __('Choose at least one school for a teacher.'), 'languages.required_if' => __('Choose at least one language for a site translator.')]);
        $user = DB::transaction(function () use ($d) {
            $user = new User(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => Str::random(60)]);
            $user->admin = $d['role'] === 'admin';
            $user->translates = $d['role'] === 'translator' ? implode(',', $d['languages']) : null;
            $user->translator = $d['role'] === 'post_translator';
            $user->locale = $d['locale'] ?? ($d['role'] === 'translator' ? $d['languages'][0] : null) ?? Language::forCountry(DB::table('schools')->join('countries', 'countries.id', '=', 'schools.country_id')->where('schools.id', $d['schools'][0] ?? 0)->value('countries.code'));
            $user->save();
            foreach ($d['role'] === 'teacher' ? $d['schools'] : [] as $school) {
                DB::table('memberships')->insert(['user_id' => $user->id, 'school_id' => $school]);
            }

            return $user;
        });
        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', __('Invitation sent to :email.', ['email' => $user->email]));
    }

    public function resend(User $user)
    {
        abort_if($user->deleted_at || ! $user->active, 404);
        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', __($user->email_verified_at ? 'Password reset link sent to :email.' : 'Invitation sent again to :email.', ['email' => $user->email]));
    }

    public function addSchool(Request $r, User $user)
    {
        abort_if($user->deleted_at, 404);
        $d = $r->validate(['school_id' => 'required|integer|exists:schools,id']);
        DB::table('memberships')->insertOrIgnore(['user_id' => $user->id, 'school_id' => $d['school_id']]);

        return back()->with('status', __(':name now has access to the school in :city.', ['name' => $user->name, 'city' => DB::table('schools')->where('id', $d['school_id'])->value('city')]));
    }

    public function removeSchool(User $user, int $school)
    {
        DB::table('memberships')->where(['user_id' => $user->id, 'school_id' => $school])->delete();

        return back()->with('status', __(':name no longer has access to the school in :city.', ['name' => $user->name, 'city' => DB::table('schools')->where('id', $school)->value('city')]));
    }

    /** A site translator's languages. */
    public function languages(Request $r, User $user)
    {
        abort_if($user->deleted_at || ! $user->isSiteTranslator(), 404);
        $languages = $r->validate(['languages' => 'required|array', 'languages.*' => ['distinct', Rule::in(Language::translations())]], ['languages.required' => __('Choose at least one language for a site translator.')])['languages'];
        $user->translates = implode(',', $languages);
        $user->save();

        return back()->with('status', __(':name can translate :languages.', ['name' => $user->name, 'languages' => implode(', ', array_map(Language::name(...), $languages))]));
    }

    public function role(Request $r, User $user)
    {
        abort_if($user->deleted_at || $user->isSiteTranslator() || $user->isTranslator(), 404);
        $admin = $r->validate(['role' => 'required|in:admin,teacher'])['role'] === 'admin';
        DB::transaction(function () use ($user, $admin) {
            if (! $admin) {
                $this->keepAdministrator($user);
            }
            $user->admin = $admin;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('status', __($admin ? ':name is now an administrator.' : ':name is now a teacher.', ['name' => $user->name]));
    }

    public function disable(User $user)
    {
        DB::transaction(function () use ($user) {
            $this->keepAdministrator($user);
            $user->active = false;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Password::deleteToken($user);
        });

        return redirect('/people')->with('status', __(':name can no longer sign in.', ['name' => $user->name]));
    }

    public function enable(User $user)
    {
        abort_if($user->deleted_at, 404);
        $user->active = true;
        $user->save();

        return redirect('/people')->with('status', __(':name can sign in again.', ['name' => $user->name]));
    }

    /**
     * Remove a person. Accounts that never authored anything are deleted; others keep an anonymous record so post history stays intact.
     */
    public function destroy(User $user)
    {
        abort_if($user->is(auth()->user()), 409, __('You cannot delete your own account.'));
        abort_if($user->deleted_at, 404);
        $name = $user->name;
        DB::transaction(function () use ($user) {
            $this->keepAdministrator($user);
            DB::table('memberships')->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Password::deleteToken($user);
            $authored = DB::table('posts')->where('user_id', $user->id)->exists()
                || DB::table('revisions')->where('user_id', $user->id)->exists()
                || DB::table('media')->where('author_id', $user->id)->orWhere('revoked_by', $user->id)->exists()
                || DB::table('maintenance_checks')->where('user_id', $user->id)->exists()
                || DB::table('platform_counts')->where('user_id', $user->id)->exists();
            if (! $authored) {
                $user->delete();

                return;
            }
            $user->forceFill(['name' => 'Deleted user', 'email' => "deleted-$user->id@deleted.invalid", 'password' => Str::random(60), 'remember_token' => null, 'email_verified_at' => null, 'deleted_at' => now()]);
            $user->admin = false;
            $user->active = false;
            $user->save();
        });

        return redirect('/people')->with('status', __(':name’s account was deleted.', ['name' => $name]));
    }

    public function resetTwoFactor(User $user)
    {
        abort_if($user->deleted_at, 404);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('status', __('Two-factor sign-in was reset for :name. They can set it up again in Account.', ['name' => $user->name]));
    }

    private function keepAdministrator(User $user): void
    {
        $admins = User::where('admin', true)->where('active', true)->whereNotNull('email_verified_at')->lockForUpdate()->pluck('id');
        abort_if($admins->contains($user->id) && $admins->count() === 1, 409, __('Keep at least one active administrator.'));
    }
}

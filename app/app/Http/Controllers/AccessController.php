<?php

namespace App\Http\Controllers;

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
use Throwable;

class AccessController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $r->session()->forget('challenge');
        if (! Auth::validate($d + ['active' => true])) {
            return back()->withErrors(['email' => 'Check your email and password.']);
        }
        $user = User::whereEmail($d['email'])->firstOrFail();
        if (! $user->email_verified_at) {
            return back()->withErrors(['email' => 'Complete your invitation first.']);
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
                Mail::raw("Your EmWeBe sign-in code is $code. It expires in five minutes.", fn ($m) => $m->to($user->email)->subject('EmWeBe sign-in'));
            } catch (Throwable $e) {
                report($e);
                $r->session()->forget('challenge');

                return back()->withErrors(['email' => 'We could not email your sign-in code. Ask the site administrator to check the mail settings.']);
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

                    return $this->enter($user)->with('status', "You used a recovery code. $left left. Create new codes in Account if you are running low.");
                }
                if (++$challenge['attempts'] < 5) {
                    $r->session()->put('challenge', $challenge);

                    return redirect('/verify')->withErrors(['code' => 'That code did not work. Check the time on your phone and try the newest code.']);
                }
            }
        }

        return redirect('/login')->withErrors(['code' => 'Invalid or expired code. Sign in again.']);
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

        return back()->with('status', 'If your account is active, check your email.');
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

        return $result === Password::PASSWORD_RESET ? redirect('/login')->with('status', 'Password saved. Sign in to continue.') : back()->withErrors(['email' => __($result)]);
    }

    public function people()
    {
        return view('people', [
            'people' => User::whereNull('deleted_at')->orderByDesc('active')->orderByDesc('admin')->orderBy('name')->get(),
            'schools' => DB::table('schools')->orderBy('city')->get(),
            'members' => DB::table('memberships')->get()->groupBy('user_id'),
        ]);
    }

    public function invite(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:254|unique:users', 'role' => 'required|in:admin,teacher', 'schools' => 'required_if:role,teacher|array', 'schools.*' => 'integer|distinct|exists:schools,id'], ['schools.required_if' => 'Choose at least one school for a teacher.']);
        $user = DB::transaction(function () use ($d) {
            $user = new User(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => Str::random(60)]);
            $user->admin = $d['role'] === 'admin';
            $user->save();
            foreach ($d['role'] === 'teacher' ? $d['schools'] : [] as $school) {
                DB::table('memberships')->insert(['user_id' => $user->id, 'school_id' => $school]);
            }

            return $user;
        });
        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', "Invitation sent to $user->email.");
    }

    public function resend(User $user)
    {
        abort_if($user->deleted_at || ! $user->active, 404);
        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', $user->email_verified_at ? "Password link sent to $user->email." : "Invitation sent again to $user->email.");
    }

    public function addSchool(Request $r, User $user)
    {
        abort_if($user->deleted_at, 404);
        $d = $r->validate(['school_id' => 'required|integer|exists:schools,id']);
        DB::table('memberships')->insertOrIgnore(['user_id' => $user->id, 'school_id' => $d['school_id']]);

        return back()->with('status', "$user->name can now work for ".DB::table('schools')->where('id', $d['school_id'])->value('city').'.');
    }

    public function removeSchool(User $user, int $school)
    {
        DB::table('memberships')->where(['user_id' => $user->id, 'school_id' => $school])->delete();

        return back()->with('status', "$user->name no longer works for ".DB::table('schools')->where('id', $school)->value('city').'.');
    }

    public function role(Request $r, User $user)
    {
        abort_if($user->deleted_at, 404);
        $admin = $r->validate(['role' => 'required|in:admin,teacher'])['role'] === 'admin';
        DB::transaction(function () use ($user, $admin) {
            if (! $admin) {
                $this->keepAdministrator($user);
            }
            $user->admin = $admin;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('status', "$user->name is now ".($admin ? 'an administrator.' : 'a teacher.'));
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

        return redirect('/people')->with('status', "$user->name can no longer sign in.");
    }

    public function enable(User $user)
    {
        abort_if($user->deleted_at, 404);
        $user->active = true;
        $user->save();

        return redirect('/people')->with('status', "$user->name can sign in again.");
    }

    /**
     * Remove a person. Accounts that never authored anything are deleted; others keep an anonymous record so post history stays intact.
     */
    public function destroy(User $user)
    {
        abort_if($user->is(auth()->user()), 409, 'You cannot delete your own account.');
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

        return redirect('/people')->with('status', "$name's account was deleted.");
    }

    public function resetTwoFactor(User $user)
    {
        abort_if($user->deleted_at, 404);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('status', "Two-factor sign-in was reset for $user->name. They can set it up again in Account.");
    }

    private function keepAdministrator(User $user): void
    {
        $admins = User::where('admin', true)->where('active', true)->whereNotNull('email_verified_at')->lockForUpdate()->pluck('id');
        abort_if($admins->contains($user->id) && $admins->count() === 1, 409, 'Keep at least one active administrator.');
    }
}

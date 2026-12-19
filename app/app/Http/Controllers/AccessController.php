<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        if ($user->admin) {
            $code = (string) random_int(100000, 999999);
            $r->session()->regenerate();
            $r->session()->put('challenge', [$user->id, Hash::make($code), time() + 300, hash('sha256', $user->password)]);
            Mail::raw("Your EmWeBe sign-in code is $code. It expires in five minutes.", fn ($m) => $m->to($user->email)->subject('EmWeBe sign-in'));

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
        if ($challenge && $challenge[2] >= time() && Hash::check((string) $r->string('code'), $challenge[1])) {
            $user = User::find($challenge[0]);
            if ($user?->active && $user->admin && hash_equals($challenge[3], hash('sha256', $user->password))) {
                return $this->enter($user);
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
        return view('people', ['people' => User::orderBy('name')->get(), 'schools' => DB::table('schools')->get(), 'members' => DB::table('memberships')->get()->groupBy('user_id')]);
    }

    public function invite(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:254|unique:users', 'role' => 'required|in:admin,teacher', 'schools' => 'required_if:role,teacher|array', 'schools.*' => 'integer|distinct|exists:schools,id']);
        $user = DB::transaction(function () use ($d) {
            $user = new User(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => Str::random(60)]);
            $user->admin = $d['role'] === 'admin';
            $user->save();
            foreach ($d['schools'] ?? [] as $school) {
                DB::table('memberships')->insert(['user_id' => $user->id, 'school_id' => $school]);
            }

            return $user;
        });
        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', 'Invitation sent.');
    }

    public function revoke(User $user, ?int $school = null)
    {
        DB::transaction(function () use ($user, $school) {
            $admins = User::where('admin', true)->where('active', true)->whereNotNull('email_verified_at')->lockForUpdate()->pluck('id');
            if ($school) {
                DB::table('memberships')->where(['user_id' => $user->id, 'school_id' => $school])->delete();

                return;
            }
            abort_if($admins->contains($user->id) && $admins->count() === 1, 409, 'Keep an active administrator.');
            $user->active = false;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Password::deleteToken($user);
        });

        return redirect('/people');
    }

    public function media(int $id)
    {
        $m = DB::table('media')->find($id);
        abort_unless($m, 404);
        abort_unless(auth()->user()->admin || DB::table('memberships')->where(['user_id' => auth()->id(), 'school_id' => $m->school_id])->exists(), 403);

        return Storage::disk('local')->download($m->path, null, ['Cache-Control' => 'private, no-store']);
    }
}

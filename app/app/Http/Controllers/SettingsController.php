<?php

namespace App\Http\Controllers;

use App\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SettingsController extends Controller
{
    public function index(): View
    {
        $saved = Settings::all();

        return view('settings', [
            'saved' => $saved,
            'hasPassword' => ! empty($saved['mail_password']),
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'from' => config('mail.from.address'),
            'permissions' => Settings::permissions(),
            'emailCode' => Settings::emailCode(),
            'twoFactor' => Settings::twoFactor(),
            'admins' => DB::table('users')->where('admin', true)->where('active', true)->whereNull('deleted_at')->count(),
            'protected' => DB::table('users')->where('admin', true)->where('active', true)->whereNull('deleted_at')->whereNotNull('two_factor_confirmed_at')->count(),
            'unpermitted' => DB::table('media')->whereNotNull('kind')->whereNull('revoked_at')->where(fn ($q) => $q->whereNull('permission')->orWhere('permission', '')->orWhereNull('expires')->orWhere('expires', '<', today()->toDateString()))->count(),
        ]);
    }

    public function update(Request $r): RedirectResponse
    {
        if ($r->input('intent') === 'clear') {
            Settings::put(array_fill_keys(Settings::MAIL, null));

            return redirect('/portal/settings')->with('status', __('Saved mail settings removed. The site now uses the hosting configuration file.'));
        }
        $d = $r->validate([
            'mail_host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => 'required|integer|between:1,65535',
            'mail_security' => 'required|in:starttls,tls',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_from_address' => 'required|email|max:254',
            'mail_from_name' => 'nullable|string|max:100',
        ], [
            'mail_host.regex' => __('Enter the server name only, for example mail.example.org.'),
        ]);
        if ($r->boolean('forget_password')) {
            $d['mail_password'] = null;
        } elseif (! empty($d['mail_password'])) {
            $d['mail_password'] = Crypt::encryptString($d['mail_password']);
        } else {
            unset($d['mail_password']);
        }
        Settings::put($d);

        return redirect('/portal/settings')->with('status', __('Mail settings saved. Send a test email to check them.'));
    }

    public function security(Request $r): RedirectResponse
    {
        $d = $r->validate(['email_code' => 'required|boolean', 'two_factor' => 'required|in:off,optional,required']);
        Settings::put(['admin_email_code' => $d['email_code'] ? '1' : '0', 'two_factor' => $d['two_factor']]);

        return redirect('/portal/settings#security')->with('status', __('Sign-in security saved.'));
    }

    public function media(Request $r): RedirectResponse
    {
        $on = $r->validate(['permissions' => 'required|boolean'])['permissions'];
        Settings::put(['media_permissions' => $on ? '1' : '0']);

        return redirect('/portal/settings#media')->with('status', $on
            ? __('Permission to publish is on. Uploads need a permission record and end date.')
            : __('Permission to publish is off. Uploads no longer need a permission record.'));
    }

    public function test(Request $r): RedirectResponse
    {
        Settings::applyMail();
        Mail::forgetMailers();
        $to = $r->user()->email;
        try {
            Mail::raw(__('This is a test message from the EmWeBe partner portal. Your mail settings work.'), fn ($m) => $m->to($to)->subject(__('EmWeBe test email')));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['mail' => __('The test email was not sent: :error', ['error' => Str::limit($e->getMessage(), 240)])]);
        }

        return back()->with('status', __('Test email sent to :email. Check the inbox and the spam folder.', ['email' => $to]));
    }
}

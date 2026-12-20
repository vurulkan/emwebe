<?php

namespace Tests\Feature;

use App\Models\User;
use App\Settings;
use App\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function current(string $secret): string
    {
        return TwoFactor::code($secret, intdiv(now()->getTimestamp(), 30));
    }

    private function enrol(User $user): array
    {
        $this->actingAs($user->fresh())->post('/portal/account/two-factor')->assertRedirect('/portal/account#setup');
        $secret = session('two_factor_pending');
        $this->get('/portal/account')->assertOk()->assertSee(trim(chunk_split($secret, 4, ' ')))->assertSee('otpauth://totp/', false)->assertSee('<svg', false)->assertSee('QR code for setting up EmWeBe');
        $this->post('/portal/account/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $response = $this->post('/portal/account/two-factor/confirm', ['code' => $this->current($secret)])->assertRedirect('/portal/account');
        $codes = $response->getSession()->get('recovery');
        $this->assertCount(8, $codes);
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $this->assertNotSame($secret, DB::table('users')->where('id', $user->id)->value('two_factor_secret'));
        $this->post('/logout');
        $this->travel(31)->seconds();

        return [$secret, $codes];
    }

    public function test_codes_match_the_rfc_6238_reference(): void
    {
        $secret = TwoFactor::encode('12345678901234567890');
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertSame('287082', TwoFactor::code($secret, 1));
        $this->assertSame('081804', TwoFactor::code($secret, intdiv(1111111109, 30)));
    }

    public function test_people_sign_in_with_an_app_code_or_a_single_use_recovery_code(): void
    {
        $teacher = User::factory()->create();
        [$secret, $codes] = $this->enrol($teacher);
        $credentials = ['email' => $teacher->email, 'password' => 'password'];

        $this->post('/login', $credentials)->assertRedirect('/verify');
        $this->assertGuest();
        $this->get('/verify')->assertSee('Enter your code')->assertSee('recovery codes');
        $this->post('/verify', ['code' => '123456'])->assertRedirect('/verify')->assertSessionHasErrors('code');
        $this->post('/verify', ['code' => $this->current($secret)])->assertRedirect('/portal');
        $this->assertAuthenticatedAs($teacher);
        $this->post('/logout');

        $this->post('/login', $credentials);
        $this->post('/verify', ['code' => $this->current($secret)])->assertRedirect('/verify');
        $this->assertGuest();
        $this->post('/login', $credentials);
        $this->post('/verify', ['code' => $codes[0]])->assertRedirect('/portal')->assertSessionHas('status');
        $this->assertCount(7, $teacher->fresh()->two_factor_recovery);
        $this->post('/logout');
        $this->post('/login', $credentials);
        $this->post('/verify', ['code' => $codes[0]])->assertRedirect('/verify');

        $this->travel(61)->seconds();
        foreach (range(1, 4) as $attempt) {
            $this->post('/verify', ['code' => '111111']);
        }
        $this->assertFalse(session()->has('challenge'));
        $this->assertGuest();
    }

    public function test_app_codes_replace_email_codes_and_settings_turn_both_off(): void
    {
        config(['auth.admin_sign_in_code' => true]);
        Mail::fake();
        $admin = User::factory()->create(['admin' => true]);
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        [$secret] = $this->enrol($admin);
        $this->post('/login', $credentials)->assertRedirect('/verify');
        $this->assertSame('app', session('challenge')['type']);
        Mail::assertNothingSent();

        $this->actingAs($admin->fresh())->post('/portal/settings/security', ['email_code' => 0, 'two_factor' => 'off'])->assertRedirect('/portal/settings#security');
        $this->post('/logout');
        $this->post('/login', $credentials)->assertRedirect('/portal');

        $this->actingAs(User::factory()->create()->fresh())->post('/portal/settings/security', ['email_code' => 1, 'two_factor' => 'optional'])->assertForbidden();
    }

    public function test_required_mode_sends_administrators_to_setup_and_blocks_turning_it_off(): void
    {
        $admin = User::factory()->create(['admin' => true]);
        $other = User::factory()->create(['admin' => true]);
        Settings::put(['two_factor' => 'required']);
        $this->actingAs($admin->fresh())->get('/portal')->assertRedirect('/portal/account');
        $this->get('/people')->assertRedirect('/portal/account');
        $this->get('/portal/account')->assertOk()->assertSee('Administrators must use two-factor sign-in');
        $this->enrol($admin);
        $this->actingAs($admin->fresh())->get('/portal')->assertOk();
        $this->delete('/portal/account/two-factor', ['password' => 'password'])->assertStatus(409);

        $this->actingAs($other->fresh())->get('/portal/account')->assertOk();
        Settings::put(['two_factor' => 'optional']);
        $this->get('/people')->assertSee('Reset 2FA');
        $this->post("/people/$admin->id/two-factor-reset")->assertRedirect();
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
    }

    public function test_settings_changed_in_the_database_apply_within_a_minute_and_the_command_resets_people(): void
    {
        $user = User::factory()->create(['admin' => true]);
        $this->enrol($user);
        $this->assertSame('optional', Settings::twoFactor());
        DB::table('settings')->insert([['key' => 'two_factor', 'value' => 'off'], ['key' => 'admin_email_code', 'value' => '0']]);
        $this->travel(61)->seconds();
        $this->assertSame('off', Settings::twoFactor());
        $this->assertFalse(Settings::emailCode());
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/portal');

        $this->artisan('emwebe:security', ['--two-factor' => 'sometimes'])->assertExitCode(1);
        $this->artisan('emwebe:security', ['--two-factor' => 'optional', '--email-code' => 'on', '--reset' => $user->email])
            ->expectsOutput("Two-factor sign-in removed for $user->email.")->expectsOutput('Authenticator app: optional')->assertExitCode(0);
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertTrue(Settings::emailCode());
    }
}

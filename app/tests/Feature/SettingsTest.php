<?php

namespace Tests\Feature;

use App\MediaAccess;
use App\Models\User;
use App\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function mail(array $overrides = []): array
    {
        return $overrides + ['mail_host' => 'smtp.example.org', 'mail_port' => 465, 'mail_security' => 'tls', 'mail_username' => 'portal@example.org', 'mail_password' => 'app-secret-123', 'mail_from_address' => 'portal@example.org', 'mail_from_name' => 'EmWeBe'];
    }

    public function test_only_administrators_manage_mail_settings(): void
    {
        $this->actingAs(User::factory()->create()->fresh())->get('/portal/settings')->assertForbidden();
        $this->post('/portal/settings', $this->mail())->assertForbidden();
        $this->post('/portal/settings/test')->assertForbidden();
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_saved_mail_settings_replace_the_environment_and_keep_the_password_secret(): void
    {
        $this->actingAs(User::factory()->create(['admin' => true])->fresh());
        $this->get('/portal/settings')->assertOk()->assertSee('Emails are not sent');
        $this->post('/portal/settings', $this->mail(['mail_host' => 'smtp.example.org/path']))->assertSessionHasErrors('mail_host');
        $this->post('/portal/settings', $this->mail())->assertRedirect('/portal/settings');
        $stored = DB::table('settings')->where('key', 'mail_password')->value('value');
        $this->assertNotSame('app-secret-123', $stored);
        $this->assertSame('app-secret-123', Settings::mailPassword());

        Settings::applyMail();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp.example.org', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('app-secret-123', config('mail.mailers.smtp.password'));
        $this->assertSame('portal@example.org', config('mail.from.address'));
        $this->get('/portal/settings')->assertSee('Saved settings in use')->assertSee('smtp.example.org')->assertDontSee('app-secret-123')->assertSee('Saved · leave blank to keep');

        $this->post('/portal/settings', $this->mail(['mail_password' => '', 'mail_port' => 587, 'mail_security' => 'starttls']))->assertRedirect();
        $this->assertSame('app-secret-123', Settings::mailPassword());
        $this->post('/portal/settings', $this->mail(['mail_password' => '', 'forget_password' => '1']))->assertRedirect();
        $this->assertNull(Settings::mailPassword());

        $this->post('/portal/settings', ['intent' => 'clear'])->assertRedirect();
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_test_email_goes_to_the_signed_in_administrator(): void
    {
        $admin = User::factory()->create(['admin' => true]);
        config(['mail.default' => 'array']);
        $this->actingAs($admin->fresh())->post('/portal/settings/test')->assertRedirect()->assertSessionHas('status');
        $sent = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame($admin->email, $sent->first()->getEnvelope()->getRecipients()[0]->getAddress());

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        $this->post('/portal/settings/test')->assertRedirect()->assertSessionHasErrors('mail');
    }

    public function test_permission_to_publish_can_be_turned_off_and_on(): void
    {
        $this->seed();
        $admin = User::factory()->create(['admin' => true]);
        $this->actingAs(User::factory()->create()->fresh())->post('/portal/settings/media', ['permissions' => 0])->assertForbidden();
        $this->assertTrue(Settings::permissions());
        $video = ['school_id' => 1, 'url' => 'https://youtu.be/abcdefghijk', 'description' => 'Class song', 'transcript' => 'Children sing', 'captions' => 'yes'];

        $this->actingAs($admin->fresh())->postJson('/portal/library', $video)->assertUnprocessable()->assertJsonValidationErrors(['permission', 'expires']);
        $this->get('/portal/library')->assertSee('Permission record');
        $this->post('/portal/settings/media', ['permissions' => 0])->assertRedirect('/portal/settings#media');
        $this->assertFalse(Settings::permissions());
        $this->get('/portal/library')->assertOk()->assertDontSee('Permission record');
        $this->get('/portal/guide')->assertSee('Remove from website')->assertDontSee('When permission is withdrawn');
        $id = $this->postJson('/portal/library', $video)->assertCreated()->json('id');
        $row = DB::table('media')->find($id);
        $this->assertNull($row->permission);
        $this->assertTrue(MediaAccess::available($row));
        $this->get('/portal/settings')->assertSee('1 file has no valid permission record');

        $this->post('/portal/settings/media', ['permissions' => 1])->assertRedirect();
        $this->assertTrue(Settings::permissions());
        $this->assertFalse(MediaAccess::available(DB::table('media')->find($id)));
        DB::table('media')->where('id', $id)->update(['revoked_at' => now()]);
        $this->post('/portal/settings/media', ['permissions' => 0]);
        $this->assertFalse(MediaAccess::available(DB::table('media')->find($id)));
    }
}

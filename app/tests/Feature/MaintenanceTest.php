<?php

namespace Tests\Feature;

use App\Maintenance;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_register_preserves_history_and_requires_next_date_for_recurring_checks(): void
    {
        $this->get('/portal/maintenance')->assertRedirect('/login');
        $this->actingAs(User::factory()->create()->fresh())->get('/portal/maintenance')->assertForbidden();
        $this->post('/portal/maintenance/scan')->assertForbidden();
        $this->post('/portal/maintenance/1')->assertForbidden();
        $this->flushSession()->actingAs(User::factory()->create(['admin' => true])->fresh())->get('/portal/maintenance')->assertOk()->assertSee('2027-11-01')->assertSee('2029-02-28')->assertHeader('Cache-Control', 'no-store, private')->assertSee('Download usage CSV')->assertSee('href="/portal/maintenance" aria-current="page"', false);
        $this->get('/portal?all=1')->assertOk()->assertDontSee('Download usage CSV');
        $action = '/portal/maintenance/'.DB::table('maintenance_tasks')->where('source', 'backup')->value('id');
        $payload = ['action' => 'complete', 'owner' => 'Operations team', 'version' => 1];
        $this->post($action, $payload)->assertSessionHasErrors(['due', 'notes']);
        $payload += ['notes' => 'Verified file count', 'due' => today()->addDay()->toDateString()];
        $this->post($action, $payload)->assertRedirect('/portal/maintenance');
        $this->post($action, $payload)->assertConflict();
        $this->assertDatabaseCount('maintenance_checks', 1);
        $this->get('/portal/maintenance')->assertSee('Verified file count')->assertSee('Operations team');
    }

    public function test_platform_totals_are_listed_separately_in_the_usage_report(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $this->actingAs(User::factory()->create()->fresh())->post('/portal/maintenance/platforms')->assertForbidden();
        $this->flushSession()->actingAs(User::factory()->create(['admin' => true])->fresh());
        $total = fn (array $data) => $this->post('/portal/maintenance/platforms', $data + ['platform' => 'Padlet', 'month' => '2026-11', 'events' => 40, 'duplicates' => 5, 'source' => 'Board statistics, read 2026-12-01']);
        $total(['duplicates' => 41])->assertSessionHasErrors(['duplicates' => 'Overlapping events cannot exceed the platform total.']);
        $total(['month' => '2027-01'])->assertSessionHasErrors(['month' => 'Record totals for the current or an earlier month.']);
        $total(['events' => 30])->assertRedirect('/portal/maintenance#platforms');
        $total([])->assertRedirect();
        $total(['platform' => 'YouTube', 'month' => '2026-12', 'events' => 10, 'duplicates' => 0])->assertRedirect();
        $this->assertDatabaseCount('platform_counts', 2);
        $this->assertDatabaseHas('platform_counts', ['platform' => 'Padlet', 'events' => 40]);
        $this->get('/portal/maintenance')->assertSee('Board statistics, read 2026-12-01');

        $this->artisan('emwebe:report 2026-12')->assertSuccessful();
        $report = Storage::disk('local')->get('reports/usage-2026-12.csv');
        $this->assertStringContainsString('2026-12,"platform: Padlet (as of 2026-11)",,,,,,40', $report);
        $this->assertStringContainsString('2026-12,"platform overlaps: Padlet (as of 2026-11)",,,,,,5', $report);
        $this->assertStringContainsString('2026-12,"platform: YouTube",,,,,,10', $report);
        $this->assertStringContainsString('2026-12,other-platforms-to-date,,,,,,50', $report);
        $this->assertStringContainsString('2026-12,remaining-to-500,,,,,,455', $report);
        $this->assertStringContainsString('2026-11,remaining-to-500,,,,,,465', $this->get('/portal/reports/usage?month=2026-11')->streamedContent());
        $this->artisan('emwebe:report')->expectsOutput('reports/usage-2026-11.csv')->assertSuccessful();
        $this->artisan('emwebe:report 2026-12 --duplicates=1')->assertFailed();
    }

    public function test_reminders_email_active_administrators_about_due_tasks(): void
    {
        $outbox = Mail::mailer('array')->getSymfonyTransport();
        $admin = User::factory()->create(['admin' => true]);
        User::factory()->create(['admin' => true, 'active' => false]);
        User::factory()->create();
        DB::table('maintenance_tasks')->update(['due' => today()->addMonth()->toDateString()]);
        $this->artisan('emwebe:reminders')->expectsOutput('No reminders to send.')->assertSuccessful();
        DB::table('maintenance_tasks')->where('source', 'backup')->update(['due' => today()->subDay()->toDateString()]);
        DB::table('maintenance_tasks')->where('source', 'restore')->update(['due' => today()->addDays(3)->toDateString()]);
        $this->artisan('emwebe:reminders')->expectsOutput('Sent 2 task(s) to 1 administrator(s).')->assertSuccessful();
        $this->assertCount(1, $outbox->messages());
        $email = $outbox->messages()[0]->getOriginalMessage();
        $this->assertSame([$admin->email], array_map(fn ($to) => $to->getAddress(), $email->getTo()));
        $this->assertStringContainsString('Overdue '.today()->subDay()->toDateString().' · Technical lead · Verify database', $email->getTextBody());
        $this->assertStringContainsString('/portal/maintenance', $email->getTextBody());
    }

    public function test_due_work_runs_once_per_period_whenever_it_is_triggered(): void
    {
        $events = collect(app(Schedule::class)->events())->mapWithKeys(fn ($event) => [trim(strstr($event->command, 'emwebe:')) => $event->expression]);
        $this->assertSame(['emwebe:due' => '* * * * *'], $events->all());

        $outbox = Mail::mailer('array')->getSymfonyTransport();
        User::factory()->create(['admin' => true]);
        $this->travelTo('2026-12-21 09:17:00');
        $this->artisan('emwebe:due')->assertSuccessful();
        Storage::disk('local')->assertExists(['reports/usage-2026-11.csv', 'reports/inventory-2026-12-21.csv']);
        $this->assertSame(['2026-11', '2026-12', '2026-W52'], [Cache::get('emwebe:due:report'), Cache::get('emwebe:due:inventory'), Cache::get('emwebe:due:reminders')]);
        $this->assertCount(1, $outbox->messages());

        $this->travelTo('2026-12-23 14:41:00');
        $this->artisan('emwebe:due')->assertSuccessful();
        $this->assertCount(1, $outbox->messages());
        Storage::disk('local')->assertMissing('reports/inventory-2026-12-23.csv');

        $this->travelTo('2027-01-02 22:05:00');
        $this->artisan('emwebe:due')->assertSuccessful();
        Storage::disk('local')->assertExists(['reports/usage-2026-12.csv', 'reports/inventory-2027-01-02.csv']);
        $this->assertSame('2026-W53', Cache::get('emwebe:due:reminders'));
        $this->assertCount(2, $outbox->messages());
    }

    public function test_portal_visits_run_due_work_without_cron(): void
    {
        $this->get('/')->assertOk();
        $this->actingAs(User::factory()->create()->fresh())->get('/portal')->assertOk();
        $this->assertNull(Cache::get('emwebe:due:report'));
        config(['app.maintenance_on_visit' => true]);
        $this->get('/')->assertOk();
        $this->assertNull(Cache::get('emwebe:due:report'));
        $this->get('/portal')->assertOk();
        $this->assertSame(today()->subMonthNoOverflow()->format('Y-m'), Cache::get('emwebe:due:report'));
        $this->assertFalse(Maintenance::due());
    }

    public function test_web_trigger_requires_the_private_token_and_runs_due_work(): void
    {
        $token = str_repeat('c', 64);
        config(['auth.cron_token' => null]);
        $this->get("/cron/$token")->assertNotFound();
        config(['auth.cron_token' => $token]);
        $this->get('/cron/'.str_repeat('d', 64))->assertNotFound();
        $this->assertNull(Cache::get('emwebe:due:report'));
        $this->get("/cron/$token")->assertStatus(202)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(today()->subMonthNoOverflow()->format('Y-m'), Cache::get('emwebe:due:report'));
    }

    public function test_scan_deduplicates_and_reopens_unresolved_permission_issues(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['admin' => true])->fresh());
        DB::table('media')->insert(['school_id' => 1, 'path' => 'example.pdf', 'expires' => today()->subDay()->toDateString()]);
        $initial = DB::table('maintenance_tasks')->count();
        $this->post('/portal/maintenance/scan')->assertRedirect();
        $this->post('/portal/maintenance/scan')->assertRedirect();
        $this->assertDatabaseCount('maintenance_tasks', $initial + 1);
        $id = DB::table('maintenance_tasks')->where('source', 'like', 'inventory/%')->value('id');
        $this->post('/portal/maintenance/'.$id, ['version' => 1, 'action' => 'complete', 'owner' => 'School lead', 'notes' => 'Recheck after renewal'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('maintenance_tasks', ['id' => $id, 'due' => null]);
        $this->post('/portal/maintenance/scan')->assertRedirect();
        $this->assertDatabaseHas('maintenance_tasks', ['id' => $id, 'due' => today()->toDateString()]);
    }
}

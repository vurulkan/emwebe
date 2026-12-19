<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $this->flushSession()->actingAs(User::factory()->create(['admin' => true])->fresh())->get('/portal/maintenance')->assertOk()->assertSee('2027-11-01')->assertSee('2029-02-28')->assertHeader('Cache-Control', 'no-store, private');
        $action = '/portal/maintenance/'.DB::table('maintenance_tasks')->where('source', 'backup')->value('id');
        $payload = ['action' => 'complete', 'owner' => 'Operations team', 'version' => 1];
        $this->post($action, $payload)->assertSessionHasErrors(['due', 'notes']);
        $payload += ['notes' => 'Verified file count', 'due' => today()->addDay()->toDateString()];
        $this->post($action, $payload)->assertRedirect('/portal/maintenance');
        $this->post($action, $payload)->assertConflict();
        $this->assertDatabaseCount('maintenance_checks', 1);
        $this->get('/portal/maintenance')->assertSee('Verified file count')->assertSee('Operations team');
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

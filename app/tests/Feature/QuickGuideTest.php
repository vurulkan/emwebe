<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_requires_active_membership_and_matches_the_readers_role(): void
    {
        $this->get('/portal/guide')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['active' => false]))->get('/portal/guide')->assertForbidden();
        $this->actingAs(User::factory()->create()->fresh())->get('/portal')->assertSee('href="/portal/guide"', false);
        $this->get('/portal/guide')->assertOk()->assertSee('href="#screen"', false)->assertSee('id="screen" tabindex="-1"', false)->assertSee('Share an activity')->assertSee('School pilot exercise')
            ->assertSee('Send for review')->assertDontSee('Manage access')->assertSee('Revoke permission')
            ->assertSee('the date the permission ends')->assertDontSee('@if', false)->assertDontSee('Settings::', false);
        $this->actingAs(User::factory()->create(['admin' => true])->fresh())->get('/portal/guide')->assertOk()
            ->assertSee('Review a submission')->assertSee('Request changes')->assertSee('Manage access')
            ->assertDontSee('Share an activity');
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/portal/guide')->assertOk()->assertDontSee('School pilot exercise');
    }
}

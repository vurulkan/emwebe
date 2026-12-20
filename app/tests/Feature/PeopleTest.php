<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->create(['admin' => true, 'name' => 'Ada Admin']);
        $this->teacher = User::factory()->create(['name' => 'Tina Teacher']);
        DB::table('memberships')->insert(['user_id' => $this->teacher->id, 'school_id' => 2]);
    }

    public function test_administrators_add_and_remove_schools_and_change_roles(): void
    {
        $id = $this->teacher->id;
        $this->actingAs($this->teacher->fresh())->post("/people/$id/schools", ['school_id' => 1])->assertForbidden();
        $this->actingAs($this->admin->fresh())->get('/people')->assertOk()->assertSee('Tina Teacher')->assertSee('Add a school…')->assertSee('Delete account');
        $this->post("/people/$id/schools", ['school_id' => 1])->assertRedirect()->assertSessionHas('status');
        $this->post("/people/$id/schools", ['school_id' => 1])->assertRedirect();
        $this->assertSame([1, 2], DB::table('memberships')->where('user_id', $id)->orderBy('school_id')->pluck('school_id')->all());
        $this->post("/people/$id/schools", ['school_id' => 99])->assertSessionHasErrors('school_id');
        $this->delete("/people/$id/schools/2")->assertRedirect();
        $this->assertSame([1], DB::table('memberships')->where('user_id', $id)->pluck('school_id')->all());

        $this->post("/people/$id/role", ['role' => 'admin'])->assertRedirect();
        $this->assertTrue((bool) $this->teacher->fresh()->admin);
        $this->post("/people/$id/role", ['role' => 'teacher'])->assertRedirect();
        $this->assertFalse((bool) $this->teacher->fresh()->admin);
        $this->post("/people/{$this->admin->id}/role", ['role' => 'teacher'])->assertStatus(409);
    }

    public function test_disable_enable_and_resend_invitation(): void
    {
        Notification::fake();
        $id = $this->teacher->id;
        $this->actingAs($this->admin->fresh())->post("/people/$id/disable")->assertRedirect('/people');
        $this->assertFalse((bool) $this->teacher->fresh()->active);
        $this->get('/people')->assertSee('Disabled')->assertSee('Enable account');
        $this->post("/people/$id/resend")->assertNotFound();
        $this->post("/people/$id/enable")->assertRedirect('/people');
        $this->assertTrue((bool) $this->teacher->fresh()->active);
        $invited = User::factory()->create(['email_verified_at' => null]);
        $this->get('/people')->assertSee('Invitation pending')->assertSee('Resend invitation');
        $this->post("/people/$invited->id/resend")->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTo($invited, ResetPassword::class);
    }

    public function test_deleting_an_account_removes_unused_people_and_anonymises_authors(): void
    {
        $this->actingAs($this->admin->fresh());
        $this->delete("/people/{$this->admin->id}")->assertStatus(409);
        $spare = User::factory()->create();
        $this->delete("/people/$spare->id")->assertRedirect('/people');
        $this->assertDatabaseMissing('users', ['id' => $spare->id]);

        $post = DB::table('posts')->insertGetId(['user_id' => $this->teacher->id, 'school_id' => 2, 'kind' => 'news', 'slug' => 'kept-post', 'created_at' => now(), 'updated_at' => now()]);
        $email = $this->teacher->email;
        $this->delete("/people/{$this->teacher->id}")->assertRedirect('/people')->assertSessionHas('status', "Tina Teacher's account was deleted.");
        $gone = $this->teacher->fresh();
        $this->assertSame('Deleted user', $gone->name);
        $this->assertFalse((bool) $gone->active);
        $this->assertNotNull($gone->deleted_at);
        $this->assertNotSame($email, $gone->email);
        $this->assertDatabaseHas('posts', ['id' => $post, 'user_id' => $gone->id]);
        $this->assertDatabaseMissing('memberships', ['user_id' => $gone->id]);
        $this->get('/people')->assertDontSee($email)->assertDontSee('Deleted user');
        $this->delete("/people/$gone->id")->assertNotFound();
        $this->post('/people', ['name' => 'Tina again', 'email' => $email, 'role' => 'teacher', 'schools' => [2]])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => $gone->email, 'password' => 'password'])->assertSessionHasErrors();
    }
}

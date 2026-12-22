<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->teacher = User::factory()->create()->fresh();
        $this->admin = User::factory()->create(['admin' => true])->fresh();
        DB::table('memberships')->insert(['user_id' => $this->teacher->id, 'school_id' => 2]);
        $this->actingAs($this->teacher);
    }

    private function upload(array $fields)
    {
        return $this->postJson('/portal/library', $fields + ['school_id' => 2, 'permission' => 'school-ref-42', 'expires' => now()->addDay()->toDateString(), 'description' => 'Class activity', 'transcript' => 'Silent practice', 'captions' => 'yes']);
    }

    private function publish(array $blocks, ?int $cover = null, ?int $post = null)
    {
        $this->flushSession()->actingAs($this->teacher)->postJson('/portal/posts'.($post ? '/'.$post : ''), compact('blocks', 'cover') + ['intent' => 'submit', 'kind' => 'news', 'school_id' => 2, 'title' => 'Practice', 'version' => $post ? DB::table('posts')->find($post)->latest : null])->assertOk();
        $row = DB::table('posts')->find($post ?? DB::table('posts')->max('id'));
        $this->flushSession()->actingAs($this->admin)->post("/portal/posts/$row->id/decision", ['action' => 'published', 'version' => $row->latest])->assertRedirect()->assertSessionHasNoErrors();

        return '/news/'.$row->slug;
    }

    public function test_library_edits_preserve_legacy_publications_and_require_permission_and_current_version(): void
    {
        Mail::fake();
        $this->upload(['url' => 'https://youtu.be/ABCDEFGHIJK'])->assertCreated();
        $blocks = [['type' => 'media', 'text' => '1']];
        $url = $this->publish($blocks);
        // Simulate a live revision saved before per-language descriptions were introduced.
        DB::table('revisions')->where('id', DB::table('posts')->value('live'))->update(['content' => json_encode(compact('blocks'))]);
        $change = ['description' => 'New exercise', 'transcript' => 'Walk slowly', 'text_version' => 0, 'permission' => 'changed', 'school_id' => 1];
        $other = User::factory()->create()->fresh();
        DB::table('memberships')->insert(['user_id' => $other->id, 'school_id' => 2]);
        $this->flushSession()->actingAs($other)->getJson('/portal/library?school_id=2')->assertOk()->assertJsonPath('data.0.canEdit', false);
        $this->patchJson('/portal/library/1', $change)->assertForbidden();
        $this->flushSession()->actingAs($this->teacher)->getJson('/portal/library?school_id=2')->assertJsonPath('data.0.canEdit', true);
        $this->patchJson('/portal/library/1', ['transcript' => ''] + $change)->assertJsonValidationErrors('transcript');
        $this->patchJson('/portal/library/1', ['description' => str_repeat('a', 501)] + $change)->assertJsonValidationErrors('description');
        $this->patchJson('/portal/library/1', $change)->assertOk()->assertJsonPath('text_version', 1);
        $this->patchJson('/portal/library/1', $change)->assertConflict();
        $this->getJson('/portal/library?school_id=2&q=exercise')->assertJsonPath('data.0.transcript', 'Walk slowly');
        $this->assertDatabaseHas('media', ['school_id' => 2, 'permission' => 'school-ref-42', 'youtube' => 'ABCDEFGHIJK']);
        $this->flushSession()->actingAs($this->admin)->patchJson('/portal/library/1', ['description' => 'Final exercise', 'text_version' => 1] + $change)->assertOk();
        $this->get($url)->assertOk()->assertSee('Class activity')->assertSee('Silent practice')->assertDontSee('Final exercise')->assertDontSee('Walk slowly');
        $this->get('/portal/posts/1')->assertOk()->assertSee('Final exercise')->assertSee('Silent practice');
        $this->get($this->publish($blocks))->assertSee('Final exercise')->assertSee('Walk slowly');
        $this->get($url)->assertSee('Silent practice');
        DB::table('memberships')->where('user_id', $this->teacher->id)->delete();
        $this->flushSession()->actingAs($this->teacher)->patchJson('/portal/library/1', ['text_version' => 2] + $change)->assertForbidden();
    }

    public function test_media_translations_are_reviewed_with_the_post_and_missing_fields_use_frozen_english(): void
    {
        Mail::fake();
        Process::fake();
        config(['app.languages' => 'en,tr,pl']);
        $this->upload(['file' => UploadedFile::fake()->image('leaf.png')])->assertCreated();
        $this->upload(['url' => 'https://youtu.be/ABCDEFGHIJK'])->assertCreated();
        DB::table('media')->where('id', 2)->update(['kind' => 'video', 'youtube' => null]);
        $blocks = [['type' => 'gallery', 'text' => '1'], ['type' => 'media', 'text' => '2'], ['type' => 'link', 'text' => 'https://youtu.be/abcdefghijk']];
        $post = ['kind' => 'news', 'school_id' => 2, 'blocks' => $blocks, 'intent' => 'submit', 'title' => 'Practice', 'cover' => 1];
        $texts = [1 => ['description' => 'A green leaf'], 2 => ['description' => 'A walk', 'transcript' => 'Walk together'], 'yt_abcdefghijk' => ['description' => 'Song', 'transcript' => 'Sing together']];
        $this->postJson('/portal/posts', ['media_texts' => [1 => ['description' => []]]] + $post)->assertJsonValidationErrors('media_texts.1.description');
        $this->postJson('/portal/posts', ['media_texts' => $texts] + $post)->assertOk();
        $approve = function (int $id) {
            $this->flushSession()->actingAs($this->admin)->post("/portal/posts/$id/decision", ['action' => 'published', 'version' => DB::table('posts')->find($id)->latest])->assertRedirect()->assertSessionHasNoErrors();
        };
        $approve(1);
        $url = '/news/'.DB::table('posts')->find(1)->slug;
        $this->get($url)->assertOk()->assertSee('alt="A green leaf"', false)->assertSee('Walk together')->assertSee('Sing together');
        $translator = User::factory()->create(['translator' => true])->fresh();
        $this->flushSession()->actingAs($translator)->get('/portal/new?translate=1&lang=tr')->assertOk()
            ->assertSee('name="lang" value="tr"', false)->assertSee('Walk together')->assertSee('Sing together');
        $this->patchJson('/portal/library/2', [])->assertForbidden();
        $tr = [1 => ['description' => 'Yeşil yaprak', 'transcript' => 'Discard'], 2 => ['description' => 'Yürüyüş'], 'yt_abcdefghijk' => ['description' => 'Şarkı', 'transcript' => 'Birlikte söyleyin'], 999 => ['description' => 'Discard']];
        $this->postJson('/portal/posts', ['translate' => 1, 'lang' => 'tr', 'media_texts' => $tr] + $post)->assertOk();
        $this->assertStringNotContainsString('Discard', DB::table('revisions')->find(DB::table('posts')->find(2)->latest)->content);
        $approve(2);
        $turkish = '/tr/news/'.DB::table('posts')->find(2)->slug;
        $this->get($turkish)->assertOk()->assertSee('lang="tr" alt="Yeşil yaprak"', false)->assertSee('aria-label="Yürüyüş"', false)->assertSee('lang="en">Walk together', false)->assertSee('Birlikte söyleyin');
        $this->flushSession()->actingAs($translator)->get('/portal/to-translate?lang=tr')->assertSee('Missing media translations');
        $tr[2]['transcript'] = 'Birlikte yürüyün';
        $this->postJson('/portal/posts/2', ['version' => DB::table('posts')->find(2)->latest, 'media_texts' => $tr] + $post)->assertOk();
        $this->get('/portal/posts/2/preview')->assertSee('Birlikte yürüyün');
        $this->get($turkish)->assertSee('Walk together')->assertDontSee('Birlikte yürüyün');
        $approve(2);
        $this->get($turkish)->assertSee('Birlikte yürüyün')->assertDontSee('Walk together');
        $this->get($url)->assertSee('Walk together')->assertDontSee('Birlikte yürüyün');
        $this->get('/portal/to-translate?lang=tr')->assertSee('Nothing to translate');
        $this->get('/portal/to-translate?lang=pl')->assertSee('Missing media translations');
    }

    public function test_library_translations_are_reusable_and_post_specific_edits_stay_independent(): void
    {
        Mail::fake();
        config(['app.languages' => 'en,tr,pl']);
        $video = ['url' => 'https://youtu.be/ABCDEFGHIJK'];
        $tr = ['description' => 'Bahçede oyun', 'transcript' => 'İki adım atın'];
        $pl = ['description' => 'Zabawa w ogrodzie'];
        $this->upload($video + ['translations' => ['de' => $tr]])->assertUnprocessable();
        $this->upload($video + ['translations' => compact('tr', 'pl')])->assertCreated();
        $this->getJson('/portal/library?school_id=2')->assertJsonPath('data.0.translations.tr.transcript', $tr['transcript']);
        $blocks = [['type' => 'media', 'text' => '1']];
        $this->publish($blocks);
        $this->flushSession()->actingAs($this->teacher);
        $post = ['intent' => 'draft', 'kind' => 'news', 'school_id' => 2, 'title' => 'Oyun', 'translate' => 1, 'blocks' => $blocks];
        $saved = $this->postJson('/portal/posts', $post + ['lang' => 'tr'])->assertOk()->json();
        $this->get('/portal/posts/2/preview')->assertSee('Bahçede oyun')->assertSee('İki adım atın');
        $this->postJson('/portal/posts', $post + ['lang' => 'pl'])->assertOk();
        $this->get('/portal/posts/3/preview')->assertSee('Zabawa w ogrodzie')->assertSee('Silent practice');
        $change = ['description' => 'Garden', 'transcript' => 'Two steps', 'text_version' => 0];
        $this->patchJson('/portal/library/1', $change + ['translations' => ['tr' => ['description' => str_repeat('x', 501)]]])->assertUnprocessable();
        config(['app.languages' => 'en,tr']);
        $this->patchJson('/portal/library/1', $change + ['translations' => ['tr' => ['description' => 'Yeni metin', 'transcript' => '']]])
            ->assertOk()->assertJsonPath('translations.tr.description', 'Yeni metin')->assertJsonMissingPath('translations.tr.transcript');
        config(['app.languages' => 'en,tr,pl']);
        $this->getJson('/portal/library?school_id=2')->assertJsonPath('data.0.translations.pl.description', $pl['description']);
        $this->get('/portal/posts/2/preview')->assertSee('Bahçede oyun')->assertDontSee('Yeni metin');
        $this->postJson('/portal/posts/2', ['version' => $saved['version'], 'intent' => 'draft', 'blocks' => $blocks, 'title' => 'Oyun', 'media_texts' => [1 => ['description' => 'Yazıya özel']]])->assertOk();
        $this->get('/portal/posts/2/preview')->assertSee('Yazıya özel')->assertDontSee('Yeni metin');
        $this->getJson('/portal/library?school_id=2')->assertJsonPath('data.0.translations.tr.description', 'Yeni metin');
    }

    public function test_gallery_permissions_reuse_and_unpublished_changes()
    {
        Process::fake();
        foreach (['ball', 'leaf'] as $name) {
            $this->upload(['file' => UploadedFile::fake()->image("$name.png")])->assertCreated();
        }
        $this->upload(['file' => UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n1 0 obj\nendobj\n%%EOF")])->assertCreated();
        $this->upload(['url' => 'https://youtu.be/ABCDEFGHIJK'])->assertCreated();
        $this->getJson('/portal/library?school_id=2&kind=image&q=leaf')->assertJsonPath('total', 1);
        $this->getJson('/portal/library?school_id=1')->assertForbidden();
        $this->get('/media/1/thumb')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/published-media/1')->assertNotFound();
        $this->get('/published-media/1/thumb')->assertNotFound();
        $doc = ['type' => 'media', 'text' => '3'];
        $video = ['type' => 'media', 'text' => '4'];
        $blocks = [['type' => 'paragraph', 'text' => 'Start here'], ['type' => 'gallery', 'text' => '1,2'], ['type' => 'paragraph', 'text' => 'Next step'], $video, $doc, $doc];
        $this->postJson('/portal/posts', ['intent' => 'draft', 'kind' => 'news', 'school_id' => 2, 'title' => 'Before', 'blocks' => $blocks, 'cover' => 1])->assertOk();
        $this->get('/portal/posts/1')->assertOk()->assertSee('ball.jpg');
        $this->get('/portal/posts/1/preview')->assertOk()->assertSeeInOrder(['Start here', '/media/2', 'Next step', 'Watch on YouTube', 'guide.pdf']);
        $url = $this->publish($blocks, 1, 1);
        $html = $this->get($url)->assertOk()->assertDontSee('school-ref-42')->assertSeeInOrder(['Start here', '/published-media/2', 'Next step', 'Watch on YouTube', 'guide.pdf'])->getContent();
        $this->assertSame(1, substr_count($html, 'guide.pdf'), 'A file appears once, where it was placed.');
        $this->assertSame(1, substr_count($html, 'data-youtube='), 'A video appears once, where it was placed.');
        $this->assertStringNotContainsString('Video gallery', $html);
        $this->assertStringNotContainsString('Photo gallery', $html);
        $this->assertStringNotContainsString('<h2>Files</h2>', $html);
        $this->assertSame(1, substr_count($html, 'data-photo-index="1"'), 'Each photo appears once, where it was placed.');
        $this->get('/published-media/1/thumb')->assertOk()->assertHeader('cache-control', 'no-store, private');
        $other = $this->publish([$doc]);
        $only = $this->publish([$video]);
        $this->get($only)->assertSee('Watch on YouTube')->assertDontSee('Video gallery')->assertDontSee('Photo gallery')->assertDontSee('Files');
        $this->publish([$video], null, 2);
        $this->get($other)->assertDontSee('guide.pdf');
        $this->get('/published-media/3')->assertDownload('guide.pdf');
        $this->flushSession()->actingAs($this->teacher)->postJson('/portal/posts/1', ['title' => 'Pending', 'intent' => 'submit', 'blocks' => [$video], 'version' => DB::table('posts')->find(1)->latest])->assertOk();
        $this->get($url)->assertSee('guide.pdf')->assertDontSee('Pending');
        $this->post('/portal/library/1/revoke')->assertNoContent();
        $this->get($url)->assertNotFound();
        foreach (['1', '1/thumb', '2', '3'] as $path) {
            $this->get('/published-media/'.$path)->assertNotFound();
        }
        $this->get($other)->assertOk();
        $this->travel(2)->days();
        $this->get($other)->assertNotFound();
        $this->get($only)->assertNotFound();
    }

    public function test_revocation_removes_every_live_use_of_a_shared_photo(): void
    {
        Process::fake();
        $this->upload(['file' => UploadedFile::fake()->image('pilot.png')])->assertCreated();
        $cover = $this->publish([['type' => 'paragraph', 'text' => 'Pilot']], 1);
        $inline = $this->publish([['type' => 'media', 'text' => '1']]);
        $this->get($cover)->assertOk();
        $this->get($inline)->assertOk();
        $this->post('/portal/library/1/revoke')->assertNoContent();
        $this->post('/logout');
        foreach ([$cover, $inline, '/published-media/1', '/published-media/1/thumb'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/')->assertViewHas('posts', fn ($posts) => $posts->isEmpty());
    }

    public function test_scope_expiry_invalid_sources_and_scanner_errors()
    {
        foreach (['https://youtube.com.evil.invalid/watch?v=ABCDEFGHIJK', '<iframe></iframe>', 'https://youtu.be/abc'] as $url) {
            $this->upload(compact('url'))->assertUnprocessable();
        }
        $url = 'https://www.youtube.com/watch?v=ABCDEFGHIJK&t=1';
        $this->upload(['url' => $url, 'captions' => 'no'])->assertUnprocessable();
        $this->upload(['url' => $url, 'transcript' => ''])->assertUnprocessable();
        $this->upload(['url' => $url, 'school_id' => 1])->assertForbidden();
        $this->upload(['url' => $url])->assertCreated();
        $entry = ['intent' => 'submit', 'kind' => 'news', 'school_id' => 2, 'title' => 'Test', 'blocks' => [['type' => 'media', 'text' => '1']]];
        $this->postJson('/portal/posts', ['cover' => 1] + $entry)->assertUnprocessable();
        $this->postJson('/portal/posts', ['blocks' => [['type' => 'gallery', 'text' => '1']]] + $entry)->assertUnprocessable();
        $this->postJson('/portal/posts', ['blocks' => [['type' => 'media', 'text' => '1,2']]] + $entry)->assertUnprocessable();
        DB::table('media')->update(['school_id' => 1]);
        $this->postJson('/portal/posts', $entry)->assertUnprocessable();
        DB::table('media')->update(['school_id' => 2, 'permission' => null]);
        $this->postJson('/portal/posts', $entry)->assertUnprocessable();
        $this->assertDatabaseCount('posts', 0);
        DB::table('media')->update(['permission' => 'ref']);
        $this->postJson('/portal/posts', $entry)->assertOk();
        $this->travel(2)->days();
        $this->flushSession()->actingAs($this->admin)->postJson('/portal/posts/1/decision', ['action' => 'published', 'version' => 1])->assertUnprocessable();
        Process::fake(['*' => Process::result(exitCode: 1)]);
        $this->upload(['file' => UploadedFile::fake()->image('test.jpg')])->assertUnprocessable();
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_invalid_types_and_size_limits()
    {
        Process::fake();
        foreach (['test.jpg', 'test.pdf', 'test.doc', 'test.docx', 'test.ppt', 'test.pptx', 'test.mp4'] as $name) {
            $this->upload(['file' => UploadedFile::fake()->createWithContent($name, 'Invalid contents')])->assertUnprocessable();
        }
        $this->upload(['file' => UploadedFile::fake()->image('ok.jpg')->size(51201)])->assertUnprocessable();
        config(['media.quota_mb' => 0]);
        $this->upload(['file' => UploadedFile::fake()->image('ok.jpg')])->assertUnprocessable();
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_used_media_and_live_posts_require_explicit_removal()
    {
        Process::fake();
        $this->upload(['file' => UploadedFile::fake()->image('cover.jpg')])->assertCreated();
        $photo = DB::table('media')->find(1);
        $url = $this->publish([['type' => 'paragraph', 'text' => 'Start']], 1);
        $this->getJson('/portal/library?school_id=2')->assertJsonPath('data.0.uses.0.url', $url)->assertJsonPath('data.0.canDelete', false);
        $this->deleteJson('/portal/library/1')->assertConflict();
        $this->deleteJson('/portal/posts/1', ['version' => 2])->assertConflict();
        $this->flushSession()->actingAs($this->teacher)->postJson('/portal/posts/1', ['intent' => 'draft', 'version' => 2, 'title' => 'Updated', 'blocks' => [['type' => 'paragraph', 'text' => 'No cover']]])->assertOk();
        $this->deleteJson('/portal/library/1')->assertConflict();
        $this->deleteJson('/portal/posts/1', ['version' => 3])->assertConflict();
        $this->post('/portal/posts/1/draft', ['version' => 3])->assertRedirect();
        $this->get($url)->assertNotFound();
        $this->deleteJson('/portal/library/1')->assertNoContent();
        Storage::disk('local')->assertMissing([$photo->path, $photo->thumb]);
        $this->deleteJson('/portal/posts/1', ['version' => 3])->assertConflict();
        $this->delete('/portal/posts/1', ['version' => 4])->assertRedirect();
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('revisions', 0);
    }

    public function test_administrator_can_delete_only_after_moving_to_draft()
    {
        $this->upload(['url' => 'https://youtu.be/ABCDEFGHIJK'])->assertCreated();
        $this->publish([['type' => 'media', 'text' => '1']]);
        $this->post('/portal/posts/1/draft', ['version' => 2])->assertRedirect();
        $this->get('/portal?all=1')->assertSee('Delete draft');
        $this->deleteJson('/portal/library/1')->assertConflict();
        $this->delete('/portal/posts/1', ['version' => 3])->assertRedirect();
        $this->deleteJson('/portal/library/1')->assertNoContent();
    }

    public function test_only_admins_can_export_reports(): void
    {
        $this->get('/portal/reports/inventory')->assertForbidden();
        $this->actingAs($this->admin);
        $this->get('/portal/reports/usage?month=2026-13')->assertSessionHasErrors('month');
        $this->get('/portal/reports/usage?month=2026-12&external=1&duplicates=2')->assertSessionHasErrors('duplicates');
        $csv = $this->get('/portal/reports/usage?month=2026-12&external=7&duplicates=2')->assertDownload('usage-2026-12.csv');
        $this->assertStringContainsString('remaining-to-500,,,,,,495', $csv->streamedContent());
        $this->assertStringContainsString('translation_group', $this->get('/portal/reports/inventory')->assertDownload()->streamedContent());
    }

    public function test_inventory_flags_expiring_permissions_sequences_and_links_then_imports_them(): void
    {
        Process::fake();
        $soon = today()->addDays(10)->toDateString();
        $this->upload(['file' => UploadedFile::fake()->image('soon.png'), 'expires' => $soon])->assertCreated();
        foreach (['https://ok.example/a' => 1, 'https://gone.example/b' => 1, 'https://nohead.example/c' => 3] as $link => $position) {
            $this->flushSession()->actingAs($this->teacher)->postJson('/portal/posts', ['intent' => 'submit', 'kind' => 'guidebook', 'school_id' => 2, 'title' => "Chapter $link", 'position' => $position, 'blocks' => [['type' => 'link', 'text' => $link]]])->assertOk();
            $row = DB::table('posts')->latest('id')->first();
            $this->flushSession()->actingAs($this->admin)->post("/portal/posts/$row->id/decision", ['action' => 'published', 'version' => $row->latest])->assertSessionHasNoErrors();
        }
        Http::fake(fn (HttpRequest $request) => match (true) {
            str_contains($request->url(), 'gone.example') => Http::response('', 404),
            str_contains($request->url(), 'nohead.example') => Http::response('', $request->method() === 'HEAD' ? 405 : 206),
            default => Http::response(),
        });
        $initial = DB::table('maintenance_tasks')->count();
        $this->artisan('emwebe:inventory --online --import')->expectsOutput('4 new or reopened inventory tasks.')->assertSuccessful();
        $csv = Storage::disk('local')->get('reports/inventory-'.today()->toDateString().'.csv');
        $this->assertStringContainsString('"media 1","review permission expires '.$soon.'"', $csv);
        $this->assertSame(2, substr_count($csv, '"link 1","HTTP OK"'));
        $this->assertStringContainsString('"link 1","review HTTP 404"', $csv);
        $this->assertStringContainsString(',"1 2",guidebook,en,,"position 1","review duplicate position"', $csv);
        $this->assertStringContainsString(',,guidebook,en,,"position 2","review missing position"', $csv);
        $this->assertSame($initial + 4, DB::table('maintenance_tasks')->count());
        $this->assertDatabaseHas('maintenance_tasks', ['source' => 'inventory/guidebook/en/position 2/review missing position', 'title' => 'position 2 / review missing position (guidebook, en)']);
        $this->artisan('emwebe:inventory --online --import')->expectsOutput('0 new or reopened inventory tasks.')->assertSuccessful();
    }

    public function test_guest_usage_report_and_maintenance_inventory(): void
    {
        Process::fake();
        $this->upload(['file' => UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n1 0 obj\nendobj\n%%EOF")])->assertCreated();
        $url = $this->publish([['type' => 'media', 'text' => '1']]);
        $this->get($url)->assertOk();
        $this->get('/media/1')->assertDownload();
        $this->assertDatabaseCount('resource_events', 0);
        $this->actingAsGuest()->flushSession();
        $this->head($url)->assertOk();
        $this->get($url, ['Purpose' => 'prefetch'])->assertOk();
        $this->get('/published-media/1?post=999')->assertNotFound();
        $this->assertDatabaseCount('resource_events', 0);
        $this->get($url)->assertOk()->assertSee('/published-media/1?post=1')->assertHeader('cache-control', 'no-store, private');
        $this->get('/published-media/1?post=1')->assertDownload();
        $this->assertDatabaseHas('resource_events', ['post_id' => 1, 'locale' => 'en', 'media_id' => 1, 'requests' => 1]);
        $month = today()->format('Y-m');
        $this->artisan("emwebe:report $month --external=5 --duplicates=1")->assertSuccessful();
        $report = Storage::disk('local')->get("reports/usage-$month.csv");
        $this->assertStringContainsString("$month,month-total,,,,1,1,2", $report);
        $this->assertStringContainsString("$month,remaining-to-500,,,,,,494", $report);
        config(['app.languages' => 'en,tr']);
        DB::table('posts')->where('id', 1)->update(['locale' => 'tr']);
        $this->get($url)->assertRedirect('/tr'.$url);
        $url = '/tr'.$url;
        $this->get($url)->assertOk();
        $this->assertDatabaseHas('resource_events', ['post_id' => 1, 'locale' => 'tr', 'media_id' => 0, 'requests' => 1]);
        $this->travel(2)->days();
        $this->get($url)->assertNotFound();
        $this->get('/published-media/1')->assertNotFound();
        $this->assertDatabaseCount('resource_events', 3);
        $this->artisan('emwebe:inventory')->assertSuccessful();
        $inventory = Storage::disk('local')->get('reports/inventory-'.today()->toDateString().'.csv');
        $this->assertStringContainsString('review permission', $inventory);
    }
}

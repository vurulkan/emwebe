<?php

namespace Tests\Feature;

use App\Http\Controllers\PostController;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    private User $teacher;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        [$this->a,$this->b] = User::factory()->count(2)->create(['admin' => true])->all();
        [$this->teacher,$this->other] = User::factory()->count(2)->create()->all();
        foreach ([$this->teacher, $this->other] as $u) {
            DB::table('memberships')->insert(['user_id' => $u->id, 'school_id' => 2]);
        }
    }

    private function asUser(User $u)
    {
        return $this->flushSession()->actingAs($u->fresh());
    }

    private function entry($kind = 'news')
    {
        return ['title' => 'First title', 'kind' => $kind, 'school_id' => 2, 'intent' => 'draft', 'blocks' => [['type' => 'heading', 'text' => 'Welcome'], ['type' => 'paragraph', 'text' => 'Start now'], ['type' => 'list', 'text' => 'Step one'], ['type' => 'link', 'text' => 'https://example.org']], 'duration' => 10, 'topic' => 'Arts', 'board' => 1, 'url' => 'https://padlet.com/example', 'position' => 1];
    }

    public function test_six_school_pilot_routes_decisions_only_to_the_author(): void
    {
        $outbox = Mail::mailer('array')->getSymfonyTransport();
        foreach (DB::table('schools')->pluck('id') as $school) {
            $teacher = User::factory()->create();
            DB::table('memberships')->insert(['user_id' => $teacher->id, 'school_id' => $school]);
            $entry = ['school_id' => $school, 'intent' => 'submit'] + $this->entry();
            $this->asUser($teacher)->postJson('/portal/posts', $entry)->assertOk();
            $post = DB::table('posts')->latest('id')->first();
            $base = "/portal/posts/$post->id";
            $this->asUser($this->a)->post("$base/decision", ['version' => $post->latest, 'action' => 'returned', 'feedback' => 'Private note'])->assertRedirect();
            $this->asUser($teacher)->get($base)->assertSee('Private note');
            $version = fn () => DB::table('posts')->find($post->id)->latest;
            $this->postJson($base, ['version' => $version(), 'title' => "Revision $school"] + $entry)->assertOk();
            $this->asUser($this->b)->post("$base/decision", ['version' => $version(), 'action' => 'published'])->assertRedirect();
            $this->get(PostController::url($post))->assertOk()->assertSee("Revision $school")->assertDontSee('Private note');
            $this->assertCount(2, $outbox->messages());
            foreach (['Changes requested', 'published'] as $index => $subject) {
                $email = $outbox->messages()[$index]->getOriginalMessage();
                $this->assertSame([$teacher->email], array_map(fn ($to) => $to->getAddress(), $email->getTo()));
                $this->assertStringContainsString($subject, $email->getSubject());
                $this->assertStringNotContainsString('Private note', $email->getTextBody());
            }
            $outbox->flush();
        }
    }

    public function test_translations_are_reviewed_independently_and_drawn_once(): void
    {
        Mail::fake();
        config(['app.languages' => 'en']);
        $this->get('/')->assertDontSee('lang-menu');
        $this->asUser($this->teacher)->post('/portal/posts', ['intent' => 'submit'] + $this->entry('activities'))->assertRedirect();
        $en = DB::table('posts')->first();
        $this->get("/portal/new?translate=$en->id&lang=tr")->assertNotFound();
        $this->asUser($this->a)->post("/portal/posts/$en->id/decision", ['action' => 'published', 'version' => $en->latest])->assertRedirect();

        config(['app.languages' => 'en,tr,sk']);
        $outsider = User::factory()->create();
        DB::table('memberships')->insert(['user_id' => $outsider->id, 'school_id' => 1]);
        $this->asUser($outsider)->get("/portal/new?translate=$en->id&lang=tr")->assertForbidden();
        $this->asUser($this->teacher)->get("/portal/posts/$en->id")->assertOk()->assertSee("translate=$en->id&amp;lang=tr", false)->assertDontSee('lang=lv');
        $this->get("/portal/new?translate=$en->id&lang=lv")->assertSessionHasErrors('lang');
        $this->get("/portal/new?translate=$en->id&lang=tr")->assertOk()->assertSee('Türkçe');
        $data = ['translate' => $en->id, 'lang' => 'tr', 'intent' => 'submit', 'title' => 'Renkli oyun', 'blocks' => [['type' => 'heading', 'text' => 'Hoş geldiniz'], ['type' => 'paragraph', 'text' => 'Bir renk seçin.'], ['type' => 'list', 'text' => 'Birinci adım'], ['type' => 'link', 'text' => 'https://example.org']]] + $this->entry('activities');
        $this->post('/portal/posts', ['kind' => 'news'] + $data)->assertForbidden();
        $this->post('/portal/posts', $data)->assertRedirect();
        $this->post('/portal/posts', $data)->assertConflict();
        $tr = DB::table('posts')->where('locale', 'tr')->first();
        $this->get(PostController::url($en))->assertOk()->assertDontSee($tr->slug);
        $this->get(PostController::url($tr))->assertNotFound();
        // Until the translation is published, Turkish visitors see the English post, marked as English.
        $this->get('/tr')->assertViewHas('posts', fn ($posts) => $posts->map(fn ($post) => [$post['id'], $post['english'], $post['also'], $post['href']])->all() === [[$en->id, true, null, PostController::url($en, 'tr')]]);
        // The English post opens inside the Turkish site: Turkish page, English text, one canonical address.
        $this->get(PostController::url($en, 'tr'))->assertOk()->assertSee('<html lang="tr"', false)->assertSee('lang=en>Welcome</h2>', false)
            ->assertSee('<link rel="canonical" href="'.url(PostController::url($en)).'">', false)->assertSee('href="/tr#activities"', false)->assertSee('Yazdır');
        $this->asUser($this->a)->post("/portal/posts/$tr->id/decision", ['action' => 'published', 'version' => $tr->latest])->assertRedirect();
        $this->get(PostController::url($tr))->assertOk()->assertSee($en->slug);
        // Slovak has no translation: the menu keeps the reader on the English post without a note.
        $this->get(PostController::url($en))->assertSee($tr->slug)->assertSee('hreflang="sk" href="'.PostController::url($en, 'sk').'" data-language="sk"', false)->assertDontSee('· English');
        $this->get('/')->assertSee('lang-menu')->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$en->id]);
        $this->get('/tr')->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$tr->id] && ! $posts[0]['english'] && str_contains($posts[0]['also'], 'Welcome Start now Step one'));
        $this->get('/sk')->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$en->id]);
        // Related activities are shared, so the picker offers each activity once, in English.
        $this->asUser($this->a)->getJson('/portal/activities')->assertJsonPath('total', 1)->assertJsonPath('items.0.id', $en->id);
        config(['app.languages' => 'en']);
        $this->get(PostController::url($tr))->assertNotFound();
        $this->get(PostController::url($en))->assertOk()->assertDontSee('lang-menu');
    }

    public function test_translations_follow_the_english_layout_and_wait_for_english(): void
    {
        Mail::fake();
        config(['app.languages' => 'en,tr,sk']);
        $this->asUser($this->teacher)->post('/portal/posts', ['intent' => 'submit', 'materials' => 'Paper'] + $this->entry('activities'))->assertRedirect();
        $en = DB::table('posts')->first();

        // A colleague from the same school translates before English is published.
        $this->asUser($this->other)->get("/portal/new?translate=$en->id&lang=tr")->assertOk()
            ->assertSee('data-translation', false)->assertSee('Welcome')->assertSee('Paper')->assertSee('Add language')->assertSee('Slovenčina')
            ->assertCookieMissing('emwebe_lang');
        $text = fn (array $texts, string $link = 'https://example.org/tr') => [['type' => 'paragraph', 'text' => $texts[0]], ['type' => 'paragraph', 'text' => $texts[1]], ['type' => 'paragraph', 'text' => $texts[2]], ['type' => 'link', 'text' => $link]];
        $data = ['translate' => $en->id, 'lang' => 'tr', 'intent' => 'submit', 'title' => 'Renkli oyun', 'materials' => 'Kâğıt', 'blocks' => $text(['Hoş geldiniz', 'Başlayın', 'Birinci adım'])] + $this->entry('activities');
        $this->post('/portal/posts', ['blocks' => array_slice($data['blocks'], 1)] + $data)->assertConflict();
        $this->post('/portal/posts', ['duration' => 99, 'topic' => 'Sports'] + $data)->assertRedirect();
        $tr = DB::table('posts')->where('locale', 'tr')->first();
        $content = json_decode(DB::table('revisions')->find($tr->latest)->content, true);
        $this->assertSame([['heading', 'Hoş geldiniz'], ['paragraph', 'Başlayın'], ['list', 'Birinci adım'], ['link', 'https://example.org/tr']], array_map(fn ($b) => [$b['type'], $b['text']], $content['blocks']));
        $this->assertSame([10, 'Arts', 'Kâğıt', $en->latest], [$content['duration'], $content['topic'], $content['materials'], $content['basis']]);
        $this->get('/portal')->assertSee('Renkli oyun');
        $this->asUser($this->a)->get("/portal/posts/$en->id")->assertSee('In review')->assertSee('href="/portal/posts/'.$tr->id.'"', false);
        $this->post("/portal/posts/$tr->id/decision", ['action' => 'published', 'version' => $tr->latest])->assertSessionHas('status', 'Publish the English version first.');
        $this->assertNull(DB::table('posts')->find($tr->id)->live);
        $this->post("/portal/posts/$en->id/decision", ['action' => 'published', 'version' => $en->latest])->assertRedirect();
        $this->post("/portal/posts/$tr->id/decision", ['action' => 'published', 'version' => $tr->latest])->assertRedirect();
        $this->assertNotNull(DB::table('posts')->find($tr->id)->live);

        // An earlier free-form translation keeps its words; extra text is shown, not lost.
        DB::table('revisions')->where('id', DB::table('posts')->find($tr->id)->latest)->update(['content' => json_encode(['blocks' => [['type' => 'paragraph', 'text' => 'Bir'], ['type' => 'paragraph', 'text' => 'İki'], ['type' => 'paragraph', 'text' => 'Üç'], ['type' => 'paragraph', 'text' => 'Dört']], 'topic' => 'Arts', 'duration' => 5])]);
        $this->asUser($this->other)->get("/portal/posts/$tr->id")->assertOk()->assertSeeInOrder(['Earlier text', 'Dört', 'Bir', 'İki', 'Üç']);
        config(['app.languages' => 'en']);
        $this->get("/portal/posts/$en->id")->assertForbidden();
        $this->asUser($this->teacher)->get("/portal/posts/$en->id")->assertDontSee('postLanguage');
    }

    public function test_translations_use_their_own_files_videos_and_links_in_place(): void
    {
        Mail::fake();
        config(['app.languages' => 'en,tr']);
        $media = fn (string $name, string $kind, int $school = 2) => DB::table('media')->insertGetId(['school_id' => $school, 'path' => "test/$name", 'name' => $name, 'kind' => $kind, 'description' => $name, 'permission' => 'Signed form', 'expires' => '2099-01-01']);
        [$guide, $sheet, $photo, $rehber, $video, $foreign] = [$media('guide.pdf', 'file'), $media('sheet.pdf', 'file'), $media('photo.jpg', 'image'), $media('rehber.pdf', 'file'), $media('clip.mp4', 'video'), $media('other.pdf', 'file', 1)];
        $blocks = fn (array $items, string $text, string $link) => [['type' => 'paragraph', 'text' => $text], ['type' => 'media', 'text' => (string) $items[0]], ['type' => 'media', 'text' => (string) $items[1]], ['type' => 'media', 'text' => (string) $items[2]], ['type' => 'link', 'text' => $link]];
        $this->asUser($this->teacher)->post('/portal/posts', ['intent' => 'submit', 'blocks' => $blocks([$guide, $sheet, $photo], 'Hello', 'https://example.org/en')] + $this->entry('activities'))->assertRedirect();
        $en = DB::table('posts')->first();

        // A file replaces a file and a link changes; a video cannot replace a file and the photo stays shared.
        $translation = ['translate' => $en->id, 'lang' => 'tr', 'intent' => 'draft', 'title' => 'Rehber'] + $this->entry('activities');
        $this->asUser($this->other)->get("/portal/new?translate=$en->id&lang=tr")->assertSee('Replace for this language')->assertSee('data-replace="file"', false);
        $this->post('/portal/posts', ['blocks' => $blocks([$foreign, $sheet, $photo], 'Merhaba', 'https://example.org/tr')] + $translation)->assertSessionHasErrors('media');
        $this->post('/portal/posts', ['blocks' => $blocks([$rehber, $video, $rehber], 'Merhaba', 'https://example.org/tr')] + $translation)->assertRedirect();
        $tr = DB::table('posts')->where('locale', 'tr')->first();
        $saved = array_column(json_decode(DB::table('revisions')->find($tr->latest)->content, true)['blocks'], 'text');
        $this->assertSame(['Merhaba', (string) $rehber, (string) $sheet, (string) $photo, 'https://example.org/tr'], $saved);
        $this->get("/portal/posts/$tr->id")->assertOk()->assertSee('rehber.pdf')->assertSee('https://example.org/tr');
    }

    public function test_translators_work_from_the_to_translate_list(): void
    {
        Mail::fake();
        Notification::fake();
        config(['app.languages' => 'en,tr,el']);
        $this->asUser($this->teacher)->post('/portal/posts', ['intent' => 'submit'] + $this->entry('activities'))->assertRedirect();
        $en = DB::table('posts')->first();
        $this->asUser($this->a)->post("/portal/posts/$en->id/decision", ['action' => 'published', 'version' => $en->latest])->assertRedirect();
        $this->post('/people', ['name' => 'Tara', 'email' => 'tara@example.org', 'role' => 'post_translator'])->assertSessionHasNoErrors();
        $tara = User::where('email', 'tara@example.org')->first();
        $this->assertTrue($tara->isTranslator());
        $this->assertSame([], DB::table('memberships')->where('user_id', $tara->id)->pluck('school_id')->all());
        $tara->forceFill(['email_verified_at' => now()])->save();
        $this->get('/people')->assertSee('Translators: 1');

        // A translator lands on the list, reads English and cannot open anything else.
        $this->asUser($tara)->get('/portal')->assertRedirect('/portal/to-translate');
        foreach (['/portal/library', '/portal/new', "/portal/posts/$en->id", '/portal/guide', '/people'] as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->post('/portal/posts', $this->entry('activities'))->assertForbidden();
        $this->get("/portal/posts/$en->id/preview")->assertOk();
        $this->getJson('/portal/library?school_id=2')->assertOk();
        $this->get('/portal/to-translate')->assertOk()->assertSee('First title')->assertSee("translate=$en->id&amp;lang=tr", false)->assertSee("translate=$en->id&amp;lang=el", false);
        $this->get('/portal/to-translate?lang=el')->assertDontSee('lang=tr', false);
        $this->get("/portal/new?translate=$en->id&lang=tr")->assertOk()->assertSee('href="/portal/posts/'.$en->id.'/preview"', false);
        $texts = fn (array $t) => [['type' => 'paragraph', 'text' => $t[0]], ['type' => 'paragraph', 'text' => $t[1]], ['type' => 'paragraph', 'text' => $t[2]], ['type' => 'link', 'text' => 'https://example.org']];
        $this->post('/portal/posts', ['translate' => $en->id, 'lang' => 'tr', 'intent' => 'submit', 'title' => 'İlk başlık', 'blocks' => $texts(['Hoş geldiniz', 'Başlayın', 'Birinci adım'])] + $this->entry('activities'))->assertRedirect();
        $tr = DB::table('posts')->where('locale', 'tr')->first();
        $this->get('/portal/to-translate')->assertSee("/portal/posts/$tr->id/preview");

        $this->asUser($this->a)->post("/portal/posts/$tr->id/decision", ['action' => 'published', 'version' => DB::table('posts')->find($tr->id)->latest])->assertRedirect();
        $this->asUser($tara)->get('/portal/to-translate')->assertDontSee("/portal/posts/$tr->id")->assertSee('lang=el', false);

        // The author changes the English text; the Turkish translation needs an update and shows what changed.
        $entry = ['version' => DB::table('posts')->find($en->id)->latest, 'intent' => 'submit', 'blocks' => [['type' => 'heading', 'text' => 'Welcome'], ['type' => 'paragraph', 'text' => 'Start slowly'], ['type' => 'list', 'text' => 'Step one'], ['type' => 'link', 'text' => 'https://example.org']]] + $this->entry('activities');
        $this->asUser($this->teacher)->post("/portal/posts/$en->id", $entry)->assertRedirect();
        $this->asUser($this->a)->post("/portal/posts/$en->id/decision", ['action' => 'published', 'version' => DB::table('posts')->find($en->id)->latest])->assertRedirect();
        $this->asUser($tara)->get('/portal/to-translate')->assertSeeInOrder(['Needs update', "/portal/posts/$tr->id"]);
        $this->get("/portal/posts/$tr->id")->assertOk()->assertSeeInOrder(['Changed', 'Start slowly', 'Earlier English', 'Start now'])->assertDontSee('Earlier English</summary><del>Welcome', false);
        $this->get('/portal/to-translate?lang=tr')->assertSee('Needs update');

        // Teachers see their own schools' list; another school's teacher sees nothing.
        $this->asUser($this->other)->get('/portal/to-translate')->assertSee('First title');
        $outsider = User::factory()->create();
        DB::table('memberships')->insert(['user_id' => $outsider->id, 'school_id' => 1]);
        $this->asUser($outsider)->get('/portal/to-translate')->assertDontSee('First title')->assertSee('Nothing to translate');
        config(['app.languages' => 'en']);
        $this->asUser($this->teacher)->get('/portal/to-translate')->assertNotFound();
    }

    public function test_site_information_is_hidden_until_approval_and_escaped(): void
    {
        $this->get('/')->assertDontSee('/site-information');
        $this->get('/site-information')->assertNotFound();
        config(['institution.sections' => ['Contact' => 'Office <em>test</em>', 'Content removal' => 'School desk']]);
        $this->get('/')->assertSee('/site-information');
        $this->get('/site-information')->assertOk()->assertSeeInOrder(['Contact', 'Office <em>test</em>', 'Content removal', 'School desk'])
            ->assertDontSee('<em>test</em>', false)->assertDontSee('Erasmus+ visibility');
    }

    public function test_home_and_access()
    {
        $this->get('/')->assertOk()->assertViewHas('samples', false)
            ->assertSee('id="homepage"', false)->assertSee('/assets/paper.js')
            ->assertDontSee('/assets/portal.js');
        $this->get('/login')->assertOk();
        $this->get('/portal')->assertRedirect('/login');
        $this->assertDatabaseCount('schools', 6);
        $this->assertDatabaseCount('countries', 5);
        $this->assertSame(2, DB::table('schools')->where('country_id', 5)->count());
        $this->asUser($this->teacher)->get('/portal/new')->assertOk()->assertSee('İstanbul')->assertDontSee('Tukums');
        $this->get('/people')->assertForbidden();
        $this->post('/portal/posts', ['school_id' => 1] + $this->entry())->assertForbidden();
        DB::table('memberships')->insert(['user_id' => $this->teacher->id, 'school_id' => 1]);
        $this->get('/portal/new')->assertSee('Tukums');
        $this->post('/portal/posts', $this->entry())->assertRedirect();
        $this->get('/portal')->assertSee('First title');
        $this->get('/portal/posts/1')->assertOk();
        $this->asUser($this->other)->get('/portal')->assertDontSee('First title');
        $this->get('/portal/posts/1')->assertForbidden();
        $this->post('/portal/posts/1', $this->entry())->assertForbidden();
        $this->asUser($this->a)->get('/people')->assertOk();
        $this->delete('/people/'.$this->teacher->id.'/schools/2')->assertRedirect();
        $this->asUser($this->teacher)->get('/portal/posts/1/preview')->assertForbidden();
        $this->asUser($this->a)->post('/people/'.$this->b->id.'/disable')->assertRedirect();
        $this->post('/people/'.$this->a->id.'/disable')->assertStatus(409);
        $this->asUser($this->b->fresh())->get('/portal')->assertForbidden();
    }

    public function test_private_storage()
    {
        Storage::fake('local');
        Storage::disk('local')->put('private-test.txt', 'example');
        DB::table('media')->insert(['school_id' => 1, 'path' => 'private-test.txt']);
        $this->get('/storage/private-test.txt')->assertForbidden();
        $this->get('/media/1')->assertRedirect('/login');
        $this->asUser($this->teacher)->get('/media/1')->assertForbidden();
        $this->asUser($this->a)->get('/media/1')->assertDownload('private-test.txt');
    }

    public function test_password_invitation_and_reset()
    {
        Notification::fake();
        $email = 'invite@example.org';
        $this->asUser($this->a)->post('/people', ['role' => 'teacher', 'email' => $email, 'name' => 'Test', 'schools' => [1, 2]])->assertRedirect();
        $user = User::whereEmail($email)->firstOrFail();
        $this->post('/logout')->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $credentials = ['email' => $email, 'password' => 'example-pass-783', 'password_confirmation' => 'example-pass-783'];
        $this->get('/reset/'.$token.'?email='.$email)->assertOk();
        $this->post('/reset', $credentials + compact('token'))->assertRedirect('/login');
        $this->post('/reset', $credentials + compact('token'))->assertSessionHasErrors();
        $this->post('/login', $credentials)->assertRedirect('/portal');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->assertGuest();
        $this->travel(2)->minutes();
        $this->post('/forgot', compact('email'))->assertRedirect();
        $reset = Notification::sent($user, ResetPassword::class)->last()->token;
        $this->travel(61)->minutes();
        $this->post('/reset', $credentials + ['token' => $reset])->assertSessionHasErrors();
        $this->assertTrue(Hash::check('password', $this->teacher->password));
    }

    public function test_admin_second_step()
    {
        config(['auth.admin_sign_in_code' => true]);
        Mail::shouldReceive('raw')->twice()->andReturnUsing(function ($text) use (&$code) {
            preg_match('/[0-9]{6}/', $text, $matches);
            $code = $matches[0];
        });
        $credentials = ['email' => $this->a->email, 'password' => 'password'];
        $this->post('/login', $credentials)->assertRedirect('/verify');
        $this->assertGuest();
        $this->post('/verify', ['code' => 'wrong'])->assertRedirect('/login');
        $this->post('/verify', compact('code'))->assertRedirect('/login');
        $this->post('/login', $credentials);
        $this->post('/verify', compact('code'))->assertRedirect('/portal');
        $this->assertAuthenticatedAs($this->a);
    }

    public function test_admin_code_mail_failure_returns_to_sign_in()
    {
        config(['auth.admin_sign_in_code' => true]);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Invalid sender'));
        $this->from('/login')->post('/login', ['email' => $this->a->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'We could not email your sign-in code. Ask the site administrator to check the mail settings.'])
            ->assertSessionMissing('challenge');
        $this->assertGuest();
    }

    public function test_review_and_version_conflicts()
    {
        foreach (array_keys(PostController::TYPES) as $kind) {
            $entry = $this->entry($kind);
            $this->asUser($this->teacher)->post('/portal/posts', $entry)->assertRedirect();
            $p = DB::table('posts')->latest('id')->first();
            $base = '/portal/posts/'.$p->id;
            $url = PostController::url($p);
            $this->get($url)->assertNotFound();
            $this->get($base.'/preview')->assertOk()->assertSeeInOrder(['Welcome', 'Start now', 'Step one']);
            $this->post($base.'/submit', ['version' => $p->latest])->assertRedirect();
            $decision = $base.'/decision';
            $this->post($decision, ['action' => 'published'])->assertForbidden();
            $this->asUser($this->a)->get('/portal')->assertSee('First title');
            $version = fn () => DB::table('posts')->find($p->id)->latest;
            $this->post($decision, ['action' => 'returned', 'version' => $version()])
                ->assertSessionHasErrors(['feedback' => 'Add feedback for the author before requesting changes.']);
            $this->post($decision, ['action' => 'returned', 'feedback' => 'Please clarify', 'version' => $version()])->assertRedirect();
            $this->asUser($this->teacher)->get($base)->assertSee('Please clarify');
            $this->post($base, ['version' => $version(), 'intent' => 'submit'] + $entry)->assertRedirect();
            $this->asUser($this->a)->post($base, ['version' => $version(), 'intent' => 'preview', 'title' => 'Approved'] + $entry)->assertRedirect();
            $approve = ['action' => 'published', 'version' => $version()];
            $this->post($decision, $approve)->assertRedirect();
            $this->asUser($this->b)->post($decision, $approve)->assertStatus(409);
            $this->get($url)->assertOk()->assertSee('Approved')->assertDontSee('Please clarify');
            $this->asUser($this->teacher)->postJson($base, ['version' => $version(), 'title' => 'Future'] + $entry)->assertOk();
            $this->get($url)->assertSee('Approved')->assertDontSee('Future');
            $this->get('/')->assertViewHas('posts', fn ($posts) => $posts->count() === 1 && $posts->first()['title'] === 'Approved'
                && $posts->first()['href'] === $url
            )->assertDontSee('Future');
            $this->post($base.'/submit', ['version' => $version()])->assertRedirect();
            $this->asUser($this->b)->post($decision, ['version' => $version(), 'action' => 'withdrawn'])->assertRedirect();
            $this->get($url)->assertNotFound();
        }
    }

    public function test_catalogue_uses_school_ids_and_optional_age_groups(): void
    {
        $this->asUser($this->teacher)->post('/portal/posts', ['age' => 'invalid'] + $this->entry('activities'))->assertSessionHasErrors('age');
        $this->post('/portal/posts', ['age' => '6-8', 'intent' => 'submit'] + $this->entry('activities'))->assertRedirect();
        $p = DB::table('posts')->first();
        $this->asUser($this->a)->post("/portal/posts/{$p->id}/decision", ['action' => 'published', 'version' => $p->latest])->assertRedirect();
        $this->get('/')->assertViewHas('partners', fn ($rows) => $rows->where('code', 'sk')->pluck('id')->unique()->count() === 2)
            ->assertViewHas('posts', fn ($rows) => $rows->first()['schoolId'] === 2 && $rows->first()['age'] === '6-8');
        $this->get(PostController::url($p))->assertSee('Ages 6-8');
    }

    public function test_activity_links_search_and_withdrawal_during_draft()
    {
        $this->asUser($this->teacher)->post('/portal/posts', ['intent' => 'submit'] + $this->entry('activities'))->assertRedirect();
        $p = DB::table('posts')->first();
        $this->asUser($this->a)->post('/portal/posts/1/decision', ['action' => 'published', 'version' => $p->latest])->assertRedirect();
        $p = DB::table('posts')->first();
        $this->asUser($this->other)->getJson('/portal/activities?q=Arts')->assertOk()->assertJsonPath('total', 1);
        $this->post('/portal/posts', ['related' => [1, 1]] + $this->entry())->assertSessionHasErrors('related.0');
        $this->post('/portal/posts', ['intent' => 'submit', 'title' => 'Visit', 'related' => [1]] + $this->entry())->assertRedirect();
        $n = DB::table('posts')->where('kind', 'news')->first();
        $this->asUser($this->a)->post('/portal/posts/'.$n->id.'/decision', ['action' => 'published', 'version' => $n->latest])->assertRedirect();
        $this->get(PostController::url($n))->assertSeeInOrder(['Browse News', 'Related activities', 'First title']);
        $this->get(PostController::url($n))->assertSee('Administrator tools')->assertSee("user: '", false);
        $this->asUser($this->teacher)->get(PostController::url($n))->assertDontSee('Administrator tools')->assertSee("user: '", false);
        auth()->logout();
        $this->get(PostController::url($n))->assertDontSee('Administrator tools')->assertSee('user: null', false);
        $this->asUser($this->a);
        $this->asUser($this->teacher)->post('/portal/posts/1', ['version' => $p->latest, 'title' => 'Private edits'] + $this->entry('activities'))->assertRedirect();
        $this->asUser($this->b)->get('/portal')->assertDontSee('Private edits');
        $this->post('/portal/posts/1/withdraw', ['version' => $p->live])->assertRedirect();
        $this->get(PostController::url($n))->assertDontSee('Related activities');
        $this->get(PostController::url($p))->assertNotFound();
        $this->asUser($this->teacher)->get('/portal/posts/1')->assertSee('Private edits');
    }

    public function test_expired_invitation_and_password_change()
    {
        Notification::fake();
        $email = 'newteacher@example.org';
        $this->asUser($this->a)->post('/people', ['name' => 'Teacher', 'role' => 'teacher', 'email' => $email, 'schools' => [1]])->assertRedirect();
        $user = User::whereEmail($email)->firstOrFail();
        $this->post('/logout');
        $token = Notification::sent($user, ResetPassword::class)->last()->token;
        $this->travel(61)->minutes();
        $data = ['email' => $email, 'password' => 'new-password-783', 'password_confirmation' => 'new-password-783'];
        $this->post('/reset', $data + compact('token'))->assertSessionHasErrors();
        $this->post('/forgot', compact('email'));
        $token = Notification::sent($user, ResetPassword::class)->last()->token;
        $this->post('/reset', $data + compact('token'))->assertRedirect('/login');
        $this->post('/reset', $data + compact('token'))->assertSessionHasErrors();
        $this->post('/login', $data)->assertRedirect('/portal');
        $this->post('/logout');
        $this->travel(2)->minutes();
        $this->post('/forgot', compact('email'));
        $token = Notification::sent($user, ResetPassword::class)->last()->token;
        $data['password'] = $data['password_confirmation'] = 'another-password-55';
        $this->post('/reset', $data + compact('token'))->assertRedirect('/login');
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->assertTrue(Hash::check('password', $this->other->fresh()->password));
    }

    public function test_optional_code_and_disabled_setup()
    {
        config(['auth.admin_sign_in_code' => false, 'auth.setup_token' => null]);
        $this->get('/install')->assertNotFound();
        Mail::fake();
        $this->post('/login', ['email' => $this->a->email, 'password' => 'password'])->assertRedirect('/portal');
        $this->assertAuthenticatedAs($this->a);
        $this->assertFalse(session()->has('challenge'));
    }

    public function test_post_lists_filter_by_type_status_and_school(): void
    {
        DB::table('memberships')->insert(['user_id' => $this->teacher->id, 'school_id' => 1]);
        $this->asUser($this->teacher)->post('/portal/posts', ['title' => 'Spring news'] + $this->entry())->assertRedirect();
        $this->post('/portal/posts', ['title' => 'Clay activity', 'school_id' => 1] + $this->entry('activities'))->assertRedirect();
        $this->get('/portal')->assertOk()->assertSee('Spring news')->assertSee('Clay activity')->assertSee('2 posts')->assertSee('All schools');
        $this->get('/portal?kind=activities')->assertSee('Clay activity')->assertDontSee('Spring news')->assertSee('1 post matches your filters')->assertSee('Clear');
        $this->get('/portal?school=2')->assertSee('Spring news')->assertDontSee('Clay activity');
        $this->get('/portal?state=pending')->assertSee('No posts match these filters');
        $this->get('/portal?school=3')->assertSessionHasErrors('school');
        $this->get('/portal?kind=unknown')->assertSessionHasErrors('kind');
        $this->asUser($this->other)->get('/portal')->assertDontSee('All schools')->assertDontSee('Spring news');
    }

    public function test_youtube_link_blocks_play_where_they_are_placed(): void
    {
        $entry = $this->entry();
        $entry['blocks'][] = ['type' => 'link', 'text' => 'https://www.youtube.com/watch?v=abcdefghijk'];
        $entry['blocks'][] = ['type' => 'link', 'text' => 'https://youtu.be/abcdefghijk'];
        $this->asUser($this->teacher)->post('/portal/posts', $entry)->assertRedirect();
        $page = $this->get('/portal/posts/'.DB::table('posts')->value('id').'/preview')->assertOk()
            ->assertDontSee('Video gallery')->assertSeeInOrder(['Start now', 'https://example.org ↗', 'data-youtube="abcdefghijk"'], false)->assertSee('https://example.org ↗')
            ->assertDontSee('https://www.youtube.com/watch?v=abcdefghijk ↗');
        $this->assertSame(1, substr_count($page->getContent(), 'data-youtube='));
    }

    public function test_https_behind_cloudflare_keeps_redirects_on_https(): void
    {
        $proxied = $this->withServerVariables(['REMOTE_ADDR' => '104.16.0.10'])->withHeader('X-Forwarded-Proto', 'https')->get('/portal');
        $this->assertStringStartsWith('https://', $proxied->headers->get('Location'));
    }

    public function test_forwarded_https_from_other_addresses_is_ignored(): void
    {
        $direct = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->withHeader('X-Forwarded-Proto', 'https')->get('/portal');
        $this->assertStringStartsWith('http://', $direct->headers->get('Location'));
    }
}

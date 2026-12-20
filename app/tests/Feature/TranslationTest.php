<?php

namespace Tests\Feature;

use App\Dictionary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['app.languages' => 'en,tr,lv,pl,sk,el']);
        $this->admin = User::factory()->create(['admin' => true])->fresh();
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('emwebe.csv', $content);
    }

    public function test_reviewed_texts_override_the_shipped_draft_and_reach_the_page(): void
    {
        $forgot = sha1('Forgot password?');
        $this->actingAs($this->admin)->get('/portal/translations?lang=tr&q=forgot')->assertOk()->assertSee('Parolanızı mı unuttunuz?')->assertSee('Türkçe');
        $this->post('/portal/translations', ['lang' => 'tr', 'texts' => [$forgot => 'Şifremi unuttum']])->assertRedirect()
            ->assertSessionHas('status', 'Saved: 1 · Sent for approval: 0 · Unchanged: 0 · Skipped: 0');
        $this->assertSame('reviewed', collect(Dictionary::entries('tr'))->firstWhere('english', 'Forgot password?')['status']);

        $this->post('/logout');
        $this->get('/login?lang=tr')->assertSee('Şifremi unuttum')->assertSee('window.strings', false);
        $this->get('/login?lang=lv')->assertDontSee('Şifremi unuttum');
    }

    public function test_unsafe_or_broken_translations_are_refused(): void
    {
        $this->actingAs($this->admin)->from('/portal/translations?lang=tr');
        $cases = [
            'Invitation sent to :email.' => 'Davet gönderildi.',
            'Forgot password?' => '<img src=x onerror=alert(1)>',
            'Sign out' => 'Çıkış "yap"',
        ];
        foreach ($cases as $english => $text) {
            $this->post('/portal/translations', ['lang' => 'tr', 'texts' => [sha1($english) => $text]])->assertSessionHasErrors('texts.'.sha1($english));
        }
        $this->assertSame(0, DB::table('translations')->count());
        $this->assertNull(Dictionary::problem('Sending through <strong>:host</strong> as <strong>:from</strong>.', '<strong>:host</strong> üzerinden <strong>:from</strong>'));
        $this->assertNotNull(Dictionary::problem('Sending through <strong>:host</strong> as <strong>:from</strong>.', ':host üzerinden :from'));
    }

    public function test_checking_a_draft_marks_it_reviewed_without_changing_it(): void
    {
        $before = Dictionary::summary('pl');
        $hash = sha1('Sign out');
        $this->actingAs($this->admin)->post('/portal/translations', ['lang' => 'pl', 'texts' => [$hash => 'Wyloguj się', sha1('Sign in') => 'Zaloguj się']])
            ->assertSessionHas('status', 'Saved: 0 · Sent for approval: 0 · Unchanged: 0 · Skipped: 0');
        $this->post('/portal/translations', ['lang' => 'pl', 'texts' => [$hash => 'Wyloguj się'], 'checked' => [$hash => '1']]);
        $after = Dictionary::summary('pl');
        $this->assertSame($before['draft'] - 1, $after['draft']);
        $this->assertSame($before['reviewed'] + 1, $after['reviewed']);
    }

    public function test_csv_round_trip_in_excel_formats(): void
    {
        $download = $this->actingAs($this->admin)->get('/portal/translations/csv?lang=sk')->assertOk()->assertDownload('emwebe-sk.csv');
        $content = $download->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFEnglish;Translation;Status;Where\n", $content);
        $this->assertStringContainsString('"Sign out";"Odhlásiť sa";"Not reviewed";', $content);
        $this->assertGreaterThan(count(Dictionary::places()), substr_count($content, "\n"));

        $semicolons = "\xEF\xBB\xBFEnglish;Translation;Status;Where\nSign out;Odhlásenie;Not reviewed;Portal menu\nSign in;Prihlásiť sa;Not reviewed;Sign in\nGone text;Preč;Missing;Website\n\"Invitation sent to :email.\";Pozvánka odoslaná.;;\n";
        $this->post('/portal/translations/csv', ['lang' => 'sk', 'file' => $this->csv($semicolons)])->assertRedirect()
            ->assertSessionHas('status', 'Saved: 2 · Sent for approval: 0 · Unchanged: 0 · Skipped: 2')
            ->assertSessionHas('importUnknown', 1)->assertSessionHas('importProblems', fn ($problems) => count($problems) === 1 && str_contains($problems[0], 'Invitation sent to'));
        $this->assertSame('Odhlásenie', Dictionary::reviewed('sk')['Sign out']);

        $commas = "Where,Translation,English\nPortal menu,Odhlásenie,Sign out\n";
        $this->post('/portal/translations/csv', ['lang' => 'sk', 'file' => $this->csv($commas)])->assertSessionHas('status', 'Saved: 0 · Sent for approval: 0 · Unchanged: 1 · Skipped: 0');
        $this->post('/portal/translations/csv', ['lang' => 'sk', 'file' => $this->csv("Text;Value\nSign out;X\n")])->assertSessionHasErrors('file');
        $this->post('/portal/translations/csv', ['lang' => 'sk', 'file' => $this->csv("English;Translation\nSign out;Odhl\xE1senie\n")])->assertSessionHasErrors('file');
    }

    public function test_site_translators_suggest_texts_for_their_languages_only(): void
    {
        Notification::fake();
        $this->actingAs($this->admin)->post('/people', ['name' => 'Sara', 'email' => 'sara@example.org', 'role' => 'translator', 'languages' => ['sk', 'pl']])->assertRedirect();
        $sara = User::whereEmail('sara@example.org')->firstOrFail();
        $this->assertSame(['sk', 'pl'], [...explode(',', $sara->translates)]);
        $this->assertSame('sk', $sara->locale);
        $this->post('/people', ['name' => 'Nobody', 'email' => 'nobody@example.org', 'role' => 'translator'])->assertSessionHasErrors('languages');
        $this->get('/people')->assertSee('Site translator')->assertSee('Site translators: 1');
        $this->post("/people/$sara->id/languages", ['languages' => ['sk']])->assertSessionHas('status', 'Sara can translate Slovenčina.');
        $this->post("/people/$sara->id/role", ['role' => 'admin'])->assertNotFound();

        $sara->forceFill(['email_verified_at' => now()])->save();
        $this->flushSession()->actingAs($sara->fresh());
        $this->get('/portal')->assertRedirect('/portal/translations');
        foreach (['/portal/new', '/portal/library', '/portal/guide', '/people', '/portal/translations?lang=pl'] as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->get('/portal/translations')->assertOk()->assertSee('Slovenčina')->assertDontSee('/portal/translations?lang=pl')->assertDontSee('href="/portal/new"', false)
            ->assertSee('Odoslať na schválenie');

        $hash = sha1('Sign out');
        $this->post('/portal/translations', ['lang' => 'sk', 'texts' => [$hash => 'Odhlásenie']])->assertSessionHas('status', 'Uložené: 0 · Odoslané na schválenie: 1 · Nezmenené: 0 · Preskočené: 0');
        $this->post('/portal/translations/csv', ['lang' => 'sk', 'file' => $this->csv("English;Translation\nSign in;Prihlásenie\n")])->assertSessionHas('status', 'Uložené: 0 · Odoslané na schválenie: 1 · Nezmenené: 0 · Preskočené: 0');
        $this->assertArrayNotHasKey('Sign out', Dictionary::reviewed('sk'));
        $this->post('/portal/translations/approve', ['lang' => 'sk', 'hashes' => [$hash]])->assertForbidden();

        $this->flushSession()->actingAs($this->admin)->get('/portal/translations?lang=sk&show=suggested')->assertSee('Odhlásenie')->assertSee('Approve all suggestions shown');
        $this->post('/portal/translations/approve', ['lang' => 'sk', 'hashes' => [$hash]])->assertSessionHas('status', '1 suggestion approved.');
        $this->post('/portal/translations/reject', ['lang' => 'sk', 'hashes' => [sha1('Sign in')]])->assertSessionHas('status', 'Suggestion rejected.');
        $this->assertSame(['Sign out' => 'Odhlásenie'], Dictionary::reviewed('sk'));
        $this->assertSame([], Dictionary::suggested('sk'));
    }

    public function test_translations_disappear_with_a_single_language(): void
    {
        config(['app.languages' => 'en']);
        $this->actingAs($this->admin)->get('/portal/translations')->assertNotFound();
        $this->get('/portal/account')->assertDontSee('/portal/translations');
        $this->post('/people', ['name' => 'Sara', 'email' => 'sara@example.org', 'role' => 'translator', 'languages' => ['sk']])->assertSessionHasErrors('role');
    }
}

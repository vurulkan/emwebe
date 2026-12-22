<?php

namespace Tests\Feature;

use App\Http\Controllers\PostController;
use App\Language;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = 'en,tr,lv,pl,sk,el';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['app.languages' => self::ALL]);
    }

    private function publishedPost(string $locale, ?string $group = null): object
    {
        $user = User::factory()->create();
        $id = DB::table('posts')->insertGetId(['user_id' => $user->id, 'school_id' => 2, 'kind' => 'activities', 'locale' => $locale, 'slug' => "$locale-practice", 'translation_group' => $group, 'created_at' => now(), 'updated_at' => now()]);
        $content = json_encode(['blocks' => [['type' => 'paragraph', 'text' => 'Step']], 'topic' => 'Arts', 'duration' => 15]);
        $revision = DB::table('revisions')->insertGetId(['post_id' => $id, 'user_id' => $user->id, 'state' => 'published', 'title' => "Title $locale", 'content' => $content, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('posts')->where('id', $id)->update(['live' => $revision, 'latest' => $revision]);

        return DB::table('posts')->find($id);
    }

    public function test_language_list_keeps_english_first_and_ignores_unknown_codes(): void
    {
        config(['app.languages' => 'tr, de,el']);
        $this->assertSame(['en', 'tr', 'el'], Language::enabled());
        $this->assertSame(['tr', 'el'], Language::translations());
        $this->assertSame('Ελληνικά', Language::name('el'));

        config(['app.languages' => 'en']);
        $this->assertFalse(Language::many());
        $this->get('/')->assertOk()->assertDontSee('lang-menu')->assertDontSee('hreflang', false)->assertSee('<html lang="en" dir="ltr">', false);
        $this->get('/tr')->assertNotFound();
    }

    public function test_prefixed_pages_open_in_their_own_language_with_alternates(): void
    {
        $page = $this->get('/el', ['Accept-Language' => 'pl'])->assertOk()->assertSee('<html lang="el" dir="ltr">', false);
        foreach (['en' => '/', 'tr' => '/tr', 'lv' => '/lv', 'pl' => '/pl', 'sk' => '/sk', 'el' => '/el'] as $code => $path) {
            $page->assertSee('hreflang="'.$code.'" href="'.url($path).'"', false);
        }
        $page->assertSee('hreflang="x-default"', false)->assertSee('Ελληνικά')->assertSee('Πύλη εταίρων');
        $this->get('/de')->assertNotFound();
        config(['app.languages' => 'en,tr']);
        $this->get('/lv')->assertNotFound();
        $this->get('/tr/site-information')->assertNotFound();
    }

    public function test_unprefixed_pages_follow_the_remembered_then_browser_language(): void
    {
        $this->get('/?lang=tr&x=1')->assertRedirect('/tr?x=1')->assertStatus(301);
        $this->get('/?lang=de')->assertOk();
        $this->get('/', ['Accept-Language' => 'tr-TR,tr;q=0.9,en;q=0.8'])->assertStatus(302)->assertRedirect('/tr');
        $this->get('/', ['Accept-Language' => 'de-DE,pl;q=0.5'])->assertRedirect('/pl');
        $this->get('/', ['Accept-Language' => 'de-DE'])->assertOk();
        $this->get('/', ['Accept-Language' => 'tr', 'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->assertOk();
        $this->withUnencryptedCookie(Language::COOKIE, 'en')->get('/', ['Accept-Language' => 'tr'])->assertOk();
        $this->withUnencryptedCookie(Language::COOKIE, 'lv')->get('/', ['Accept-Language' => 'tr'])->assertRedirect('/lv');
        $this->withUnencryptedCookie(Language::COOKIE, 'lv')->get('/sk')->assertOk();
    }

    public function test_detail_pages_use_one_address_per_language(): void
    {
        $en = $this->publishedPost('en', 'group');
        $tr = $this->publishedPost('tr', 'group');
        $this->assertSame('/tr/activities/tr-practice', PostController::url($tr));

        $this->get('/activities/en-practice', ['Accept-Language' => 'tr'])->assertRedirect('/tr/activities/tr-practice');
        // No Greek translation: the English post opens inside the Greek site.
        $this->get('/activities/en-practice', ['Accept-Language' => 'el'])->assertRedirect('/el/activities/en-practice');
        $this->get('/el/activities/en-practice')->assertOk()->assertSee('<html lang="el"', false);
        $this->withUnencryptedCookie(Language::COOKIE, 'en')->get('/activities/en-practice', ['Accept-Language' => 'el'])->assertOk();
        $this->get('/tr/activities/en-practice')->assertStatus(301)->assertRedirect('/tr/activities/tr-practice');
        $this->get('/activities/tr-practice')->assertRedirect('/tr/activities/tr-practice');
        $this->get('/tr/activities/tr-practice', ['Accept-Language' => 'en'])->assertOk()
            ->assertSee('<html lang="tr" dir="ltr">', false)
            ->assertSee('hreflang="en" href="'.url('/activities/en-practice').'"', false)
            ->assertSee('Yazdır')->assertSee('Sanat · 15 dk')->assertSee('href="/tr#activities"', false);

        config(['app.languages' => 'en,el']);
        $this->get('/tr/activities/tr-practice')->assertNotFound();
        $this->get('/activities/en-practice', ['Accept-Language' => 'tr'])->assertOk()->assertDontSee('tr-practice');
    }

    public function test_every_text_has_a_translation_in_each_dictionary(): void
    {
        $places = require base_path('tests/lang-keys.php');
        $this->assertSame($places, json_decode(file_get_contents(lang_path('places.json')), true), 'Run php tests/lang-keys.php --write');
        $keys = array_keys($places);
        $this->assertGreaterThan(600, count($keys));
        $this->assertStringContainsString('To translate', $places['Needs update']);
        foreach (Language::translations() as $code) {
            $dictionary = json_decode(file_get_contents(lang_path("$code.json")), true);
            $this->assertEqualsCanonicalizing($keys, array_keys($dictionary), "Unlisted texts in $code.json");
            $this->assertSame($dictionary['Every child belongs here.'], $dictionary['Every child'].' '.$dictionary['belongs here.']);
            foreach ($keys as $key) {
                $this->assertNotSame('', trim($dictionary[$key]), "$code.json empty: $key");
                preg_match_all('/:[a-zA-Z]+|<\/?(?:strong|em)>/', $key, $expected);
                preg_match_all('/:[a-zA-Z]+|<\/?(?:strong|em)>/', $dictionary[$key], $actual);
                $this->assertEqualsCanonicalizing($expected[0], $actual[0], "$code.json placeholder: $key");
            }
        }
    }

    public function test_validation_and_password_messages_keep_the_same_fields_and_placeholders_in_every_language(): void
    {
        foreach (['validation', 'passwords'] as $group) {
            $reference = Arr::dot(require lang_path("tr/$group.php"));
            foreach (Language::translations() as $code) {
                $messages = Arr::dot(require lang_path("$code/$group.php"));
                $this->assertEqualsCanonicalizing(array_keys($reference), array_keys($messages), "$code/$group");
                foreach ($reference as $key => $text) {
                    preg_match_all('/:[a-z]+/', $text, $expected);
                    preg_match_all('/:[a-z]+/', $messages[$key], $actual);
                    $this->assertEqualsCanonicalizing($expected[0], $actual[0], "$code/$group: $key");
                }
            }
        }
    }

    public function test_portal_follows_the_account_then_the_sign_in_choice(): void
    {
        $this->get('/login?lang=pl')->assertOk()->assertSee('<html lang="pl" dir="ltr">', false)->assertSee('Zaloguj się')->assertPlainCookie(Language::COOKIE, 'pl');
        $this->get('/forgot', ['Accept-Language' => 'sk'])->assertSee('Zabudli ste heslo?', false)->assertSee('?lang=el', false);
        $this->get('/login?lang=de')->assertSee('<html lang="en"', false);

        $user = User::factory()->create(['locale' => 'el'])->fresh();
        $this->actingAs($user)->withUnencryptedCookie(Language::COOKIE, 'pl')->get('/portal/account')->assertOk()
            ->assertSee('<html lang="el" dir="ltr">', false)->assertSee('Γλώσσα πύλης')->assertSee('window.strings', false);
        $this->from('/portal/account')->post('/portal/account/language', ['locale' => 'de'])
            ->assertSessionHasErrors(['locale' => 'Η επιλεγμένη τιμή στο πεδίο γλώσσα δεν είναι έγκυρη.']);
        $this->from('/portal/account')->post('/portal/account/language', ['locale' => 'tr'])->assertRedirect('/portal/account')
            ->assertSessionHas('status', 'Dil kaydedildi.')->assertPlainCookie(Language::COOKIE, 'tr');
        $this->assertSame('tr', $user->fresh()->locale);
        // The portal bar's language menu saves the same setting and returns to the page in use.
        $this->get('/portal/account')->assertSee('action="/portal/account/language"', false)->assertSee('class="lang-menu"', false);
        $this->from('/portal/library')->post('/portal/account/language', ['locale' => 'pl'])->assertRedirect('/portal/library');
        $this->assertSame('pl', $user->fresh()->locale);

        config(['app.languages' => 'en']);
        $this->get('/portal/account')->assertSee('<html lang="en"', false)->assertDontSee('Portal language')->assertDontSee('window.strings', false);
    }

    public function test_invitations_and_decisions_use_the_recipients_language(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['admin' => true])->fresh();
        $katerini = DB::table('schools')->where('city', 'Katerini')->value('id');
        $invite = fn (array $data) => $this->actingAs($admin)->post('/people', $data + ['name' => 'Guest', 'role' => 'teacher', 'schools' => [$katerini]])->assertRedirect();
        $invite(['email' => 'greek@example.org']);
        $invite(['email' => 'polish@example.org', 'locale' => 'pl']);
        $invite(['email' => 'admin@example.org', 'role' => 'admin', 'schools' => []]);
        foreach (['greek' => 'el', 'polish' => 'pl', 'admin' => 'en'] as $name => $locale) {
            $user = User::whereEmail("$name@example.org")->firstOrFail();
            $this->assertSame($locale, $user->locale);
            Notification::assertSentTo($user, ResetPassword::class, fn ($notification, $channels, $notifiable, $sentLocale) => $sentLocale === $locale);
        }
        $this->get('/people')->assertSee('id="inviteLanguage"', false)->assertSee('data-language="el"', false);

        $author = User::factory()->create(['locale' => 'tr']);
        DB::table('memberships')->insert(['user_id' => $author->id, 'school_id' => 2]);
        $id = DB::table('posts')->insertGetId(['user_id' => $author->id, 'school_id' => 2, 'kind' => 'news', 'locale' => 'en', 'slug' => 'pending-news', 'created_at' => now(), 'updated_at' => now()]);
        $revision = DB::table('revisions')->insertGetId(['post_id' => $id, 'user_id' => $author->id, 'state' => 'pending', 'title' => 'Pending', 'content' => json_encode(['blocks' => [['type' => 'paragraph', 'text' => 'Text']]]), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('posts')->where('id', $id)->update(['latest' => $revision]);
        $outbox = Mail::mailer('array')->getSymfonyTransport();
        $this->post("/portal/posts/$id/decision", ['version' => $revision, 'action' => 'returned', 'feedback' => 'Note'])->assertRedirect()
            ->assertSessionHas('status', 'Decision recorded.');
        $email = $outbox->messages()[0]->getOriginalMessage();
        $this->assertSame('EmWeBe · Gönderiniz için değişiklik istendi', $email->getSubject());
        $this->assertStringContainsString("#$id numaralı gönderiyi açın", $email->getTextBody());
        $this->assertSame('en', app()->getLocale());
    }
}

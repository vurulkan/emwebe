<?php

namespace Tests\Feature;

use App\Http\Controllers\PostController;
use App\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $this->get('/')->assertOk()->assertDontSee('languagePick')->assertDontSee('hreflang', false)->assertSee('<html lang="en" dir="ltr">', false);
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
        $this->get('/activities/en-practice', ['Accept-Language' => 'el'])->assertOk();
        $this->get('/tr/activities/en-practice')->assertStatus(301)->assertRedirect('/activities/en-practice');
        $this->get('/activities/tr-practice')->assertRedirect('/tr/activities/tr-practice');
        $this->get('/tr/activities/tr-practice', ['Accept-Language' => 'en'])->assertOk()
            ->assertSee('<html lang="tr" dir="ltr">', false)
            ->assertSee('hreflang="en" href="'.url('/activities/en-practice').'"', false)
            ->assertSee('Yazdır')->assertSee('Sanat · 15 dk')->assertSee('href="/tr#activities"', false);

        config(['app.languages' => 'en,el']);
        $this->get('/tr/activities/tr-practice')->assertNotFound();
        $this->get('/activities/en-practice', ['Accept-Language' => 'tr'])->assertOk()->assertDontSee('tr-practice');
    }

    public function test_every_visitor_text_has_a_translation_in_each_dictionary(): void
    {
        $files = [...glob(base_path('../assets/{paper,examples,gallery,common}.js'), GLOB_BRACE),
            ...array_map(fn ($view) => resource_path("views/$view.blade.php"), ['public', 'home', 'read', 'information', 'attachment', 'youtube', 'tile'])];
        $keys = [];
        foreach ($files as $file) {
            preg_match_all("/(?:\\bL|__)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $found);
            preg_match_all("/L\\([^()]*?\\?\\s*'([^']*)'\\s*:\\s*'([^']*)'/", file_get_contents($file), $choices);
            $keys = [...$keys, ...$found[1], ...$choices[1], ...$choices[2]];
        }
        $keys = array_unique(array_map('stripslashes', $keys));
        $this->assertGreaterThan(100, count($keys));
        foreach (Language::translations() as $code) {
            $dictionary = json_decode(file_get_contents(lang_path("$code.json")), true);
            foreach ($keys as $key) {
                $this->assertArrayHasKey($key, $dictionary, "$code.json misses: $key");
                preg_match_all('/:[a-z]+/', $key, $expected);
                preg_match_all('/:[a-z]+/', $dictionary[$key], $actual);
                $this->assertEqualsCanonicalizing($expected[0], $actual[0], "$code.json placeholder: $key");
            }
        }
    }
}

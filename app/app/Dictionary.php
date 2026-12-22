<?php

namespace App;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Interface texts (menus, buttons, messages, emails). The shipped lang/{code}.json files hold drafts;
 * texts the institution reviewed live in the translations table and win. Suggestions wait for an administrator.
 */
final class Dictionary
{
    /** Statuses, from most to least urgent. */
    public const STATUSES = ['missing' => 'Missing', 'draft' => 'Not reviewed', 'suggested' => 'Waiting for approval', 'reviewed' => 'Reviewed'];

    /**
     * Every interface text with the screens it appears on, from lang/places.json (php tests/lang-keys.php --write).
     *
     * @return array<string, string>
     */
    public static function places(): array
    {
        static $places;

        return $places ??= json_decode(file_get_contents(lang_path('places.json')), true);
    }

    /** @return array<string, string> */
    public static function shipped(string $locale): array
    {
        $file = lang_path("$locale.json");

        return is_file($file) ? json_decode(file_get_contents($file), true) : [];
    }

    /** @return array<string, string> */
    public static function reviewed(string $locale): array
    {
        return self::rows($locale, false);
    }

    /** @return array<string, string> */
    public static function suggested(string $locale): array
    {
        return self::rows($locale, true);
    }

    /** @return array<string, string> */
    private static function rows(string $locale, bool $pending): array
    {
        try {
            return DB::table('translations')->where(['locale' => $locale, 'pending' => $pending])->pluck('value', 'key')->all();
        } catch (QueryException) {
            return []; // Before the migration runs (installer, upgrade).
        }
    }

    /**
     * One row per interface text.
     *
     * @return list<array{hash: string, english: string, text: string, suggestion: ?string, status: string, where: string}>
     */
    public static function entries(string $locale): array
    {
        $shipped = self::shipped($locale);
        $reviewed = self::reviewed($locale);
        $suggested = self::suggested($locale);
        $entries = [];
        foreach (self::places() as $english => $where) {
            $text = $reviewed[$english] ?? $shipped[$english] ?? '';
            $status = isset($suggested[$english]) ? 'suggested' : (isset($reviewed[$english]) ? 'reviewed' : ($text === '' ? 'missing' : 'draft'));
            $entries[] = ['hash' => sha1($english), 'english' => $english, 'text' => $text, 'suggestion' => $suggested[$english] ?? null, 'status' => $status, 'where' => $where];
        }

        return $entries;
    }

    /** @return array<string, int> */
    public static function summary(string $locale): array
    {
        return array_merge(array_fill_keys(array_keys(self::STATUSES), 0), array_count_values(array_column(self::entries($locale), 'status')));
    }

    /**
     * Why a translation cannot be used, or null. Texts reach HTML and JavaScript templates, so markup and
     * straight quotes are allowed only where the English text has them.
     */
    public static function problem(string $english, string $text): ?string
    {
        if (mb_strlen($text) > 5000) {
            return __('Use no more than 5,000 characters for the translation.');
        }
        preg_match_all('/:[a-zA-Z]+/', $english, $expected);
        preg_match_all('/:[a-zA-Z]+/', $text, $actual);
        sort($expected[0]);
        sort($actual[0]);
        if ($expected[0] !== $actual[0]) {
            return __('Keep the placeholders exactly as in English: :list', ['list' => implode(' ', $expected[0]) ?: '—']);
        }
        $plain = fn (string $value) => preg_replace('#</?(strong|em)>#', '', $value);
        foreach (['<strong>', '<em>'] as $tag) {
            if (substr_count($english, $tag) !== substr_count($text, $tag)) {
                return __('Keep the <strong> and <em> marks as in English.');
            }
        }
        foreach (['<', '>', '"'] as $character) {
            if (str_contains($plain($text), $character) && ! str_contains($plain($english), $character)) {
                return __('Remove < > and straight quotes ("). Use typographic quotes such as „ “ or « » instead.');
            }
        }

        return null;
    }

    /**
     * Stores a reviewed text (administrator) or a suggestion (site translator).
     * $reviewed and $suggested are this language's current texts, loaded once per batch.
     *
     * @return 'saved'|'suggested'|'unchanged'
     */
    public static function store(string $locale, string $english, string $text, User $by, array $reviewed, array $suggested): string
    {
        $reviewed = $reviewed[$english] ?? null;
        $row = ['locale' => $locale, 'key_hash' => sha1($english)];
        if ($by->admin) {
            if ($reviewed === $text) {
                return 'unchanged';
            }
            DB::table('translations')->where($row)->delete();
            DB::table('translations')->insert($row + ['key' => $english, 'value' => $text, 'pending' => false, 'user_id' => $by->id, 'created_at' => now(), 'updated_at' => now()]);

            return 'saved';
        }
        if ($reviewed === $text || ($suggested[$english] ?? null) === $text) {
            return 'unchanged';
        }
        DB::table('translations')->updateOrInsert($row + ['pending' => true], ['key' => $english, 'value' => $text, 'user_id' => $by->id, 'created_at' => now(), 'updated_at' => now()]);

        return 'suggested';
    }

    /** Makes waiting suggestions the reviewed texts. Returns how many were approved. */
    public static function approve(string $locale, array $hashes): int
    {
        $suggestions = DB::table('translations')->where(['locale' => $locale, 'pending' => true])->whereIn('key_hash', $hashes)->get();
        foreach ($suggestions as $suggestion) {
            DB::transaction(function () use ($suggestion): void {
                DB::table('translations')->where(['locale' => $suggestion->locale, 'key_hash' => $suggestion->key_hash, 'pending' => false])->delete();
                DB::table('translations')->where('id', $suggestion->id)->update(['pending' => false, 'updated_at' => now()]);
            });
        }

        return $suggestions->count();
    }
}

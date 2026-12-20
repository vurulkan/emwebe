<?php

namespace App\Http\Controllers;

use App\Dictionary;
use App\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Interface translations: administrators edit every language, site translators suggest texts for theirs. */
class TranslationController
{
    /** CSV columns; English is the key, so it must come back unchanged. */
    private const COLUMNS = ['English', 'Translation', 'Status', 'Where'];

    /** Excel in the partner countries lists with semicolons; uploads may use either. */
    private const SEPARATOR = ';';

    /** @return list<string> */
    private function editable(Request $r): array
    {
        abort_unless(Language::many(), 404);

        return $r->user()->admin ? Language::translations() : $r->user()->siteLanguages();
    }

    private function language(Request $r): string
    {
        $languages = $this->editable($r);
        abort_if($languages === [], 403);
        $language = $r->input('lang', $languages[0]);
        abort_unless(in_array($language, $languages, true), 403);

        return $language;
    }

    public function index(Request $r): View
    {
        $language = $this->language($r);
        $show = in_array($r->query('show'), ['all', ...array_keys(Dictionary::STATUSES)], true) ? $r->query('show') : 'todo';
        $term = mb_strtolower(trim((string) $r->query('q')));
        $entries = array_values(array_filter(Dictionary::entries($language), fn ($entry) => ($show === 'all' || $entry['status'] === $show || ($show === 'todo' && $entry['status'] !== 'reviewed'))
            && ($term === '' || str_contains(mb_strtolower($entry['english'].' '.$entry['text']), $term))));
        $page = LengthAwarePaginator::resolveCurrentPage();
        $entries = (new LengthAwarePaginator(array_slice($entries, ($page - 1) * 40, 40), count($entries), 40, $page, ['path' => $r->url()]))->withQueryString();

        return view('translations', [
            'language' => $language,
            'show' => $show,
            'entries' => $entries,
            'summaries' => collect($this->editable($r))->mapWithKeys(fn ($code) => [$code => Dictionary::summary($code)]),
        ]);
    }

    public function save(Request $r): RedirectResponse
    {
        $language = $this->language($r);
        $r->validate(['texts' => 'required|array|max:100', 'texts.*' => 'nullable|string|max:5000', 'checked' => 'array']);
        $byHash = collect(Dictionary::entries($language))->keyBy('hash');
        $changes = [];
        $errors = [];
        foreach ($r->input('texts') as $hash => $text) {
            $entry = $byHash[$hash] ?? null;
            $text = str_replace("\r\n", "\n", (string) $text);
            if (! $entry) {
                continue;
            }
            $shown = $r->user()->admin ? $entry['text'] : ($entry['suggestion'] ?? $entry['text']);
            if ($text === '' || ($text === $shown && ! $r->boolean("checked.$hash"))) {
                continue;
            }
            if ($problem = Dictionary::problem($entry['english'], $text)) {
                $errors["texts.$hash"] = $problem;
            }
            $changes[$entry['english']] = $text;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $counts = $this->store($language, $changes, $r);

        return back()->with('status', $this->outcome($counts));
    }

    public function approve(Request $r): RedirectResponse
    {
        abort_unless($r->user()->admin, 403);
        $language = $this->language($r);
        $hashes = $r->validate(['hashes' => 'required|array|max:100', 'hashes.*' => 'string|size:40'])['hashes'];
        $approved = Dictionary::approve($language, $hashes);

        return back()->with('status', __($approved === 1 ? ':count suggestion approved.' : ':count suggestions approved.', ['count' => $approved]));
    }

    public function reject(Request $r): RedirectResponse
    {
        abort_unless($r->user()->admin, 403);
        $language = $this->language($r);
        $hash = $r->validate(['hashes' => 'required|array|size:1', 'hashes.*' => 'string|size:40'])['hashes'][0];
        DB::table('translations')->where(['locale' => $language, 'key_hash' => $hash, 'pending' => true])->delete();

        return back()->with('status', __('Suggestion rejected.'));
    }

    public function export(Request $r): StreamedResponse
    {
        $language = $this->language($r);
        $entries = Dictionary::entries($language);
        $admin = $r->user()->admin;

        return response()->streamDownload(function () use ($entries, $admin): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Byte order mark: Excel then reads the file as UTF-8.
            fputcsv($out, self::COLUMNS, self::SEPARATOR, '"', '');
            foreach ($entries as $entry) {
                fputcsv($out, [$entry['english'], $admin ? $entry['text'] : ($entry['suggestion'] ?? $entry['text']), Dictionary::STATUSES[$entry['status']], $entry['where']], self::SEPARATOR, '"', '');
            }
            fclose($out);
        }, "emwebe-$language.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function import(Request $r): RedirectResponse
    {
        $language = $this->language($r);
        $r->validate(['file' => 'required|file|max:2048|mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel']);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($r->file('file')->getRealPath()));
        if (! mb_check_encoding($content, 'UTF-8')) {
            throw ValidationException::withMessages(['file' => __('Save the file as CSV UTF-8 and upload it again.')]);
        }
        $firstLine = strtok($content, "\n");
        $separator = collect([',', ';', "\t"])->sortByDesc(fn ($candidate) => substr_count($firstLine, $candidate))->first();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $header = array_map(fn ($name) => mb_strtolower(trim((string) $name)), fgetcsv($stream, null, $separator, '"', '') ?: []);
        [$englishColumn, $textColumn] = [array_search('english', $header, true), array_search('translation', $header, true)];
        if ($englishColumn === false || $textColumn === false) {
            throw ValidationException::withMessages(['file' => __('The file needs the columns English and Translation.')]);
        }
        $places = Dictionary::places();
        $changes = [];
        $problems = [];
        $unknown = 0;
        while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            $english = str_replace("\r\n", "\n", (string) ($row[$englishColumn] ?? ''));
            $text = str_replace("\r\n", "\n", (string) ($row[$textColumn] ?? ''));
            if ($english === '' || $text === '') {
                continue;
            }
            if (! isset($places[$english])) {
                $unknown++;

                continue;
            }
            if ($problem = Dictionary::problem($english, $text)) {
                $problems[] = mb_strimwidth($english, 0, 60, '…').' — '.$problem;

                continue;
            }
            $changes[$english] = $text;
        }
        fclose($stream);
        $counts = $this->store($language, $changes, $r);
        $counts['skipped'] = $unknown + count($problems);

        return back()->with('status', $this->outcome($counts))->with('importProblems', array_slice($problems, 0, 10))->with('importUnknown', $unknown);
    }

    /**
     * @param  array<string, string>  $changes
     * @return array{saved: int, suggested: int, unchanged: int}
     */
    private function store(string $language, array $changes, Request $r): array
    {
        $counts = ['saved' => 0, 'suggested' => 0, 'unchanged' => 0];
        $reviewed = Dictionary::reviewed($language);
        $suggested = Dictionary::suggested($language);
        DB::transaction(function () use ($language, $changes, $r, $reviewed, $suggested, &$counts): void {
            foreach ($changes as $english => $text) {
                $counts[Dictionary::store($language, $english, $text, $r->user(), $reviewed, $suggested)]++;
            }
        });

        return $counts;
    }

    /** @param array<string, int> $counts */
    private function outcome(array $counts): string
    {
        return __('Saved: :saved · Sent for approval: :suggested · Unchanged: :unchanged · Skipped: :skipped', $counts + ['skipped' => 0]);
    }
}

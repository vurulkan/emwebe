<?php

namespace App;

use App\Http\Controllers\PostController;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

final class Maintenance
{
    public static function export(string $path, iterable $rows): void
    {
        $file = fopen('php://temp', 'w+');
        try {
            foreach ($rows as $row) {
                fputcsv($file, $row, ',', '"', '');
            }
            rewind($file);
            if (! Storage::disk('local')->put($path, $file)) {
                throw new \RuntimeException('Cannot save report');
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * Latest recorded total per platform up to the given month.
     *
     * @return Collection<int, object{platform: string, month: string, events: int, duplicates: int, source: string}>
     */
    public static function platforms(string $month)
    {
        return DB::table('platform_counts')->where('month', '<=', $month)->orderBy('platform')->orderByDesc('month')
            ->get(['platform', 'month', 'events', 'duplicates', 'source'])->unique('platform')->values();
    }

    /** Pass external and duplicates to override the platform totals recorded in the maintenance register. */
    public static function report(string $month, ?int $external = null, ?int $duplicates = null): iterable
    {
        yield ['period', 'source', 'post', 'locale', 'file', 'views', 'downloads', 'events'];
        $platforms = $external === null ? self::platforms($month) : collect();
        $external ??= (int) $platforms->sum('events');
        $duplicates ??= (int) $platforms->sum('duplicates');
        $start = Carbon::parse($month.'-01');
        $end = $start->copy()->addMonth()->toDateString();
        $events = DB::table('resource_events')->where('day', '<', $end);
        $prior = (clone $events)->where('day', '<', $start->toDateString())->sum('requests');
        $rows = $events->where('day', '>=', $start->toDateString())->groupBy('post_id', 'locale', 'media_id')->orderBy('post_id')->orderBy('locale')->orderBy('media_id')->selectRaw('post_id, locale, media_id, sum(requests) as total')->get();
        $views = $downloads = 0;
        foreach ($rows as $row) {
            $v = $row->media_id ? 0 : $row->total;
            $d = $row->media_id ? $row->total : 0;
            $views += $v;
            $downloads += $d;
            yield [$month, 'website', $row->post_id, $row->locale, $row->media_id ?: '', $v, $d, $v + $d];
        }
        $website = $prior + $views + $downloads;
        yield [$month, 'month-total', '', '', '', $views, $downloads, $views + $downloads];
        yield [$month, 'website-to-date', '', '', '', '', '', $website];
        foreach ($platforms as $platform) {
            $label = $platform->platform.($platform->month === $month ? '' : " (as of $platform->month)");
            yield [$month, "platform: $label", '', '', '', '', '', $platform->events];
            yield [$month, "platform overlaps: $label", '', '', '', '', '', $platform->duplicates];
        }
        yield [$month, 'other-platforms-to-date', '', '', '', '', '', $external];
        yield [$month, 'duplicates-to-date', '', '', '', '', '', $duplicates];
        yield [$month, 'combined-to-date', '', '', '', '', '', $website + $external - $duplicates];
        yield [$month, 'remaining-to-500', '', '', '', '', '', max(0, 500 - $website - $external + $duplicates)];
    }

    /** Padlet and YouTube must answer directly. Ordinary links may redirect and may reject HEAD. */
    private static function link(string $url, bool $online, bool $follow = false): string
    {
        if (! $online) {
            return $follow ? 'review manually' : 'review offline';
        }
        try {
            $request = $follow ? Http::maxRedirects(3)->timeout(8) : Http::withoutRedirecting()->timeout(6);
            $response = $request->head($url);
            if ($follow && in_array($response->status(), [403, 405, 501], true)) {
                $response = Http::maxRedirects(3)->timeout(8)->withHeaders(['Range' => 'bytes=0-0'])->get($url);
            }

            return $response->successful() ? 'HTTP OK' : 'review HTTP '.$response->status();
        } catch (ConnectionException) {
            return 'review connection';
        }
    }

    public static function inventory(bool $online): iterable
    {
        yield ['date', 'post', 'kind', 'locale', 'path', 'check', 'result', 'translation_group'];
        $today = today()->toDateString();
        $media = DB::table('media')->get()->keyBy('id');
        $soon = today()->addDays(30)->toDateString();
        foreach (Settings::permissions() ? $media : [] as $m) {
            if (! $m->revoked_at && ! MediaAccess::available($m)) {
                yield [$today, '', '', '', '', 'media '.$m->id, 'review permission', ''];
            } elseif (! $m->revoked_at && $m->expires <= $soon) {
                yield [$today, '', '', '', '', 'media '.$m->id, 'review permission expires '.$m->expires, ''];
            }
        }
        $posts = DB::table('posts as p')->leftJoin('revisions as r', 'r.id', '=', 'p.live')->orderBy('p.id')->get(['p.*', 'r.content']);
        $groups = $posts->whereNotNull('translation_group')->groupBy('translation_group');
        foreach ($posts as $post) {
            $group = $post->translation_group ?: 'post-'.$post->id;
            $prefix = [$today, $post->id, $post->kind, $post->locale, PostController::url($post)];
            // English posts list each missing translation; a translation checks only its English source.
            foreach (Language::many() ? ($post->locale === 'en' ? Language::translations() : ['en']) : [] as $other) {
                if (! $groups->get($group, collect())->where('locale', $other)->whereNotNull('live')->count()) {
                    yield [...$prefix, 'translation '.$other, 'missing publication', $group];
                }
            }
            if (! $post->live || ! in_array($post->locale, Language::enabled(), true)) {
                yield [...$prefix, 'publication', $post->live ? 'language disabled' : 'unpublished', $group];

                continue;
            }
            $data = json_decode($post->content, true);
            $blocked = false;
            foreach (MediaAccess::ids($data) as $id) {
                $m = $media->get($id);
                $check = 'media '.$id;
                if (! MediaAccess::available($m) || $m->school_id !== $post->school_id) {
                    $blocked = true;
                    yield [...$prefix, $check, 'review permission or missing record', $group];
                } elseif ($m->kind === 'youtube') {
                    yield [...$prefix, $check.' YouTube', self::link('https://www.youtube.com/oembed?url='.rawurlencode('https://www.youtube.com/watch?v='.$m->youtube), $online), $group];
                } elseif (! Storage::disk('local')->exists($m->path) || ($m->thumb && ! Storage::disk('local')->exists($m->thumb))) {
                    $blocked = true;
                    $directory = dirname(Storage::disk('local')->path($m->path));
                    $reason = is_dir($directory) && ! is_readable($directory) ? 'review directory access' : 'review missing file';
                    yield [...$prefix, $check, $reason, $group];
                } else {
                    yield [...$prefix, $check, 'present', $group];
                }
            }
            if ($post->kind === 'padlet') {
                $url = $data['url'] ?? '';
                yield [...$prefix, 'Padlet', preg_match('~^https://(?:[a-z0-9-]+\.)*padlet\.com/[^\s]+$~iD', $url) ? self::link($url, $online) : 'review board address', $group];
            }
            foreach ($data['blocks'] as $i => $block) {
                if ($block['type'] === 'link') {
                    yield [...$prefix, 'link '.($i + 1), self::link($block['text'], $online, true), $group];
                }
            }
            if (in_array($post->kind, ['guidebook', 'course'], true)) {
                $sequence[$post->kind][$post->locale][(int) ($data['position'] ?? 0)][] = $post->id;
            }
            yield [...$prefix, 'publication', $blocked ? 'review attachments' : 'live', $group];
        }
        foreach ($sequence ?? [] as $kind => $locales) {
            foreach ($locales as $locale => $positions) {
                foreach (range(1, max(1, ...array_keys($positions))) as $position) {
                    $ids = $positions[$position] ?? [];
                    if (count($ids) !== 1) {
                        yield [$today, implode(' ', $ids), $kind, $locale, '', 'position '.$position, $ids ? 'review duplicate position' : 'review missing position', ''];
                    }
                }
            }
        }
    }

    /**
     * Add review rows from an inventory to the maintenance register and reopen unresolved automatic checks.
     *
     * @param  iterable<int, array<int, string|int>>  $rows
     */
    public static function import(iterable $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            [, $post, $kind, $locale, $path, $check, $result] = $row;
            if (! str_starts_with((string) $result, 'review') && $result !== 'missing publication') {
                continue;
            }
            $subject = $post === '' && $kind !== '' ? "$kind/$locale" : $post;
            $source = "inventory/$subject/$check/$result";
            $count += DB::table('maintenance_tasks')->insertOrIgnore([
                'source' => $source,
                'title' => implode(' ', array_filter(["$check / $result", $path, $post === '' && $kind !== '' ? "($kind, $locale)" : ''])),
                'owner' => 'Publishing lead',
                'due' => today()->toDateString(),
            ]);
            if (! in_array($result, ['review offline', 'review manually'], true)) {
                $count += DB::table('maintenance_tasks')->where('source', $source)->whereNull('due')->update(['due' => today()->toDateString(), 'version' => DB::raw('version + 1')]);
            }
        }

        return $count;
    }

    /**
     * Current period of each recurring job. A job is due when its last successful period differs.
     *
     * @return array<string, array{0: string, 1: string, 2: array<string, bool>}>
     */
    public static function jobs(): array
    {
        return [
            'report' => [today()->subMonthNoOverflow()->format('Y-m'), 'emwebe:report', []],
            'inventory' => [today()->format('Y-m'), 'emwebe:inventory', ['--online' => true, '--import' => true]],
            'reminders' => [today()->format('o-\WW'), 'emwebe:reminders', []],
        ];
    }

    public static function due(): bool
    {
        $jobs = self::jobs();
        $done = Cache::many(array_map(fn ($name) => "emwebe:due:$name", array_keys($jobs)));
        foreach ($jobs as $name => [$period]) {
            if (($done["emwebe:due:$name"] ?? null) !== $period) {
                return true;
            }
        }

        return false;
    }

    /** Run due work after the response is sent, so no visitor waits and no cron job is required. */
    public static function runAfterResponse(): void
    {
        if (app()->bound('emwebe.due.queued')) {
            return;
        }
        app()->instance('emwebe.due.queued', true);
        app()->terminating(function (): void {
            ignore_user_abort(true);
            if (function_exists('set_time_limit')) {
                set_time_limit(600);
            }
            try {
                Artisan::call('emwebe:due');
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /** Portal visits retry unfinished work at most once an hour. */
    public static function runOnVisit(): void
    {
        if (config('app.maintenance_on_visit') && self::due() && Cache::add('emwebe:due:visit', true, 3600)) {
            self::runAfterResponse();
        }
    }

    /**
     * Open tasks that are overdue or due within the given number of days.
     *
     * @return Collection<int, object>
     */
    public static function upcoming(int $days = 7)
    {
        return DB::table('maintenance_tasks')->whereNotNull('due')->where('due', '<=', today()->addDays($days)->toDateString())
            ->orderBy('due')->orderBy('id')->get(['id', 'title', 'owner', 'due']);
    }
}

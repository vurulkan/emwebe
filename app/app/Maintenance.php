<?php

namespace App;

use App\Http\Controllers\PostController;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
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

    public static function report(string $month, int $external, int $duplicates): iterable
    {
        yield ['period', 'source', 'post', 'locale', 'file', 'views', 'downloads', 'events'];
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
        yield [$month, 'other-platforms-to-date', '', '', '', '', '', $external];
        yield [$month, 'duplicates-to-date', '', '', '', '', '', $duplicates];
        yield [$month, 'combined-to-date', '', '', '', '', '', $website + $external - $duplicates];
        yield [$month, 'remaining-to-500', '', '', '', '', '', max(0, 500 - $website - $external + $duplicates)];
    }

    private static function link(string $url, bool $online): string
    {
        if (! $online) {
            return 'review offline';
        }
        try {
            $response = Http::withoutRedirecting()->timeout(6)->head($url);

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
        foreach ($media as $m) {
            if (! $m->revoked_at && ! MediaAccess::available($m)) {
                yield [$today, '', '', '', '', 'media '.$m->id, 'review permission', ''];
            }
        }
        $posts = DB::table('posts as p')->leftJoin('revisions as r', 'r.id', '=', 'p.live')->orderBy('p.id')->get(['p.*', 'r.content']);
        $groups = $posts->whereNotNull('translation_group')->groupBy('translation_group');
        foreach ($posts as $post) {
            $group = $post->translation_group ?: 'post-'.$post->id;
            $prefix = [$today, $post->id, $post->kind, $post->locale, PostController::url($post)];
            if (config('app.turkish')) {
                $other = $post->locale === 'en' ? 'tr' : 'en';
                if (! $groups->get($group, collect())->where('locale', $other)->whereNotNull('live')->count()) {
                    yield [...$prefix, 'translation '.$other, 'missing publication', $group];
                }
            }
            if (! $post->live || ($post->locale !== 'en' && ! config('app.turkish'))) {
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
                    yield [...$prefix, 'link '.($i + 1), 'review manually', $group];
                }
            }
            yield [...$prefix, 'publication', $blocked ? 'review attachments' : 'live', $group];
        }
    }
}

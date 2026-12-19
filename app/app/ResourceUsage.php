<?php

namespace App;

use Illuminate\Support\Facades\DB;

final class ResourceUsage
{
    /** Media zero denotes a page view. Post zero denotes a shared direct download without a source. */
    public static function record(?object $post, int $media = 0): void
    {
        if (! request()->isMethod('GET') || request()->prefetch() || auth()->check()) {
            return;
        }
        $key = ['day' => today()->toDateString(), 'post_id' => $post?->id ?? 0, 'locale' => $post?->locale ?? 'und', 'media_id' => $media];
        DB::table('resource_events')->insertOrIgnore($key);
        DB::table('resource_events')->where($key)->increment('requests');
    }
}

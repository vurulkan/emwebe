<?php

// Local test fixtures only. Kept outside the hosting package.
use App\MediaAccess;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local')) {
    exit(1);
}
$examples = collect(json_decode(file_get_contents(__DIR__.'/samples.json'), true, flags: JSON_THROW_ON_ERROR))->keyBy('id');
$owners = DB::table('memberships')->join('users', 'users.id', '=', 'memberships.user_id')->join('schools', 'schools.id', '=', 'memberships.school_id')->where('users.email', 'like', '%@emwebe.test')->get(['school_id', 'user_id', 'city'])->keyBy('city');
$admin = DB::table('users')->where('admin', true)->where('email', 'like', '%@emwebe.test')->value('id');
if (count($owners) !== 6 || ! $admin) {
    throw new RuntimeException('Expected the six local partner accounts and an administrator.');
}
DB::transaction(function () use ($admin, $owners, $examples) {
    $ids = [];
    $positions = [];
    foreach ($examples as $index => $sample) {
        $owner = $owners[$sample['city']];
        $slug = 'demo-'.$index.'-'.Str::slug($sample['title']);
        $existing = DB::table('posts')->where('slug', $slug)->first();
        $kind = $sample['kind'];
        $positions[$kind] = ($positions[$kind] ?? 0) + 1;
        if ($existing) {
            $ids[$index] = $existing->id;

            continue;
        }
        $photo = function ($number) use ($owner, $examples) {
            $path = "library/demo-{$owner->school_id}-$number.jpg";
            $existing = DB::table('media')->where('path', $path)->first();
            if ($existing) {
                return $existing->id;
            }
            $sheet = ['activities', 'workshop', 'wellbeing'][intdiv($number - 1, 3)];
            $source = imagecreatefromwebp(base_path("../assets/$sheet.webp"));
            $img = imagecrop($source, ['x' => 0, 'y' => (($number - 1) % 3) * 512 + 6, 'width' => 1024, 'height' => 500]);
            $disk = Storage::disk('local');
            foreach ([$path => $img, $path.'.thumb' => imagescale($img, 480)] as $file => $image) {
                ob_start();
                imagejpeg($image, null, 88);
                $jpeg = ob_get_clean();
                if (! $disk->put($file, $jpeg)) {
                    throw new RuntimeException('Could not write demo photo.');
                }
            }

            return DB::table('media')->insertGetId(['path' => $path, 'thumb' => $path.'.thumb', 'author_id' => $owner->user_id, 'school_id' => $owner->school_id, 'name' => "Illustration $number.jpg", 'kind' => 'image', 'description' => $examples[$number]['alt'].' (illustration)', 'permission' => 'Demo illustration', 'expires' => '2036-12-31', 'bytes' => $disk->size($path), 'mime' => 'image/jpeg', 'created_at' => now()]);
        };
        $data = array_intersect_key($sample, array_flip(['topic', 'materials', 'adapt', 'duration']));
        $data['cover'] = $photo($sample['pic']);
        $data['blocks'] = array_map(fn ($p) => ['type' => 'paragraph', 'text' => $p], explode("\n\n", $sample['body']));
        if (! empty($sample['gallery'])) {
            $data['blocks'][] = ['type' => 'gallery', 'text' => implode(',', array_map($photo, $sample['gallery']))];
        }
        if ($kind === 'news') {
            $data['related'] = array_map(fn ($id) => $ids[$id], $sample['related']);
        }
        if (in_array($kind, ['guidebook', 'course'])) {
            $data['position'] = $positions[$kind];
        }
        if ($kind === 'padlet') {
            $data['board'] = $sample['collection'];
            $data['url'] = 'https://padlet.com/';
        }
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $post = $ids[$index] = DB::table('posts')->insertGetId(['kind' => $kind, 'slug' => $slug, 'user_id' => $owner->user_id, 'school_id' => $owner->school_id] + $timestamps);
        foreach (['pending' => $owner->user_id, 'published' => $admin] as $state => $user) {
            $revision = DB::table('revisions')->insertGetId(['state' => $state, 'post_id' => $post, 'user_id' => $user, 'title' => $sample['title'], 'content' => json_encode($data, JSON_THROW_ON_ERROR)] + $timestamps);
            foreach (MediaAccess::ids($data) as $media) {
                DB::table('revision_media')->insert(['revision_id' => $revision, 'media_id' => $media]);
            }
        }
        DB::table('posts')->where('id', $post)->update(['live' => $revision, 'latest' => $revision]);
    }
});
echo DB::table('posts')->where('slug', 'like', 'demo-%')->count()." demo posts\n";

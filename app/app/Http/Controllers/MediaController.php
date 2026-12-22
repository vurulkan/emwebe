<?php

namespace App\Http\Controllers;

use App\Language;
use App\MediaAccess;
use App\MediaText;
use App\MediaUpload;
use App\ResourceUsage;
use App\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    private function schools()
    {
        return DB::table('schools')->when(! auth()->user()->admin && ! auth()->user()->isTranslator(), fn ($q) => $q->whereIn('id', DB::table('memberships')->select('school_id')->where('user_id', auth()->id())));
    }

    private function usage(array $ids)
    {
        return DB::table('revision_media as link')->join('revisions as r', 'r.id', '=', 'link.revision_id')
            ->join('posts as p', 'p.id', '=', 'r.post_id')
            ->whereIn('link.media_id', $ids)
            ->where(fn ($q) => $q->whereColumn('p.live', 'r.id')->orWhereColumn('p.latest', 'r.id'));
    }

    public function destroy(int $id)
    {
        return DB::transaction(function () use ($id) {
            $m = DB::table('media')->lockForUpdate()->find($id);
            abort_unless($m, 404);
            abort_unless(auth()->user()->admin || ($m->author_id === auth()->id() && $this->schools()->where('id', $m->school_id)->exists()), 403);
            abort_if($this->usage([$id])->exists(), 409, __('This file is in use. Remove it from current versions first.'));
            // Historical snapshots retain their immutable IDs but never authorize downloads.
            DB::table('revision_media')->where('media_id', $id)->delete();
            DB::table('media')->where('id', $id)->delete();
            DB::afterCommit(function () use ($m) {
                if (! $m->youtube) {
                    Storage::disk('local')->delete(array_filter([$m->path, $m->thumb]));
                }
            });

            return response()->noContent();
        });
    }

    public function index(Request $r)
    {
        $schools = $this->schools()->get();
        if (! $r->expectsJson()) {
            return view('library', compact('schools'));
        }
        $r->validate(['school_id' => 'required|integer', 'q' => 'nullable|string|max:150', 'kind' => 'nullable|in:image,file,video,youtube', 'page' => 'integer|min:1']);
        $school = $r->integer('school_id');
        abort_unless($schools->contains('id', $school), 403);
        $items = DB::table('media')->where('school_id', $school)->whereNotNull('kind')
            ->when($r->kind, fn ($q, $type) => $q->where('kind', $type))
            ->when($r->q, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('description', 'like', "%$term%")))
            ->orderByDesc('id')->paginate(12, ['id', 'author_id', 'name', 'description', 'kind', 'youtube', 'bytes', 'permission', 'expires', 'revoked_at', 'transcript', 'text_version', 'text_translations', 'created_at']);
        $authors = DB::table('users')->whereIn('id', $items->pluck('author_id')->filter()->unique())->pluck('name', 'id');
        $usage = $this->usage($items->pluck('id')->all())->get(['link.media_id', 'p.id', 'p.kind', 'p.slug', 'p.live', 'p.latest', 'p.user_id', 'r.title', 'r.state', 'r.id as revision'])->groupBy('media_id');
        $items->through(function ($m) use ($usage, $authors) {
            $m->author = $authors->get($m->author_id);
            $m->translations = MediaText::translations($m);
            unset($m->text_translations);
            $m->uses = $usage->get($m->id, collect())->map(function ($post) {
                $live = $post->revision === $post->live;
                $allowed = auth()->id() === $post->user_id || (auth()->user()->admin && $post->state !== 'draft');

                return ['title' => $allowed || $live ? $post->title : __('Private post #:id', ['id' => $post->id]), 'live' => (bool) $live, 'state' => __($live ? 'Published' : (PostController::STATES[$post->state] ?? ucfirst($post->state))),
                    'url' => $live ? PostController::url($post) : ($allowed ? "/portal/posts/$post->id/preview" : null)];
            })->values();
            $m->canDelete = $m->uses->isEmpty() && (auth()->user()->admin || auth()->id() === $m->author_id);
            $m->canEdit = auth()->user()->admin || auth()->id() === $m->author_id;
            $m->usable = MediaAccess::available($m);
            $m->canRevoke = ! $m->revoked_at && (auth()->user()->admin || auth()->id() === $m->author_id);

            return $m;
        });

        return response()->json($items)->header('Cache-Control', 'private, no-store');
    }

    private function translatedText(Request $request, bool $video, ?object $item = null): ?string
    {
        $translations = json_decode($item->text_translations ?? '{}', true);
        $codes = Language::translations();
        $input = $request->validate([
            'translations' => $codes ? 'sometimes|array:'.implode(',', $codes) : 'prohibited',
            'translations.*' => 'array:description,transcript',
            'translations.*.description' => 'nullable|string|max:500',
            'translations.*.transcript' => $video ? 'nullable|string|max:10000' : 'prohibited',
        ]);
        foreach ($input['translations'] ?? [] as $code => $fields) {
            $translations[$code] = array_filter(array_replace($translations[$code] ?? [], $fields), filled(...));
        }

        return $translations ? json_encode(array_filter($translations), JSON_THROW_ON_ERROR) : null;
    }

    public function update(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $item = DB::table('media')->whereNotNull('kind')->lockForUpdate()->find($id);
            abort_unless($item, 404);
            abort_unless(auth()->user()->admin || ($item->author_id === auth()->id() && $this->schools()->where('id', $item->school_id)->exists()), 403);
            $video = MediaText::video($item->kind);
            $fields = $request->validate([
                'text_version' => 'required|integer|min:0',
                'description' => 'required|string|max:500',
                'transcript' => $video ? 'required|string|max:10000' : 'prohibited',
            ]);
            abort_unless($request->integer('text_version') === $item->text_version, 409, __('The text has changed. Reopen the file to see the latest version.'));

            // Revisions created before media texts were versioned still use the original wording.
            $fields['original_text'] = $item->original_text ?? json_encode(MediaText::defaults($item), JSON_THROW_ON_ERROR);
            $fields['text_version'] = $item->text_version + 1;
            $fields['text_translations'] = $this->translatedText($request, $video, $item);
            DB::table('media')->where('id', $id)->update($fields);
            $fields['translations'] = MediaText::translations((object) $fields);
            unset($fields['original_text'], $fields['text_translations']);

            return response()->json($fields);
        });
    }

    public function upload(Request $r, MediaUpload $upload)
    {
        $data = $r->validate(['school_id' => 'required|integer', 'file' => 'required_without:url|prohibits:url|file|max:'.config('media.max_kb'), 'url' => 'required_without:file|url:https|max:2048', 'description' => 'required|string|max:500', 'transcript' => 'nullable|string|max:10000', 'permission' => (Settings::permissions() ? 'required' : 'nullable').'|string|max:200', 'expires' => (Settings::permissions() ? 'required' : 'nullable').'|date_format:Y-m-d|after_or_equal:today']);
        $school = $r->integer('school_id');
        abort_unless($this->schools()->where('id', $school)->exists(), 403);
        $path = 'library/'.Str::uuid();
        try {
            $meta = isset($data['file']) ? $upload->store($data['file'], $path) : $upload->youtube($data['url']);
            if (in_array($meta['kind'], ['video', 'youtube'])) {
                $r->validate(['captions' => 'accepted']);
            }
            if (in_array($meta['kind'], ['video', 'youtube']) && empty($data['transcript'])) {
                throw ValidationException::withMessages(['transcript' => __('Add a transcript or a description of the silent video.')]);
            }
            $data['text_translations'] = $this->translatedText($r, MediaText::video($meta['kind']));
            unset($data['file'],$data['url']);
            $id = DB::transaction(function () use ($school, $meta, $path, $data) {
                DB::table('schools')->lockForUpdate()->find($school);
                if (DB::table('media')->where('school_id', $school)->sum('bytes') + $meta['bytes'] > config('media.quota_mb') * 1048576) {
                    throw ValidationException::withMessages(['file' => __('School storage limit reached.')]);
                }

                return DB::table('media')->insertGetId($data + $meta + ['path' => $path, 'author_id' => auth()->id(), 'created_at' => now()]);
            });

            return response()->json(compact('id'), 201);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete([$path, $path.'.thumb']);
            throw $e;
        }
    }

    public function revoke(int $id)
    {
        $m = DB::table('media')->find($id);
        abort_unless($m, 404);
        abort_unless(auth()->user()->admin || ($m->author_id === auth()->id() && $this->schools()->where('id', $m->school_id)->exists()), 403);
        DB::table('media')->where('id', $id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'revoked_by' => auth()->id()]);

        return response()->noContent();
    }

    public function file(Request $r, int $id, ?string $variant = null)
    {
        $m = DB::table('media')->find($id);
        abort_unless($m, 404);
        if ($r->routeIs('published-media')) {
            $sources = MediaAccess::visible(DB::table('posts as p')->join('revision_media as link', 'p.live', '=', 'link.revision_id')->where('link.media_id', $id));
            if ($r->has('post')) {
                $sources->where('p.id', $r->integer('post'));
            }
            $matches = $sources->limit(2)->get(['p.id', 'p.locale']);
            abort_unless(MediaAccess::available($m) && $matches->isNotEmpty(), 404);
        } else {
            abort_unless($this->schools()->where('id', $m->school_id)->exists(), 403);
            abort_if($m->kind && ! MediaAccess::available($m), 404);
        }
        $path = $variant ? $m->thumb : $m->path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if (! in_array($m->kind, ['image', 'video'])) {
            if (isset($matches)) {
                ResourceUsage::record($matches->count() === 1 ? $matches->first() : null, $id);
            }

            return $disk->download($path, $m->name, $headers);
        }
        $response = response()->file($disk->path($path), ['Content-Type' => $variant ? 'image/jpeg' : $m->mime]);
        $response->headers->add($headers);

        return $response;
    }
}

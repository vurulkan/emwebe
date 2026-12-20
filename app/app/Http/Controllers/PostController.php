<?php

namespace App\Http\Controllers;

use App\Language;
use App\Maintenance;
use App\MediaAccess;
use App\MediaText;
use App\ResourceUsage;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostController extends Controller
{
    const TYPES = ['activities' => 'Activity', 'news' => 'News', 'guidebook' => 'Teacher guidebook', 'course' => '36-hour course for teachers', 'padlet' => 'Padlet'];

    const AGES = ['3-5', '6-8', '9-11', '12-14', '15-18'];

    const STATES = ['draft' => 'Draft', 'pending' => 'Waiting for review', 'returned' => 'Changes requested', 'published' => 'Published', 'withdrawn' => 'Moved to draft'];

    const TOPICS = ['Arts', 'Sports', 'Relaxation', 'Outdoor'];

    /** Blocks a translation rewrites; every other block and the SHARED fields follow the English version. */
    const TEXT_BLOCKS = ['paragraph', 'heading', 'list'];

    const SHARED = ['cover', 'topic', 'age', 'duration', 'position', 'board', 'url', 'related'];

    // Decorative artwork for text-only posts, separate from documentary photos.
    private function illustration($post): int
    {
        $choices = match (json_decode($post->content)->topic ?? $post->kind) {
            'Arts' => [1, 5, 9],
            'Sports' => [3, 6],
            'Relaxation' => [7, 8],
            'Outdoor' => [2, 4],
            default => [1, 2, 3, 7, 9],
        };

        return $choices[($post->id - 1) % count($choices)];
    }

    /** An English post can open under another language's prefix: the page stays in that language, the post text in English. */
    public static function url($p, ?string $language = null): string
    {
        return Language::prefix($language ?? $p->locale ?? 'en').(in_array($p->kind, ['news', 'activities']) ? '/' : '/resources/').$p->kind.'/'.$p->slug;
    }

    private function published()
    {
        return MediaAccess::visible(DB::table('posts as p'))->join('revisions as r', 'r.id', '=', 'p.live')->join('schools as s', 's.id', '=', 'p.school_id')->join('countries as c', 'c.id', '=', 's.country_id')->select('p.*', 'r.title', 'r.content', 's.city', 's.name as school', 'c.name as country');
    }

    public function home()
    {
        $language = app()->getLocale();
        // The visitor's language, plus English posts not yet published in it; each post appears once.
        $rows = $this->published()->whereIn('p.locale', array_unique([$language, 'en']))->orderBy('p.id')->get();
        $translated = $rows->where('locale', $language)->pluck('translation_group')->filter()->flip();
        $english = $rows->where('locale', 'en')->whereNotNull('translation_group')->keyBy('translation_group');
        $text = fn ($post) => $post->title.' '.collect(json_decode($post->content)->blocks ?? [])->whereIn('type', self::TEXT_BLOCKS)->pluck('text')->implode(' ');
        $posts = $rows->reject(fn ($post) => $post->locale !== $language && $translated->has($post->translation_group))->values()->map(function ($post) use ($language, $english, $text) {
            $content = json_decode($post->content);
            $source = $post->locale !== 'en' ? $english->get($post->translation_group) : null;

            return [
                'id' => $post->id, 'title' => $post->title, 'kind' => $post->kind,
                'english' => $post->locale !== $language,
                // A translation is also found by its English words.
                'also' => $source ? $text($source) : null,
                'href' => self::url($post, $language), 'city' => $post->city, 'schoolId' => $post->school_id,
                'age' => $content->age ?? null,
                'body' => collect($content->blocks ?? [])->whereIn('type', ['paragraph', 'heading', 'list'])->pluck('text')->implode(' '),
                'materials' => $content->materials ?? null, 'adapt' => $content->adapt ?? null,
                'category' => $content->topic ?? null, 'duration' => $content->duration ?? null,
                'position' => $content->position ?? null, 'collection' => $content->board ?? null,
                'coverId' => $content->cover ?? null,
                'illustration' => $this->illustration($post),
            ];
        });

        return view('home', [
            'posts' => $posts,
            'samples' => false,
            'language' => $language,
            'alternates' => collect(Language::enabled())->mapWithKeys(fn ($code) => [$code => Language::prefix($code) ?: '/']),
            'partners' => DB::table('schools as s')->join('countries as c', 'c.id', '=', 's.country_id')->orderBy('s.id')->get(['s.id', 's.name', 's.city', 'c.code', 'c.name as country']),
        ]);
    }

    public function read(string $kind, string $slug)
    {
        $p = $this->published()->where(['kind' => $kind, 'slug' => $slug])->first();
        abort_unless($p, 404);
        $language = app()->getLocale();
        if ($p->locale !== $language && $p->locale !== 'en') {
            return redirect(self::url($p), 301);
        }
        $versions = $p->translation_group ? $this->published()->where('p.translation_group', $p->translation_group)->get() : collect([$p]);
        // An English post under another prefix opens that translation once it is published; until then the page stays in that language.
        if ($p->locale !== $language) {
            $own = $versions->firstWhere('locale', $language);
            if ($own) {
                return redirect(self::url($own), 301);
            }
        } elseif ($p->locale === 'en' && ! Language::isCrawler(request()) && ($wanted = Language::preferred(request())) !== 'en') {
            // An English address opens in the visitor's own language: the translation, or the English post inside that language.
            return redirect(self::url($versions->firstWhere('locale', $wanted) ?? $p, $wanted))->header('Vary', 'Accept-Language, Cookie');
        }

        $p->illustration = $this->illustration($p);

        $view = $this->show($p, $p, false);
        ResourceUsage::record($p);

        return $view->with(['language' => $p->locale, 'fallback' => $p->locale === 'en' ? $p : null, 'canonical' => $p->locale !== $language ? self::url($p) : null, 'alternates' => $versions->sortBy(fn ($v) => array_search($v->locale, Language::enabled()))->mapWithKeys(fn ($v) => [$v->locale => self::url($v)])]);
    }

    private function schools()
    {
        // Translators work for every school, like administrators.
        return DB::table('schools')->when(! auth()->user()->admin && ! auth()->user()->isTranslator(), fn ($q) => $q->whereIn('id', DB::table('memberships')->select('school_id')->where('user_id', auth()->id())));
    }

    public function report(Request $request, string $type): StreamedResponse
    {
        if ($type === 'usage') {
            $data = $request->validate([
                'month' => ['required', 'date_format:Y-m'],
                'external' => 'sometimes|required|integer|min:0|max:2147483647',
                'duplicates' => 'sometimes|required|integer|min:0|max:'.max(0, $request->integer('external')),
            ]);
            $period = $data['month'];
            $external = isset($data['external']) ? (int) $data['external'] : null;
            $rows = Maintenance::report($period, $external, $external === null ? null : (int) ($data['duplicates'] ?? 0));
        } else {
            $period = today()->toDateString();
            $rows = Maintenance::inventory(false);
        }

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, "$type-$period.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function dashboard()
    {
        $admin = auth()->user()->admin;
        $queue = $admin && ! request()->boolean('all');
        $schools = $this->schools()->orderBy('city')->get();
        $filters = request()->validate([
            'q' => 'nullable|string|max:150',
            'kind' => 'nullable|in:'.implode(',', array_keys(self::TYPES)),
            'state' => 'nullable|in:'.implode(',', array_keys(self::STATES)),
            'school' => 'nullable|integer|in:'.$schools->pluck('id')->join(','),
            'locale' => ['nullable', Rule::in(Language::enabled())],
        ]);
        $posts = DB::table('posts as p')->join('revisions as r', 'r.id', '=', 'p.latest')->join('users as u', 'u.id', '=', 'p.user_id')->join('schools as s', 's.id', '=', 'p.school_id')->select('p.*', 'r.title', 'r.state', 'u.name', 's.city')
            ->when(! $admin, fn ($q) => $q->where(fn ($own) => $own->where('p.user_id', auth()->id())->orWhere('p.locale', '!=', 'en'))->whereIn('p.school_id', $this->schools()->select('id')))
            ->when($admin, fn ($q) => $q->where(fn ($visible) => $visible->where('r.state', '!=', 'draft')->orWhereIn('r.user_id', DB::table('users')->select('id')->where('admin', true))))
            ->when($queue, fn ($q) => $q->where('r.state', 'pending')->orderBy('r.id'), fn ($q) => $q->orderByDesc('r.id'))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('r.title', 'like', "%$term%"))
            ->when($filters['kind'] ?? null, fn ($q, $kind) => $q->where('p.kind', $kind))
            ->when(! $queue ? ($filters['state'] ?? null) : null, fn ($q, $state) => $q->where('r.state', $state))
            ->when($filters['school'] ?? null, fn ($q, $school) => $q->where('p.school_id', $school))
            ->when($filters['locale'] ?? null, fn ($q, $locale) => $q->where('p.locale', $locale))
            ->paginate(15)->withQueryString();
        $filtered = collect($filters)->except($queue ? ['state'] : [])->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();

        return view('dashboard', compact('posts', 'queue', 'admin', 'schools', 'filtered'));
    }

    /** Teachers edit their own posts; any teacher of the school edits its translations or reads a source to translate. */
    private function getPost(int $id, bool $lock = false, bool $translating = false)
    {
        $p = DB::table('posts')->when($lock, fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($p, 404);
        abort_unless(auth()->user()->admin || ((($p->user_id === auth()->id() && ! auth()->user()->isTranslator()) || $p->locale !== 'en' || $translating) && $this->schools()->where('id', $p->school_id)->exists()), 403);
        $rev = DB::table('revisions')->find($p->latest);
        abort_if(auth()->user()->admin && $rev->state === 'draft' && ! DB::table('users')->where('admin', true)->where('id', $rev->user_id)->exists(), 403);

        return [$p, $rev];
    }

    public function activities(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:150']);
        // Related activities are a shared setting, so they point at the English version of each activity.
        $q = $this->published()->where('p.kind', 'activities')->where('p.locale', 'en');
        foreach (preg_split('/\s+/', trim((string) $r->input('q'))) as $word) {
            $term = "%$word%";
            $q->where(fn ($query) => $query->where('r.title', 'like', $term)->orWhere('s.city', 'like', $term)->orWhere('c.name', 'like', $term)->orWhere('r.content->topic', 'like', $term));
        }
        $result = $q->orderByDesc('p.id')->paginate(5);

        return response()->json(['items' => collect($result->items())->map(fn ($i) => ['id' => $i->id, 'title' => $i->title, 'country' => $i->country, 'topic' => json_decode($i->content)->topic ?? '']), 'pages' => $result->lastPage(), 'total' => $result->total()]);
    }

    private function related($ids)
    {
        $items = $this->published()->where('p.kind', 'activities')->where('p.locale', 'en')->whereIn('p.id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $items->get($id))->filter()->values();
    }

    public function create()
    {
        abort_if(auth()->user()->isTranslator() && ! request()->has('translate'), 403);
        $source = request()->has('translate') ? $this->translationSource(request()) : null;

        return $this->form(null, null, $source);
    }

    public function edit(int $id)
    {
        [$p,$rev] = $this->getPost($id);
        abort_if(! auth()->user()->admin && $rev->state === 'pending', 403);

        return $this->form($p, $rev);
    }

    /** Other language versions of a post, keyed by language code. */
    private function counterparts(object $post)
    {
        if (! $post->translation_group) {
            return collect();
        }

        return DB::table('posts as p')->join('revisions as r', 'r.id', '=', 'p.latest')
            ->where('p.translation_group', $post->translation_group)->where('p.id', '!=', $post->id)
            ->get(['p.id', 'p.locale', 'p.live', 'p.user_id', 'r.state'])->keyBy('locale');
    }

    private function translationSource(Request $request, bool $lock = false): object
    {
        abort_unless(Language::many(), 404);
        $request->validate(['translate' => 'required|integer|min:1', 'lang' => ['required', Rule::in(Language::translations())]]);
        [$source] = $this->getPost($request->integer('translate'), $lock, true);
        abort_if($source->locale === $request->input('lang') || $this->counterparts($source)->has($request->input('lang')), 409, __('This translation already exists. Open it from the workspace.'));

        return $source;
    }

    /** The English version a post follows, with its latest saved revision; an English post returns itself. */
    private function english(object $post): ?object
    {
        if ($post->locale !== 'en' && ! $post->translation_group) {
            return null;
        }

        return DB::table('posts as p')->join('revisions as r', 'r.id', '=', 'p.latest')->where('p.locale', 'en')
            ->when($post->translation_group, fn ($q, $group) => $q->where('p.translation_group', $group), fn ($q) => $q->where('p.id', $post->id))
            ->first(['p.id', 'p.live', 'r.id as revision', 'r.title', 'r.content']);
    }

    /**
     * Lays translated texts into the English block order.
     *
     * @param  list<array{type: string, text: string}>  $english
     * @param  list<string>  $texts
     * @return array{0: list<array{type: string, text: string}>, 1: list<string>} the blocks, and texts that found no place
     */
    private static function skeleton(array $english, array $texts): array
    {
        $blocks = [];
        foreach ($english as $block) {
            $blocks[] = in_array($block['type'], self::TEXT_BLOCKS, true) ? ['type' => $block['type'], 'text' => array_shift($texts) ?? ''] : $block;
        }

        return [$blocks, $texts];
    }

    /**
     * A translation may use its own file, video or link where English has one, in the same place.
     *
     * @param  list<array{type: string, text: string}>  $blocks  the English layout with translated texts
     * @param  array<int, array{type?: string, text?: string}>  $own  the translation's blocks
     * @return list<array{type: string, text: string}>
     */
    private function swaps(array $blocks, array $own): array
    {
        $own = array_values($own);
        if (count($own) !== count($blocks)) {
            return $blocks;
        }
        $ids = collect([...$blocks, ...$own])->where('type', 'media')->pluck('text')->filter(fn ($id) => ctype_digit((string) $id));
        $kinds = DB::table('media')->whereIn('id', $ids)->pluck('kind', 'id');
        $family = fn ($id) => match ($kinds[$id] ?? null) {
            'file' => 'file',
            'video', 'youtube' => 'video',
            default => null,
        };
        foreach ($blocks as $index => $block) {
            $mine = $own[$index];
            if (($mine['type'] ?? null) !== $block['type'] || ! is_string($mine['text'] ?? null)) {
                continue;
            }
            if ($block['type'] === 'link' || ($block['type'] === 'media' && $family($block['text']) && $family($block['text']) === $family($mine['text']))) {
                $blocks[$index]['text'] = $mine['text'];
            }
        }

        return $blocks;
    }

    /** @param  array<int, array{type?: string, text?: string}>  $blocks */
    private static function texts(array $blocks): array
    {
        return collect($blocks)->filter(fn ($block) => in_array($block['type'] ?? '', self::TEXT_BLOCKS, true))->pluck('text')->values()->all();
    }

    /**
     * English texts that changed since the revision a translation followed, keyed by block index, title, materials or adapt.
     * shortcut: text blocks are compared by position, so an inserted block marks the ones after it; compare by content if that confuses translators.
     *
     * @return array<int|string, array{0: string, 1: ?string}> label and the earlier English text
     */
    private function changes(array $reference, ?int $basis): array
    {
        $old = $basis ? DB::table('revisions')->find($basis) : null;
        if (! $old) {
            return [];
        }
        $before = ['title' => $old->title] + json_decode($old->content, true);
        $earlier = self::texts($before['blocks'] ?? []);
        $changes = [];
        $slot = 0;
        foreach ($reference['blocks'] as $index => $block) {
            if (in_array($block['type'], self::TEXT_BLOCKS, true)) {
                $was = $earlier[$slot++] ?? null;
                if ($was !== $block['text']) {
                    $changes[$index] = $was === null ? [__('New'), null] : [__('Changed'), $was];
                }
            }
        }
        foreach (['title', 'materials', 'adapt'] as $field) {
            if (($before[$field] ?? '') !== ($reference[$field] ?? '')) {
                $changes[$field] = [__('Changed'), $before[$field] ?? ''];
            }
        }

        return $changes;
    }

    /** The "To translate" list: published English posts missing a published translation or with an older one. */
    public function toTranslate(Request $r)
    {
        abort_unless(Language::many(), 404);
        $language = $r->validate(['lang' => ['nullable', Rule::in(Language::translations())]])['lang'] ?? null;
        $codes = $language ? [$language] : Language::translations();
        // shortcut: builds the whole list in PHP; move the checks to SQL if there are thousands of posts.
        $english = $this->published()->where('p.locale', 'en')->whereIn('p.school_id', $this->schools()->select('id'))->orderByDesc('p.id')->get();
        $versions = DB::table('posts as p')->join('revisions as r', 'r.id', '=', 'p.latest')->leftJoin('revisions as l', 'l.id', '=', 'p.live')
            ->whereIn('p.translation_group', $english->pluck('translation_group')->filter())->where('p.locale', '!=', 'en')
            ->get(['p.id', 'p.translation_group', 'p.locale', 'p.live', 'r.state', 'l.content'])->groupBy('translation_group');
        $bases = DB::table('revisions')->whereIn('id', $versions->flatten(1)->map(fn ($v) => json_decode($v->content ?? '{}')->basis ?? null)->filter())->get(['id', 'title', 'content'])->keyBy('id');
        $admin = auth()->user()->admin;
        $rows = [];
        foreach ($english as $post) {
            $mine = $versions->get($post->translation_group, collect())->keyBy('locale');
            $missing = [];
            $stale = [];
            $mediaMissing = [];
            $source = json_decode($post->content, true);
            $hasMedia = MediaAccess::ids($source) || ! empty($source['media_texts']);
            foreach ($codes as $code) {
                $version = $mine->get($code);
                $open = $version ? '/portal/posts/'.$version->id.($version->state === 'pending' && ! $admin ? '/preview' : '') : "/portal/new?translate=$post->id&lang=$code";
                $openMedia = $open.($version?->state === 'pending' && ! $admin ? '' : '#mediaTexts');
                if (! $version?->live) {
                    $missing[$code] = $open;
                    if ($hasMedia) {
                        $mediaMissing[$code] = $openMedia;
                    }

                    continue;
                }
                $translation = json_decode($version->content, true);
                if (MediaText::missing($translation, $source)) {
                    $mediaMissing[$code] = $openMedia;
                }
                $basis = $bases->get($translation['basis'] ?? 0);
                if (! $basis || $basis->title !== $post->title || $basis->content !== $post->content) {
                    $stale[$code] = $open;
                }
            }
            if ($missing || $stale || $mediaMissing) {
                $rows[] = compact('post', 'missing', 'stale', 'mediaMissing');
            }
        }

        return view('to-translate', compact('rows', 'language'));
    }

    private static function badge(object $post, string $state): string
    {
        return $state === 'pending' ? __('In review') : ($post->live ? __('Published') : __('Draft'));
    }

    private function form($p, $rev, ?object $source = null)
    {
        $data = $rev ? json_decode($rev->content, true) : [];
        $language = $source ? request('lang') : ($p->locale ?? 'en');

        $english = $language !== 'en' ? $this->english($source ?? $p) : null;
        $reference = null;
        $leftover = [];
        $changes = [];
        if ($english) {
            $reference = ['title' => $english->title] + json_decode($english->content, true);
            $own = old('blocks', $data['blocks'] ?? []);
            [$data['blocks'], $leftover] = self::skeleton($reference['blocks'], self::texts($own));
            $data['blocks'] = $this->swaps($data['blocks'], $own);
            foreach (self::SHARED as $field) {
                $data[$field] = $reference[$field] ?? null;
            }
            $changes = $this->changes($reference, $data['basis'] ?? null);
        }

        $attached = MediaAccess::ids(['cover' => old('cover', $data['cover'] ?? null), 'blocks' => $english ? $data['blocks'] : old('blocks', $data['blocks'] ?? [])]);
        $library = MediaText::library(array_unique([...$attached, ...MediaAccess::ids($reference ?? [])]), $this->schools()->select('id'));
        $mediaSource = MediaText::reference($reference ?? $data, $library);
        $mediaTexts = old('media_texts', $english ? ($data['media_texts'] ?? []) : $mediaSource);
        foreach ($data['media_fallback'] ?? [] as $id => $fields) {
            $mediaTexts[$id] ??= [];
        }
        foreach ($library as $item) {
            $item->translations = MediaText::translations($item);
            unset($item->original_text, $item->text_translations);
        }

        $tabs = [];
        $missing = [];
        if (Language::many()) {
            $group = $source ?? $p;
            $versions = $group ? $this->counterparts($group)->put($group->locale, DB::table('posts as p')->join('revisions as r', 'r.id', '=', 'p.latest')->where('p.id', $group->id)->first(['p.id', 'p.locale', 'p.live', 'p.user_id', 'r.state'])) : collect();
            $user = auth()->user();
            foreach (Language::enabled() as $code) {
                $other = $versions->get($code);
                if ($code === $language) {
                    $tabs[$code] = ['href' => null, 'state' => $p ? self::badge($p, $rev->state) : __('New')];
                } elseif ($other) {
                    // A version the user may not edit (another teacher's English, a post in review) opens as a preview.
                    $editable = $user->admin || ($other->state !== 'pending' && ($other->locale !== 'en' || ($other->user_id === $user->id && ! $user->isTranslator())));
                    $tabs[$code] = ['href' => '/portal/posts/'.$other->id.($editable ? '' : '/preview'), 'state' => self::badge($other, $other->state)];
                } elseif ($code !== 'en') {
                    // A new post gets its translation links after the first save (portal.js).
                    $missing[$code] = $group ? "/portal/new?translate=$group->id&lang=$code" : '#';
                }
            }
        }

        return view('editor', compact('source', 'language', 'tabs', 'missing', 'reference', 'leftover', 'changes', 'mediaSource', 'mediaTexts') + ['library' => $library, 'p' => $p, 'rev' => $rev, 'data' => $data, 'schools' => $this->schools()->get(), 'selected' => $this->related(old('related', $data['related'] ?? []))->map(fn ($item) => ['id' => $item->id, 'title' => $item->title])]);
    }

    public function preview(int $id)
    {
        // Anyone who may translate a post may read it.
        [$p,$rev] = $this->getPost($id, false, true);

        return $this->show($p, $rev, true);
    }

    private function show($p, $rev, $private)
    {
        $data = json_decode($rev->content, true);
        $related = $this->related($data['related'] ?? []);
        $history = $private ? DB::table('revisions')->join('users', 'users.id', '=', 'revisions.user_id')->where('post_id', $p->id)->when(auth()->user()->admin, fn ($q) => $q->where('state', '!=', 'draft'))->orderByDesc('revisions.id')->get(['revisions.*', 'users.name']) : [];

        $ids = MediaAccess::ids($data);
        $rows = DB::table('media')->where('school_id', $p->school_id)->whereIn('id', $ids)->get()->keyBy('id');
        $media = collect($ids)->map(fn ($id) => $rows->get($id))->filter()->keyBy('id');
        foreach ($media as $item) {
            foreach (MediaText::display($data, $p->locale, $item->id, $item) as $field => $value) {
                $item->$field = $value;
            }
        }
        $photos = $media->where('kind', 'image')->filter(fn ($m) => MediaAccess::available($m))->keys();

        return view('read', compact('media', 'photos', 'p', 'rev', 'data', 'private', 'related', 'history'));
    }

    public function store(Request $r)
    {
        return $this->save($r);
    }

    public function submit(Request $r, int $id)
    {
        return DB::transaction(function () use ($r, $id) {
            [$p,$rev] = $this->getPost($id, true);
            abort_unless($rev->state === 'draft' && $p->latest === $r->integer('version'), 409);
            $this->append($id, 'pending', $rev->title, $rev->content);

            return redirect('/portal')->with('status', __('Sent for review.'));
        });
    }

    public function save(Request $r, ?int $id = null)
    {
        return DB::transaction(function () use ($r, $id) {
            $admin = auth()->user()->admin;
            if ($id) {
                [$p,$rev] = $this->getPost($id, true);
                abort_unless($p->latest === $r->integer('version'), 409, __('Newer version available. Reload this post.'));
                abort_if(! $admin && $rev->state === 'pending', 403);
                $kind = $p->kind;
            } else {
                abort_if(auth()->user()->isTranslator() && ! $r->has('translate'), 403);
                $fields = $r->validate(['kind' => ['required', Rule::in(array_keys(self::TYPES))], 'school_id' => 'required|integer']);
                abort_unless($this->schools()->where('id', $fields['school_id'])->exists(), 403);
                if ($r->has('translate')) {
                    $source = $this->translationSource($r, true);
                    abort_unless($source->kind === $fields['kind'] && $source->school_id === (int) $fields['school_id'], 403);
                    $fields['locale'] = $r->input('lang');
                    $fields['translation_group'] = $source->translation_group ?? (string) Str::uuid();
                    if (! $source->translation_group) {
                        DB::table('posts')->where('id', $source->id)->update(['translation_group' => $fields['translation_group']]);
                    }
                }
                $kind = $fields['kind'];
                $id = DB::table('posts')->insertGetId($fields + ['user_id' => auth()->id(), 'slug' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now()]);
            }
            $post = DB::table('posts')->find($id);
            $english = $post->locale !== 'en' ? $this->english($post) : null;
            if ($english) {
                $base = json_decode($english->content, true);
                $texts = self::texts($r->array('blocks'));
                abort_if(count($texts) !== count(self::texts($base['blocks'])), 409, __('The English version changed. Reload to see its new layout.'));
                $r->merge(['blocks' => $this->swaps(self::skeleton($base['blocks'], $texts)[0], $r->array('blocks'))]);
                foreach (self::SHARED as $field) {
                    if (array_key_exists($field, $base)) {
                        $r->merge([$field => $base[$field]]);
                    } else {
                        unset($r[$field]);
                    }
                }
            }
            $rules = ['cover' => 'nullable|integer|min:1', 'title' => 'required|string|max:200', 'blocks' => 'required|array|list|max:150', 'blocks.*' => 'array:type,text', 'blocks.*.type' => 'required|in:paragraph,heading,list,link,media,gallery', 'blocks.*.text' => 'required|string|max:15000', 'intent' => ['required', Rule::in($admin ? ['preview'] : ['draft', 'preview', 'submit'])]];
            foreach ($r->array('blocks') as $k => $b) {
                if (in_array($b['type'] ?? '', ['media', 'gallery'], true)) {
                    $rules["blocks.$k.text"] = ['required', 'string', $b['type'] === 'media' ? 'regex:/^\A[1-9]\d{0,15}\z/' : 'regex:/^\A[1-9]\d{0,15}(?:,[1-9]\d{0,15}){0,29}\z/'];
                }
                if (($b['type'] ?? '') === 'link') {
                    $rules["blocks.$k.text"] = 'required|url:http,https|max:2048';
                }
            }
            $rules += match ($kind) {
                'activities' => ['age' => ['nullable', Rule::in(self::AGES)], 'topic' => ['required', Rule::in(self::TOPICS)], 'duration' => 'required|integer|min:1|max:1440', 'materials' => 'nullable|string|max:3000', 'adapt' => 'nullable|string|max:3000'],
                'news' => ['related' => 'sometimes|array|max:100', 'related.*' => 'integer|distinct|min:1'],
                'course','guidebook' => ['position' => 'required|integer|min:1'],
                'padlet' => ['board' => 'required|in:1,2', 'url' => ['required', 'url:https', 'regex:~^https://(?:[a-z0-9-]+\.)*padlet\.com/~i']]
            };
            $d = $r->validate($rules + [
                'media_texts' => 'sometimes|array|max:300',
                'media_texts.*' => 'array:description,transcript',
                'media_texts.*.description' => 'nullable|string|max:500',
                'media_texts.*.transcript' => 'nullable|string|max:10000',
            ]);
            // Explicit per-block rules are validated before wildcard rules.
            ksort($d['blocks'], SORT_NUMERIC);
            if (count($d['related'] ?? []) !== $this->related($d['related'] ?? [])->count()) {
                throw ValidationException::withMessages(['related' => __('Select published activities only.')]);
            }
            $state = $admin || $d['intent'] === 'submit' ? 'pending' : 'draft';
            $title = $d['title'];
            unset($d['title'],$d['intent']);
            if ($english) {
                // The English revision this translation follows; a newer English version marks it for update.
                $d['basis'] = $english->revision;
            }
            $d = MediaText::snapshot($d, $post->school_id, $base ?? null, isset($rev) ? json_decode($rev->content, true) : [], $post->locale);
            $version = $this->append($id, $state, $title, json_encode($d, JSON_THROW_ON_ERROR));
            if ($r->expectsJson()) {
                return response()->json(compact('version', 'id'));
            }

            return redirect($r->intent === 'preview' ? "/portal/posts/$id/preview" : '/portal')->with('status', __($state === 'draft' ? 'Draft saved.' : 'Saved for review.'));
        });
    }

    public function destroy(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            [$post,$rev] = $this->getPost($id, true);
            abort_unless(! $post->live && $rev->state === 'draft' && $post->latest === $request->integer('version'), 409, __('Move this post to draft and reload before deleting.'));
            DB::table('revisions')->where('post_id', $id)->delete();
            DB::table('posts')->where('id', $id)->delete();

            return redirect(auth()->user()->admin ? '/portal?all=1' : '/portal')->with('status', __('Draft deleted.'));
        });
    }

    public function draft(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            [$post,$rev] = $this->getPost($id, true);
            abort_unless($post->latest === $request->integer('version') && ($post->live || $rev->state !== 'draft'), 409);
            $this->toDraft($post, $rev);

            return redirect(auth()->user()->admin ? '/portal?all=1' : '/portal')->with('status', __('Moved to draft. The post is no longer public.'));
        });
    }

    private function toDraft($post, $rev)
    {
        // Keep even revoked attachments editable when taking a post offline.
        $this->append($post->id, 'draft', $rev->title, $rev->content, $rev->feedback, true);
        DB::table('posts')->where('id', $post->id)->update(['live' => null]);
    }

    private function append($id, $state, $title, $content, $feedback = null, bool $copy = false)
    {
        $payload = json_decode($content, true);
        $ids = $copy || in_array($state, ['withdrawn', 'returned']) ? MediaAccess::ids($payload) : MediaAccess::check($payload, DB::table('posts')->where('id', $id)->value('school_id'), $state !== 'draft');
        $latest = DB::table('revisions')->insertGetId(compact('state', 'title', 'content', 'feedback') + ['post_id' => $id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        if ($ids) {
            DB::table('revision_media')->insert(array_map(fn ($media) => ['revision_id' => $latest, 'media_id' => $media], $ids));
        }
        $update = ['latest' => $latest, 'updated_at' => now()];
        if ($state === 'published') {
            $update['live'] = $latest;
        }
        if ($state === 'withdrawn') {
            $update['live'] = null;
        }
        DB::table('posts')->where('id', $id)->update($update);

        return $latest;
    }

    public function withdraw(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $post = DB::table('posts')->lockForUpdate()->find($id);
            abort_unless($post && $post->live && $post->live === $request->integer('version'), 409);
            $live = DB::table('revisions')->find($post->live);
            if ($post->latest === $post->live) {
                $this->toDraft($post, $live);
            } else {
                $this->append($id, 'withdrawn', $live->title, $live->content);
            }
            // The author's unpublished work remains editable.
            if ($post->latest !== $post->live) {
                DB::table('posts')->where('id', $id)->update(['latest' => $post->latest]);
            }

            return redirect('/portal')->with('status', __('Publication removed.'));
        });
    }

    public function decide(Request $r, int $id)
    {
        $d = $r->validate(
            ['action' => 'required|in:published,returned,withdrawn', 'feedback' => 'required_if:action,returned|nullable|string|max:3000'],
            ['feedback.required_if' => __('Add feedback for the author before requesting changes.')],
        );

        return DB::transaction(function () use ($id, $r, $d) {
            [$p,$rev] = $this->getPost($id, true);
            abort_unless($p->latest === $r->integer('version'), 409, __('Another reviewer updated this post.'));
            $state = $d['action'];
            abort_unless($state === 'withdrawn' ? $p->live !== null : $rev->state === 'pending', 409);
            if ($state === 'withdrawn') {
                $this->toDraft($p, $rev);

                return redirect('/portal?all=1')->with('status', __('Moved to draft.'));
            }
            $source = $state === 'published' && $p->locale !== 'en' ? $this->english($p) : null;
            if ($source && ! $source->live) {
                return back()->with('status', __('Publish the English version first.'));
            }
            if ($state === 'published' && $p->kind === 'news') {
                $ids = json_decode($rev->content)->related ?? [];
                abort_if(count($ids) !== $this->related($ids)->count(), 409, __('A related activity is no longer available.'));
            }
            $this->append($id, $state, $rev->title, $rev->content, $d['feedback'] ?? null);
            DB::afterCommit(function () use ($id, $p, $state): void {
                $author = DB::table('users')->where('active', true)->find($p->user_id);
                if (! $author || (! $author->admin && ! $author->translator && ! DB::table('memberships')->where(['user_id' => $p->user_id, 'school_id' => $p->school_id])->exists())) {
                    return;
                }
                try {
                    // The author's language; the admin's own session language is restored afterwards.
                    Language::using($author->locale, function () use ($author, $state, $id): void {
                        $subject = __($state === 'published' ? 'Your post has been published' : 'Changes requested for your post');
                        Mail::raw(__(':subject. Sign in to the EmWeBe Partner Portal and open post #:id for details.', ['subject' => $subject, 'id' => $id]), function (Message $message) use ($author, $subject): void {
                            $message->to($author->email)->subject('EmWeBe · '.$subject);
                        });
                    });
                } catch (\Throwable $error) {
                    report($error);
                    session()->flash('status', __('Decision recorded. Email failed. Please contact the author through your school.'));
                }
            });

            return redirect('/portal')->with('status', __('Decision recorded.'));
        });
    }
}

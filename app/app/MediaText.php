<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class MediaText
{
    public static function video(string $kind): bool
    {
        return in_array($kind, ['video', 'youtube'], true);
    }

    public static function defaults(object $item): array
    {
        $fields = ['description' => $item->description];
        if (self::video($item->kind)) {
            $fields['transcript'] = $item->transcript;
        }

        return $fields;
    }

    private static function original(object $item): array
    {
        return $item->original_text ? json_decode($item->original_text, true) : self::defaults($item);
    }

    public static function links(array $data): array
    {
        $links = [];
        foreach ($data['blocks'] ?? [] as $block) {
            if ($block['type'] === 'link' && ($id = MediaUpload::youtubeId($block['text']))) {
                $links['yt_'.$id] = ['description' => null, 'transcript' => null];
            }
        }

        return $links;
    }

    public static function translations(object $item): array
    {
        return array_intersect_key(json_decode($item->text_translations ?? '{}', true), array_flip(Language::translations()));
    }

    public static function library(array $ids, $schools): Collection
    {
        return DB::table('media')->whereIn('school_id', $schools)->whereIn('id', $ids)->whereNotNull('kind')
            ->get(['id', 'name', 'kind', 'description', 'transcript', 'original_text', 'text_translations'])->keyBy('id');
    }

    /** English as saved with the post, including the original wording of older posts. */
    public static function reference(array $data, Collection $items): array
    {
        $texts = $data['media_texts'] ?? [];
        foreach (MediaAccess::ids($data) as $id) {
            if (isset($items[$id])) {
                $texts[$id] ??= self::original($items[$id]);
            }
        }

        return $texts;
    }

    /** Only attached IDs and recognised video links may contribute text to a revision. */
    public static function snapshot(array $data, int $school, ?array $english, array $previous, string $locale): array
    {
        $items = self::library(MediaAccess::ids($data), [$school]);
        $source = self::reference($english ?? $previous, $items);
        $fields = $items->map(fn ($item) => self::defaults($item))->all() + self::links($data);
        $submitted = $data['media_texts'] ?? [];
        unset($data['media_texts']);
        foreach ($fields as $id => $defaults) {
            $library = isset($items[$id]) ? (self::translations($items[$id])[$locale] ?? []) : [];
            $values = $submitted[$id] ?? $previous['media_texts'][$id] ?? (isset($previous['media_fallback'][$id]) ? [] : $library);
            foreach ($defaults as $field => $default) {
                $value = $values[$field] ?? null;
                if (filled($value)) {
                    $data['media_texts'][$id][$field] = $value;
                } elseif ($english !== null) {
                    // Capture the exact fallback that the reviewer sees, never a future edit.
                    $fallback = $source[$id][$field] ?? $default;
                    if (filled($fallback)) {
                        $data['media_fallback'][$id][$field] = $fallback;
                    }
                } elseif (filled($default)) {
                    $data['media_texts'][$id][$field] = $source[$id][$field] ?? $default;
                }
            }
        }

        return $data;
    }

    public static function missing(array $data, array $source): bool
    {
        if (! empty($data['media_fallback'])) {
            return true;
        }
        // Translations saved before the editor supported these fields.
        foreach (MediaAccess::ids($data) as $id) {
            if (! isset($data['media_texts'][$id]['description'])) {
                return true;
            }
        }
        // A later English revision may introduce a transcript for an existing video link.
        foreach (self::links($data) as $id => $fields) {
            if (array_diff_key($source['media_texts'][$id] ?? [], $data['media_texts'][$id] ?? [])) {
                return true;
            }
        }

        return false;
    }

    public static function display(array $data, string $locale, int|string $id, ?object $item = null): array
    {
        $own = $data['media_texts'][$id] ?? [];
        $fallback = $data['media_fallback'][$id] ?? ($item ? self::original($item) : []);

        return $own + $fallback + [
            'description' => null, 'transcript' => null,
            'descriptionLang' => isset($own['description']) ? $locale : 'en',
            'transcriptLang' => isset($own['transcript']) ? $locale : 'en',
        ];
    }
}

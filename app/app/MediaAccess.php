<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MediaAccess
{
    public static function available($row): bool
    {
        if (! $row || $row->revoked_at) {
            return false;
        }

        return ! Settings::permissions() || ($row->permission && $row->expires >= today()->toDateString());
    }

    // Use the same eligibility test for the catalogue, direct links and byte-range requests.
    public static function visible($query)
    {
        return $query->whereIn('p.locale', config('app.turkish') ? ['en', 'tr'] : ['en'])->whereNotExists(function ($q) {
            $q->selectRaw('1')->from('revision_media as rm')->join('media as m', 'm.id', '=', 'rm.media_id')
                ->whereColumn('rm.revision_id', 'p.live')
                ->where(fn ($bad) => Settings::permissions() ? $bad->whereNotNull('m.revoked_at')->orWhereNull('m.permission')->orWhere('m.permission', '')->orWhereNull('m.expires')->orWhere('m.expires', '<', today()->toDateString()) : $bad->whereNotNull('m.revoked_at'));
        });
    }

    public static function ids(array $data): array
    {
        $ids = [];
        if (! empty($data['cover'])) {
            $ids[] = (int) $data['cover'];
        }
        foreach ((array) ($data['blocks'] ?? []) as $block) {
            if (is_string($block['text'] ?? null) && in_array($block['type'] ?? null, ['media', 'gallery'], true)) {
                array_push($ids, ...array_map('intval', explode(',', $block['text'])));
            }
        }

        return array_values(array_unique($ids));
    }

    public static function check(array $data, int $school, bool $publishing): array
    {
        $ids = self::ids($data);
        if (! $ids) {
            return [];
        }
        if (count($ids) > 150) {
            throw ValidationException::withMessages(['media' => 'Use up to 150 attachments per post.']);
        }
        $rows = DB::table('media')->where('school_id', $school)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $error = fn ($message) => throw ValidationException::withMessages(['media' => $message]);
        if ($rows->count() !== count($ids)) {
            $error('Select files from this school only.');
        }
        foreach ($rows as $row) {
            if (! $row->kind || $row->revoked_at) {
                $error('Remove unavailable media before saving.');
            }
            if ($publishing && ! self::available($row)) {
                $error('Publication requires valid permission for every attachment.');
            }
        }
        if (! empty($data['cover']) && $rows[$data['cover']]->kind !== 'image') {
            $error('Choose a photo for the cover.');
        }
        foreach ($data['blocks'] as $b) {
            if ($b['type'] === 'gallery') {
                foreach (explode(',', $b['text']) as $id) {
                    if ($rows[$id]->kind !== 'image') {
                        $error('Photo galleries can only contain photos.');
                    }
                }
            }
        }

        return $ids;
    }
}

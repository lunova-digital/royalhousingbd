<?php

namespace Modules\Content\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Content\Models\Notice;
use Modules\Content\Models\TickerItem;
use Modules\Content\Models\Video;
use Modules\Media\Services\ImageStore;
use Modules\Site\Support\YouTube;

/** The homepage's admin-managed lists: ticker and videos. Each save replaces the whole list, in order. */
class ContentController
{
    public function ticker(): JsonResponse
    {
        return response()->json(['items' => TickerItem::query()->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function saveTicker(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array'],
            'items.*.text' => ['required', 'string', 'max:300'],
            'items.*.link' => ['nullable', 'string', 'max:255'],
            'items.*.active' => ['boolean'],
            'items.*.popup' => ['boolean'],
            'items.*.image' => ['nullable', 'string', 'max:255'],
            'items.*.title' => ['nullable', 'string', 'max:120'],
            'items.*.details' => ['nullable', 'string', 'max:1000'],
            'items.*.button_text' => ['nullable', 'string', 'max:60'],
        ], ['items.*.text.required' => 'Every announcement needs its short text (the line shown in the top bar).']);

        $before = TickerItem::query()->pluck('image')->filter()->all();
        $popupTaken = false;
        DB::transaction(function () use ($data, &$popupTaken) {
            TickerItem::query()->delete();
            foreach ($data['items'] as $i => $item) {
                // Only one offer pops up: the first one switched on.
                $popup = ! $popupTaken && ! empty($item['popup']);
                $popupTaken = $popupTaken || $popup;
                $image = trim((string) ($item['image'] ?? ''));
                TickerItem::query()->create([
                    'text' => trim($item['text']),
                    'link' => trim((string) ($item['link'] ?? '')),
                    'active' => (bool) ($item['active'] ?? true),
                    'popup' => $popup,
                    // Only images that were uploaded through the admin (uploads/…) are accepted
                    'image' => str_starts_with($image, 'uploads/') && ! str_contains($image, '..') ? $image : '',
                    'title' => trim((string) ($item['title'] ?? '')),
                    'details' => trim((string) ($item['details'] ?? '')),
                    'button_text' => trim((string) ($item['button_text'] ?? '')),
                    'sort_order' => $i,
                ]);
            }
        });
        // Images no longer used by any announcement are removed from disk.
        ImageStore::delete(...array_diff($before, TickerItem::query()->pluck('image')->filter()->all()));

        return $this->ticker();
    }

    public function notices(): JsonResponse
    {
        return response()->json(['items' => Notice::query()->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->get(['id', 'title', 'body', 'link', 'published', 'published_at'])]);
    }

    /** Each save keeps the rows that have an id (so a notice keeps its publish time) and adds, updates and removes the rest. */
    public function saveNotices(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.body' => ['nullable', 'string', 'max:500'],
            'items.*.link' => ['nullable', 'string', 'max:255'],
            'items.*.published' => ['boolean'],
        ], ['items.*.title.required' => 'Every notification needs a title.']);

        DB::transaction(function () use ($data) {
            $existing = Notice::query()->get()->keyBy('id');
            $keep = [];
            foreach ($data['items'] as $item) {
                $notice = isset($item['id']) ? $existing->get($item['id']) : null;
                $published = (bool) ($item['published'] ?? true);
                $attributes = [
                    'title' => trim($item['title']),
                    'body' => trim((string) ($item['body'] ?? '')),
                    'link' => trim((string) ($item['link'] ?? '')),
                    'published' => $published,
                ];
                // Only (re)publishing counts as news: it raises every visitor's red number once.
                if ($published && (! $notice || ! $notice->published || ! $notice->published_at)) {
                    $attributes['published_at'] = now();
                }
                $notice ? $notice->update($attributes) : $notice = Notice::query()->create($attributes);
                $keep[] = $notice->id;
            }
            Notice::query()->whereNotIn('id', $keep)->delete();
        });

        return $this->notices();
    }

    public function videos(): JsonResponse
    {
        return response()->json(['items' => Video::query()->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function saveVideos(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array'],
            'items.*.title' => ['nullable', 'string', 'max:200'],
            'items.*.url' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (YouTube::id($value) === null) {
                    $fail('Every video needs a YouTube link.');
                }
            }],
        ]);

        DB::transaction(function () use ($data) {
            Video::query()->delete();
            foreach ($data['items'] as $i => $item) {
                Video::query()->create([
                    'title' => trim((string) ($item['title'] ?? '')),
                    'url' => trim($item['url']),
                    'sort_order' => $i,
                ]);
            }
        });

        return $this->videos();
    }
}

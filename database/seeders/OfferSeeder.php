<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Modules\Content\Models\TickerItem;

/**
 * The starter offer pop-up: turns the demo's first announcement into the first-visit offer, with the 16:9
 * picture from database/seeders/assets/offer/offer-default.webp when that file exists. Runs once: it does
 * nothing when an offer pop-up is already set up, or when the client has changed the first announcement.
 */
class OfferSeeder extends Seeder
{
    private const IMAGE = __DIR__.'/assets/offer/offer-default.webp';

    public function run(): void
    {
        if (TickerItem::query()->where('popup', true)->exists()) {
            return;
        }
        $item = TickerItem::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->first();
        if (! $item || ! str_starts_with($item->getRawOriginal('text'), 'New plots released in Block C')) {
            return;
        }

        $image = '';
        if (is_file(self::IMAGE)) {
            $image = 'uploads/site/seed/offer-default.webp';
            Storage::disk('public')->put($image, file_get_contents(self::IMAGE));
        }

        $item->update([
            'popup' => true,
            'image' => $image,
            'title' => 'New plots released in Block C',
            'details' => "Book your site visit this week and reserve your plot with a 20% down payment.\nOur team will walk you through the layout, documents and payment plan.",
            'button_text' => 'See available plots',
        ]);
    }
}

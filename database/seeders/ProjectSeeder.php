<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Modules\Listing\Models\Listing;
use Modules\Listing\Services\ListingService;
use Modules\Masterplan\Models\Masterplan;
use Modules\Masterplan\Services\MasterplanService;

/**
 * The Dhaka Icon City project: its whole plot map on one canvas (327 plots,
 * traced from the project plan) and its brochure on the plot listing.
 *
 * Idempotent and safe on a live site: it acts only while the old four-part demo
 * maps are still there, or while there is no map at all. Once the client owns
 * the maps (renamed, replaced, deleted) it leaves them alone.
 */
class ProjectSeeder extends Seeder
{
    public const NAME = 'Dhaka Icon City';

    /** The four demo quadrants this map replaces. */
    private const DEMO_PREFIX = 'Royal City Phase 1';

    public function run(MasterplanService $masterplans, ListingService $listings): void
    {
        $demo = Masterplan::query()->where('name', 'like', self::DEMO_PREFIX.'%')->get();
        if ($demo->isEmpty() && Masterplan::query()->exists()) {
            return;
        }

        $svg = file_get_contents(__DIR__.'/assets/layouts/dhaka-icon-city.svg');
        $map = $masterplans->create([
            'name' => self::NAME,
            'description' => 'The whole project on one map: tap a plot for its size and availability. Sample prices and availability, to be replaced in the admin.',
            'published' => true,
        ], $svg);

        // Each plot group carries its size class (5K / 10K katha) from the plan; the rest is sample data.
        preg_match_all('/<g class="plan-plot" data-size="(\d+)K"/', $svg, $sizes);
        $plots = [];
        foreach ($map->layout_keys as $i => $key) {
            $plots[] = [
                'svg_key' => $key,
                'number' => (string) ($i + 1),
                'size' => ($sizes[1][$i] ?? '5').' katha',
                'price' => '',
                'position' => '',
                'status' => ['available', 'available', 'booked', 'available', 'sold'][$i % 5],
            ];
        }
        $masterplans->savePlots($map, $plots);

        // The plot listing is a development on this map; it also carries the brochure.
        $plot = Listing::query()->where('type', 'plot')->orderBy('id')->first();
        if ($plot) {
            $plot->update(['masterplan_id' => $map->id]);
            if (! $plot->hasBrochure()) {
                $listings->setBrochure($plot, new UploadedFile(
                    __DIR__.'/assets/brochures/dhaka-icon-city-brochure.pdf',
                    'dhaka-icon-city-brochure.pdf',
                    'application/pdf',
                    null,
                    true,
                ));
            }
        }

        foreach ($demo as $old) {
            $masterplans->delete($old);
        }
    }
}

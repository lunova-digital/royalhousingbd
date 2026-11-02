<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Modules\Listing\Models\Listing;
use Modules\Listing\Services\ListingService;
use Modules\Masterplan\Models\Masterplan;
use Modules\Masterplan\Services\MasterplanService;
use Modules\Settings\Settings;

/**
 * The Dhaka Icon City project: its whole plot map on one canvas (353 plots, each its own exact shape with the
 * number and size printed on the plan) and its brochure on the plot listing.
 *
 * Idempotent and safe on a live site: it acts while the old four-part demo maps are still there, while there is no
 * map at all, and once to upgrade the first version of this map (project_map_version). After that the client owns
 * the maps (renamed, replaced, deleted) and it leaves them alone.
 */
class ProjectSeeder extends Seeder
{
    public const NAME = 'Dhaka Icon City';

    /** The four demo quadrants this map replaces. */
    private const DEMO_PREFIX = 'Royal City Phase 1';

    /** Bumped when the drawing or its plot data changes, so a live site is upgraded once. */
    private const VERSION = '2';

    public function run(MasterplanService $masterplans, ListingService $listings): void
    {
        $demo = Masterplan::query()->where('name', 'like', self::DEMO_PREFIX.'%')->get();
        $existing = Masterplan::query()->where('name', self::NAME)->first();
        $upgrade = $existing && (Settings::all()['project_map_version'] ?? '') !== self::VERSION;
        if ($demo->isEmpty() && ! $upgrade && Masterplan::query()->exists()) {
            return;
        }

        $svg = file_get_contents(__DIR__.'/assets/layouts/dhaka-icon-city.svg');
        if ($upgrade) {
            // The first version of this map merged some plots and was rotated; replace its drawing and plot rows once.
            $map = $masterplans->setLayout($existing, $svg);
            $masterplans->savePlots($map, $this->rows($map->layout_keys));
        } else {
            $map = $masterplans->create([
                'name' => self::NAME,
                'description' => 'The whole project on one map: tap a plot for its size and availability. Sample prices and availability, to be replaced in the admin.',
                'published' => true,
            ], $svg);
            $masterplans->savePlots($map, $this->rows($map->layout_keys));
        }
        Settings::save(['project_map_version' => self::VERSION]);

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

    /**
     * One row per plot of the drawing: the number and size printed on the plan, its block (a run of neighbouring
     * plots), and sample availability. Prices are left for the client to set.
     *
     * @param  list<string>  $keys
     * @return list<array<string, string>>
     */
    private function rows(array $keys): array
    {
        $meta = json_decode((string) file_get_contents(__DIR__.'/assets/layouts/dhaka-icon-city.plots.json'), true) ?: [];
        $rows = [];
        foreach ($keys as $i => $key) {
            $m = $meta[$i] ?? ['number' => (string) ($i + 1), 'size' => '', 'block' => 0];
            $rows[] = [
                'svg_key' => $key,
                'number' => (string) $m['number'],
                'size' => (string) $m['size'],
                'price' => '',
                'position' => $m['block'] ? 'Block '.$m['block'] : '',
                'status' => ['available', 'available', 'booked', 'available', 'sold'][$i % 5],
            ];
        }

        return $rows;
    }
}

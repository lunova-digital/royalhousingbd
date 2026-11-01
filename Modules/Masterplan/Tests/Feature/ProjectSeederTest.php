<?php

namespace Modules\Masterplan\Tests\Feature;

use Database\Seeders\DemoSeeder;
use Database\Seeders\ProjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Listing\Models\Listing;
use Modules\Masterplan\Models\Masterplan;
use Modules\Masterplan\Services\MasterplanService;
use Tests\TestCase;

class ProjectSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_has_the_whole_project_on_one_map_and_its_brochure_on_the_plot_listing(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);

        $map = Masterplan::query()->sole();
        $this->assertSame('Dhaka Icon City', $map->name);
        $this->assertCount(327, $map->layout_keys);
        $this->assertSame(327, $map->plots()->count());
        $this->assertSame(['5 katha', '10 katha'], $map->plots()->distinct()->orderBy('size')->pluck('size')->sortBy(fn ($s) => (int) $s)->values()->all());
        Storage::disk('public')->assertExists($map->image_path);

        $plot = Listing::query()->where('type', 'plot')->sole();
        $this->assertSame($map->id, $plot->masterplan_id);
        $this->assertTrue($plot->hasBrochure());
        Storage::disk('public')->assertExists($plot->brochure_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('public')->get($plot->brochure_path));

        // The brochure follows the map: on its cards (/map and the homepage) and in a band on the homepage before the closing CTA
        $url = '/storage/'.$plot->brochure_path;
        $this->get('/map')->assertOk()->assertSee('Download brochure')->assertSee('href="'.$url.'"', false)->assertSee('download="corner-plot-block-c-brochure.pdf"', false);
        $home = $this->get('/')->assertOk()->assertSee('Take the brochure with you')->assertSee('href="'.$url.'"', false);
        $this->assertSame(2, substr_count($home->getContent(), 'href="'.$url.'"'));   // the map card and the band
        $this->get('/map/dhaka-icon-city')->assertOk()->assertSee('Dhaka Icon City');
        $this->get("/{$plot->type}/{$plot->slug}")->assertOk()->assertSee('Download brochure');
    }

    public function test_a_live_site_swaps_its_four_demo_maps_once_and_then_leaves_the_maps_alone(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);

        // What production had before: four demo quadrants, the plot listing on the first
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><g class="plan-plot"><rect width="5" height="5"/></g></svg>';
        $service = app(MasterplanService::class);
        Masterplan::query()->delete();
        $first = null;
        foreach (['North West', 'North East', 'South West', 'South East'] as $corner) {
            $first ??= $service->create(['name' => "Royal City Phase 1 — {$corner}", 'description' => '', 'published' => true], $svg);
        }
        $listing = Listing::query()->where('type', 'plot')->sole();
        $listing->update(['masterplan_id' => $first->id, 'brochure_path' => '', 'brochure_size' => 0]);

        $this->seed(ProjectSeeder::class);

        $this->assertSame(['Dhaka Icon City'], Masterplan::query()->pluck('name')->all());
        $this->assertSame(Masterplan::query()->value('id'), $listing->refresh()->masterplan_id);
        $this->assertTrue($listing->hasBrochure());

        // A second deploy changes nothing: the client may rename or replace the map
        Masterplan::query()->update(['name' => 'Phase 1']);
        $this->seed(ProjectSeeder::class);
        $this->assertSame(['Phase 1'], Masterplan::query()->pluck('name')->all());
    }
}

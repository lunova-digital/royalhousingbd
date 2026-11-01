<?php

namespace Modules\Home\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Modules\Content\Models\Video;
use Modules\Listing\Models\Listing;
use Modules\Listing\Models\ListingType;
use Modules\Listing\Services\ListingService;
use Modules\Masterplan\Models\Masterplan;
use Modules\Service\Models\Service;
use Modules\Site\Site;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The homepage (FR-HOME-*), About/Contact (FR-COMM-002), sitemap.xml and robots.txt. */
class HomeController
{
    public function __construct(private ListingService $listings) {}

    public function index(): View
    {
        return view('home::index', Site::page(['nav' => 'home'], [
            'featured' => $this->listings->featured(),
            'latest' => Listing::query()->with('images')->published()->orderByDesc('id')->limit(8)->get()->all(),
            'videos' => Video::query()->orderBy('sort_order')->orderBy('id')->get(),
            'maps' => Masterplan::query()->with('plots:id,masterplan_id,status')->published()->orderBy('id')->get(),
        ]));
    }

    public function about(): View
    {
        $settings = Site::settings();

        return view('home::about', Site::page([
            'title' => __('home::about.title'),
            'description' => $settings['about_title'],
            'nav' => 'about',
        ], [
            'stats' => Site::list('about_stats'),
            'team' => Site::showTeam() ? Site::list('team_members') : [],
            'partners' => Site::list('partners'),
        ]));
    }

    /** Every photo on the site, grouped by listing type and masterplans, for the gallery grid. */
    public function gallery(): View
    {
        $photos = [];
        foreach (Listing::query()->with('images')->published()->orderByDesc('id')->get() as $listing) {
            foreach ($listing->images as $image) {
                $photos[] = ['src' => $image->path, 'thumb' => $image->thumb_path ?: $image->path, 'category' => $listing->type, 'caption' => $listing->title, 'location' => $listing->location, 'href' => $listing->url()];
            }
        }
        foreach (Masterplan::query()->published()->orderByDesc('id')->get() as $masterplan) {
            if ($masterplan->image_path) {
                $photos[] = ['src' => $masterplan->image_path, 'thumb' => $masterplan->image_path, 'category' => 'masterplan', 'caption' => $masterplan->name, 'location' => __('home::gallery.masterplan'), 'href' => $masterplan->url()];
            }
        }

        return view('home::gallery', Site::page([
            'title' => __('site::common.gallery'),
            'description' => __('home::gallery.description'),
            'nav' => 'gallery',
        ], ['photos' => $photos, 'listingTypes' => ListingType::registry()->values()]));
    }

    public function privacy(): View
    {
        return view('home::legal', Site::page(['title' => __('home::legal.privacy_title')], ['page' => 'privacy', 'heading' => __('home::legal.privacy_title'), 'body' => Site::settings()['privacy_text']]));
    }

    public function terms(): View
    {
        return view('home::legal', Site::page(['title' => __('home::legal.terms_title')], ['page' => 'terms', 'heading' => __('home::legal.terms_title'), 'body' => Site::settings()['terms_text']]));
    }

    public function contact(): View
    {
        $settings = Site::settings();

        return view('home::contact', Site::page([
            'title' => __('home::contact.title'),
            'description' => __('home::contact.description', ['site' => $settings['site_name']]),
            'nav' => 'contact',
        ], [
            'whatsapp' => Site::whatsapp($settings, __('home::contact.whatsapp_message')),
        ]));
    }

    /** The Android app: what it is, how to install it. */
    public function app(): View
    {
        $app = Site::app() ?? abort(404);

        return view('home::app', Site::page([
            'title' => __('home::app.title', ['app' => Site::settings()['site_name']]),
            'description' => __('home::app.text'),
            'nav' => 'app',
        ], ['app' => $app]));
    }

    /** The APK itself, as a download with the right type (Android offers to install it). */
    public function appDownload(): BinaryFileResponse
    {
        $app = Site::app() ?? abort(404);

        return response()->download($app['path'], $app['name'], ['Content-Type' => 'application/vnd.android.package-archive', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function sitemap(): Response
    {
        $base = Site::baseUrl();
        $urls = collect(Site::NAV)->map(fn ($item) => [$item['href'], now()]);
        $urls->push(['/consultation', now()]);
        foreach (ListingType::registry() as $type) {
            $urls->push([$type->url(), now()]);
        }
        foreach (Listing::query()->published()->get(['type', 'slug', 'updated_at']) as $listing) {
            $urls->push([$listing->url(), $listing->updated_at]);
        }
        foreach (Masterplan::query()->published()->get(['slug', 'updated_at']) as $masterplan) {
            $urls->push([$masterplan->url(), $masterplan->updated_at]);
        }

        foreach (Service::query()->active()->get(['slug', 'updated_at']) as $service) {
            $urls->push([$service->url(), $service->updated_at]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$path, $modified]) {
            $xml .= sprintf("  <url><loc>%s</loc><lastmod>%s</lastmod></url>\n", e($base.$path), $modified->toDateString());
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\nDisallow: /api\nSitemap: ".Site::baseUrl()."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}

@extends('site::layouts.app')

{{-- The home page's sections carry their own bottom padding, so the app band needs no extra top margin here --}}
@section('app_gap', 'mt-0')

@section('content')
@php($brochures = \Modules\Site\Site::brochures())
@php($asset = fn ($p) => \Modules\Site\Site::asset($p))
@php($stats = \Modules\Site\Site::list('hero_stats'))
@php($heroUpload = ($settings['hero_image'] ?? '') !== '')
@php($heroImg = $heroUpload ? $asset($settings['hero_image']) : '/images/placeholders/hero.webp')
@php($heroSet = $heroUpload ? null : '/images/placeholders/hero-800.webp 800w, /images/placeholders/hero.webp 1600w')
@push('head')<link rel="preload" as="image" href="{{ $heroImg }}" @if ($heroSet) imagesrcset="{{ $heroSet }}" imagesizes="(min-width: 1280px) 1200px, 100vw" @endif fetchpriority="high" />@endpush
@php($totals = ['available' => 0, 'booked' => 0, 'sold' => 0])
@foreach ($maps as $map)@php($c = $map->statusCounts())@php($totals = ['available' => $totals['available'] + $c['available'], 'booked' => $totals['booked'] + $c['booked'], 'sold' => $totals['sold'] + $c['sold']])@endforeach
{{-- Featured first, then the newest, each listing once --}}
@php($all = collect($featured)->concat($latest)->unique('id')->values())
@php($counts = \Modules\Site\Site::typeCounts())
@php($cta = [($settings['hero_cta_text'] ?? '') ?: __('site::common.view_all'), ($settings['hero_cta_link'] ?? '') ?: '/projects'])

{{-- 2. Hero: edge to edge, a slow crossfading slideshow, one finder bar --}}
@php($slides = collect([$heroUpload ? $heroImg : null, '/images/premium/hero-1.webp', '/images/premium/hero-2.webp', '/images/premium/hero-3.webp', '/images/premium/hero-4.webp'])->filter()->take(4)->values())
<section data-hero class="cine-hero on-dark relative isolate -mt-16 flex flex-col lg:-mt-[72px] justify-end bg-ink-950 text-white">
  <div class="cine-slides absolute inset-0 -z-10 overflow-hidden" data-slides>
    @foreach ($slides as $i => $src)
      <div class="cine-slide {{ $i === 0 ? 'on' : '' }}" data-slide><img src="{{ $src }}" alt="" width="2400" height="1600" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif /></div>
    @endforeach
    <div class="cine-shade absolute inset-0"></div>
  </div>
  <div class="container-x pt-24 pb-10 sm:pb-14 lg:pb-16">
    @if ($settings['hero_badge'] ?? '')<p class="eyebrow cine-rise cine-rule !text-accent">{{ $site_name }} · {{ $settings['hero_badge'] }}</p>@endif
    <h1 class="cine-rise cine-d1 mt-4 max-w-3xl font-display text-[44px] leading-[1.02] text-balance sm:text-[64px] lg:text-[84px]">{!! \Modules\Site\Site::emphasis($settings['hero_title']) !!}</h1>
    @if ($settings['hero_subtitle'] ?? '')<p class="cine-rise cine-d2 mt-5 max-w-xl text-base text-white/85 sm:text-lg">{{ $settings['hero_subtitle'] }}</p>@endif
    <div class="cine-rise cine-d3 relative z-20 mt-9 hidden max-w-4xl sm:block" aria-label="{{ __('home::index.hero_search_label') }}">
      @include('site::partials.hero-finder')
    </div>
    <div class="cine-rise cine-d3 mt-7 flex flex-wrap items-center justify-between gap-x-8 gap-y-5">
      <div class="flex flex-col gap-3 sm:flex-row">
        @include('site::partials.cta', ['kind' => 'wa'])
        @include('site::partials.cta', ['kind' => 'consult', 'dark' => true])
      </div>
      <div class="flex items-center gap-6">
        @if ($stats)
          <dl class="hidden divide-x divide-white/25 md:flex">
            @foreach (collect($stats)->take(3) as $stat)
              <div class="px-5 first:pl-0"><dt data-count-up class="num text-2xl leading-none">{{ $stat['value'] ?? '' }}</dt><dd class="mt-1 text-xs text-white/70">{{ \Modules\Site\Site::tr($stat['label'] ?? '') }}</dd></div>
            @endforeach
          </dl>
        @endif
        @if ($slides->count() > 1)
          <div class="cine-bars" role="group" aria-label="{{ __('home::index.slides') }}">
            @foreach ($slides as $i => $src)<button type="button" data-slide-to="{{ $i }}" aria-label="{{ $i + 1 }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"></button>@endforeach
          </div>
        @endif
      </div>
    </div>
  </div>
</section>

{{-- Phones: the finder gets its own section under the hero instead of crowding it --}}
<section class="container-x relative z-20 pt-6 sm:hidden" aria-label="{{ __('home::index.hero_search_label') }}">
  @include('site::partials.hero-finder')
</section>

{{-- 3. Type panels: big photographs, a name and a count --}}
<section class="container-x section reveal">
  @include('site::partials.section-heading', ['title' => __('home::index.categories_title')])
  @php($panelTypes = collect($types)->take(5)->values())
  <div data-stagger class="bento mt-8">
    @foreach ($panelTypes as $t)
      @php($key = \Modules\Site\Site::typeKey($t['key']))
      @php($img = file_exists(public_path("images/premium/{$key}.webp")) ? "/images/premium/{$key}.webp" : (file_exists(public_path("images/placeholders/category/{$key}.webp")) ? "/images/placeholders/category/{$key}.webp" : null))
      <a href="{{ $t['href'] }}" class="tile group">
        @if ($img)<img src="{{ $img }}" alt="" width="1600" height="1067" loading="lazy" />@endif
        <span class="tile-shade"></span>
        <span class="tile-go">@include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-5'])</span>
        <span class="tile-cap"><span class="tile-name">{{ $t['label'] }}</span><span class="tile-count">{{ trans_choice('site::common.listing_count', $counts[$t['key']] ?? 0) }}</span></span>
      </a>
    @endforeach
    <a href="/map" class="tile tile-wide group">
      <img src="/images/premium/masterplan.webp" alt="" width="1600" height="1067" loading="lazy" />
      <span class="tile-shade"></span>
      <span class="tile-go">@include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-5'])</span>
      <span class="tile-cap"><span class="tile-name">{{ __('site::common.project_map') }}</span><span class="tile-count">{{ trans_choice('site::common.project_count', $maps->count()) }}</span></span>
    </a>
  </div>
</section>

{{-- 4. Consultation: a full-bleed photograph, three steps, two actions --}}
<section class="cine-band on-dark relative isolate overflow-hidden bg-ink-950 py-20 text-white lg:py-28">
  <img data-parallax src="/images/premium/villa-pool.webp" alt="" width="2000" height="1333" loading="lazy" class="cine-bg -z-10" />
  <div class="cine-shade-r absolute inset-0 -z-10"></div>
  <div class="container-x reveal grid gap-10 lg:grid-cols-[1fr_auto] lg:items-center lg:gap-16">
    <div>
      <p class="eyebrow !text-accent">{{ __('home::index.band_eyebrow') }}</p>
      <h2 class="mt-3 max-w-xl font-display text-[36px] leading-[1.08] text-balance sm:text-[52px]">{{ __('home::index.band_title') }}</h2>
      <ol class="mt-8 grid max-w-2xl gap-3 sm:grid-cols-3">
        @foreach (['step_budget', 'step_match', 'step_visit'] as $n => $step)
          <li class="flex items-start gap-3 border-t border-white/25 pt-4 text-[15px] text-white/90"><span class="font-display text-2xl leading-none text-accent">{{ $n + 1 }}</span><span>{{ __('home::index.'.$step) }}</span></li>
        @endforeach
      </ol>
    </div>
    <div class="flex flex-col gap-3 lg:w-80">
      @php($online = \Modules\Consultation\Availability::current()->openNow())
      <p class="flex items-center gap-2 text-sm font-medium text-white/90"><span class="relative flex size-2.5"><span class="{{ $online ? 'animate-ping bg-status-available' : '' }} absolute inline-flex size-full rounded-full opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex size-2.5 rounded-full {{ $online ? 'bg-status-available' : 'bg-white/40' }}"></span></span>{{ $online ? __('home::index.advisor_online') : __('home::index.advisor_away') }}</p>
      @include('site::partials.cta', ['kind' => 'consult', 'dark' => true, 'fx' => 'full'])
      @include('site::partials.cta', ['kind' => 'wa'])
    </div>
  </div>
</section>

{{-- 5. Available now: featured + newest in one grid, filtered by type --}}
@if ($all->count())
@php($tabTypes = collect($types)->filter(fn ($t) => $all->contains('type', $t['key']))->values())
<section class="container-x section reveal" data-tabs-listings>
  @include('site::partials.section-heading', ['title' => __('home::index.available_title'), 'action' => $cta])
  <div class="scroll-row mt-6 flex gap-2 overflow-x-auto pb-1" role="tablist">
    <button type="button" role="tab" data-tab-chip="all" aria-selected="true" class="shrink-0 rounded-full border border-line bg-surface px-4 py-2 text-sm font-medium text-text transition-colors duration-150 hover:border-action">{{ __('site::common.all') }}</button>
    @foreach ($tabTypes as $t)<button type="button" role="tab" data-tab-chip="{{ $t['key'] }}" aria-selected="false" class="shrink-0 rounded-full border border-line bg-surface px-4 py-2 text-sm font-medium text-text transition-colors duration-150 hover:border-action">{{ $t['label'] }}</button>@endforeach
  </div>
  <div class="snap-row mt-6" data-tab-grid data-stagger>
    @foreach ($all->take(12) as $listing)<div data-tab-card="{{ $listing->type }}">@include('listing::card', ['listing' => $listing])</div>@endforeach
  </div>
</section>
@endif

{{-- 6. The main project, full bleed: the map's live totals over a photograph --}}
@if ($maps->count())
@php($main = $maps->first())
@php($mc = $main->statusCounts())
@php($mtotal = max(1, $main->plots->count()))
<section class="cine-band on-dark relative isolate flex min-h-[640px] items-end overflow-hidden bg-ink-950 text-white lg:min-h-[820px]">
  <img data-parallax src="/images/premium/plot.webp" alt="" width="1800" height="1013" loading="lazy" class="cine-bg -z-10" />
  <div class="cine-shade-b absolute inset-0 -z-10"></div>
  <div class="container-x reveal flex w-full flex-col justify-between gap-10 pt-32 pb-12 lg:flex-row lg:items-end lg:pb-20">
    <div class="max-w-2xl">
      <p class="eyebrow !text-accent">{{ __('home::index.main_project') }}</p>
      <h2 class="mt-3 font-display text-[52px] leading-[0.98] text-balance sm:text-[84px] lg:text-[112px]">{{ $main->name }}</h2>
      <p class="mt-5 text-lg text-white/85">{{ __('home::index.available_of_total', ['available' => $mc['available'], 'total' => $main->plots->count()]) }}</p>
    </div>
    <div class="cine-glass w-full lg:w-[27rem]">
      <dl class="grid grid-cols-3 divide-x divide-white/20">
        @foreach ([['available', __('home::index.chip_open'), 'bg-status-available'], ['booked', __('site::common.booked'), 'bg-status-booked'], ['sold', __('site::common.sold'), 'bg-status-sold']] as $n => [$key, $label, $dot])
          <div class="{{ $n ? 'pl-4' : '' }}"><dd class="num text-4xl leading-none sm:text-[44px]">{{ $mc[$key] }}</dd><dt class="mt-2 flex items-center gap-2 text-[13px] text-white/80"><span class="size-2 rounded-full {{ $dot }}"></span>{{ $label }}</dt></div>
        @endforeach
      </dl>
      <span class="flex h-1 w-full overflow-hidden rounded-full bg-white/15" aria-hidden="true"><span class="bg-status-available" style="width: {{ $mc['available'] * 100 / $mtotal }}%"></span><span class="bg-status-booked" style="width: {{ $mc['booked'] * 100 / $mtotal }}%"></span><span class="bg-status-sold" style="width: {{ $mc['sold'] * 100 / $mtotal }}%"></span></span>
      <a href="{{ $main->url() }}" class="btn-consult w-full justify-center">{{ __('home::index.open_map') }} @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
      @if ($b = $brochures['map'][$main->id] ?? null)<a href="{{ $b['url'] }}" download="{{ $b['name'] }}" class="link-arrow !text-white" title="{{ __('home::index.brochure_pdf', ['size' => $b['size']]) }}">{{ __('home::index.brochure_download') }} @include('site::partials.icon', ['name' => 'download', 'class' => 'size-4'])</a>@endif
    </div>
  </div>
</section>
@if ($maps->count() > 1)
<section class="container-x section reveal">
  @include('site::partials.section-heading', ['title' => __('home::index.maps_title'), 'action' => [__('home::index.browse_all_maps'), '/map']])
  <div data-stagger class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">
    @foreach ($maps->skip(1)->take(4) as $map)
      @php($c = $map->statusCounts())
      @php($total = max(1, $map->plots->count()))
      @php($thumb = $map->image_path ? $asset($map->image_path) : \Modules\Site\Site::placeholder('masterplan', 'masterplan', (int) $map->id))
      <a href="{{ $map->url() }}" class="tile group !aspect-[16/9] !min-h-0">
        @if ($thumb)<img src="{{ $thumb }}" alt="" width="800" height="600" loading="lazy" />@endif
        <span class="tile-shade"></span>
        <span class="tile-go">@include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-5'])</span>
        <span class="tile-cap"><span class="tile-name">{{ $map->name }}</span><span class="tile-count">{{ __('home::index.available_of_total', ['available' => $c['available'], 'total' => $map->plots->count()]) }}</span></span>
      </a>
    @endforeach
  </div>
</section>
@endif
@endif

{{-- 7. Why: a photograph beside four short promises --}}
<section class="container-x section reveal">
  <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-20">
    <div class="tile !aspect-[4/5] !min-h-0 !rounded-[28px]"><img data-parallax-soft src="/images/premium/interior-1.webp" alt="" width="1600" height="1067" loading="lazy" /><span class="tile-shade !opacity-40"></span></div>
    <div>
      @include('site::partials.section-heading', ['title' => __('home::index.why_title', ['site' => $site_name])])
      <div data-stagger class="mt-8 divide-y divide-line border-y border-line">
        @foreach ([['file-check', 'value_docs'], ['layers', 'value_infra'], ['clock', 'value_handover'], ['users', 'value_advisors']] as [$icon, $k])
          <div class="flex items-start gap-5 py-6"><span class="grid size-12 shrink-0 place-items-center rounded-full border border-line text-accent-text">@include('site::partials.icon', ['name' => $icon, 'class' => 'size-6'])</span><div><h3 class="text-xl text-fg font-semibold">{{ __('home::index.'.$k) }}</h3><p class="mt-1 text-[15px] text-muted-fg">{{ __('home::index.'.$k.'_text') }}</p></div></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

{{-- Other services: marketing cards (Lift, Generator, …) managed under Site → Other services --}}
@include('service::partials.cards', ['services' => $services])

{{-- 8. Videos (FR-HOME-004): only when the admin has added some; centred --}}
@php($videoIds = $videos->map(fn ($v) => ['id' => $v->youtubeId(), 'title' => $v->title])->filter(fn ($v) => $v['id'])->values())
@if ($videoIds->count())
<section class="container-x pb-14 reveal lg:pb-24">
  @include('site::partials.section-heading', ['center' => true, 'title' => __('home::index.videos_title'), 'text' => __('home::index.videos_text')])
  @php($single = $videoIds->count() === 1)
  <div class="mt-8 {{ $single ? 'mx-auto max-w-[880px]' : 'snap-row sm:!grid sm:!grid-cols-2 lg:!grid-cols-3 lg:mx-auto lg:max-w-[1000px]' }}">
    @foreach ($videoIds as $video)
      <button type="button" data-video="{{ $video['id'] }}" class="group block w-full text-left" aria-label="{{ __('home::index.watch_video') }}: {{ $video['title'] }}">
        <span class="lift relative block aspect-video overflow-hidden rounded-[20px] border border-line bg-fill"><img src="https://i.ytimg.com/vi/{{ $video['id'] }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.05]" /><span class="absolute inset-0 flex items-center justify-center"><span class="inline-flex {{ $single ? 'size-20' : 'size-14' }} items-center justify-center rounded-full bg-surface text-fg shadow-lift"><svg viewBox="0 0 24 24" class="ml-0.5 {{ $single ? 'size-8' : 'size-6' }}" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span></span>
        @if ($video['title'])<span class="mt-3 block {{ $single ? 'text-center text-base' : 'text-[15px]' }} font-semibold text-fg">{{ $video['title'] }}</span>@endif
      </button>
    @endforeach
  </div>
  <dialog data-video-dialog class="video-dialog" aria-label="{{ __('home::index.watch_video') }}">
    <button type="button" data-dialog-close aria-label="{{ __('home::index.close_video') }}" class="mb-2 ml-auto flex size-9 items-center justify-center rounded-full text-white/80 hover:bg-surface/10">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
    <div data-video-slot class="aspect-video w-full overflow-hidden rounded-2xl bg-black"></div>
  </dialog>
</section>
@endif

{{-- 9. FAQ --}}
<section id="faq" class="container-x pb-14 reveal lg:pb-24">
  <div class="grid gap-10 border-t border-line pt-14 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16 lg:pt-20">
    <div>
      <h2 class="section-title">{{ __('home::index.faq') }}</h2>
      <p class="mt-2 text-base text-muted-fg">{{ __('home::index.faq_text') }}</p>
      <div class="mt-8 rounded-[20px] border border-line bg-surface p-5">
        <p class="text-lg text-fg font-semibold">{{ __('home::index.faq_still') }}</p>
        <p class="mt-1 text-[15px] text-muted-fg">{{ __('home::index.faq_still_text') }}</p>
        <div class="mt-4">@include('site::partials.cta', ['kind' => 'wa', 'class' => 'btn-sm'])</div>
      </div>
      @php($badges = array_values(array_filter(array_map('trim', explode(',', $settings['trust_badges'] ?? '')))))
      @if ($badges)<p class="mt-6 text-sm text-muted-fg">{{ __('home::index.trusted_by') }}: <span class="font-medium text-fg">{{ implode(' · ', $badges) }}</span></p>@endif
    </div>
    <div class="divide-y divide-line border-y border-line">
      @foreach ([
        [__('home::index.faq_book_q'), __('home::index.faq_book_a')],
        [__('home::index.faq_documents_q'), __('home::index.faq_documents_a')],
        [__('home::index.faq_visit_q'), __('home::index.faq_visit_a')],
        [__('home::index.faq_instalments_q'), __('home::index.faq_instalments_a')],
        [__('home::index.faq_colours_q'), __('home::index.faq_colours_a')],
        [__('home::index.faq_contact_q'), __('home::index.faq_contact_a')],
      ] as [$q, $a])
        <details class="group">
          <summary class="flex cursor-pointer items-center justify-between gap-6 py-5 text-[17px] font-semibold text-fg">{{ $q }}<span class="shrink-0 text-muted-fg"><span class="faq-plus">@include('site::partials.icon', ['name' => 'plus', 'class' => 'size-5'])</span><span class="faq-minus">@include('site::partials.icon', ['name' => 'minus', 'class' => 'size-5'])</span></span></summary>
          <p class="pb-5 text-base leading-relaxed text-muted-fg">{{ $a }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- Brochure: a download right before the closing call to action --}}
@if ($brochure = ($maps->map(fn ($m) => $brochures['map'][$m->id] ?? null)->filter()->first() ?? $brochures['first']))
<section class="container-x pb-14 reveal lg:pb-24">
  <div class="flex flex-col items-start gap-5 rounded-[28px] border border-line bg-surface p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
    <div class="flex items-start gap-4">
      <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-fill text-accent-text">@include('site::partials.icon', ['name' => 'file-check', 'class' => 'size-6'])</span>
      <div><h2 class="font-display text-[26px] leading-tight text-fg sm:text-[30px]">{{ __('home::index.brochure_title') }}</h2><p class="mt-1.5 max-w-xl text-[15px] text-muted-fg">{{ __('home::index.brochure_text') }}</p></div>
    </div>
    <div class="w-full shrink-0 sm:w-auto">
      <a href="{{ $brochure['url'] }}" download="{{ $brochure['name'] }}" class="btn-consult w-full sm:w-auto">@include('site::partials.icon', ['name' => 'download', 'class' => 'size-4']) {{ __('home::index.brochure_download') }}</a>
      <p class="mt-2 text-center text-xs text-muted-fg">{{ __('home::index.brochure_pdf', ['size' => $brochure['size']]) }}</p>
    </div>
  </div>
</section>
@endif
@endsection

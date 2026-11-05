@extends('site::layouts.app')

{{-- The home page's sections carry their own bottom padding, so the app band needs no extra top margin here --}}
@section('app_gap', 'mt-10 lg:mt-14')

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

{{-- 2. Hero: a vivid, un-veiled photograph; the words and the finder sit on one white card so they are always easy to read --}}
@php($slides = collect([$heroUpload ? $heroImg : null, '/images/premium/l-hero-1.webp', '/images/premium/l-hero-2.webp', '/images/premium/l-hero-3.webp', '/images/premium/hero-2.webp'])->filter()->take(4)->values())
<section data-hero class="cine-hero relative isolate -mt-16 flex flex-col justify-end bg-page text-fg lg:-mt-[72px]">
  <div class="cine-slides absolute inset-0 -z-10 overflow-hidden" data-slides>
    @foreach ($slides as $i => $src)
      <div class="cine-slide {{ $i === 0 ? 'on' : '' }}" data-slide><img src="{{ $src }}" alt="" width="2000" height="1335" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif /></div>
    @endforeach
    <div class="cine-top absolute inset-x-0 top-0 h-36"></div>
  </div>
  <div class="container-x pb-24 sm:pb-8 lg:pb-12">
    @if ($slides->count() > 1)
      <div class="cine-bars mb-3 justify-end" role="group" aria-label="{{ __('home::index.slides') }}">
        @foreach ($slides as $i => $src)<button type="button" data-slide-to="{{ $i }}" aria-label="{{ $i + 1 }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"></button>@endforeach
      </div>
    @endif
    <div class="hero-card cine-rise">
      @if ($settings['hero_badge'] ?? '')<p class="eyebrow">{{ $site_name }} · {{ $settings['hero_badge'] }}</p>@endif
      <h1 class="mt-2 font-display text-[34px] leading-[1.06] text-balance text-fg sm:text-[46px] lg:text-[52px]">{!! \Modules\Site\Site::emphasis($settings['hero_title']) !!}</h1>
      @if ($settings['hero_subtitle'] ?? '')<p class="mt-3 hidden max-w-xl text-base text-text sm:block">{{ $settings['hero_subtitle'] }}</p>@endif
      <div class="mt-5" aria-label="{{ __('home::index.hero_search_label') }}">
        @include('site::partials.hero-finder', ['round' => true])
      </div>
      <div class="mt-5 hidden flex-wrap items-center gap-3 sm:flex">
        @include('site::partials.cta', ['kind' => 'wa'])
        @include('site::partials.cta', ['kind' => 'consult'])
      </div>
    </div>
  </div>
</section>

{{-- The admin's headline numbers (Settings → hero stats), as three coloured cards under the hero --}}
@if ($stats)
<section class="container-x pt-8 reveal" aria-label="{{ $site_name }}">
  <dl data-stagger class="grid grid-cols-3 gap-2.5 sm:gap-4">
    @foreach (collect($stats)->take(3)->values() as $n => $stat)
      <div class="pastel-{{ $n + 1 }} rounded-2xl p-3.5 text-center sm:rounded-3xl sm:p-6"><dt data-count-up class="num text-[26px] leading-none text-fg sm:text-[40px]">{{ $stat['value'] ?? '' }}</dt><dd class="mt-2 text-[13px] font-medium text-text sm:text-base">{{ \Modules\Site\Site::tr($stat['label'] ?? '') }}</dd></div>
    @endforeach
  </dl>
</section>
@endif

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

{{-- 4. Consultation: a pastel card with a bright photograph beside it --}}
<section class="container-x reveal">
  <div class="grid overflow-hidden rounded-[28px] bg-accent-soft lg:grid-cols-2">
    <div class="p-6 sm:p-10 lg:p-12">
      <p class="eyebrow">{{ __('home::index.band_eyebrow') }}</p>
      <h2 class="mt-3 max-w-lg font-display text-[32px] leading-[1.1] text-balance text-fg sm:text-[42px]">{{ __('home::index.band_title') }}</h2>
      <ol class="mt-7 grid gap-3">
        @foreach (['step_budget', 'step_match', 'step_visit'] as $n => $step)
          <li class="flex items-center gap-4 rounded-2xl bg-surface p-3.5 text-base font-medium text-fg shadow-sm"><span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent font-display text-lg text-white" style="background: var(--color-action); color: var(--color-action-fg)">{{ $n + 1 }}</span>{{ __('home::index.'.$step) }}</li>
        @endforeach
      </ol>
      <div class="mt-7 flex flex-col gap-3 sm:flex-row">
        @include('site::partials.cta', ['kind' => 'consult', 'fx' => 'full'])
        @include('site::partials.cta', ['kind' => 'wa'])
      </div>
      @php($online = \Modules\Consultation\Availability::current()->openNow())
      <p class="mt-4 flex items-center gap-2 text-sm font-medium text-text"><span class="relative flex size-2.5"><span class="{{ $online ? 'animate-ping bg-status-available' : '' }} absolute inline-flex size-full rounded-full opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex size-2.5 rounded-full {{ $online ? 'bg-status-available' : 'bg-muted-fg' }}"></span></span>{{ $online ? __('home::index.advisor_online') : __('home::index.advisor_away') }}</p>
    </div>
    <div class="relative min-h-[260px] lg:min-h-full"><img src="/images/premium/l-house.webp" alt="" width="2000" height="1335" loading="lazy" class="absolute inset-0 size-full object-cover" /></div>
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

{{-- 6. The main project: a vivid photograph and one white card with the live numbers --}}
@if ($maps->count())
@php($main = $maps->first())
@php($mc = $main->statusCounts())
@php($mtotal = max(1, $main->plots->count()))
<section class="relative isolate mt-14 flex min-h-[560px] items-end overflow-hidden bg-page lg:mt-24 lg:min-h-[720px]">
  <img data-parallax src="/images/premium/l-hero-2.webp" alt="" width="2000" height="1500" loading="lazy" class="cine-bg -z-10" />
  <div class="container-x reveal w-full pt-40 pb-8 lg:pb-14">
    <div class="hero-card max-w-xl">
      <p class="eyebrow">{{ __('home::index.main_project') }}</p>
      <h2 class="mt-2 font-display text-[40px] leading-[1.02] text-fg sm:text-[56px]">{{ $main->name }}</h2>
      <p class="mt-2 text-base text-text">{{ __('home::index.available_of_total', ['available' => $mc['available'], 'total' => $main->plots->count()]) }}</p>
      <dl class="mt-5 grid grid-cols-3 gap-2.5">
        @foreach ([['available', __('home::index.chip_open'), 'bg-status-available', 'pastel-1'], ['booked', __('site::common.booked'), 'bg-status-booked', 'pastel-2'], ['sold', __('site::common.sold'), 'bg-status-sold', 'pastel-3']] as [$key, $label, $dot, $tint])
          <div class="{{ $tint }} rounded-2xl p-3.5"><dd class="num text-3xl leading-none text-fg sm:text-4xl">{{ $mc[$key] }}</dd><dt class="mt-2 flex items-center gap-1.5 text-[13px] font-medium text-text"><span class="size-2 rounded-full {{ $dot }}"></span>{{ $label }}</dt></div>
        @endforeach
      </dl>
      <span class="mt-4 flex h-1.5 w-full overflow-hidden rounded-full bg-fill" aria-hidden="true"><span class="bg-status-available" style="width: {{ $mc['available'] * 100 / $mtotal }}%"></span><span class="bg-status-booked" style="width: {{ $mc['booked'] * 100 / $mtotal }}%"></span><span class="bg-status-sold" style="width: {{ $mc['sold'] * 100 / $mtotal }}%"></span></span>
      <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ $main->url() }}" class="btn-consult">{{ __('home::index.open_map') }} @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
        @if ($b = $brochures['map'][$main->id] ?? null)<a href="{{ $b['url'] }}" download="{{ $b['name'] }}" class="link-arrow" title="{{ __('home::index.brochure_pdf', ['size' => $b['size']]) }}">{{ __('home::index.brochure_download') }} @include('site::partials.icon', ['name' => 'download', 'class' => 'size-4'])</a>@endif
      </div>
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

{{-- 7. Why: a photograph beside four colourful cards --}}
<section class="container-x section reveal">
  <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
    <div class="tile !aspect-[4/5] !min-h-0 !rounded-[28px]"><img data-parallax-soft src="/images/premium/l-living.webp" alt="" width="2000" height="1333" loading="lazy" /></div>
    <div>
      @include('site::partials.section-heading', ['title' => __('home::index.why_title', ['site' => $site_name])])
      <div data-stagger class="mt-8 grid gap-3 sm:grid-cols-2">
        @foreach ([['file-check', 'value_docs', 'pastel-1'], ['layers', 'value_infra', 'pastel-2'], ['clock', 'value_handover', 'pastel-3'], ['users', 'value_advisors', 'pastel-4']] as [$icon, $k, $tint])
          <div class="{{ $tint }} rounded-3xl p-5"><span class="grid size-12 place-items-center rounded-2xl bg-surface text-fg shadow-sm">@include('site::partials.icon', ['name' => $icon, 'class' => 'size-6'])</span><h3 class="mt-4 text-lg font-semibold text-fg">{{ __('home::index.'.$k) }}</h3><p class="mt-1.5 text-[15px] leading-relaxed text-text">{{ __('home::index.'.$k.'_text') }}</p></div>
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
<section class="band band-sky py-14 lg:py-20"><div class="container-x reveal">
  @include('site::partials.section-heading', ['center' => true, 'title' => __('home::index.videos_title'), 'text' => __('home::index.videos_text')])
  @php($single = $videoIds->count() === 1)
  <div class="mt-8 {{ $single ? 'mx-auto max-w-[880px]' : 'snap-row sm:!grid sm:!grid-cols-2 lg:!grid-cols-3 lg:mx-auto lg:max-w-[1000px]' }}">
    @foreach ($videoIds as $video)
      <button type="button" data-video="{{ $video['id'] }}" class="group block w-full text-left" aria-label="{{ __('home::index.watch_video') }}: {{ $video['title'] }}">
        <span class="lift relative block aspect-video overflow-hidden rounded-[28px] border border-line bg-fill shadow-lift"><img src="https://i.ytimg.com/vi/{{ $video['id'] }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.05]" /><span class="absolute inset-0 flex items-center justify-center"><span class="inline-flex {{ $single ? 'size-20' : 'size-14' }} items-center justify-center rounded-full bg-surface text-fg shadow-lift"><svg viewBox="0 0 24 24" class="ml-0.5 {{ $single ? 'size-8' : 'size-6' }}" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span></span>
        @if ($video['title'])<span class="mt-3 block {{ $single ? 'text-center text-base' : 'text-[15px]' }} font-semibold text-fg">{{ $video['title'] }}</span>@endif
      </button>
    @endforeach
  </div>
  <dialog data-video-dialog class="video-dialog" aria-label="{{ __('home::index.watch_video') }}">
    <button type="button" data-dialog-close aria-label="{{ __('home::index.close_video') }}" class="mb-2 ml-auto flex size-9 items-center justify-center rounded-full text-white/80 hover:bg-surface/10">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
    <div data-video-slot class="aspect-video w-full overflow-hidden rounded-2xl bg-black"></div>
  </dialog>
</div></section>
@endif

{{-- 9. FAQ: question cards with a numbered badge; the help card sits beside them --}}
<section id="faq" class="container-x section reveal">
  <div class="grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-14">
    <div class="lg:sticky lg:top-28 lg:self-start">
      <h2 class="section-title">{{ __('home::index.faq') }}</h2>
      <p class="mt-3 text-base text-text">{{ __('home::index.faq_text') }}</p>
      <div class="mt-7 rounded-[28px] bg-accent-soft p-6">
        <span class="grid size-12 place-items-center rounded-2xl bg-surface text-fg shadow-sm">@include('site::partials.icon', ['name' => 'message-circle', 'class' => 'size-6'])</span>
        <p class="mt-4 text-xl font-semibold text-fg">{{ __('home::index.faq_still') }}</p>
        <p class="mt-1.5 text-[15px] text-text">{{ __('home::index.faq_still_text') }}</p>
        <div class="mt-5">@include('site::partials.cta', ['kind' => 'wa', 'class' => 'btn-sm'])</div>
      </div>
      @php($badges = array_values(array_filter(array_map('trim', explode(',', $settings['trust_badges'] ?? '')))))
      @if ($badges)<p class="mt-6 text-sm text-text">{{ __('home::index.trusted_by') }}: <span class="font-semibold text-fg">{{ implode(' · ', $badges) }}</span></p>@endif
    </div>
    <div class="grid gap-3">
      @foreach ([
        [__('home::index.faq_book_q'), __('home::index.faq_book_a')],
        [__('home::index.faq_documents_q'), __('home::index.faq_documents_a')],
        [__('home::index.faq_visit_q'), __('home::index.faq_visit_a')],
        [__('home::index.faq_instalments_q'), __('home::index.faq_instalments_a')],
        [__('home::index.faq_colours_q'), __('home::index.faq_colours_a')],
        [__('home::index.faq_contact_q'), __('home::index.faq_contact_a')],
      ] as $n => [$q, $a])
        <details class="faq-card group" @if ($n === 0) open @endif>
          <summary class="flex cursor-pointer items-center gap-4 p-4 text-[17px] font-semibold text-fg sm:p-5 sm:text-lg">
            <span class="pastel-{{ $n % 4 + 1 }} num grid size-10 shrink-0 place-items-center rounded-full text-base text-fg">{{ $n + 1 }}</span>
            <span class="flex-1">{{ $q }}</span>
            <span class="faq-toggle grid size-9 shrink-0 place-items-center rounded-full bg-fill text-fg"><span class="faq-plus">@include('site::partials.icon', ['name' => 'plus', 'class' => 'size-5'])</span><span class="faq-minus">@include('site::partials.icon', ['name' => 'minus', 'class' => 'size-5'])</span></span>
          </summary>
          <p class="px-4 pb-5 text-base leading-relaxed text-text sm:pr-6 sm:pl-[4.75rem]">{{ $a }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- Brochure: a bright download card right before the closing call to action --}}
@if ($brochure = ($maps->map(fn ($m) => $brochures['map'][$m->id] ?? null)->filter()->first() ?? $brochures['first']))
<section class="band band-mint py-14 lg:py-20"><div class="container-x reveal">
  <div class="rounded-[28px] bg-surface shadow-lift ring-1 ring-line flex flex-col items-start gap-6 rounded-[28px] p-6 sm:flex-row sm:items-center sm:justify-between sm:p-10">
    <div class="flex items-start gap-5">
      <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-surface text-fg shadow-sm">@include('site::partials.icon', ['name' => 'file-check', 'class' => 'size-7'])</span>
      <div><h2 class="font-display text-[28px] leading-tight text-fg sm:text-[36px]">{{ __('home::index.brochure_title') }}</h2><p class="mt-2 max-w-xl text-base text-text">{{ __('home::index.brochure_text') }}</p></div>
    </div>
    <div class="w-full shrink-0 sm:w-auto">
      <a href="{{ $brochure['url'] }}" download="{{ $brochure['name'] }}" class="btn-consult w-full sm:w-auto">@include('site::partials.icon', ['name' => 'download', 'class' => 'size-4']) {{ __('home::index.brochure_download') }}</a>
      <p class="mt-2 text-center text-sm text-text">{{ __('home::index.brochure_pdf', ['size' => $brochure['size']]) }}</p>
    </div>
  </div>
</div></section>
@endif
@endsection

{{-- Marketing for the Android app, just before the footer on every page. Hidden when the app file is not on the server. --}}
@if ($app = \Modules\Site\Site::app())
@php($mark = fn (string $class) => '<span class="logo-light">'.\Modules\Site\Site::logo('logo-mark', $class).'</span><span class="logo-dark">'.\Modules\Site\Site::logo('logo-mark-on-dark', $class).'</span>')
<section class="container-x {{ $gap ?? 'mt-6 lg:mt-8' }} reveal" aria-labelledby="app-promo-title">
  <div class="app-promo">
    <div class="app-copy">
      <div class="app-id">
        <span class="app-icon" aria-hidden="true">{!! \Modules\Site\Site::logo('logo-mark-on-dark', 'size-9') !!}</span>
        <span class="flex flex-col leading-tight"><span class="text-[17px] font-semibold text-fg">{{ __('site::layout.app_badge_name') }}</span><span class="text-[13px] text-muted-fg">{{ __('site::layout.app_free') }}</span></span>
      </div>
      <h2 id="app-promo-title" class="mt-5 font-display text-[30px] leading-[1.1] text-fg sm:text-[40px]">{{ __('site::layout.app_title') }}</h2>
      <p class="mt-3 max-w-xl text-base text-muted-fg">{{ __('site::layout.app_text') }}</p>
      <ul class="app-points">
        @foreach (['app_pt1', 'app_pt2', 'app_pt3'] as $k)
          <li><span class="app-tick" aria-hidden="true">@include('site::partials.icon', ['name' => 'check', 'class' => 'size-3.5'])</span>{{ __('site::layout.'.$k) }}</li>
        @endforeach
      </ul>
      <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ $app['url'] }}" download="{{ $app['name'] }}" class="app-badge">
          @include('site::partials.icon', ['name' => 'smartphone', 'class' => 'size-7'])
          <span class="flex flex-col text-left leading-tight"><span class="text-[11px] font-medium tracking-wide uppercase opacity-70">{{ __('site::layout.app_cta') }}</span><span class="text-base font-semibold">{{ __('site::layout.app_badge_name') }}</span></span>
          @include('site::partials.icon', ['name' => 'download', 'class' => 'size-5 opacity-80'])
        </a>
        <a href="/app" class="link-arrow">{{ __('site::layout.app_how') }} @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
      </div>
      <p class="mt-4 text-[13px] text-muted-fg">{{ __('site::layout.app_meta', ['v' => $app['version'], 'size' => $app['size'], 'a' => $app['android']]) }}</p>
    </div>
    <div class="app-visual" aria-hidden="true">
      <div class="app-stage">
        <span class="app-chip app-chip-a"><span class="size-2 rounded-full bg-status-available"></span>{{ __('site::common.available') }}</span>
        <span class="app-chip app-chip-b"><span class="app-bell">@include('site::partials.icon', ['name' => 'bell', 'class' => 'size-4'])<i></i></span>{{ __('site::layout.notif_new') }}</span>
        <div class="app-phone">
          <div class="app-screen">
            <span class="app-bar">{!! $mark('size-6') !!}<span class="app-bar-name"></span><span class="app-bell">@include('site::partials.icon', ['name' => 'bell', 'class' => 'size-4'])<i></i></span></span>
            <span class="app-hero">{!! \Modules\Site\Site::logo('logo-full-on-dark', 'h-6 w-auto') !!}<i></i><i></i></span>
            <span class="app-chips"><i></i><i></i><i></i></span>
            <span class="app-card"><i></i><b></b></span>
            <span class="app-card"><i></i><b></b></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endif

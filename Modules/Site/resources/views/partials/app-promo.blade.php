{{-- Marketing for the Android app, just before the footer on every page. Hidden when the app file is not on the server. --}}
@if ($app = \Modules\Site\Site::app())
<section class="container-x mt-14 reveal lg:mt-20" aria-labelledby="app-promo-title">
  <div class="app-promo">
    <div class="app-copy">
      <p class="eyebrow">{{ __('site::layout.app_badge_top') }}</p>
      <h2 id="app-promo-title" class="mt-2 font-display text-[30px] leading-[1.1] text-fg sm:text-[40px]">{{ __('site::layout.app_title') }}</h2>
      <p class="mt-3 max-w-xl text-base text-muted-fg">{{ __('site::layout.app_text') }}</p>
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
      <div class="app-phone">
        <div class="app-screen">
          <span class="app-bar"><i></i><b></b></span>
          <span class="app-hero"></span>
          <span class="app-chips"><i></i><i></i><i></i></span>
          <span class="app-card"><i></i><b></b></span>
          <span class="app-card"><i></i><b></b></span>
        </div>
      </div>
    </div>
  </div>
</section>
@endif

<!doctype html>
<html lang="{{ app()->getLocale() }}" class="bg-page" data-theme="{{ $settings['theme_default'] ?? 'emerald' }}">
  <head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="color-scheme" content="light dark" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>{{ $title }}</title>
    @if ($description)<meta name="description" content="{{ $description }}" />@endif
    <link rel="canonical" href="{{ $canonical }}" />
    {{-- Link previews: server-rendered, so crawlers (Facebook, WhatsApp, X, LinkedIn, Telegram) see them without running JS --}}
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="{{ $site_name }}" />
    <meta property="og:locale" content="{{ app()->getLocale() === 'bn' ? 'bn_BD' : 'en_US' }}" />
    <meta property="og:title" content="{{ $og_title }}" />
    @if ($og_description)<meta property="og:description" content="{{ $og_description }}" />@endif
    <meta property="og:url" content="{{ $canonical }}" />
    @if ($og_image)
    <meta property="og:image" content="{{ $og_image }}" />
    <meta property="og:image:secure_url" content="{{ str_replace('http://', 'https://', $og_image) }}" />
    <meta property="og:image:alt" content="{{ $og_title }}" />
    @if ($og_image_size)<meta property="og:image:width" content="{{ $og_image_size[0] }}" /><meta property="og:image:height" content="{{ $og_image_size[1] }}" />@endif
    @endif
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $og_title }}" />
    @if ($og_description)<meta name="twitter:description" content="{{ $og_description }}" />@endif
    @if ($og_image)<meta name="twitter:image" content="{{ $og_image }}" />@endif
    <meta name="theme-color" content="#f7f4ee" />
    @if ($settings['logo'] ?? '')<link rel="icon" href="{{ \Modules\Site\Site::asset($settings['logo']) }}" />@else
    <link rel="icon" href="/favicon.ico?v=2" sizes="32x32" />
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" />
    @endif
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2" />
    <link rel="manifest" href="/site.webmanifest" />
    {{-- Self-hosted fonts (public/fonts): preload the body face and the headline face for the language on screen --}}
    @if (app()->getLocale() === 'bn')
    <link rel="preload" href="/fonts/anek-bangla-bengali-400-normal.woff2" as="font" type="font/woff2" crossorigin />
    <link rel="preload" href="/fonts/noto-serif-bengali-bengali-600-normal.woff2" as="font" type="font/woff2" crossorigin />
    @else
    <link rel="preload" href="/fonts/manrope-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin />
    <link rel="preload" href="/fonts/cormorant-garamond-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin />
    @endif
    <script>document.documentElement.classList.add('js');(function(){try{var m=localStorage.getItem('rh-mode');document.documentElement.setAttribute('data-mode',m==='dark'?'dark':'light')}catch(e){document.documentElement.setAttribute('data-mode','light')}try{var ok={emerald:1,onyx:1,navy:1},q=new URLSearchParams(location.search).get('theme');if(q==='default')localStorage.removeItem('rh-theme');else if(ok[q])localStorage.setItem('rh-theme',q);var t=localStorage.getItem('rh-theme');if(ok[t])document.documentElement.setAttribute('data-theme',t)}catch(e){}})()</script>
    @vite('resources/css/site.css')
    {{ Modules::vite('site', 'resources/js/site.ts') }}
    {{ Modules::vite('account', 'resources/js/account.ts') }}
    @stack('head')
  </head>
  <body data-member="{{ $acct ? '1' : '0' }}" class="min-h-svh bg-page font-body text-base text-text antialiased pb-[calc(4rem+env(safe-area-inset-bottom,0px))] lg:pb-0">
    @php($path = '/'.ltrim(request()->path(), '/'))
    @php($whatsapp = $settings['whatsapp_number'] ?? '')
    @php($phone = $settings['phone'] ?? '')
    @php($locale = app()->getLocale())
    @php($typeHrefs = array_column($types, 'href'))
    @php($onType = in_array($path, $typeHrefs, true))
    @php($consultOn = \Modules\Consultation\Availability::enabled())
    {{-- Admin → Settings → Floating chat button: which options the desktop button offers (the mobile tab bar always has both) --}}
    @php($floatWa = $whatsapp && ($settings['float_whatsapp'] ?? '1') !== '0')
    @php($floatConsult = $consultOn && ($settings['float_consult'] ?? '1') !== '0')

    @include('site::partials.offer')

    <header class="sticky top-0 z-40 {{ $nav_active === 'home' ? 'hdr-over' : 'border-b border-line bg-surface' }}" @if ($nav_active === 'home') data-hdr-over @endif>
      <div class="container-x flex h-16 items-center gap-4 lg:h-[72px] lg:gap-4 xl:gap-8">
        @include('site::partials.brand', ['href' => '/'])

        <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('site::layout.main_nav') }}">
          <a href="/projects" class="nav-link" @if ($nav_active === 'projects' && ! $onType) aria-current="page" @endif>{{ __('site::layout.nav_projects') }}</a>
          <div class="group relative">
            <button type="button" class="nav-link" aria-haspopup="true" @if ($onType) aria-current="page" @endif>{{ __('site::layout.nav_listings') }} @include('site::partials.icon', ['name' => 'chevron-down', 'class' => 'size-3.5 text-muted-fg'])</button>
            <div class="invisible absolute top-full left-0 z-50 min-w-52 pt-2 opacity-0 transition duration-150 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
              <ul class="rounded-2xl border border-line bg-surface p-2 shadow-lift">
                @foreach ($types as $t)<li><a href="{{ $t['href'] }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-text hover:bg-fill hover:text-fg">{{ $t['label'] }}</a></li>@endforeach
              </ul>
            </div>
          </div>
          <a href="/map" class="nav-link" @if ($nav_active === 'map') aria-current="page" @endif>{{ __('site::layout.nav_map') }}</a>
          <a href="/gallery" class="nav-link" @if ($nav_active === 'gallery') aria-current="page" @endif>{{ __('site::layout.nav_gallery') }}</a>
          <a href="/about" class="nav-link" @if ($nav_active === 'about') aria-current="page" @endif>{{ __('site::layout.nav_about') }}</a>
        </nav>

        <div class="ml-auto flex items-center gap-0.5 min-[400px]:gap-2 sm:gap-3">
          @include('site::partials.notif-bell')
          <span class="hidden lg:inline-flex">@include('site::partials.mode-toggle')</span>
          {{-- Account, on every screen: a guest opens the login sheet; a member gets their menu on desktop and a link to their profile on phones --}}
          @if ($acct)
            @include('account::partials.user-menu')
            <a href="/account/profile" aria-label="{{ __('account::auth.menu_profile') }}" class="inline-flex size-9 items-center justify-center rounded-full ring-1 ring-line transition-shadow hover:ring-action min-[400px]:size-10 lg:hidden">@include('account::partials.avatar', ['member' => $acct, 'size' => 30])</a>
          @else
            <button type="button" data-auth-open="login" aria-label="{{ __('account::auth.header_login') }}" class="inline-flex size-9 items-center justify-center rounded-full text-fg transition-colors hover:bg-fill min-[400px]:size-10 lg:size-10">@include('site::partials.icon', ['name' => 'user', 'class' => 'size-[22px]'])</button>
          @endif
          {{-- Language toggle: `?lang=` is remembered by the SetLocale middleware --}}
          @php($otherLocale = $locale === 'bn' ? 'en' : 'bn')
          <a href="{{ \Modules\Site\Site::localeUrl($otherLocale) }}" hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}" rel="nofollow" aria-label="{{ __('site::layout.language') }}: {{ \Modules\Site\Site::LOCALES[$otherLocale] }}" class="inline-flex h-9 min-w-11 items-center justify-center rounded-full border border-line bg-fill px-3 text-sm font-semibold text-fg transition-colors hover:border-action lg:hidden">{{ \Modules\Site\Site::LOCALES[$otherLocale] }}</a>
          <span class="hidden items-center overflow-hidden rounded-full border border-line text-xs font-semibold leading-none lg:flex" role="group" aria-label="{{ __('site::layout.language') }}">
            @foreach (\Modules\Site\Site::LOCALES as $code => $label)
              <a href="{{ \Modules\Site\Site::localeUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" rel="nofollow" class="px-2.5 py-2 transition-colors min-[400px]:px-3 {{ $code === $locale ? 'bg-action text-action-fg' : 'text-muted-fg hover:text-fg' }}" @if ($code === $locale) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
          </span>
          <span class="hidden lg:block">@include('site::partials.cta', ['kind' => 'consult', 'class' => 'btn-sm', 'fx' => 'glow', 'ctaShort' => __('site::layout.nav_consult')])</span>
        </div>
      </div>
    </header>

    <main>
      @yield('content')
    </main>

    @include('site::partials.app-promo', ['gap' => trim($__env->yieldContent('app_gap', 'mt-6 lg:mt-8'))])

    {{-- Footer --}}
    <footer class="mt-10 lg:mt-14">
      {{-- Full-width photograph with one white card: who we are and the two ways to reach us --}}
      <section class="relative isolate overflow-hidden">
        <img src="/images/premium/l-pool.webp" alt="" width="2000" height="1333" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover" />
        <div class="container-x py-12 lg:py-20">
          <div class="hero-card">
            <a href="/" class="inline-flex items-center">
              @if ($settings['logo'] ?? '')
                <img src="{{ \Modules\Site\Site::asset($settings['logo']) }}" alt="" class="size-10 rounded-xl bg-surface object-contain p-1" width="40" height="40" loading="lazy" /><span class="ml-2.5 text-lg font-semibold">{{ $site_name }}</span>
              @else
                <span class="logo-light">{!! \Modules\Site\Site::logo('logo-full', 'h-10 w-auto') !!}</span><span class="logo-dark">{!! \Modules\Site\Site::logo('logo-full-on-dark', 'h-10 w-auto') !!}</span>
              @endif
            </a>
            <p class="mt-4 text-base leading-relaxed text-text">{{ $settings['about_text'] ? \Illuminate\Support\Str::words($settings['about_text'], 18) : __('site::layout.footer_blurb_short') }}</p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
              @include('site::partials.cta', ['kind' => 'wa'])
              @include('site::partials.cta', ['kind' => 'call'])
              @include('site::partials.cta', ['kind' => 'consult'])
            </div>
          </div>
        </div>
      </section>

      <div class="bg-surface"><div class="container-x">
        <div class="grid gap-10 py-12 sm:grid-cols-2 {{ $services->count() ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }}">
          <div>
            <h2 class="text-sm font-bold uppercase tracking-[0.1em] text-fg">{{ __('site::layout.footer_listings') }}</h2>
            <ul class="mt-4 space-y-3 text-[15px]">
              <li><a href="/projects" class="text-text hover:text-fg hover:underline">{{ __('site::common.all_projects') }}</a></li>
              @foreach ($types as $t)<li><a href="{{ $t['href'] }}" class="text-text hover:text-fg hover:underline">{{ $t['label'] }}</a></li>@endforeach
              <li><a href="/map" class="text-text hover:text-fg hover:underline">{{ __('site::layout.interactive_project_map') }}</a></li>
            </ul>
          </div>
          <div>
            <h2 class="text-sm font-bold uppercase tracking-[0.1em] text-fg">{{ __('site::layout.company') }}</h2>
            <ul class="mt-4 space-y-3 text-[15px]">
              <li><a href="/about" class="text-text hover:text-fg hover:underline">{{ __('site::layout.about_us') }}</a></li>
              @if (\Modules\Site\Site::showTeam())<li><a href="/about#team" class="text-text hover:text-fg hover:underline">{{ __('site::common.our_team') }}</a></li>@endif
              <li><a href="/gallery" class="text-text hover:text-fg hover:underline">{{ __('site::common.gallery') }}</a></li>
              @if (\Modules\Site\Site::app())<li><a href="/app" class="text-text hover:text-fg hover:underline">{{ __('site::layout.app_footer') }}</a></li>@endif
              <li><a href="/contact" class="text-text hover:text-fg hover:underline">{{ __('site::common.contact_us') }}</a></li>
            </ul>
          </div>
          <div>
            <h2 class="text-sm font-bold uppercase tracking-[0.1em] text-fg">{{ __('site::layout.support') }}</h2>
            <ul class="mt-4 space-y-3 text-[15px]">
              <li><a href="/consultation" class="text-text hover:text-fg hover:underline">{{ __('site::layout.free_consultation') }}</a></li>
              <li><a href="/contact" class="text-text hover:text-fg hover:underline">{{ __('site::layout.book_site_visit') }}</a></li>
              <li><a href="/#faq" class="text-text hover:text-fg hover:underline">{{ __('home::index.faq') }}</a></li>
            </ul>
          </div>
          @if ($services->count())
          <div>
            <h2 class="text-sm font-bold uppercase tracking-[0.1em] text-fg">{{ __('service::service.other_services') }}</h2>
            <ul class="mt-4 space-y-3 text-[15px]">
              @foreach ($services as $service)<li><a href="{{ $service->url() }}" class="text-text hover:text-fg hover:underline">{{ $service->text('title') }}</a></li>@endforeach
            </ul>
          </div>
          @endif
          <div>
            <h2 class="text-sm font-bold uppercase tracking-[0.1em] text-fg">{{ __('site::layout.footer_contact') }}</h2>
            <ul class="mt-4 space-y-3 text-[15px] text-text">
              @if ($phone)<li>{{ __('site::layout.hotline') }}: <a href="tel:{{ $phone }}" class="font-medium text-fg hover:underline">{{ $phone }}</a></li>@endif
              @if ($settings['email'] ?? '')<li><a href="mailto:{{ $settings['email'] }}" class="hover:text-fg">{{ $settings['email'] }}</a></li>@endif
              @if ($settings['address'] ?? '')<li>{{ $settings['address'] }}</li>@endif
            </ul>
            <div class="mt-4 flex flex-wrap gap-2">
              @foreach (['facebook_url' => 'facebook', 'instagram_url' => 'instagram', 'youtube_url' => 'youtube', 'tiktok_url' => 'tiktok'] as $key => $icon)
                @if ($settings[$key] ?? '')
                  <a href="{{ $settings[$key] }}" target="_blank" rel="noreferrer" aria-label="{{ ucfirst($icon) }}" class="flex size-10 items-center justify-center rounded-full border border-line bg-surface text-fg transition-colors hover:bg-action hover:text-action-fg">@include('site::partials.icon', ['name' => $icon, 'class' => 'size-[18px]'])</a>
                @endif
              @endforeach
            </div>
          </div>
        </div>

      </div></div>
      <div class="bg-fill"><div class="container-x flex flex-col gap-3 py-6 pb-24 text-sm text-text md:flex-row md:items-center md:justify-between lg:pb-28">
          <p>© {{ date('Y') }} {{ $site_name }}. {{ __('site::layout.all_rights_reserved') }}</p>
          <p class="flex gap-5"><a href="/privacy" class="hover:text-fg">{{ __('site::layout.privacy_policy') }}</a><a href="/terms" class="hover:text-fg">{{ __('site::layout.terms_of_service') }}</a></p>
        </div>
      </div>
    </footer>

    {{-- Mobile: bottom tab bar with the raised Consult button in the middle --}}
    <nav class="fixed inset-x-0 bottom-0 z-40 rounded-t-3xl border-t border-line bg-surface lg:hidden" aria-label="{{ __('site::layout.quick_navigation') }}" style="padding-bottom: env(safe-area-inset-bottom, 0px)">
      <div class="grid h-16 grid-cols-5 items-end px-2">
        @php($tab = fn ($href, $icon, $label, $active) => compact('href', 'icon', 'label', 'active'))
        @foreach ([$tab('/', 'home', __('site::layout.nav_home'), $nav_active === 'home'), $tab('/projects', 'building', __('site::layout.nav_listings'), $nav_active === 'projects' || $onType)] as $t)
          <a href="{{ $t['href'] }}" class="flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium {{ $t['active'] ? 'text-fg' : 'text-muted-fg' }}" @if ($t['active']) aria-current="page" @endif>
            @include('site::partials.icon', ['name' => $t['icon'], 'class' => 'size-5'])<span>{{ $t['label'] }}</span>
            <span class="size-1 rounded-full {{ $t['active'] ? 'bg-accent' : 'bg-transparent' }}"></span>
          </a>
        @endforeach
        <button type="button" data-chooser-toggle aria-haspopup="dialog" class="flex flex-col items-center gap-1 pb-2 text-[11px] font-semibold text-fg">
          <span class="fab fab-sm -mt-6 inline-flex size-14 items-center justify-center rounded-full ring-4 ring-white">
            <span class="fab-aura" aria-hidden="true"></span>
            <span class="fab-wave" style="--d: 0s" aria-hidden="true"></span><span class="fab-wave" style="--d: 1.1s" aria-hidden="true"></span>
            <span class="fab-face">@include('site::partials.icon', ['name' => 'message-circle', 'class' => 'size-6']) <span class="fab-tap" aria-hidden="true"></span></span>
          </span>
          <span>{{ __('site::layout.nav_consult') }}</span>
        </button>
        @foreach ([$tab('/map', 'map', __('site::layout.nav_map'), $nav_active === 'map')] as $t)
          <a href="{{ $t['href'] }}" class="flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium {{ $t['active'] ? 'text-fg' : 'text-muted-fg' }}" @if ($t['active']) aria-current="page" @endif>
            @include('site::partials.icon', ['name' => $t['icon'], 'class' => 'size-5'])<span>{{ $t['label'] }}</span>
            <span class="size-1 rounded-full {{ $t['active'] ? 'bg-accent' : 'bg-transparent' }}"></span>
          </a>
        @endforeach
        <button type="button" data-open-dialog="menu-sheet" aria-haspopup="dialog" class="flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-fg">
          @include('site::partials.icon', ['name' => 'menu', 'class' => 'size-5'])<span>{{ __('site::layout.nav_menu') }}</span><span class="size-1"></span>
        </button>
      </div>
    </nav>

    {{-- Desktop: the one floating button --}}
    @if ($whatsapp || $consultOn)
      @if ($floatWa || $floatConsult)
      <button type="button" data-chooser-toggle data-fab aria-haspopup="dialog" aria-expanded="false" aria-label="{{ __('site::layout.chooser_title') }}" class="fab fixed right-6 bottom-6 z-40 hidden lg:block">
        <span class="fab-aura" aria-hidden="true"></span>
        <span class="fab-wave" style="--d: 0s" aria-hidden="true"></span><span class="fab-wave" style="--d: 0.93s" aria-hidden="true"></span><span class="fab-wave" style="--d: 1.86s" aria-hidden="true"></span>
        <span class="fab-face">@include('site::partials.icon', ['name' => 'message-circle', 'class' => 'size-6']) <span class="fab-tap" aria-hidden="true"></span></span>
        <span class="fab-bubble" aria-hidden="true">{{ __('site::layout.chooser_title') }}</span>
      </button>
      @endif

      {{-- ConsultSheet: WhatsApp or book. Bottom sheet on phones, small card over the button on desktop. --}}
      <dialog data-chooser class="sheet chooser" aria-label="{{ __('site::layout.chooser_title') }}">
        <div class="p-6">
          <div class="flex items-start justify-between gap-4">
            <div><h2 class="text-xl text-fg font-semibold">{{ __('site::layout.chooser_title') }}</h2><p class="mt-1 text-sm text-muted-fg">{{ __('site::layout.chooser_text') }}</p></div>
            <button type="button" data-dialog-close aria-label="{{ __('site::layout.close') }}" class="-mt-1 -mr-1 inline-flex size-9 shrink-0 items-center justify-center rounded-full text-muted-fg hover:bg-fill">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
          </div>
          <div class="mt-5 flex flex-col gap-3">
            @include('site::partials.cta', ['kind' => 'wa', 'class' => 'w-full '.($floatWa ? '' : 'lg:hidden')])
            @include('site::partials.cta', ['kind' => 'call', 'class' => 'w-full'])
            @include('site::partials.cta', ['kind' => 'consult', 'class' => 'w-full '.($floatConsult ? '' : 'lg:hidden')]) 
          </div>
          <p class="mt-4 text-center text-sm text-muted-fg">{{ __('site::layout.replies_fast') }}</p>
        </div>
      </dialog>
    @endif

    {{-- Mobile menu sheet: what the tab bar has no room for --}}
    <dialog id="menu-sheet" class="sheet" aria-label="{{ __('site::layout.nav_menu') }}">
      <div class="p-6">
        <div class="flex items-center justify-between"><h2 class="text-xl text-fg font-semibold">{{ __('site::layout.nav_menu') }}</h2><button type="button" data-dialog-close aria-label="{{ __('site::layout.close') }}" class="inline-flex size-9 items-center justify-center rounded-full text-muted-fg hover:bg-fill">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button></div>
        @if ($acct)
          <div class="mt-4 flex items-center gap-3 rounded-2xl bg-fill p-3">@include('account::partials.avatar', ['member' => $acct, 'size' => 44])<div class="min-w-0"><p class="truncate font-semibold text-fg">{{ $acct->displayName() }}</p><p class="truncate text-sm text-muted-fg">{{ $acct->email ?: \Modules\Account\Support\Identifier::local($acct->phone) }}</p></div></div>
          <ul class="mt-2 divide-y divide-line text-[15px] font-medium text-fg">
            <li><a href="/account/saved" class="flex items-center justify-between py-3.5">{{ __('account::auth.menu_saved') }} @include('site::partials.icon', ['name' => 'heart', 'class' => 'size-5 text-muted-fg'])</a></li>
            <li><a href="/account/profile" class="flex items-center justify-between py-3.5">{{ __('account::auth.menu_profile') }} @include('site::partials.icon', ['name' => 'user', 'class' => 'size-5 text-muted-fg'])</a></li>
            <li><form method="post" action="/logout">@csrf<button type="submit" class="flex w-full items-center justify-between py-3.5 text-left">{{ __('account::auth.menu_logout') }} @include('site::partials.icon', ['name' => 'log-out', 'class' => 'size-5 text-muted-fg'])</button></form></li>
          </ul>
        @else
          <div class="mt-4 grid grid-cols-2 gap-3"><button type="button" data-auth-open="login" class="btn-consult btn-sm">{{ __('account::auth.menu_login') }}</button><button type="button" data-auth-open="register" class="btn-wa btn-sm !bg-surface !text-fg ring-1 ring-line hover:!bg-fill">{{ __('account::auth.menu_signup') }}</button></div>
        @endif
        <ul class="mt-2 divide-y divide-line text-[15px] font-medium text-fg">
          <li>@include('site::partials.mode-toggle', ['row' => true])</li>
          @foreach ($types as $t)<li><a href="{{ $t['href'] }}" class="flex items-center justify-between py-3.5">{{ $t['label'] }} @include('site::partials.icon', ['name' => 'chevron-right', 'class' => 'size-4 text-muted-fg'])</a></li>@endforeach
          @foreach ([['/gallery', __('site::layout.nav_gallery')], ['/about', __('site::layout.nav_about')], ['/contact', __('site::layout.contact')], ['/privacy', __('site::layout.privacy_policy')], ['/terms', __('site::layout.terms_of_service')]] as [$href, $label])
            <li><a href="{{ $href }}" class="flex items-center justify-between py-3.5">{{ $label }} @include('site::partials.icon', ['name' => 'chevron-right', 'class' => 'size-4 text-muted-fg'])</a></li>
          @endforeach
          @if ($phone)<li><a href="tel:{{ $phone }}" class="flex items-center justify-between py-3.5">{{ __('site::layout.call_us') }} <span class="text-muted-fg">{{ $phone }}</span></a></li>@endif
        </ul>
      </div>
    </dialog>

    @include('site::partials.notif-dialog')

    @include('site::partials.share-popover')
    @unless ($acct)@include('account::partials.auth-dialog')@endunless

    {{-- Lightbox for galleries: arrows, swipe, keyboard, backdrop --}}
    <div data-lightbox hidden class="fixed inset-0 z-[70] flex touch-pan-y items-center justify-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="{{ __('site::layout.nav_gallery') }}">
      <button type="button" data-lightbox-close aria-label="{{ __('site::common.close') }}" class="absolute top-4 right-4 inline-flex size-11 items-center justify-center rounded-full bg-surface/10 text-white hover:bg-surface/20">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
      <button type="button" data-lightbox-prev aria-label="{{ __('site::layout.prev') }}" class="absolute top-1/2 left-3 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-surface/10 text-white hover:bg-surface/20 sm:inline-flex">@include('site::partials.icon', ['name' => 'chevron-left', 'class' => 'size-5'])</button>
      <button type="button" data-lightbox-next aria-label="{{ __('site::layout.next') }}" class="absolute top-1/2 right-3 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-surface/10 text-white hover:bg-surface/20 sm:inline-flex">@include('site::partials.icon', ['name' => 'chevron-right', 'class' => 'size-5'])</button>
      <img data-lightbox-img src="" alt="" class="max-h-[84svh] max-w-full rounded-2xl object-contain select-none" draggable="false" />
      <p class="pointer-events-none absolute inset-x-0 bottom-4 px-16 text-center text-sm text-white/80"><span data-lightbox-caption></span> <span data-lightbox-counter class="text-white/60"></span></p>
    </div>
    @includeIf('consultation::partials.launcher')
    <div hidden data-account-labels data-working="{{ __('account::auth.working') }}" data-error="{{ __('account::auth.generic_error') }}" data-too-many="{{ __('account::auth.too_many_short') }}"
         data-save-prompt="{{ __('account::auth.save_prompt') }}" data-added="{{ __('account::saved.added') }}" data-removed="{{ __('account::saved.removed') }}" data-photo-saved="{{ __('account::profile.photo_saved') }}"></div>
    <div data-toast-region aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-24 z-[95] flex justify-center px-4 lg:bottom-8"></div>
    @stack('scripts')
  </body>
</html>

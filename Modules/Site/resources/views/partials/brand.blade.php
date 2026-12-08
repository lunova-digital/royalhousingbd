{{-- @include('site::partials.brand', ['href' => '/']) — the logo: the full wordmark on every screen size.
     An uploaded logo (Settings → Brand) still wins over the bundled one. --}}
<a href="{{ $href }}" class="flex shrink-0 items-center">
  @if ($settings['logo'] ?? '')
    <img src="{{ \Modules\Site\Site::asset($settings['logo']) }}" alt="" aria-hidden="true" class="size-10 rounded-xl object-contain" width="40" height="40" />
    <span class="ml-2.5 num text-[17px] leading-none text-fg {{ ($hideName ?? false) ? 'hidden sm:block' : '' }}">{{ $site_name }}</span>
  @else
    <span class="logo-light">{!! \Modules\Site\Site::logo('logo-full', 'h-10 w-auto') !!}</span><span class="logo-dark">{!! \Modules\Site\Site::logo('logo-full-on-dark', 'h-10 w-auto') !!}</span>
  @endif
</a>

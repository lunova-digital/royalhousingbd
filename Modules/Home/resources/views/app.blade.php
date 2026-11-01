@extends('site::layouts.app')
@section('content')
@include('site::partials.page-hero', ['crumbs' => [[__('home::app.eyebrow'), null]], 'chip' => __('home::app.eyebrow'), 'title' => __('home::app.heading'), 'text' => __('home::app.text')])

<section class="container-x pt-6 pb-4">
  <a href="{{ $app['url'] }}" download="{{ $app['name'] }}" class="app-badge">
    @include('site::partials.icon', ['name' => 'smartphone', 'class' => 'size-7'])
    <span class="flex flex-col text-left leading-tight"><span class="text-[11px] font-medium tracking-wide uppercase opacity-70">{{ __('home::app.download') }}</span><span class="text-base font-semibold">{{ __('site::layout.app_badge_name') }}</span></span>
    @include('site::partials.icon', ['name' => 'download', 'class' => 'size-5 opacity-80'])
  </a>
  <p class="mt-3 text-[13px] text-muted-fg">{{ __('site::layout.app_meta', ['v' => $app['version'], 'size' => $app['size'], 'a' => $app['android']]) }}</p>
</section>

<section class="container-x section">
  <h2 class="section-title">{{ __('home::app.steps_title') }}</h2>
  <ol class="mt-8 grid gap-5 sm:grid-cols-3">
    @foreach ([1, 2, 3] as $n)
      <li class="card p-6">
        <span class="grid size-10 place-items-center rounded-full bg-action font-semibold text-action-fg">{{ \Modules\Site\Site::digits((string) $n) }}</span>
        <h3 class="mt-4 text-lg font-semibold text-fg">{{ __('home::app.step'.$n.'_title') }}</h3>
        <p class="mt-1.5 text-[15px] text-muted-fg">{{ __('home::app.step'.$n.'_text') }}</p>
      </li>
    @endforeach
  </ol>
</section>

<section class="container-x pb-6">
  <div class="rounded-[24px] border border-line bg-surface p-6 sm:p-8">
    <h2 class="text-lg font-semibold text-fg">{{ __('home::app.need_title') }}</h2>
    <ul class="mt-3 space-y-2 text-[15px] text-muted-fg">
      <li>{{ __('home::app.need_android', ['a' => $app['android']]) }}</li>
      <li>{{ __('home::app.need_free') }}</li>
      <li>{{ __('home::app.need_updates') }}</li>
    </ul>
    <p class="mt-5 text-xs text-muted-fg">{{ __('home::app.checksum') }}: <code class="break-all select-all">{{ $app['sha256'] }}</code></p>
  </div>
</section>
@endsection

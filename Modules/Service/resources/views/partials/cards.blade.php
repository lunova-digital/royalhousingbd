{{-- Marketing cards for the other services (Lift, Generator, …). @include('service::partials.cards', ['services' => $services])
     Each card: photo, title, one line, optional price, two or three ticks, then WhatsApp (pre-filled with the service) and Call.
     Both buttons use the numbers set under Settings; a missing number hides its button. --}}
@php($cardServices = collect($services ?? [])->values())
@if ($cardServices->isNotEmpty())
@php($cols = [1 => 'sm:max-w-xl', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3'][min(3, $cardServices->count())])
<section id="services" class="container-x pb-14 reveal lg:pb-24">
  <div class="border-t border-line pt-14 lg:pt-20">
    @include('site::partials.section-heading', ['eyebrow' => __('service::service.cards_eyebrow'), 'title' => __('service::service.other_services'), 'text' => __('service::service.cards_text')])
    <div data-stagger class="mt-10 grid gap-6 {{ $cols }}">
      @foreach ($cardServices as $service)
        @php($img = $service->image ?: ($service->gallery[0] ?? ''))
        @php($title = $service->text('title'))
        @php($price = $service->text('price'))
        @php($wa = ($settings['whatsapp_number'] ?? '') ? \Modules\Site\Site::whatsapp($settings, __('service::service.whatsapp_message', ['service' => $title])) : '')
        @php($phone = trim((string) ($settings['phone'] ?? '')))
        <article class="svc-card card group lift relative flex h-full flex-col overflow-hidden">
          <div class="svc-media relative aspect-[16/10] overflow-hidden rounded-t-[20px] bg-fill">
            @if ($img)<img src="{{ \Modules\Site\Site::asset($img) }}" alt="" width="800" height="500" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.05]" />@endif
            <span class="svc-pill absolute top-3 left-3">{{ __('service::service.cards_badge') }}</span>
          </div>
          <div class="flex flex-1 flex-col p-5 sm:p-6">
            <h3 class="text-[22px] leading-tight text-fg font-semibold"><a href="{{ $service->url() }}" class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink-950">{{ $title }}</a></h3>
            @if ($service->text('summary') !== '')<p class="mt-2 line-clamp-3 text-[15px] leading-relaxed text-muted-fg">{{ $service->text('summary') }}</p>@endif
            @if ($price !== '')<p class="mt-4 num text-lg leading-none text-fg">{!! \Modules\Site\Site::price($price) !!}</p>@endif
            @if ($ticks = array_slice($service->benefitList(), 0, 3))
              <ul class="mt-4 grid gap-1.5 text-sm text-text">
                @foreach ($ticks as $tick)<li class="flex items-start gap-2"><span class="mt-0.5 shrink-0 text-accent">@include('site::partials.icon', ['name' => 'check', 'class' => 'size-4'])</span><span>{{ $tick }}</span></li>@endforeach
              </ul>
            @endif
            <div class="mt-auto grid grid-cols-2 gap-3 pt-6 {{ ($wa && $phone) ? '' : 'sm:grid-cols-1' }}">
              @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noreferrer" class="btn-wa btn-sm relative z-10 !px-3">@include('site::partials.icon', ['name' => 'whatsapp', 'class' => 'size-[18px]']) {{ __('service::service.cards_whatsapp') }}</a>@endif
              @if ($phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="btn-call relative z-10">@include('site::partials.icon', ['name' => 'phone', 'class' => 'size-[18px]']) {{ __('service::service.cards_call') }}</a>@endif
            </div>
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- Announcements: the offer pop-up on a visitor's first visit (one announcement marked "pop-up"), which then settles into the top bar; the bar carries every active announcement. --}}
@php($offers = \Modules\Site\Site::offers())
@if ($offers->count())
@php($many = $offers->count() > 1)
{{-- The pop-up opens on the home page, every visit, unless the visitor ticked "don't show this again" --}}
@php($popup = request()->is('/') ? $offers->firstWhere('popup', true) : null)
<div class="ticker-wrap" data-ticker-wrap @if ($popup) data-await @endif>
<div data-ticker class="ticker relative overflow-hidden bg-ink-950 text-white" role="region" aria-roledescription="carousel" aria-label="{{ __('site::layout.ticker_label') }}">
  <div class="container-x relative flex h-12 items-center gap-2.5 text-[13px] font-medium sm:h-10 sm:gap-4">
    <span class="ticker-badge"><span class="ticker-dot" aria-hidden="true"></span><span class="ticker-badge-label">{{ __('site::layout.ticker_label') }}</span></span>
    <div class="relative h-full min-w-0 flex-1 overflow-hidden" data-ticker-stage>
      @foreach ($offers as $i => $item)
        <div class="ticker-item" @if ($i === 0) data-on @endif data-ticker-item @if ($many) role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $offers->count() }}" @endif>
          @if ($item->link)<a href="{{ $item->link }}" class="ticker-link"><span class="ticker-text">{{ $item->text }}</span> <span class="ticker-arrow" aria-hidden="true">@include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-3.5'])</span></a>@else<span class="ticker-text">{{ $item->text }}</span>@endif
        </div>
      @endforeach
    </div>
    @if ($many)
      <div class="flex items-center gap-1">
        <button type="button" data-ticker-prev aria-label="{{ __('site::layout.ticker_prev') }}" class="ticker-nav ticker-step">@include('site::partials.icon', ['name' => 'chevron-left', 'class' => 'size-4'])</button>
        <div class="ticker-dots" role="group">
          @foreach ($offers as $i => $item)<button type="button" data-ticker-dot="{{ $i }}" aria-label="{{ __('site::layout.ticker_go', ['n' => $i + 1]) }}" @if ($i === 0) aria-current="true" @endif class="ticker-pip"><span></span></button>@endforeach
        </div>
        <button type="button" data-ticker-next aria-label="{{ __('site::layout.ticker_next') }}" class="ticker-nav ticker-step">@include('site::partials.icon', ['name' => 'chevron-right', 'class' => 'size-4'])</button>
      </div>
    @endif
    <button type="button" data-ticker-dismiss aria-label="{{ __('site::layout.dismiss') }}" class="ticker-nav">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-4'])</button>
  </div>
</div>
</div>

@if ($popup)
@php($title = $popup->title ?: $popup->text)
@php($key = $popup->id.'-'.$popup->updated_at->timestamp)
@php($wa = preg_replace('/\D+/', '', (string) ($settings['whatsapp_number'] ?? '')) !== '' ? \Modules\Site\Site::whatsapp($settings, __('site::layout.offer_wa_message', ['offer' => $title])) : '')
{{-- A visitor who opted out of this offer gets the bar straight away, before the page paints --}}
<script>try{if(localStorage.getItem('rh-offer-off')==='{{ $key }}')document.querySelector('[data-ticker-wrap]').removeAttribute('data-await')}catch(e){}</script>
<dialog class="offer-dialog" data-offer data-offer-key="{{ $key }}" aria-labelledby="offer-title">
  <button type="button" data-offer-close aria-label="{{ __('site::layout.offer_close') }}" class="offer-x">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
  @if ($popup->image)
    <div class="offer-media"><img src="{{ \Modules\Site\Site::asset($popup->image) }}" alt="" width="1600" height="900" decoding="async" /></div>

 
  @else
    <div class="offer-media offer-media-plain" aria-hidden="true">@include('site::partials.icon', ['name' => 'tag', 'class' => 'size-14'])</div>
  @endif
  <div class="offer-body">
    <p class="ticker-badge offer-badge"><span class="ticker-dot" aria-hidden="true"></span>{{ __('site::layout.ticker_label') }}</p>
    <h2 id="offer-title" class="offer-title">{{ $title }}</h2>
    @if ($popup->details)<p class="offer-details">{{ $popup->details }}</p>@endif
    <div class="offer-actions">
      @if ($popup->link)
        <a href="{{ $popup->link }}" data-offer-close class="btn-consult">{{ $popup->button_text ?: __('site::layout.offer_cta') }} @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
      @elseif ($wa)
        <a href="{{ $wa }}" target="_blank" rel="noopener" data-offer-close class="btn-wa">{{ $popup->button_text ?: __('site::layout.offer_wa') }}</a>
      @endif
      <button type="button" data-offer-close class="offer-later">{{ __('site::layout.offer_later') }}</button>
    </div>
    <label class="offer-never"><input type="checkbox" data-offer-never /> {{ __('site::layout.offer_never') }}</label>
  </div>
</dialog>
@endif
@endif

{{-- The offer pop-up (the announcement marked "pop-up"): opens on the home page unless the visitor opted out. --}}
@php($offers = \Modules\Site\Site::offers())
@if ($offers->count())
{{-- The pop-up opens on the home page, every visit, unless the visitor ticked "don't show this again" --}}
@php($popup = request()->is('/') ? $offers->firstWhere('popup', true) : null)

@if ($popup)
@php($title = $popup->title ?: $popup->text)
@php($key = $popup->id.'-'.$popup->updated_at->timestamp)
@php($wa = preg_replace('/\D+/', '', (string) ($settings['whatsapp_number'] ?? '')) !== '' ? \Modules\Site\Site::whatsapp($settings, __('site::layout.offer_wa_message', ['offer' => $title])) : '')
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

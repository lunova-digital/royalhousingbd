{{-- The notification panel: a card under the bell on desktop, a bottom sheet on phones. Server-rendered; guests need nothing. --}}
@php($notices = \Modules\Site\Site::notices())
@php($member = auth('member')->user())
<dialog id="notif-dialog" class="notif-dialog" data-notif-dialog @if ($member) data-notif-seen-url="/account/notices/seen" data-notif-seen="{{ $member->notices_seen_at?->timestamp ?? 0 }}" @endif aria-labelledby="notif-heading">
  <div class="notif-grip" aria-hidden="true"><span></span></div>
  <div class="notif-head">
    <h2 id="notif-heading">{{ __('site::layout.notif_title') }}</h2>
    <button type="button" data-dialog-close aria-label="{{ __('site::layout.notif_close') }}" class="notif-close">@include('site::partials.icon', ['name' => 'x', 'class' => 'size-5'])</button>
  </div>
  <div class="notif-list">
    @forelse ($notices as $n)
      @php($when = \Modules\Site\Site::digits($n->published_at->diffForHumans()))
      <{{ $n->link ? 'a href='.json_encode($n->link) : 'div' }} class="notif-item" data-notif-t="{{ $n->published_at->timestamp }}">
        <span class="notif-dot" aria-hidden="true"></span>
        <span class="min-w-0 flex-1">
          <span class="notif-item-title">{{ $n->title }} <span class="notif-new">{{ __('site::layout.notif_new') }}</span></span>
          @if ($n->body)<span class="notif-item-body">{{ $n->body }}</span>@endif
          <time class="notif-item-time" datetime="{{ $n->published_at->toIso8601String() }}">{{ $when }}</time>
        </span>
        @if ($n->link)<span class="notif-go" aria-hidden="true">@include('site::partials.icon', ['name' => 'chevron-right', 'class' => 'size-4'])</span>@endif
      </{{ $n->link ? 'a' : 'div' }}>
    @empty
      <div class="notif-empty">
        <span class="notif-empty-icon" aria-hidden="true">@include('site::partials.icon', ['name' => 'bell', 'class' => 'size-7'])</span>
        <p class="font-semibold text-fg">{{ __('site::layout.notif_none') }}</p>
        <p class="mt-1 text-sm text-muted-fg">{{ __('site::layout.notif_none_hint') }}</p>
      </div>
    @endforelse
  </div>
</dialog>

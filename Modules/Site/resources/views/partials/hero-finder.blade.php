{{-- The homepage finder (@include with ['round' => true] for the rounded phone card): one slim bar. Pick a type and a budget from the two pickers, add an area if you like, and the button says how many properties match. --}}
@php($suggestLabels = ['listings' => __('site::layout.suggest_listings'), 'areas' => __('site::layout.suggest_areas'), 'all' => __('site::layout.suggest_all', ['q' => ':q']), 'none' => __('site::layout.suggest_none')])
@php($finderLabels = ['show' => trans_choice('site::layout.finder_show', 2, ['count' => ':count']), 'single' => trans_choice('site::layout.finder_show', 1, ['count' => ':count']), 'all' => __('site::layout.finder_show_all'), 'none' => __('site::layout.finder_none'), 'hint' => __('site::layout.finder_none_hint')])
@php($pickers = [
  ['name' => 'type', 'caption' => __('site::layout.finder_type'), 'icon' => 'home', 'all' => __('site::common.all'), 'options' => collect($types)->map(fn ($t) => [$t['key'], $t['label']])->all()],
  ['name' => 'budget', 'caption' => __('site::layout.finder_budget'), 'icon' => 'tag', 'all' => __('site::layout.search_any_budget'), 'options' => collect(\Modules\Listing\Support\Price::RANGES)->map(fn ($r) => [$r[0].'-'.$r[1], \Modules\Listing\Support\Price::rangeLabel($r[0], $r[1])])->all()],
])
<form action="/projects" method="get" role="search" data-finder data-search-suggest data-suggest-labels="{{ json_encode($suggestLabels, JSON_UNESCAPED_UNICODE) }}" data-finder-labels="{{ json_encode($finderLabels, JSON_UNESCAPED_UNICODE) }}" class="finder {{ ($round ?? false) ? 'finder-round' : '' }} relative text-fg">
  <div class="finder-bar">
    @foreach ($pickers as $p)
      <div class="finder-field" data-pick>
        <button type="button" class="finder-trigger" aria-haspopup="listbox" aria-expanded="false" data-pick-trigger>
          <span class="finder-ico">@include('site::partials.icon', ['name' => $p['icon'], 'class' => 'size-[18px]'])</span>
          <span class="min-w-0 flex-1 text-left"><span class="finder-caption">{{ $p['caption'] }}</span><span class="finder-value" data-pick-value>{{ $p['all'] }}</span></span>
          <span class="finder-chev">@include('site::partials.icon', ['name' => 'chevron-down', 'class' => 'size-4'])</span>
        </button>
        <div class="finder-menu" role="listbox" data-pick-menu hidden>
          @foreach ([['', $p['all']], ...$p['options']] as $i => [$value, $label])
            <label class="finder-option"><input type="radio" name="{{ $p['name'] }}" value="{{ $value }}" @checked($i === 0) /><span>{{ $label }}</span><span class="finder-tick">@include('site::partials.icon', ['name' => 'check', 'class' => 'size-4'])</span></label>
          @endforeach
        </div>
      </div>
    @endforeach
    <label class="finder-field finder-keyword">
      <span class="finder-ico">@include('site::partials.icon', ['name' => 'search', 'class' => 'size-[18px]'])</span>
      <span class="min-w-0 flex-1"><span class="finder-caption">{{ __('site::layout.finder_keyword') }}</span>
        <input type="search" name="q" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="{{ __('site::layout.search_placeholder') }}" class="finder-value block w-full bg-transparent outline-none placeholder:font-normal placeholder:text-muted-fg" /></span>
    </label>
    <button type="submit" class="finder-go" data-finder-go><span data-finder-label>{{ __('site::layout.finder_show_all') }}</span> @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])</button>
  </div>
  <p class="finder-hint mt-2.5 text-[13px] text-white/85" data-finder-hint aria-live="polite"></p>
  <div class="suggest" data-suggest-panel role="listbox" hidden></div>
</form>

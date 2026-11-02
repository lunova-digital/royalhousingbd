{{-- The homepage finder: pick a type and a budget as chips, add an area if you like, and see how many properties match before you go. --}}
@php($suggestLabels = ['listings' => __('site::layout.suggest_listings'), 'areas' => __('site::layout.suggest_areas'), 'all' => __('site::layout.suggest_all', ['q' => ':q']), 'none' => __('site::layout.suggest_none')])
@php($finderLabels = ['show' => trans_choice('site::layout.finder_show', 2, ['count' => ':count']), 'single' => trans_choice('site::layout.finder_show', 1, ['count' => ':count']), 'all' => __('site::layout.finder_show_all'), 'none' => __('site::layout.finder_none'), 'hint' => __('site::layout.finder_none_hint')])
<form action="/projects" method="get" role="search" data-finder data-search-suggest data-suggest-labels="{{ json_encode($suggestLabels, JSON_UNESCAPED_UNICODE) }}" data-finder-labels="{{ json_encode($finderLabels, JSON_UNESCAPED_UNICODE) }}" class="finder relative rounded-3xl bg-surface p-4 text-fg shadow-lift sm:p-5">
  <fieldset class="finder-group">
    <legend class="finder-label">{{ __('site::layout.finder_type') }}</legend>
    <div class="finder-chips">
      <label class="finder-chip"><input type="radio" name="type" value="" checked /><span>{{ __('site::common.all') }}</span></label>
      @foreach ($types as $t)<label class="finder-chip"><input type="radio" name="type" value="{{ $t['key'] }}" /><span>{{ $t['label'] }}</span></label>@endforeach
    </div>
  </fieldset>
  <fieldset class="finder-group mt-4">
    <legend class="finder-label">{{ __('site::layout.finder_budget') }}</legend>
    <div class="finder-chips">
      <label class="finder-chip"><input type="radio" name="budget" value="" checked /><span>{{ __('site::layout.search_any_budget') }}</span></label>
      @foreach (\Modules\Listing\Support\Price::RANGES as [$min, $max])<label class="finder-chip"><input type="radio" name="budget" value="{{ $min }}-{{ $max }}" /><span>{{ \Modules\Listing\Support\Price::rangeLabel($min, $max) }}</span></label>@endforeach
    </div>
  </fieldset>
  <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-stretch">
    <label class="finder-input relative flex min-w-0 flex-1 items-center gap-2 rounded-2xl border border-line bg-fill px-3.5">
      <span class="text-muted-fg">@include('site::partials.icon', ['name' => 'search', 'class' => 'size-4'])</span>
      <span class="sr-only">{{ __('site::layout.finder_keyword') }}</span>
      <input type="search" name="q" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="{{ __('site::layout.search_placeholder') }}" class="h-12 min-w-0 flex-1 bg-transparent text-sm text-fg outline-none placeholder:text-muted-fg" />
    </label>
    <button type="submit" class="btn-consult h-12 shrink-0 justify-center px-6 sm:min-w-[13rem]" data-finder-go>
      <span data-finder-label>{{ __('site::layout.finder_show_all') }}</span> @include('site::partials.icon', ['name' => 'arrow', 'class' => 'size-4'])
    </button>
  </div>
  <p class="finder-hint mt-2.5 text-[13px] text-muted-fg" data-finder-hint aria-live="polite"></p>
  <div class="suggest" data-suggest-panel role="listbox" hidden></div>
</form>

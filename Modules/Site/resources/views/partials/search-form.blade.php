{{-- The type + budget filters and keyword search that feed /projects, with suggestions as you type. @include('site::partials.search-form', ['pill' => bool, 'autofocus' => bool]) --}}
@php($pill = $pill ?? false)
@php($suggestLabels = ['listings' => __('site::layout.suggest_listings'), 'areas' => __('site::layout.suggest_areas'), 'all' => __('site::layout.suggest_all', ['q' => ':q']), 'none' => __('site::layout.suggest_none')])
<form action="/projects" method="get" role="search" data-search-suggest data-suggest-labels="{{ json_encode($suggestLabels, JSON_UNESCAPED_UNICODE) }}" class="relative grid grid-cols-2 gap-1 sm:flex sm:items-center {{ $pill ? 'rounded-3xl bg-surface p-1.5 shadow-lift sm:rounded-full' : 'rounded-3xl border border-line bg-fill p-1 sm:rounded-full' }}">
  <label class="relative min-w-0 shrink-0 border-r border-line">
    <span class="sr-only">{{ __('site::common.type') }}</span>
    <select name="type" class="h-11 w-full appearance-none rounded-full bg-transparent pr-6 pl-3 text-sm font-medium text-fg outline-none focus-visible:ring-2 focus-visible:ring-action sm:w-auto sm:max-w-[9rem] sm:pr-7 sm:pl-4">
      <option value="">{{ __('site::common.all') }}</option>
      @foreach ($types as $t)<option value="{{ $t['key'] }}">{{ $t['label'] }}</option>@endforeach
    </select>
    <span class="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-fg">@include('site::partials.icon', ['name' => 'chevron-down', 'class' => 'size-3.5'])</span>
  </label>
  <label class="relative min-w-0 shrink-0 sm:border-r sm:border-line">
    <span class="sr-only">{{ __('site::layout.search_budget') }}</span>
    <select name="budget" class="h-11 w-full appearance-none rounded-full bg-transparent pr-6 pl-3 text-sm font-medium text-fg outline-none focus-visible:ring-2 focus-visible:ring-action sm:w-auto sm:max-w-[10.5rem] sm:pr-7 sm:pl-4">
      <option value="">{{ __('site::layout.search_any_budget') }}</option>
      @foreach (\Modules\Listing\Support\Price::RANGES as [$min, $max])<option value="{{ $min }}-{{ $max }}">{{ \Modules\Listing\Support\Price::rangeLabel($min, $max) }}</option>@endforeach
    </select>
    <span class="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-fg">@include('site::partials.icon', ['name' => 'chevron-down', 'class' => 'size-3.5'])</span>
  </label>
  <div class="col-span-2 flex min-w-0 items-center gap-1 sm:contents">
    <input type="search" name="q" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="{{ __('site::layout.search_placeholder') }}" aria-label="{{ __('site::common.search') }}" @if ($autofocus ?? false) data-autofocus @endif class="h-11 min-w-0 flex-1 bg-transparent px-3 text-sm text-fg outline-none placeholder:text-muted-fg" />
    <button type="submit" class="btn-consult btn-sm h-11 shrink-0 px-4 sm:px-5" aria-label="{{ __('site::common.search') }}">@include('site::partials.icon', ['name' => 'search', 'class' => 'size-4']) <span class="hidden sm:inline">{{ __('site::common.search') }}</span></button>
  </div>
  <div class="suggest col-span-2" data-suggest-panel role="listbox" hidden></div>
</form>

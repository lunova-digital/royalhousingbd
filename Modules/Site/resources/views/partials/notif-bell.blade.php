{{-- The bell in the header. The red number (unread notices) is worked out in the browser from what this visitor last saw. --}}
<button type="button" data-notif-open data-label="{{ __('site::layout.notif_title') }}" data-label-unread="{{ __('site::layout.notif_unread', ['n' => ':n']) }}" aria-label="{{ __('site::layout.notif_title') }}" aria-haspopup="dialog" class="notif-bell relative inline-flex size-9 items-center justify-center rounded-full text-fg transition-colors hover:bg-fill min-[400px]:size-10">
  @include('site::partials.icon', ['name' => 'bell', 'class' => 'notif-bell-icon size-5'])
  <span class="notif-badge" data-notif-badge hidden aria-hidden="true"></span>
</button>

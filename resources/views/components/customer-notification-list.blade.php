<div class="overflow-hidden">
  <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-900">Notifications</h2>
    <button
      type="button"
      x-cloak
      x-show="unreadNotificationCount > 0"
      @click.stop="markAllNotificationsRead()"
      :disabled="notificationActionInProgress !== null"
      class="shrink-0 rounded-lg px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-luxe-primary transition-colors hover:bg-luxe-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent disabled:cursor-wait disabled:opacity-50"
    >
      Mark all as read
    </button>
  </div>

  <div
    x-cloak
    x-show="notificationsLoading"
    class="flex items-center gap-2 px-4 py-6 text-sm text-slate-600"
    role="status"
  >
    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
    </svg>
    Loading notifications...
  </div>

  <div
    x-cloak
    x-show="!notificationsLoading && notificationError"
    class="px-4 py-5"
    role="alert"
  >
    <p class="text-sm text-rose-700" x-text="notificationError"></p>
    <button
      type="button"
      @click.stop="notificationRetry ? notificationRetry() : loadNotifications()"
      class="mt-3 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
    >
      Retry
    </button>
  </div>

  <div
    x-cloak
    x-show="!notificationsLoading && !notificationError && notificationItems.length === 0"
    class="px-4 py-8 text-center"
  >
    <svg class="mx-auto h-6 w-6 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
      <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
    </svg>
    <p class="mt-2 text-sm font-medium text-slate-900">No notifications</p>
    <p class="mt-1 text-xs text-slate-500">Updates about your account will appear here.</p>
  </div>

  <ul
    x-cloak
    x-show="!notificationsLoading && !notificationError && notificationItems.length > 0"
    class="max-h-[min(65vh,26rem)] divide-y divide-slate-200 overflow-y-auto"
  >
    <template x-for="notification in notificationItems" :key="notification.id">
      <li
        class="border-l-4 px-4 py-3 transition-colors"
        :class="notification.read_at ? 'border-l-transparent bg-white' : 'border-l-luxe-accent bg-luxe-bg'"
      >
        <div class="flex items-start justify-between gap-3">
          <button
            type="button"
            @click.stop="openNotificationDetails(notification)"
            :disabled="notificationActionInProgress !== null"
            class="min-w-0 flex-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent disabled:cursor-wait"
          >
            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
              <span
                class="break-words text-sm"
                :class="notification.read_at ? 'font-medium text-slate-600' : 'font-semibold text-slate-900'"
                x-text="notification.title"
              ></span>
              <span
                class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-semibold uppercase tracking-[0.08em]"
                :class="notification.read_at ? 'bg-slate-100 text-slate-500' : 'bg-[#F3E9D3] text-[#7A5E2E]'"
                x-text="notification.read_at ? 'Read' : 'Unread'"
              ></span>
            </span>
            <span
              class="mt-1 block break-words text-xs leading-5"
              :class="notification.read_at ? 'text-slate-500' : 'text-slate-700'"
              x-text="notification.message"
            ></span>
            <time
              class="mt-2 block text-[10px] text-slate-500"
              :datetime="notification.created_at || ''"
              x-text="formatNotificationTime(notification.created_at)"
            ></time>
          </button>
        </div>
        <button
          x-cloak
          x-show="!notification.read_at"
          type="button"
          @click.stop="markNotificationRead(notification)"
          :disabled="notificationActionInProgress !== null"
          class="mt-2 inline-flex items-center rounded-full border border-luxe-accent/40 bg-white px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-luxe-primary transition-colors hover:bg-[#F3E9D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent disabled:cursor-wait disabled:opacity-50"
        >
          <span x-text="notificationActionInProgress === notification.id ? 'Updating...' : 'Mark as read'"></span>
        </button>
      </li>
    </template>
  </ul>

  @if (! empty($viewAllNotificationsUrl))
    <div class="border-t border-slate-200 px-4 py-3">
      <a
        href="{{ $viewAllNotificationsUrl }}"
        class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-[10px] font-semibold uppercase tracking-[0.1em] text-luxe-primary transition-colors hover:bg-luxe-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent"
      >
        View all notifications
      </a>
    </div>
  @endif
</div>

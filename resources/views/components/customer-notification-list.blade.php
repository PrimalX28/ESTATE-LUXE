<div class="overflow-hidden">
  <div class="flex items-center justify-between gap-3 border-b border-primary/10 px-4 py-3">
    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-primary">Notifications</h2>
    <button
      type="button"
      x-cloak
      x-show="unreadNotificationCount > 0"
      @click.stop="markAllNotificationsRead()"
      :disabled="notificationActionInProgress !== null"
      class="shrink-0 rounded-lg px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-accent transition-colors hover:bg-accent/10 disabled:cursor-wait disabled:opacity-50"
    >
      Mark all as read
    </button>
  </div>

  <div
    x-cloak
    x-show="notificationsLoading"
    class="flex items-center gap-2 px-4 py-6 text-sm text-primary/65"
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
    <svg class="mx-auto h-6 w-6 text-primary/35" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
      <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
    </svg>
    <p class="mt-2 text-sm font-medium text-primary">No notifications</p>
    <p class="mt-1 text-xs text-primary/60">Updates about your account will appear here.</p>
  </div>

  <ul
    x-cloak
    x-show="!notificationsLoading && !notificationError && notificationItems.length > 0"
    class="max-h-[min(65vh,26rem)] divide-y divide-primary/10 overflow-y-auto"
  >
    <template x-for="notification in notificationItems" :key="notification.id">
      <li
        class="px-4 py-3 transition-colors"
        :class="notification.read_at ? 'bg-white' : 'bg-accent/[0.06]'"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0 flex-1">
            <p class="break-words text-sm font-semibold text-primary" x-text="notification.title"></p>
            <p class="mt-1 break-words text-xs leading-5 text-primary/70" x-text="notification.message"></p>
            <time
              class="mt-2 block text-[10px] text-primary/55"
              :datetime="notification.created_at || ''"
              x-text="formatNotificationTime(notification.created_at)"
            ></time>
          </div>
          <span
            x-show="!notification.read_at"
            class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent"
            aria-label="Unread"
            title="Unread"
          ></span>
        </div>
        <button
          x-cloak
          x-show="!notification.read_at"
          type="button"
          @click.stop="markNotificationRead(notification)"
          :disabled="notificationActionInProgress !== null"
          class="mt-2 rounded-md py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-accent transition-colors hover:text-primary disabled:cursor-wait disabled:opacity-50"
        >
          <span x-text="notificationActionInProgress === notification.id ? 'Updating...' : 'Mark as read'"></span>
        </button>
        <span
          x-show="notification.read_at"
          class="mt-2 block text-[10px] font-medium uppercase tracking-[0.08em] text-primary/45"
        >
          Read
        </span>
      </li>
    </template>
  </ul>

  @if (! empty($viewAllNotificationsUrl))
    <div class="border-t border-primary/10 px-4 py-3">
      <a
        href="{{ $viewAllNotificationsUrl }}"
        class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-[10px] font-semibold uppercase tracking-[0.1em] text-accent transition-colors hover:bg-accent/10 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
      >
        View all notifications
      </a>
    </div>
  @endif
</div>

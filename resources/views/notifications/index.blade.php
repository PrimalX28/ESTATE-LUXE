@extends('layouts.app')

@section('title', 'Notifications')
@section('description', 'Updates and activity across your account.')

@push('head')
    <style>
        .notification-center {
            --nc-ink: #0F172A;
            --nc-text: #334155;
            --nc-muted: #64748B;
            --nc-line: #E2E8F0;
            --nc-accent: #C6A15B;
            --nc-soft: #F8F9FA;
            display: grid;
            gap: 1.25rem;
            max-width: 64rem;
            margin-inline: auto;
            color: var(--nc-text);
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .notification-center h1,
        .notification-center h2 {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .notification-center .nc-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
        }

        .notification-center .nc-eyebrow {
            margin: 0 0 0.35rem;
            color: var(--nc-accent);
            font-size: 0.64rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .notification-center .nc-title {
            margin: 0;
            color: var(--nc-ink);
            font-size: clamp(1.35rem, 2.5vw, 1.75rem);
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .notification-center .nc-subtitle {
            margin: 0.35rem 0 0;
            color: var(--nc-muted);
            font-size: 0.85rem;
        }

        .notification-center .nc-header-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
        }

        .notification-center .nc-unread {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.7rem;
            border: 1px solid rgba(198, 161, 91, 0.35);
            border-radius: 999px;
            background: rgba(198, 161, 91, 0.08);
            color: #7A5E27;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .notification-center .nc-unread::before {
            content: "";
            width: 0.4rem;
            height: 0.4rem;
            border-radius: 999px;
            background: var(--nc-accent);
        }

        .notification-center .nc-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.55rem 0.9rem;
            border: 1px solid transparent;
            border-radius: 0.6rem;
            font-size: 0.74rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            line-height: 1;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .notification-center .nc-button-primary {
            border-color: var(--nc-ink);
            background: var(--nc-ink);
            color: #FFFFFF;
        }

        .notification-center .nc-button-primary:hover {
            background: #1E293B;
        }

        .notification-center .nc-button-ghost {
            border-color: var(--nc-line);
            background: #FFFFFF;
            color: var(--nc-ink);
        }

        .notification-center .nc-button-ghost:hover {
            border-color: var(--nc-accent);
            color: #7A5E27;
        }

        .notification-center .nc-button:disabled {
            cursor: not-allowed;
            opacity: 0.55;
        }

        .notification-center .nc-filters {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            padding: 0.3rem;
            border: 1px solid var(--nc-line);
            border-radius: 0.8rem;
            background: #FFFFFF;
            width: fit-content;
        }

        .notification-center .nc-filter {
            padding: 0.45rem 0.85rem;
            border-radius: 0.55rem;
            color: var(--nc-muted);
            font-size: 0.74rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .notification-center .nc-filter:hover {
            background: var(--nc-soft);
            color: var(--nc-ink);
        }

        .notification-center .nc-filter[aria-current="page"] {
            background: var(--nc-ink);
            color: #FFFFFF;
        }

        .notification-center .nc-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
            color: var(--nc-muted);
            font-size: 0.78rem;
        }

        .notification-center .nc-list {
            display: grid;
            gap: 0.75rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .notification-center .nc-item {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            gap: 0.9rem;
            align-items: start;
            padding: 1rem 1.1rem;
            border: 1px solid var(--nc-line);
            border-radius: 1rem;
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .notification-center .nc-item.is-unread {
            border-color: rgba(198, 161, 91, 0.45);
            background: linear-gradient(180deg, rgba(198, 161, 91, 0.06), #FFFFFF 65%);
        }

        .notification-center .nc-item.is-read {
            background: #FFFFFF;
        }

        .notification-center .nc-dot {
            width: 0.5rem;
            height: 0.5rem;
            margin-top: 0.45rem;
            border-radius: 999px;
            background: transparent;
        }

        .notification-center .nc-item.is-unread .nc-dot {
            background: var(--nc-accent);
        }

        .notification-center .nc-body {
            min-width: 0;
        }

        .notification-center .nc-item-trigger {
            display: grid;
            grid-column: 1 / 3;
            grid-template-columns: auto minmax(0, 1fr);
            align-items: start;
            gap: 0.9rem;
            min-width: 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: inherit;
            font: inherit;
            text-align: left;
            cursor: pointer;
        }

        .notification-center .nc-item-trigger:focus-visible {
            border-radius: 0.5rem;
            outline: 2px solid var(--nc-accent);
            outline-offset: 0.25rem;
        }

        .notification-center .nc-item-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        .notification-center .nc-item-title {
            margin: 0;
            color: var(--nc-ink);
            font-size: 0.95rem;
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .notification-center .nc-item.is-read .nc-item-title {
            color: #475569;
        }

        .notification-center .nc-type {
            display: inline-flex;
            align-items: center;
            padding: 0.18rem 0.45rem;
            border: 1px solid var(--nc-line);
            border-radius: 0.35rem;
            background: var(--nc-soft);
            color: var(--nc-muted);
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .notification-center .nc-message {
            margin: 0.4rem 0 0;
            color: var(--nc-text);
            font-size: 0.85rem;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .notification-center .nc-item.is-read .nc-message {
            color: var(--nc-muted);
        }

        .notification-center .nc-time {
            display: block;
            margin-top: 0.55rem;
            color: var(--nc-muted);
            font-size: 0.72rem;
        }

        .notification-center .nc-status {
            display: inline-flex;
            align-items: center;
            padding: 0.18rem 0.45rem;
            border-radius: 999px;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .notification-center .nc-status-unread {
            background: rgba(198, 161, 91, 0.14);
            color: #7A5E27;
        }

        .notification-center .nc-status-read {
            background: #F1F5F9;
            color: var(--nc-muted);
        }

        .notification-center .nc-action {
            display: flex;
            align-items: flex-start;
            justify-content: flex-end;
        }

        .notification-center .nc-dialog {
            width: min(42rem, calc(100vw - 2rem));
            max-width: calc(100vw - 2rem);
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            padding: 0;
            border: 1px solid var(--nc-line);
            border-radius: 1rem;
            background: #FFFFFF;
            color: var(--nc-text);
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.25);
        }

        .notification-center .nc-dialog::backdrop {
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(2px);
        }

        .notification-center .nc-dialog-content {
            padding: 1.4rem;
        }

        .notification-center .nc-dialog-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .notification-center .nc-dialog-eyebrow {
            margin: 0 0 0.35rem;
            color: var(--nc-accent);
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .notification-center .nc-dialog-title {
            margin: 0;
            color: var(--nc-ink);
            font-size: 1.2rem;
            font-weight: 600;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .notification-center .nc-dialog-close {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border: 1px solid var(--nc-line);
            border-radius: 0.6rem;
            background: #FFFFFF;
            color: var(--nc-ink);
            font-size: 1.2rem;
            cursor: pointer;
        }

        .notification-center .nc-dialog-close:hover {
            border-color: var(--nc-accent);
        }

        .notification-center .nc-dialog-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .notification-center .nc-dialog-message {
            margin: 1rem 0 0;
            color: var(--nc-text);
            font-size: 0.9rem;
            line-height: 1.65;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        .notification-center .nc-read-error {
            margin: 0.75rem 0 0;
            padding: 0.7rem 0.8rem;
            border: 1px solid #FECACA;
            border-radius: 0.6rem;
            background: #FEF2F2;
            color: #991B1B;
            font-size: 0.8rem;
        }

        .notification-center .nc-dialog-section-title {
            margin: 1.35rem 0 0.65rem;
            color: var(--nc-ink);
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .notification-center .nc-detail-list {
            display: grid;
            gap: 0.55rem;
            margin: 0;
        }

        .notification-center .nc-detail-row {
            display: grid;
            grid-template-columns: minmax(7rem, 0.7fr) minmax(0, 1.3fr);
            gap: 0.75rem;
            padding: 0.75rem;
            border: 1px solid var(--nc-line);
            border-radius: 0.65rem;
            background: var(--nc-soft);
        }

        .notification-center .nc-detail-row dt {
            color: var(--nc-muted);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .notification-center .nc-detail-row dd {
            margin: 0;
            color: var(--nc-ink);
            font-size: 0.8rem;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .notification-center .nc-detail-empty {
            margin: 0;
            color: var(--nc-muted);
            font-size: 0.82rem;
        }

        .notification-center .nc-empty {
            padding: 3rem 1.5rem;
            border: 1px dashed var(--nc-line);
            border-radius: 1rem;
            background: #FFFFFF;
            text-align: center;
        }

        .notification-center .nc-empty-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 0.9rem;
            background: var(--nc-soft);
            color: var(--nc-muted);
        }

        .notification-center .nc-empty h2 {
            margin: 0.9rem 0 0;
            color: var(--nc-ink);
            font-size: 0.95rem;
            font-weight: 600;
        }

        .notification-center .nc-empty p {
            margin: 0.35rem auto 0;
            max-width: 28rem;
            color: var(--nc-muted);
            font-size: 0.85rem;
            line-height: 1.6;
        }

        .notification-center .nc-empty .nc-button {
            margin-top: 1rem;
        }

        .notification-center .nc-pagination {
            padding-top: 0.25rem;
        }

        .notification-center .nc-pagination span[aria-current="page"] > span {
            border-color: var(--nc-ink) !important;
            background: var(--nc-ink) !important;
            color: #FFFFFF !important;
        }

        @media (max-width: 640px) {
            .notification-center .nc-item {
                grid-template-columns: auto minmax(0, 1fr);
            }

            .notification-center .nc-item-trigger {
                grid-column: 1 / -1;
            }

            .notification-center .nc-action {
                grid-column: 1 / -1;
                justify-content: flex-start;
            }

            .notification-center .nc-dialog-content {
                padding: 1.1rem;
            }

            .notification-center .nc-detail-row {
                grid-template-columns: 1fr;
                gap: 0.25rem;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $isCustomer = ($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME;
        $filterLabels = ['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'];
        $hasFilter = $state !== 'all';
    @endphp

    <div @class(['notification-center', 'notification-center--customer' => $isCustomer])>
        <header class="nc-header">
            <div>
                <p class="nc-eyebrow">{{ $isCustomer ? 'My Account' : 'Workspace' }}</p>
                <h1 class="nc-title">Notifications</h1>
                <p class="nc-subtitle">Review updates, status changes, and activity across your account.</p>
            </div>

            <div class="nc-header-actions">
                <span class="nc-unread" data-notification-unread-count>{{ number_format($unreadCount) }} unread</span>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('role.notifications.read-all', ['roleSlug' => $roleSlug, 'state' => $state]) }}">
                        @csrf
                        <button type="submit" class="nc-button nc-button-primary">Mark all as read</button>
                    </form>
                @endif
            </div>
        </header>

        <nav class="nc-filters" aria-label="Filter notifications">
            @foreach ($filterLabels as $value => $label)
                <a
                    href="{{ route('role.notifications.index', ['roleSlug' => $roleSlug, 'state' => $value]) }}"
                    @class(['nc-filter'])
                    @if ($state === $value) aria-current="page" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @if ($notifications->isEmpty())
            <div class="nc-empty">
                <span class="nc-empty-icon">
                    <x-icon name="bell" class="h-6 w-6" />
                </span>
                @if ($hasFilter)
                    <h2>No {{ $state }} notifications</h2>
                    <p>There are no notifications matching the selected filter right now.</p>
                    <a href="{{ route('role.notifications.index', ['roleSlug' => $roleSlug]) }}" class="nc-button nc-button-ghost">
                        View all notifications
                    </a>
                @else
                    <h2>No notifications yet</h2>
                    <p>Updates about your account, inquiries, appointments, and agreements will appear here.</p>
                @endif
            </div>
        @else
            <p class="nc-meta">
                Showing
                <strong>{{ number_format($notifications->firstItem() ?? 0) }}–{{ number_format($notifications->lastItem() ?? 0) }}</strong>
                of
                <strong>{{ number_format($notifications->total()) }}</strong>
                {{ \Illuminate\Support\Str::plural('notification', $notifications->total()) }}
                @if ($hasFilter)
                    · {{ $filterLabels[$state] }} filter
                @endif
            </p>

            <ul class="nc-list">
                @foreach ($notifications as $notification)
                    <li @class(['nc-item', 'is-unread' => ! $notification->read_at, 'is-read' => (bool) $notification->read_at])>
                        <button
                            type="button"
                            class="nc-item-trigger"
                            data-notification-detail-trigger
                            data-notification-read-url="{{ route('notifications.read', ['notification' => $notification->getKey()]) }}"
                            aria-haspopup="dialog"
                            aria-controls="nc-notification-detail-dialog"
                        >
                            <span class="nc-dot" aria-hidden="true"></span>
                            <span class="nc-body">
                                <span class="nc-item-head">
                                    <span class="nc-item-title" role="heading" aria-level="2">{{ $notification->title }}</span>
                                    <span class="nc-type">{{ $notification->type }}</span>
                                    <span @class([
                                        'nc-status',
                                        'nc-status-unread' => ! $notification->read_at,
                                        'nc-status-read' => (bool) $notification->read_at,
                                    ])>
                                        {{ $notification->read_at ? 'Read' : 'Unread' }}
                                    </span>
                                </span>

                                <span class="nc-message">{{ $notification->message }}</span>

                                <time
                                    class="nc-time"
                                    datetime="{{ $notification->created_at?->toIso8601String() }}"
                                >
                                    {{ $notification->created_at?->format('M j, Y g:i A') }}
                                </time>
                            </span>
                        </button>

                        <template id="nc-notification-details-{{ $notification->getKey() }}">
                            @if ($notification->data)
                                <dl class="nc-detail-list">
                                    @foreach ($notification->data as $key => $value)
                                        @php
                                            $detailValue = match (true) {
                                                is_bool($value) => $value ? 'Yes' : 'No',
                                                is_array($value) => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                                                $value === null => '—',
                                                default => (string) $value,
                                            };
                                        @endphp
                                        <div class="nc-detail-row">
                                            <dt>{{ \Illuminate\Support\Str::headline((string) $key) }}</dt>
                                            <dd>{{ $detailValue }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @else
                                <p class="nc-detail-empty">No additional details are available for this notification.</p>
                            @endif
                        </template>

                        <div class="nc-action">
                            @if (! $notification->read_at)
                                <form method="POST" action="{{ route('role.notifications.read', [
                                    'roleSlug' => $roleSlug,
                                    'notification' => $notification->getKey(),
                                ]) }}">
                                    @csrf
                                    <input type="hidden" name="state" value="{{ $state }}">
                                    <input type="hidden" name="page" value="{{ $notifications->currentPage() }}">
                                    <button type="submit" class="nc-button nc-button-ghost">Mark as read</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                <div class="nc-pagination">
                    {{ $notifications->appends(['state' => $state])->links() }}
                </div>
            @endif
        @endif

        <dialog
            id="nc-notification-detail-dialog"
            class="nc-dialog"
            aria-labelledby="nc-dialog-title"
            aria-describedby="nc-dialog-message"
        >
            <div class="nc-dialog-content">
                <div class="nc-dialog-header">
                    <div>
                        <p class="nc-dialog-eyebrow">Notification details</p>
                        <h2 id="nc-dialog-title" class="nc-dialog-title"></h2>
                    </div>
                    <button type="button" class="nc-dialog-close" data-notification-dialog-close aria-label="Close details">
                        &times;
                    </button>
                </div>
                <div class="nc-dialog-meta">
                    <span class="nc-type" data-notification-dialog-type></span>
                    <span class="nc-status" data-notification-dialog-status></span>
                    <time class="nc-time" data-notification-dialog-time></time>
                </div>
                <p id="nc-dialog-message" class="nc-dialog-message"></p>
                <p class="nc-read-error" data-notification-read-error role="alert" hidden>
                    Could not mark this notification as read. Please try again.
                </p>
                <h3 class="nc-dialog-section-title">Additional details</h3>
                <div data-notification-dialog-details></div>
            </div>
        </dialog>
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('nc-notification-detail-dialog');
            const title = dialog?.querySelector('#nc-dialog-title');
            const type = dialog?.querySelector('[data-notification-dialog-type]');
            const status = dialog?.querySelector('[data-notification-dialog-status]');
            const time = dialog?.querySelector('[data-notification-dialog-time]');
            const message = dialog?.querySelector('#nc-dialog-message');
            const details = dialog?.querySelector('[data-notification-dialog-details]');
            const readError = dialog?.querySelector('[data-notification-read-error]');

            if (!(dialog instanceof HTMLDialogElement) || !title || !type || !status || !time || !message || !details || !readError) {
                return;
            }

            document.querySelectorAll('[data-notification-detail-trigger]').forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    const item = trigger.closest('.nc-item');
                    const itemTitle = item?.querySelector('.nc-item-title');
                    const itemType = item?.querySelector('.nc-type');
                    const itemStatus = item?.querySelector('.nc-status');
                    const itemTime = item?.querySelector('.nc-time');
                    const itemMessage = item?.querySelector('.nc-message');
                    const detailTemplate = item?.querySelector('template');
                    const wasUnread = item?.classList.contains('is-unread') ?? false;

                    if (!itemTitle || !itemType || !itemStatus || !itemTime || !itemMessage || !(detailTemplate instanceof HTMLTemplateElement)) {
                        return;
                    }

                    readError.hidden = true;
                    title.textContent = itemTitle.textContent?.trim() ?? '';
                    type.textContent = itemType.textContent?.trim() ?? '';
                    status.textContent = itemStatus.textContent?.trim() ?? '';
                    status.className = itemStatus.className;
                    time.textContent = itemTime.textContent?.trim() ?? '';
                    time.dateTime = itemTime.dateTime;
                    message.textContent = itemMessage.textContent?.trim() ?? '';
                    details.replaceChildren(detailTemplate.content.cloneNode(true));
                    dialog.showModal();

                    if (wasUnread) {
                        markNotificationAsRead(trigger, item, status, readError);
                    }
                });
            });

            async function markNotificationAsRead(trigger, item, modalStatus, errorMessage) {
                if (trigger.dataset.readInProgress === 'true') {
                    return;
                }

                trigger.dataset.readInProgress = 'true';
                trigger.setAttribute('aria-busy', 'true');

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    if (!csrfToken) {
                        throw new Error('CSRF token is unavailable.');
                    }

                    const response = await fetch(trigger.dataset.notificationReadUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (!response.ok) {
                        throw new Error('Notification read request failed.');
                    }

                    const result = await response.json();
                    if (!result.notification?.read_at || !Number.isInteger(result.unread_count)) {
                        throw new Error('Notification read response was invalid.');
                    }

                    item.classList.remove('is-unread');
                    item.classList.add('is-read');
                    const itemStatus = item.querySelector('.nc-status');
                    if (itemStatus) {
                        itemStatus.className = 'nc-status nc-status-read';
                        itemStatus.textContent = 'Read';
                    }
                    item.querySelector('.nc-action form')?.remove();
                    modalStatus.className = 'nc-status nc-status-read';
                    modalStatus.textContent = 'Read';

                    const unreadCount = document.querySelector('[data-notification-unread-count]');
                    if (unreadCount) {
                        unreadCount.textContent = `${new Intl.NumberFormat().format(result.unread_count)} unread`;
                    }
                    if (result.unread_count === 0) {
                        document.querySelector('.nc-header-actions form')?.remove();
                    }

                    window.dispatchEvent(new CustomEvent('estate-luxe:notifications-updated', {
                        detail: {
                            unreadCount: result.unread_count,
                            notificationId: result.notification.id,
                            all: false,
                        },
                    }));
                } catch (error) {
                    errorMessage.hidden = false;
                } finally {
                    delete trigger.dataset.readInProgress;
                    trigger.removeAttribute('aria-busy');
                }
            }

            dialog.querySelector('[data-notification-dialog-close]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        })();
    </script>
@endsection

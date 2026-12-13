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
            --nc-accent: #B49155;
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
            border: 1px solid rgba(180, 145, 85, 0.35);
            border-radius: 999px;
            background: rgba(180, 145, 85, 0.08);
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
            border-color: rgba(180, 145, 85, 0.45);
            background: linear-gradient(180deg, rgba(180, 145, 85, 0.06), #FFFFFF 65%);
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
            background: rgba(180, 145, 85, 0.14);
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

            .notification-center .nc-action {
                grid-column: 1 / -1;
                justify-content: flex-start;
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
                <span class="nc-unread">{{ number_format($unreadCount) }} unread</span>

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
                        <span class="nc-dot" aria-hidden="true"></span>

                        <div class="nc-body">
                            <div class="nc-item-head">
                                <h2 class="nc-item-title">{{ $notification->title }}</h2>
                                <span class="nc-type">{{ $notification->type }}</span>
                                <span @class([
                                    'nc-status',
                                    'nc-status-unread' => ! $notification->read_at,
                                    'nc-status-read' => (bool) $notification->read_at,
                                ])>
                                    {{ $notification->read_at ? 'Read' : 'Unread' }}
                                </span>
                            </div>

                            <p class="nc-message">{{ $notification->message }}</p>

                            <time
                                class="nc-time"
                                datetime="{{ $notification->created_at?->toIso8601String() }}"
                            >
                                {{ $notification->created_at?->format('M j, Y g:i A') }}
                            </time>
                        </div>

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
    </div>
@endsection

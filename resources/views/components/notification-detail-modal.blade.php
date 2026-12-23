<style>
    .notification-detail-dialog {
        width: min(42rem, calc(100vw - 2rem));
        max-width: calc(100vw - 2rem);
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
        padding: 0;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        background: #FFFFFF;
        color: #334155;
        box-shadow: 0 24px 70px rgba(15, 23, 42, 0.25);
        font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
    }

    .notification-detail-dialog::backdrop {
        background: rgba(15, 23, 42, 0.48);
        backdrop-filter: blur(2px);
    }

    .notification-detail-dialog__content {
        padding: 1.4rem;
    }

    .notification-detail-dialog__header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
    }

    .notification-detail-dialog__eyebrow {
        margin: 0 0 0.35rem;
        color: #C6A15B;
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .notification-detail-dialog__title {
        margin: 0;
        color: #0F172A;
        font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
        font-size: 1.2rem;
        font-weight: 600;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .notification-detail-dialog__close {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        border: 1px solid #E2E8F0;
        border-radius: 0.6rem;
        background: #FFFFFF;
        color: #0F172A;
        font-size: 1.2rem;
        cursor: pointer;
    }

    .notification-detail-dialog__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .notification-detail-dialog__type,
    .notification-detail-dialog__state {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.45rem;
        border-radius: 999px;
        font-size: 0.6rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .notification-detail-dialog__type {
        border: 1px solid #E2E8F0;
        background: #F8F9FA;
        color: #64748B;
    }

    .notification-detail-dialog__state.is-unread {
        background: rgba(198, 161, 91, 0.14);
        color: #7A5E27;
    }

    .notification-detail-dialog__state.is-read {
        background: #F1F5F9;
        color: #64748B;
    }

    .notification-detail-dialog__time {
        color: #64748B;
        font-size: 0.72rem;
    }

    .notification-detail-dialog__message {
        margin: 1rem 0 0;
        color: #334155;
        font-size: 0.9rem;
        line-height: 1.65;
        overflow-wrap: anywhere;
        white-space: pre-line;
    }

    .notification-detail-dialog__error {
        margin: 0.75rem 0 0;
        padding: 0.7rem 0.8rem;
        border: 1px solid #FECACA;
        border-radius: 0.6rem;
        background: #FEF2F2;
        color: #991B1B;
        font-size: 0.8rem;
    }

    .notification-detail-dialog__section-title {
        margin: 1.35rem 0 0.65rem;
        color: #0F172A;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .notification-detail-dialog__details {
        display: grid;
        gap: 0.55rem;
        margin: 0;
    }

    .notification-detail-dialog__row {
        display: grid;
        grid-template-columns: minmax(7rem, 0.7fr) minmax(0, 1.3fr);
        gap: 0.75rem;
        padding: 0.75rem;
        border: 1px solid #E2E8F0;
        border-radius: 0.65rem;
        background: #F8F9FA;
    }

    .notification-detail-dialog__row dt {
        color: #64748B;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .notification-detail-dialog__row dd {
        margin: 0;
        color: #0F172A;
        font-size: 0.8rem;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }

    .notification-detail-dialog__empty {
        margin: 0;
        color: #64748B;
        font-size: 0.82rem;
    }

    @media (max-width: 640px) {
        .notification-detail-dialog__content {
            padding: 1.1rem;
        }

        .notification-detail-dialog__row {
            grid-template-columns: 1fr;
            gap: 0.25rem;
        }
    }
</style>

<dialog
    id="notification-detail-dialog"
    class="notification-detail-dialog"
    aria-labelledby="notification-detail-title"
    aria-describedby="notification-detail-message"
>
    <div class="notification-detail-dialog__content">
        <div class="notification-detail-dialog__header">
            <div>
                <p class="notification-detail-dialog__eyebrow">Notification details</p>
                <h2 id="notification-detail-title" class="notification-detail-dialog__title"></h2>
            </div>
            <button type="button" class="notification-detail-dialog__close" data-notification-dialog-close aria-label="Close details">
                &times;
            </button>
        </div>
        <div class="notification-detail-dialog__meta">
            <span class="notification-detail-dialog__type" data-notification-dialog-type></span>
            <span class="notification-detail-dialog__state" data-notification-dialog-state></span>
            <time class="notification-detail-dialog__time" data-notification-dialog-time></time>
        </div>
        <p id="notification-detail-message" class="notification-detail-dialog__message"></p>
        <p class="notification-detail-dialog__error" data-notification-dialog-error role="alert" hidden>
            Could not mark this notification as read. Please try again.
        </p>
        <h3 class="notification-detail-dialog__section-title">Additional details</h3>
        <div data-notification-dialog-details></div>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('notification-detail-dialog');
        if (!(dialog instanceof HTMLDialogElement)) return;

        const title = dialog.querySelector('#notification-detail-title');
        const type = dialog.querySelector('[data-notification-dialog-type]');
        const state = dialog.querySelector('[data-notification-dialog-state]');
        const time = dialog.querySelector('[data-notification-dialog-time]');
        const message = dialog.querySelector('#notification-detail-message');
        const details = dialog.querySelector('[data-notification-dialog-details]');
        const error = dialog.querySelector('[data-notification-dialog-error]');
        let activeNotificationId = null;

        const updateReadState = (isRead) => {
            state.textContent = isRead ? 'Read' : 'Unread';
            state.className = `notification-detail-dialog__state ${isRead ? 'is-read' : 'is-unread'}`;
            error.hidden = true;
        };

        window.addEventListener('estate-luxe:notification-details-requested', (event) => {
            const notification = event.detail?.notification;
            if (!notification) return;

            activeNotificationId = Number(notification.id);
            title.textContent = notification.title ?? 'Notification';
            type.textContent = notification.type ?? '';
            message.textContent = notification.message ?? '';
            const createdAt = notification.created_at ? new Date(notification.created_at) : null;
            time.dateTime = createdAt && !Number.isNaN(createdAt.getTime())
                ? createdAt.toISOString()
                : '';
            time.textContent = createdAt && !Number.isNaN(createdAt.getTime())
                ? createdAt.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
                : 'Time unavailable';

            details.replaceChildren();
            const data = notification.data && typeof notification.data === 'object'
                ? notification.data
                : {};
            const entries = Object.entries(data);

            if (entries.length === 0) {
                const emptyMessage = document.createElement('p');
                emptyMessage.className = 'notification-detail-dialog__empty';
                emptyMessage.textContent = 'No additional details are available for this notification.';
                details.append(emptyMessage);
            } else {
                const detailList = document.createElement('dl');
                detailList.className = 'notification-detail-dialog__details';

                entries.forEach(([key, value]) => {
                    const row = document.createElement('div');
                    row.className = 'notification-detail-dialog__row';
                    const label = document.createElement('dt');
                    label.textContent = key
                        .replace(/_/g, ' ')
                        .replace(/\b\w/g, (character) => character.toUpperCase());
                    const detail = document.createElement('dd');
                    detail.textContent = typeof value === 'boolean'
                        ? (value ? 'Yes' : 'No')
                        : value === null
                            ? '—'
                            : typeof value === 'object'
                                ? JSON.stringify(value)
                                : String(value);

                    row.append(label, detail);
                    detailList.append(row);
                });

                details.append(detailList);
            }

            updateReadState(Boolean(notification.read_at));
            if (!dialog.open) dialog.showModal();
        });

        window.addEventListener('estate-luxe:notifications-updated', (event) => {
            const notificationId = Number(event.detail?.notificationId);
            if (event.detail?.all || notificationId === activeNotificationId) {
                updateReadState(true);
            }
        });

        window.addEventListener('estate-luxe:notification-read-failed', (event) => {
            if (Number(event.detail?.notificationId) === activeNotificationId) {
                error.hidden = false;
            }
        });

        dialog.querySelector('[data-notification-dialog-close]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    })();
</script>

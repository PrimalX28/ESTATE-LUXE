<style>
    .customer-workspace {
        --el-navy: #0F172A;
        --el-ink: #1E293B;
        --el-canvas: #F8F9FA;
        --el-accent: #C6A15B;
        --el-text: #334155;
        --el-muted: #64748B;
        --el-line: #E2E8F0;
        display: grid;
        gap: 1.5rem;
        color: var(--el-text);
        font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
    }

    .customer-workspace h1,
    .customer-workspace h2,
    .customer-workspace h3 {
        font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
    }

    .customer-workspace .cw-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1.5rem;
        padding: clamp(1.5rem, 4vw, 2.5rem);
        border: 1px solid rgba(198, 161, 91, 0.22);
        border-radius: 1.25rem;
        background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
        color: #F8F9FA;
    }

    .customer-workspace .cw-hero::after {
        position: absolute;
        top: -7rem;
        right: -5rem;
        width: 18rem;
        height: 18rem;
        border: 1px solid rgba(198, 161, 91, 0.28);
        border-radius: 999px;
        background: radial-gradient(circle at 30% 30%, rgba(198, 161, 91, 0.18), transparent 62%);
        content: "";
        pointer-events: none;
    }

    .customer-workspace .cw-eyebrow {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin: 0;
        color: var(--el-accent);
        font-size: 0.68rem;
        font-weight: 600;
        letter-spacing: 0.22em;
        text-transform: uppercase;
    }

    .customer-workspace .cw-eyebrow-line {
        display: inline-block;
        width: 2rem;
        height: 1px;
        background: var(--el-accent);
    }

    .customer-workspace .cw-title {
        position: relative;
        z-index: 1;
        margin: 0.75rem 0 0;
        color: #FFFFFF;
        font-size: clamp(1.65rem, 3vw, 2.35rem);
        font-weight: 600;
        letter-spacing: -0.025em;
        line-height: 1.12;
    }

    .customer-workspace .cw-subtitle {
        position: relative;
        z-index: 1;
        max-width: 42rem;
        margin: 0.8rem 0 0;
        color: #CBD5E1;
        font-size: 0.94rem;
        line-height: 1.65;
    }

    .customer-workspace .cw-hero-actions {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .customer-workspace .cw-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.72rem 1.1rem;
        border: 1px solid var(--el-accent);
        border-radius: 0.65rem;
        background: var(--el-accent);
        color: #0F172A;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-decoration: none;
        transition: background 150ms ease, border-color 150ms ease;
    }

    .customer-workspace .cw-button:hover {
        border-color: #C7A46A;
        background: #C7A46A;
    }

    .customer-workspace .cw-button-ghost {
        border-color: rgba(226, 232, 240, 0.35);
        background: transparent;
        color: #F8F9FA;
    }

    .customer-workspace .cw-button-ghost:hover {
        border-color: rgba(226, 232, 240, 0.7);
        background: rgba(248, 250, 252, 0.08);
    }

    .customer-workspace .cw-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        color: var(--el-muted);
        font-size: 0.85rem;
    }

    .customer-workspace .cw-meta strong {
        color: var(--el-navy);
    }

    .customer-workspace .cw-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr));
        gap: 1.1rem;
    }

    .customer-workspace .cw-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid var(--el-line);
        border-radius: 1rem;
        background: #FFFFFF;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .customer-workspace .cw-card-visual {
        position: relative;
        display: flex;
        min-height: 8rem;
        align-items: center;
        justify-content: center;
        background:
            linear-gradient(135deg, rgba(15, 23, 42, 0.94), rgba(30, 41, 59, 0.94)),
            repeating-linear-gradient(45deg, transparent 0 12px, rgba(198, 161, 91, 0.12) 12px 13px);
        color: var(--el-accent);
    }

    .customer-workspace .cw-card-badge {
        position: absolute;
        top: 0.8rem;
        left: 0.8rem;
        padding: 0.28rem 0.6rem;
        border: 1px solid rgba(248, 249, 250, 0.28);
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.65);
        color: #F8F9FA;
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .customer-workspace .cw-card-body {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 0.55rem;
        padding: 1rem 1.05rem 1.1rem;
    }

    .customer-workspace .cw-card-kicker {
        margin: 0;
        color: var(--el-accent);
        font-size: 0.64rem;
        font-weight: 600;
        letter-spacing: 0.16em;
        text-transform: uppercase;
    }

    .customer-workspace .cw-card-title {
        margin: 0;
        color: var(--el-navy);
        font-size: 1.05rem;
        font-weight: 600;
        line-height: 1.35;
    }

    .customer-workspace .cw-card-title a {
        color: inherit;
        text-decoration: none;
    }

    .customer-workspace .cw-card-title a:hover {
        color: var(--el-accent);
    }

    .customer-workspace .cw-muted {
        margin: 0;
        color: var(--el-muted);
        font-size: 0.82rem;
        line-height: 1.5;
    }

    .customer-workspace .cw-facts {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem 0.9rem;
        margin: 0.15rem 0 0;
        padding: 0;
        color: var(--el-muted);
        font-size: 0.78rem;
        list-style: none;
    }

    .customer-workspace .cw-card-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: auto;
        padding-top: 0.8rem;
    }

    .customer-workspace .cw-price {
        margin: 0;
        color: var(--el-navy);
        font-size: 1rem;
        font-weight: 600;
    }

    .customer-workspace .cw-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        color: var(--el-navy);
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
    }

    .customer-workspace .cw-link:hover {
        color: var(--el-accent);
    }

    .customer-workspace .cw-panel {
        overflow: hidden;
        border: 1px solid var(--el-line);
        border-radius: 1rem;
        background: #FFFFFF;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .customer-workspace .cw-panel-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1.1rem 1.25rem;
        border-bottom: 1px solid var(--el-line);
    }

    .customer-workspace .cw-panel-title {
        margin: 0;
        color: var(--el-navy);
        font-size: 1rem;
        font-weight: 600;
    }

    .customer-workspace .cw-panel-note {
        margin: 0.2rem 0 0;
        color: var(--el-muted);
        font-size: 0.8rem;
    }

    .customer-workspace .cw-table-wrap {
        overflow-x: auto;
    }

    .customer-workspace .cw-table {
        width: 100%;
        min-width: 52rem;
        border-collapse: collapse;
        text-align: left;
    }

    .customer-workspace .cw-table th {
        padding: 0.7rem 1.25rem;
        background: #F8FAFC;
        color: var(--el-muted);
        font-size: 0.64rem;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .customer-workspace .cw-table td {
        padding: 0.9rem 1.25rem;
        border-top: 1px solid #F1F5F9;
        color: var(--el-text);
        font-size: 0.82rem;
        vertical-align: top;
    }

    .customer-workspace .cw-table tbody tr:hover {
        background: #FBFCFE;
    }

    .customer-workspace .cw-table-title {
        display: block;
        color: var(--el-navy);
        font-weight: 600;
        text-decoration: none;
    }

    .customer-workspace .cw-table-title:hover {
        color: var(--el-accent);
    }

    .customer-workspace .cw-table-subtitle {
        display: block;
        margin-top: 0.2rem;
        color: var(--el-muted);
        font-size: 0.75rem;
    }

    .customer-workspace .cw-nowrap {
        white-space: nowrap;
    }

    .customer-workspace .cw-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.55rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .customer-workspace .cw-badge-success {
        border-color: #A7F3D0;
        background: #ECFDF5;
        color: #047857;
    }

    .customer-workspace .cw-badge-info {
        border-color: #BFDBFE;
        background: #EFF6FF;
        color: #1D4ED8;
    }

    .customer-workspace .cw-badge-warning {
        border-color: #FDE68A;
        background: #FFFBEB;
        color: #B45309;
    }

    .customer-workspace .cw-badge-danger {
        border-color: #FECDD3;
        background: #FFF1F2;
        color: #BE123C;
    }

    .customer-workspace .cw-badge-neutral {
        border-color: var(--el-line);
        background: #F8FAFC;
        color: #475569;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="requested"],
    .customer-workspace .cw-appointment-status[data-appointment-status="pending_confirmation"],
    .customer-workspace .cw-appointment-status[data-appointment-status="cancellation_pending"],
    .customer-workspace .cw-appointment-status[data-appointment-status="request_reschedule"] {
        border-color: #FDE68A;
        background: #FFFBEB;
        color: #B45309;
    }

    .customer-workspace .cw-appointment-status {
        border-color: #E2E8F0;
        background: #F8FAFC;
        color: #334155;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="assigned"] {
        border-color: #C7D2FE;
        background: #EEF2FF;
        color: #4338CA;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="confirmed"] {
        border-color: #BFDBFE;
        background: #EFF6FF;
        color: #1D4ED8;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="in_progress"] {
        border-color: #A5F3FC;
        background: #ECFEFF;
        color: #0E7490;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="completed"] {
        border-color: #A7F3D0;
        background: #ECFDF5;
        color: #047857;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="cancelled"],
    .customer-workspace .cw-appointment-status[data-appointment-status="rejected"] {
        border-color: #FECDD3;
        background: #FFF1F2;
        color: #BE123C;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="rescheduled"] {
        border-color: #E9D5FF;
        background: #FAF5FF;
        color: #7E22CE;
    }

    .customer-workspace .cw-appointment-status[data-appointment-status="no_show"] {
        border-color: #CBD5E1;
        background: #F1F5F9;
        color: #334155;
    }

    .customer-workspace .cw-empty {
        display: grid;
        justify-items: center;
        gap: 0.65rem;
        padding: clamp(2.5rem, 6vw, 4rem) 1.5rem;
        border: 1px dashed rgba(148, 163, 184, 0.6);
        border-radius: 1rem;
        background: #FFFFFF;
        text-align: center;
    }

    .customer-workspace .cw-empty-icon {
        display: inline-flex;
        width: 3rem;
        height: 3rem;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: rgba(198, 161, 91, 0.12);
        color: var(--el-accent);
    }

    .customer-workspace .cw-empty h2 {
        margin: 0;
        color: var(--el-navy);
        font-size: 1.05rem;
    }

    .customer-workspace .cw-empty p {
        max-width: 32rem;
        margin: 0;
        color: var(--el-muted);
        font-size: 0.88rem;
        line-height: 1.6;
    }

    .customer-workspace .cw-empty .cw-button {
        margin-top: 0.35rem;
    }

    .customer-workspace .cw-pagination {
        display: flex;
        justify-content: center;
    }

    @media (max-width: 640px) {
        .customer-workspace .cw-grid {
            grid-template-columns: 1fr;
        }

        .customer-workspace .cw-hero-actions {
            width: 100%;
        }

        .customer-workspace .cw-hero-actions .cw-button {
            flex: 1 1 auto;
        }
    }
</style>

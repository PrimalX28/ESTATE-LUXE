@extends('layouts.app')

@section('title', $property['title'])
@section('description', $property['category'].' · '.$property['location'])

@push('head')
    <style>
        .customer-property {
            --el-navy: #0F172A;
            --el-ink: #1E293B;
            --el-accent: #B49155;
            --el-text: #334155;
            --el-muted: #64748B;
            --el-line: #E2E8F0;
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--el-text);
            display: grid;
            gap: 1.25rem;
        }

        .customer-property h2,
        .customer-property h3,
        .customer-property h4 {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .customer-property .cpd-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            width: fit-content;
            min-height: 44px;
            padding: 0 0.15rem;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--el-muted);
            text-decoration: none;
        }

        .customer-property .cpd-back:hover {
            color: var(--el-accent);
        }

        .customer-property .cpd-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.42fr) minmax(21rem, 0.58fr);
            gap: 1.25rem;
            overflow: hidden;
        }

        .customer-property .cpd-gallery-shell {
            min-width: 0;
        }

        .customer-property .cpd-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 34rem;
            overflow: hidden;
            border-radius: 1.25rem;
            border: 1px solid rgba(15, 23, 42, 0.08);
            background:
                radial-gradient(circle at 28% 22%, rgba(180, 145, 85, 0.24), transparent 55%),
                linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: rgba(248, 249, 250, 0.72);
        }

        .customer-property .cpd-hero-image {
            position: absolute;
            inset: 0;
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .customer-property .cpd-photo-count {
            position: absolute;
            right: 1rem;
            bottom: 1rem;
            z-index: 2;
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.42);
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.82);
            padding: 0.55rem 0.8rem;
            color: #FFFFFF;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            backdrop-filter: blur(8px);
        }

        .customer-property .cpd-gallery-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.8rem;
        }

        .customer-property .cpd-gallery-nav {
            position: absolute;
            top: 50%;
            z-index: 4;
            display: inline-flex;
            width: 44px;
            height: 44px;
            align-items: center;
            justify-content: center;
            transform: translateY(-50%);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.72);
            color: #FFFFFF;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.22);
            backdrop-filter: blur(8px);
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .customer-property .cpd-gallery-nav:hover {
            border-color: rgba(255, 255, 255, 0.55);
            background: rgba(15, 23, 42, 0.92);
        }

        .customer-property .cpd-gallery-nav:focus-visible {
            outline: 3px solid rgba(180, 145, 85, 0.48);
            outline-offset: 3px;
        }

        .customer-property .cpd-gallery-prev {
            left: 1rem;
        }

        .customer-property .cpd-gallery-next {
            right: 1rem;
        }

        .customer-property .cpd-gallery-counter {
            position: absolute;
            left: 50%;
            bottom: 1rem;
            z-index: 4;
            transform: translateX(-50%);
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.72);
            padding: 0.55rem 0.8rem;
            color: #FFFFFF;
            font-size: 0.74rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.06em;
            backdrop-filter: blur(8px);
        }

        .customer-property .cpd-thumbnail-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.55rem;
            margin-top: 0.55rem;
        }

        .customer-property .cpd-thumbnail {
            position: relative;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            padding: 0;
            border: 2px solid transparent;
            border-radius: 0.65rem;
            background: #E2E8F0;
            cursor: pointer;
            transition: border-color 160ms ease, transform 160ms ease;
        }

        .customer-property .cpd-thumbnail:hover {
            transform: translateY(-1px);
        }

        .customer-property .cpd-thumbnail.is-active {
            border-color: var(--el-accent);
        }

        .customer-property .cpd-thumbnail:focus-visible {
            outline: 3px solid rgba(180, 145, 85, 0.48);
            outline-offset: 2px;
        }

        .customer-property .cpd-thumbnail img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .customer-property .cpd-thumbnail-more {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: rgba(15, 23, 42, 0.66);
            color: #FFFFFF;
            font-size: 0.78rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .customer-property .cpd-visual-fallback {
            position: absolute;
            inset: 0;
            z-index: 3;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            background: linear-gradient(135deg, #F8F9FA 0%, #E8EDF3 100%);
            color: var(--el-muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .customer-property .cpd-visual-fallback[hidden] {
            display: none !important;
        }

        .customer-property .cpd-gallery {
            padding: 1.15rem;
        }

        .customer-property .cpd-gallery-heading-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.85rem;
        }

        .customer-property .cpd-gallery-heading-row .cpd-heading {
            margin: 0;
        }

        .customer-property .cpd-gallery-count {
            color: var(--el-muted);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .customer-property .cpd-gallery-item {
            aspect-ratio: 4 / 3;
            margin: 0;
            overflow: hidden;
            border-radius: 0.85rem;
            border: 1px solid var(--el-line);
            background: #F8F9FA;
        }

        .customer-property .cpd-gallery-thumbnail {
            position: relative;
            display: block;
            width: 100%;
            height: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }

        .customer-property .cpd-gallery-thumbnail.is-active {
            box-shadow: 0 0 0 3px var(--el-accent);
        }

        .customer-property .cpd-gallery-thumbnail:focus-visible {
            outline: 3px solid rgba(180, 145, 85, 0.48);
            outline-offset: 3px;
        }

        .customer-property .cpd-gallery-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 400ms ease;
        }

        .customer-property .cpd-gallery-item:hover .cpd-gallery-image {
            transform: scale(1.025);
        }

        .customer-property .cpd-summary {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            padding: clamp(1.5rem, 3vw, 2.25rem);
            border-radius: 1.25rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            box-shadow: 0 18px 45px -35px rgba(15, 23, 42, 0.45);
        }

        .customer-property .cpd-eyebrow {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--el-accent);
        }

        .customer-property .cpd-eyebrow-line {
            display: inline-block;
            width: 2rem;
            height: 1px;
            background: var(--el-accent);
        }

        .customer-property .cpd-title {
            margin: 0;
            font-size: clamp(1.85rem, 3.2vw, 2.7rem);
            line-height: 1.08;
            font-weight: 700;
            letter-spacing: -0.035em;
            color: var(--el-navy);
        }

        .customer-property .cpd-location {
            margin: 0;
            font-size: 0.98rem;
            line-height: 1.6;
            color: var(--el-muted);
        }

        .customer-property .cpd-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.2rem;
        }

        .customer-property .cpd-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.38rem 0.72rem;
            border-radius: 999px;
            border: 1px solid var(--el-line);
            background: #F8F9FA;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-badge-accent {
            border-color: rgba(180, 145, 85, 0.45);
            background: rgba(180, 145, 85, 0.12);
            color: #7A5E2E;
        }

        .customer-property .cpd-quick-specs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
            margin: 0.15rem 0 0;
            padding: 0.85rem 0;
            border-top: 1px solid var(--el-line);
            border-bottom: 1px solid var(--el-line);
        }

        .customer-property .cpd-quick-spec {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
            color: var(--el-text);
            font-size: 0.78rem;
            font-weight: 700;
        }

        .customer-property .cpd-quick-spec span {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-price {
            margin: 0.4rem 0 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--el-navy);
            font-variant-numeric: tabular-nums;
        }

        .customer-property .cpd-price span {
            font-size: 0.72rem;
            font-weight: 500;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-listings {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.75rem;
            margin-top: 0.25rem;
        }

        .customer-property .cpd-listing {
            padding: 0.9rem;
            border: 1px solid var(--el-line);
            border-radius: 0.85rem;
            background: #F8FAFC;
        }

        .customer-property .cpd-listing .cpd-badges {
            margin-top: 0;
        }

        .customer-property .cpd-listing .cpd-price {
            margin-top: 0.55rem;
            font-size: 1.25rem;
        }

        .customer-property .cpd-columns {
            display: grid;
            grid-template-columns: minmax(0, 68fr) minmax(18rem, 32fr);
            gap: 1.25rem;
            align-items: stretch;
        }

        .customer-property .cpd-panel {
            padding: clamp(1.35rem, 3vw, 2rem);
            border-radius: 1.25rem;
            border: 1px solid #E5E7EB;
            background: #FFFFFF;
            box-shadow: 0 12px 34px -28px rgba(17, 24, 39, 0.28);
        }

        .customer-property .cpd-panel + .cpd-panel {
            margin-top: 0;
        }

        .customer-property .cpd-heading {
            margin: 0 0 1rem;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--el-navy);
        }

        .customer-property .cpd-copy {
            margin: 0;
            font-size: 1rem;
            line-height: 1.8;
            color: var(--el-text);
        }

        .customer-property .cpd-about-copy {
            min-height: 4.5rem;
            color: #475569;
        }

        .customer-property .cpd-facts {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0;
            margin: 0;
            padding: 0;
            list-style: none;
            border: 1px solid #E5E7EB;
            border-radius: 0.85rem;
            overflow: hidden;
        }

        .customer-property .cpd-fact {
            min-width: 0;
            padding: 1rem;
            border-right: 1px solid #E5E7EB;
            background: #FFFFFF;
        }

        .customer-property .cpd-fact:last-child {
            border-right: 0;
        }

        .customer-property .cpd-fact-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-fact-value {
            display: block;
            margin-top: 0.35rem;
            font-size: 1.08rem;
            font-weight: 700;
            line-height: 1.3;
            overflow-wrap: anywhere;
            color: var(--el-navy);
        }

        .customer-property .cpd-fact-value small {
            display: block;
            margin-top: 0.12rem;
            color: var(--el-muted);
            font-size: 0.68rem;
            font-weight: 600;
        }

        .customer-property .cpd-divider {
            height: 1px;
            margin: 1.4rem 0;
            background: var(--el-line);
        }

        .customer-property .cpd-features {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .customer-property .cpd-feature {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.7rem;
            border-radius: 999px;
            border: 0;
            background: #F3F4F6;
            font-size: 0.76rem;
            color: var(--el-text);
        }

        .customer-property .cpd-aside {
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 6.5rem;
            align-self: start;
        }

        .customer-property .cpd-summary-list {
            display: grid;
            gap: 0.7rem;
            margin: 0;
        }

        .customer-property .cpd-summary-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.25rem 0 0.75rem;
            border-bottom: 1px solid var(--el-line);
            font-size: 0.9rem;
        }

        .customer-property .cpd-summary-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .customer-property .cpd-summary-row dt {
            color: var(--el-muted);
        }

        .customer-property .cpd-summary-row dd {
            margin: 0;
            font-weight: 600;
            color: var(--el-navy);
            text-align: right;
        }

        .customer-property .cpd-summary-row-stacked {
            display: block;
        }

        .customer-property .cpd-summary-row-stacked dd {
            margin-top: 0.35rem;
            text-align: left;
            line-height: 1.6;
        }

        .customer-property .cpd-status-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: #DCFCE7;
            padding: 0.28rem 0.55rem;
            color: #166534;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .customer-property .cpd-summary-row-price dd {
            font-size: 0.98rem;
        }

        .customer-property .cpd-trust-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            margin-top: 1.15rem;
            padding-top: 1rem;
            border-top: 1px solid #E5E7EB;
            color: #6B7280;
            font-size: 0.72rem;
            font-weight: 700;
            text-align: center;
        }

        .customer-property .cpd-actions {
            display: grid;
            gap: 0.75rem;
            margin-top: auto;
            padding-top: 1.5rem;
        }

        .customer-property .cpd-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            margin-top: 0;
            min-height: 48px;
            padding: 0.85rem 1.1rem;
            border-radius: 0.75rem;
            border: 1px solid #111827;
            background: #111827;
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .customer-property .cpd-button:hover {
            background: #1F2937;
            border-color: #1F2937;
            transform: translateY(-1px);
        }

        .customer-property .cpd-secondary-action {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            border: 1px solid #E5E7EB;
            border-radius: 0.75rem;
            background: #FFFFFF;
            color: #111827;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: border-color 160ms ease, background-color 160ms ease;
        }

        .customer-property .cpd-secondary-action:hover {
            border-color: #111827;
            background: #F9FAFB;
        }

        .customer-property .cpd-inquiry-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1.25rem;
        }

        .customer-property .cpd-inquiry-submit-row {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .customer-property .cpd-inquiry-submit-row .cpd-button {
            width: auto;
            min-width: 180px;
        }

        .customer-property .cpd-inquiry-submit-row p {
            margin: 0;
            color: #6B7280;
            font-size: 0.72rem;
            line-height: 1.5;
        }

        .customer-property .cpd-agent-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin: 1rem 0;
            padding: 0.85rem;
            border-radius: 0.85rem;
            background: #F3F4F6;
        }

        .customer-property .cpd-agent-person {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }

        .customer-property .cpd-agent-avatar {
            display: inline-flex;
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #111827;
            color: #FFFFFF;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.05em;
        }

        .customer-property .cpd-agent-copy {
            min-width: 0;
        }

        .customer-property .cpd-agent-copy strong,
        .customer-property .cpd-agent-copy span {
            display: block;
        }

        .customer-property .cpd-agent-copy strong {
            color: #111827;
            font-size: 0.82rem;
        }

        .customer-property .cpd-agent-copy span {
            margin-top: 0.12rem;
            color: #6B7280;
            font-size: 0.72rem;
        }

        .customer-property .cpd-agent-status {
            flex: 0 0 auto;
            border-radius: 999px;
            background: #DCFCE7;
            padding: 0.38rem 0.58rem;
            color: #166534;
            font-size: 0.68rem;
            font-weight: 800;
        }

        .customer-property .cpd-listing-agent-card {
            margin: 1rem 0;
            overflow: hidden;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            background: #FFFFFF;
            box-shadow: 0 16px 38px -30px rgba(17, 24, 39, 0.32);
        }

        .customer-property .cpd-listing-agent-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.25rem 1.25rem 0;
        }

        .customer-property .cpd-listing-agent-header h3 {
            margin: 0;
            color: #111827;
            font-size: 1.05rem;
            font-weight: 800;
        }

        .customer-property .cpd-listing-agent-header p {
            margin: 0.18rem 0 0;
            color: #6B7280;
            font-size: 0.78rem;
        }

        .customer-property .cpd-agent-producer-badge {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.35rem;
            border-radius: 999px;
            background: #F3F4F6;
            padding: 0.38rem 0.58rem;
            color: #4B5563;
            font-size: 0.68rem;
            font-weight: 800;
        }

        .customer-property .cpd-listing-agent-body {
            display: grid;
            grid-template-columns: 112px minmax(0, 1fr);
            gap: 1rem;
            padding: 1.25rem;
        }

        .customer-property .cpd-agent-photo {
            width: 112px;
            height: 112px;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid #E5E7EB;
            background: #F3F4F6;
        }

        .customer-property .cpd-agent-photo img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .customer-property .cpd-agent-fallback {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #111827;
            color: #FFFFFF;
            font-size: 1.25rem;
            font-weight: 800;
        }

        .customer-property .cpd-agent-details {
            min-width: 0;
        }

        .customer-property .cpd-agent-details h4 {
            margin: 0;
            color: #111827;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .customer-property .cpd-agent-role {
            margin: 0.18rem 0 0;
            color: #4B5563;
            font-size: 0.78rem;
        }

        .customer-property .cpd-agent-stats {
            margin: 0.65rem 0 0;
            color: #6B7280;
            font-size: 0.74rem;
            line-height: 1.5;
        }

        .customer-property .cpd-agent-contact-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.65rem;
        }

        .customer-property .cpd-agent-pill {
            display: inline-flex;
            max-width: 100%;
            align-items: center;
            gap: 0.35rem;
            border-radius: 999px;
            background: #F3F4F6;
            padding: 0.42rem 0.58rem;
            color: #4B5563;
            font-size: 0.68rem;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-agent-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
            margin-top: 0.8rem;
        }

        .customer-property .cpd-agent-actions a {
            min-height: 44px;
        }

        .customer-property .cpd-agent-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 0.75rem;
            background: #111827;
            color: #FFFFFF;
            font-size: 0.76rem;
            font-weight: 800;
            text-decoration: none;
        }

        .customer-property .cpd-agent-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border: 1px solid #D1D5DB;
            border-radius: 0.75rem;
            background: #FFFFFF;
            color: #111827;
            font-size: 0.76rem;
            font-weight: 800;
            text-decoration: none;
        }

        .customer-property .cpd-inquiry-form > div:nth-of-type(3),
        .customer-property .cpd-inquiry-form > .cpd-inquiry-error,
        .customer-property .cpd-inquiry-form > .cpd-button {
            grid-column: 1 / -1;
        }

        .customer-property .cpd-inquiry-label {
            display: block;
            margin-bottom: 0.45rem;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--el-navy);
        }

        .customer-property .cpd-inquiry-control {
            display: block;
            width: 100%;
            min-height: 48px;
            padding: 0.78rem 0.85rem;
            border: 1px solid var(--el-line);
            border-radius: 0.75rem;
            background: #FFFFFF;
            color: var(--el-ink);
            font: inherit;
            font-size: 0.92rem;
        }

        .customer-property .cpd-inquiry-control:focus {
            outline: 2px solid rgba(180, 145, 85, 0.35);
            border-color: var(--el-accent);
        }

        .customer-property .cpd-inquiry-error {
            margin: 0.35rem 0 0;
            font-size: 0.75rem;
            color: #B91C1C;
        }

        .customer-property .cpd-inquiry-success {
            padding: 0.85rem 1rem;
            border: 1px solid #86EFAC;
            border-radius: 0.75rem;
            background: #F0FDF4;
            color: #166534;
            font-size: 0.85rem;
        }

        @media (max-width: 900px) {
            .customer-property .cpd-hero,
            .customer-property .cpd-columns {
                grid-template-columns: 1fr;
            }

            .customer-property .cpd-visual {
                min-height: 24rem;
            }

            .customer-property .cpd-aside {
                position: static;
            }
        }

        @media (max-width: 640px) {
            .customer-property {
                gap: 1rem;
            }

            .customer-property .cpd-visual {
                min-height: 18rem;
                border-radius: 1rem;
            }

            .customer-property .cpd-gallery-nav {
                width: 40px;
                height: 40px;
            }

            .customer-property .cpd-gallery-prev {
                left: 0.65rem;
            }

            .customer-property .cpd-gallery-next {
                right: 0.65rem;
            }

            .customer-property .cpd-gallery-counter,
            .customer-property .cpd-photo-count {
                bottom: 0.65rem;
            }

            .customer-property .cpd-summary,
            .customer-property .cpd-panel {
                padding: 1.1rem;
                border-radius: 1rem;
            }

            .customer-property .cpd-gallery-grid,
            .customer-property .cpd-facts,
            .customer-property .cpd-inquiry-form {
                grid-template-columns: 1fr;
            }

            .customer-property .cpd-inquiry-form > div,
            .customer-property .cpd-inquiry-form > .cpd-inquiry-error,
            .customer-property .cpd-inquiry-form > .cpd-button {
                grid-column: 1;
            }

            .customer-property .cpd-inquiry-submit-row {
                grid-column: 1;
                flex-direction: column;
                align-items: stretch;
            }

            .customer-property .cpd-inquiry-submit-row .cpd-button {
                width: 100%;
            }

            .customer-property .cpd-title {
                font-size: 1.85rem;
            }

            .customer-property .cpd-agent-bar {
                align-items: flex-start;
            }

            .customer-property .cpd-agent-status {
                display: none;
            }

            .customer-property .cpd-listing-agent-header,
            .customer-property .cpd-listing-agent-body {
                padding-inline: 1rem;
            }

            .customer-property .cpd-listing-agent-body {
                grid-template-columns: 88px minmax(0, 1fr);
            }

            .customer-property .cpd-agent-photo {
                width: 88px;
                height: 88px;
            }

            .customer-property .cpd-agent-actions {
                grid-template-columns: 1fr;
            }

            .customer-property .cpd-facts {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .customer-property .cpd-fact:nth-child(2) {
                border-right: 0;
            }

            .customer-property .cpd-fact:nth-child(-n+2) {
                border-bottom: 1px solid #E5E7EB;
            }

            .customer-property .cpd-listing-agent-body {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .customer-property .cpd-agent-photo {
                margin-inline: auto;
            }

            .customer-property .cpd-agent-contact-pills,
            .customer-property .cpd-agent-actions {
                justify-content: center;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $primaryImage = $property['image'] ?? null;
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
        $formatAreaNumber = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
        $galleryImages = collect($property['images'] ?? []);
        if ($primaryImage) {
            $galleryImages = collect([$primaryImage])
                ->merge($galleryImages->reject(function (array $image) use ($primaryImage): bool {
                    return (isset($primaryImage['id'], $image['id'])
                            && (int) $image['id'] === (int) $primaryImage['id'])
                        || (! empty($primaryImage['url'])
                            && ($image['url'] ?? null) === $primaryImage['url']);
                }))
                ->values();
        }
    @endphp

    <div class="customer-property">
        <a href="{{ route('role.properties.index') }}" class="cpd-back">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to the collection
        </a>

        <section class="cpd-hero" aria-labelledby="property-heading">
            <div class="cpd-gallery-shell">
                <div class="cpd-visual" @if (empty($property['image'])) aria-hidden="true" @endif>
                    @if (! empty($property['image']))
                        <img
                            id="cpd-main-image"
                            src="{{ $property['image']['url'] }}"
                            alt="{{ $property['image']['alt'] }}"
                            class="cpd-hero-image"
                            onerror="this.hidden=true; document.getElementById('cpd-visual-fallback').hidden=false;"
                        >
                        <div id="cpd-visual-fallback" class="cpd-visual-fallback" hidden>
                            <x-icon name="house" class="h-12 w-12" />
                            <span>Image unavailable</span>
                        </div>
                        @if (count($property['images'] ?? []) > 1)
                            <button type="button" class="cpd-gallery-nav cpd-gallery-prev" data-gallery-prev aria-label="Previous property image">
                                <x-icon name="chevron-left" class="h-5 w-5" />
                            </button>
                            <button type="button" class="cpd-gallery-nav cpd-gallery-next" data-gallery-next aria-label="Next property image">
                                <x-icon name="chevron-right" class="h-5 w-5" />
                            </button>
                            <span class="cpd-gallery-counter" data-gallery-counter aria-live="polite">1 / {{ $galleryImages->count() }}</span>
                        @endif
                    @else
                        <x-icon name="house" class="h-12 w-12" />
                    @endif
                </div>

                @if ($galleryImages->count() > 1)
                    <div class="cpd-thumbnail-strip" aria-label="Property image thumbnails">
                        @foreach ($galleryImages->take(5) as $galleryIndex => $image)
                            <button
                                type="button"
                                class="cpd-thumbnail @if ($galleryIndex === 0) is-active @endif"
                                data-gallery-index="{{ $galleryIndex }}"
                                aria-label="Show property image {{ $galleryIndex + 1 }}"
                                aria-current="{{ $galleryIndex === 0 ? 'true' : 'false' }}"
                            >
                                <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
                                @if ($galleryIndex === 4 && $galleryImages->count() > 5)
                                    <span class="cpd-thumbnail-more">+{{ $galleryImages->count() - 5 }}<span>Photos</span></span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="cpd-summary">
                <p class="cpd-eyebrow">
                    <span class="cpd-eyebrow-line" aria-hidden="true"></span>
                    Available residence
                </p>
                <h2 id="property-heading" class="cpd-title">{{ $property['title'] }}</h2>
                <p class="cpd-location">{{ $property['location'] }}</p>

                <div class="cpd-badges">
                    <span class="cpd-badge">{{ $property['category'] }}</span>
                    <span class="cpd-badge cpd-badge-accent">Available</span>
                </div>

                <div class="cpd-quick-specs" aria-label="Quick property specifications">
                    @if ($property['bedrooms'] !== null)
                        <div class="cpd-quick-spec">
                            <span>{{ $property['bedrooms'] }} Beds</span>
                        </div>
                    @endif
                    @if ($property['bathrooms'] !== null)
                        <div class="cpd-quick-spec">
                            <span>{{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }} Baths</span>
                        </div>
                    @endif
                    @if ($property['garage_spaces'] !== null)
                        <div class="cpd-quick-spec">
                            <span>{{ $property['garage_spaces'] }} Parking</span>
                        </div>
                    @endif
                    @if ($property['floor_area'] !== null)
                        <div class="cpd-quick-spec">
                            <span>{{ $formatAreaNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</span>
                        </div>
                    @endif
                </div>

                <div class="cpd-listings" aria-label="Available listings">
                    @forelse ($property['listings'] as $listing)
                        <div class="cpd-listing">
                            <div class="cpd-badges">
                                <span class="cpd-badge cpd-badge-accent">{{ $listing['purpose_label'] }}</span>
                                <span class="cpd-badge">{{ ucfirst(strtolower($listing['listing_status'])) }}</span>
                            </div>
                            <p class="cpd-price">
                                {{ $listing['currency'] }} {{ number_format((float) $listing['price']) }}
                                <span>{{ $listing['purpose'] === 'rent' ? ' / per rental period' : '' }}</span>
                            </p>
                        </div>
                    @empty
                        <p class="cpd-price">Price on request</p>
                    @endforelse
                </div>
            </div>
        </section>

        <div class="cpd-columns">
            <section class="cpd-panel" aria-labelledby="about-heading">
                <h3 id="about-heading" class="cpd-heading">About this residence</h3>
                <p class="cpd-copy cpd-about-copy">
                    @if (filled($property['description']))
                        {!! nl2br(e($property['description'])) !!}
                    @else
                        A private residence offered through the {{ $agencyName }} collection.
                        Full details are available on request.
                    @endif
                </p>

                <div class="cpd-divider" role="presentation"></div>

                <h3 class="cpd-heading">Key details</h3>
                <ul class="cpd-facts">
                    @if ($property['bedrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Bedrooms</span>
                            <span class="cpd-fact-value">{{ $property['bedrooms'] }} <small>En-suite</small></span>
                        </li>
                    @endif

                    @if ($property['bathrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Bathrooms</span>
                            <span class="cpd-fact-value">
                                {{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }}
                                <small>Full baths</small>
                            </span>
                        </li>
                    @endif

                    @if ($property['garage_spaces'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Parking</span>
                            <span class="cpd-fact-value">{{ $property['garage_spaces'] }} <small>Secure garage</small></span>
                        </li>
                    @endif

                    @if ($property['floor_area'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Floor Area</span>
                            <span class="cpd-fact-value">
                                {{ $formatAreaNumber($property['floor_area']) }}
                                {{ $formatAreaUnit($property['floor_area_unit']) }}
                            </span>
                        </li>
                    @endif
                </ul>

                @if (! empty($property['features']))
                    <div class="cpd-divider" role="presentation"></div>
                    <h3 class="cpd-heading">Amenities & features</h3>
                    <ul class="cpd-features">
                        @foreach ($property['features'] as $feature)
                            <li class="cpd-feature">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#B49155]"></span>
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                @endif

            </section>

            <aside class="cpd-panel cpd-aside" aria-labelledby="glance-heading">
                <h3 id="glance-heading" class="cpd-heading">At a glance</h3>

                <dl class="cpd-summary-list">
                    <div class="cpd-summary-row">
                        <dt>Collection</dt>
                        <dd>{{ $property['category'] }}</dd>
                    </div>
                    <div class="cpd-summary-row">
                        <dt>Availability</dt>
                        <dd><span class="cpd-status-badge">Available</span></dd>
                    </div>
                    <div class="cpd-summary-row">
                        <dt>Location</dt>
                        <dd>{{ $property['location'] }}</dd>
                    </div>
                    @foreach ($property['listings'] as $listing)
                        @if ($listing['listing_status'] === 'available')
                            <div class="cpd-summary-row cpd-summary-row-price">
                                <dt>{{ $listing['purpose_label'] }}</dt>
                                <dd>
                                    <strong>{{ $listing['currency'] }} {{ number_format((float) $listing['price']) }}</strong>
                                </dd>
                            </div>
                        @endif
                    @endforeach
                </dl>

                <div class="cpd-actions">
                    <a href="#inquiry-heading" class="cpd-secondary-action" data-inquiry-subject="Property inquiry">
                        Contact Agent
                    </a>
                    <a href="{{ route('role.properties.index') }}" class="cpd-secondary-action">
                        Browse more residences
                    </a>
                </div>

                <div class="cpd-trust-badge" role="note">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3z" />
                        <path d="M9 12l2 2 4-4" />
                    </svg>
                    Verified Listing · Estate Luxe Certified
                </div>
            </aside>
        </div>

        @if (session('success'))
            <p class="cpd-inquiry-success" role="status">{{ session('success') }}</p>
        @endif

        <section class="cpd-panel" aria-labelledby="inquiry-heading">
            <h3 id="inquiry-heading" class="cpd-heading">Ask About This Residence</h3>
            <p class="cpd-copy">Send a message to our team or schedule a viewing.</p>

            @if (! empty($property['listing_agent']))
                @php
                    $listingAgent = $property['listing_agent'];
                    $agentInitials = collect(preg_split('/\s+/', trim((string) $listingAgent['name'])))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $word): string => strtoupper(substr($word, 0, 1)))
                        ->implode('');
                    $agentPhoneDigits = preg_replace('/[^0-9]/', '', (string) $listingAgent['phone']);
                @endphp
                <section class="cpd-listing-agent-card" aria-label="Listing Agent">
                    <div class="cpd-listing-agent-header">
                        <div>
                            <h3>Listing Agent</h3>
                            <p>Direct representative for this residence</p>
                        </div>
                        <span class="cpd-agent-producer-badge">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M4 7h16v13H4zM8 7V4h8v3M4 12h16" />
                            </svg>
                            Top Producer
                        </span>
                    </div>

                    <div class="cpd-listing-agent-body">
                        <div class="cpd-agent-photo">
                            @if ($listingAgent['image'])
                                <img src="{{ $listingAgent['image'] }}" alt="{{ $listingAgent['name'] }}">
                            @else
                                <div class="cpd-agent-fallback" aria-label="{{ $listingAgent['name'] }}">{{ $agentInitials ?: 'EL' }}</div>
                            @endif
                        </div>

                        <div class="cpd-agent-details">
                            <h4>{{ $listingAgent['name'] }}</h4>
                            <p class="cpd-agent-role">Estate Luxe Agent • {{ $property['location'] }}</p>
                            <p class="cpd-agent-stats">
                                {{ $listingAgent['active_properties'] }} active {{ \Illuminate\Support\Str::plural('property', $listingAgent['active_properties']) }}
                            </p>

                            <div class="cpd-agent-contact-pills">
                                @if ($listingAgent['phone'])
                                    <a href="tel:{{ $listingAgent['phone'] }}" class="cpd-agent-pill">
                                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6A19.79 19.79 0 012.12 4.18 2 2 0 014.11 2h3a2 2 0 012 1.72c.12.9.33 1.78.63 2.63a2 2 0 01-.45 2.11L8 9.73a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.85.3 1.73.51 2.63.63A2 2 0 0122 16.92z" /></svg>
                                        {{ $listingAgent['phone'] }}
                                    </a>
                                @endif
                                @if ($listingAgent['email'])
                                    <a href="mailto:{{ $listingAgent['email'] }}" class="cpd-agent-pill">
                                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16v16H4zM4 6l8 7 8-7" /></svg>
                                        {{ $listingAgent['email'] }}
                                    </a>
                                @endif
                            </div>

                            <div class="cpd-agent-actions">
                                @if ($listingAgent['phone'])
                                    <a
                                        href="https://wa.me/{{ $agentPhoneDigits }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="cpd-agent-primary"
                                    >
                                        Contact via WhatsApp / Phone
                                    </a>
                                @else
                                    <a href="mailto:{{ $listingAgent['email'] }}" class="cpd-agent-primary">Contact Agent</a>
                                @endif
                                <a href="#inquiry-heading" class="cpd-agent-secondary" data-inquiry-subject="Private viewing request">
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></svg>
                                    Schedule Private Tour
                                </a>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            <form
                id="property-inquiry-form"
                method="POST"
                data-recaptcha-action="customer_inquiry"
                action="{{ route('role.properties.inquiries.store', [
                    'roleSlug' => request()->route('roleSlug'),
                    'property' => $property['id'],
                ]) }}"
                class="cpd-inquiry-form"
            >
                @csrf
                <input type="hidden" name="recaptcha_token" value="">

                <div>
                    <label for="inquiry-property-listing" class="cpd-inquiry-label">Interested listing</label>
                    <select
                        id="inquiry-property-listing"
                        name="property_listing_id"
                        required
                        class="cpd-inquiry-control"
                        @error('property_listing_id') aria-invalid="true" aria-describedby="inquiry-property-listing-error" @enderror
                    >
                        <option value="">Select Sale or Rental</option>
                        @foreach ($property['listings'] as $listing)
                            <option
                                value="{{ $listing['id'] }}"
                                @selected((string) old('property_listing_id') === (string) $listing['id'])
                            >
                                {{ $listing['purpose_label'] }} — {{ $listing['currency'] }}
                                {{ number_format((float) $listing['price']) }}
                                {{ $listing['purpose'] === 'rent' ? ' / per rental period' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('property_listing_id')
                        <p id="inquiry-property-listing-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inquiry-subject" class="cpd-inquiry-label">Inquiry Type</label>
                    <select
                        id="inquiry-subject"
                        name="subject"
                        class="cpd-inquiry-control"
                        @error('subject') aria-invalid="true" aria-describedby="inquiry-subject-error" @enderror
                    >
                        <option value="Private viewing request" @selected(old('subject') === 'Private viewing request')>Request Private Viewing</option>
                        <option value="Property inquiry" @selected(old('subject') === 'Property inquiry')>General Question</option>
                        <option value="Offer inquiry" @selected(old('subject') === 'Offer inquiry')>Make an Offer</option>
                    </select>
                    @error('subject')
                        <p id="inquiry-subject-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inquiry-message" class="cpd-inquiry-label">Message</label>
                    <textarea
                        id="inquiry-message"
                        name="message"
                        rows="5"
                        maxlength="5000"
                        required
                        class="cpd-inquiry-control"
                        @error('message') aria-invalid="true" aria-describedby="inquiry-message-error" @enderror
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p id="inquiry-message-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                @error('recaptcha_token')
                    <p class="cpd-inquiry-error" role="alert">{{ $message }}</p>
                @enderror

                <div class="cpd-inquiry-submit-row">
                    <button type="submit" class="cpd-button">Send Inquiry →</button>
                    <p>By submitting you agree to our terms of service.</p>
                </div>
            </form>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-inquiry-subject]').forEach((link) => {
            link.addEventListener('click', () => {
                const subject = document.getElementById('inquiry-subject');

                if (subject && !subject.value) {
                    subject.value = link.dataset.inquirySubject || '';
                }
            });
        });

        (() => {
            const visual = document.querySelector('.cpd-visual');
            const mainImage = document.getElementById('cpd-main-image');
            const fallback = document.getElementById('cpd-visual-fallback');
            const counter = document.querySelector('[data-gallery-counter]');
            const thumbnails = Array.from(document.querySelectorAll('[data-gallery-index]'));
            const previousButton = document.querySelector('[data-gallery-prev]');
            const nextButton = document.querySelector('[data-gallery-next]');
            const galleryImages = @json($galleryImages->values()->all());

            if (!mainImage || galleryImages.length === 0) return;

            let currentIndex = 0;

            const showImage = (index) => {
                if (galleryImages.length === 0) return;

                currentIndex = (index + galleryImages.length) % galleryImages.length;
                const image = galleryImages[currentIndex];

                if (!image) return;

                mainImage.hidden = false;
                if (fallback) fallback.hidden = true;
                mainImage.src = image.url;
                mainImage.alt = image.alt || '{{ addslashes($property['title']) }}';

                if (counter) {
                    counter.textContent = `${currentIndex + 1} / ${galleryImages.length}`;
                }

                thumbnails.forEach((thumbnail) => {
                    const active = Number(thumbnail.dataset.galleryIndex) === currentIndex;
                    thumbnail.classList.toggle('is-active', active);
                    thumbnail.setAttribute('aria-current', active ? 'true' : 'false');
                });
            };

            mainImage.addEventListener('load', () => {
                mainImage.hidden = false;
                if (fallback) fallback.hidden = true;
            });

            previousButton?.addEventListener('click', () => showImage(currentIndex - 1));
            nextButton?.addEventListener('click', () => showImage(currentIndex + 1));

            thumbnails.forEach((thumbnail) => {
                thumbnail.addEventListener('click', () => {
                    showImage(Number(thumbnail.dataset.galleryIndex));
                });
            });

            visual?.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    showImage(currentIndex - 1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    showImage(currentIndex + 1);
                }
            });

            if (visual) visual.tabIndex = galleryImages.length > 1 ? 0 : -1;
        })();
    </script>
@endsection

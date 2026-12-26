@extends('layouts.app')

@section('title', $property['title'])
@section('description', $property['category'].' · '.$property['location'])

@section('footer-label', 'Property collection')
@section('footer-sub-label', 'Property details and agency contact information')

@push('head')
    <style>
        .customer-property {
            --el-navy: #0F172A;
            --el-ink: #1E293B;
            --el-accent: #C6A15B;
            --el-text: #334155;
            --el-muted: #64748B;
            --el-line: #E2E8F0;
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--el-text);
            display: grid;
            gap: 1.25rem;
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
            grid-template-columns: minmax(0, 2fr) minmax(19rem, 0.88fr);
            align-items: start;
        }

        .customer-property h2,
        .customer-property h3,
        .customer-property h4 {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .customer-property .cpd-back {
            grid-column: 1 / -1;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            width: fit-content;
            min-height: 42px;
            padding: 0 0.75rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.76);
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--el-muted);
            text-decoration: none;
        }

        .customer-property .cpd-back:hover {
            color: var(--el-accent);
            border-color: rgba(198, 161, 91, 0.4);
            background: #FFFFFF;
        }

        .customer-property .cpd-hero {
            display: contents;
        }

        .customer-property .cpd-main-column {
            grid-column: 1;
            grid-row: 2;
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 1.25rem;
        }

        .customer-property .cpd-gallery-shell {
            min-width: 0;
        }

        .customer-property .cpd-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 0;
            aspect-ratio: 2.2 / 1;
            overflow: hidden;
            border-radius: 1.35rem;
            border: 1px solid rgba(15, 23, 42, 0.08);
            background:
                radial-gradient(circle at 28% 22%, rgba(198, 161, 91, 0.24), transparent 55%),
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
            outline: 3px solid rgba(198, 161, 91, 0.48);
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
            top: 1rem;
            right: 1rem;
            bottom: auto;
            z-index: 4;
            transform: none;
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
            gap: 0.65rem;
            margin-top: 0.7rem;
        }

        .customer-property .cpd-thumbnail {
            position: relative;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            padding: 0;
            border: 2px solid transparent;
            border-radius: 0.8rem;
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
            outline: 3px solid rgba(198, 161, 91, 0.48);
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
            outline: 3px solid rgba(198, 161, 91, 0.48);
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

        .customer-property .cpd-sidebar {
            grid-column: 2;
            grid-row: 2;
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.9rem;
            align-self: stretch;
        }

        .customer-property .cpd-summary {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            padding: clamp(1.25rem, 2vw, 1.7rem);
            border-radius: 1.25rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            box-shadow: 0 22px 55px -38px rgba(15, 23, 42, 0.42);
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
            font-size: clamp(1.65rem, 1.95vw, 1.75rem);
            line-height: 1.08;
            font-weight: 700;
            letter-spacing: -0.035em;
            color: var(--el-navy);
            overflow-wrap: anywhere;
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
            border-color: rgba(198, 161, 91, 0.45);
            background: rgba(198, 161, 91, 0.12);
            color: #7A5E2E;
        }

        .customer-property .cpd-price {
            margin: 0.4rem 0 0;
            font-size: clamp(1.35rem, 2.4vw, 1.85rem);
            font-weight: 700;
            color: #B88A22;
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
            padding: 0.8rem 0.9rem;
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

        .customer-property .cpd-panel {
            padding: clamp(1.2rem, 2vw, 1.6rem);
            border-radius: 1.35rem;
            border: 1px solid #E5E7EB;
            background: #FFFFFF;
            box-shadow: 0 18px 45px -34px rgba(15, 23, 42, 0.32);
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
            color: #475569;
        }

        .customer-property .cpd-property-info {
            display: flex;
            flex-direction: column;
            border-color: #E7E0D1;
            box-shadow: 0 20px 48px -38px rgba(15, 23, 42, 0.3);
        }

        .customer-property .cpd-about-panel {
            order: 1;
        }

        .customer-property .cpd-details-panel {
            order: 2;
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--el-line);
        }

        .customer-property .cpd-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.65rem;
        }

        .customer-property .cpd-section-header .cpd-heading {
            margin: 0;
        }

        .customer-property .cpd-section-nav {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .customer-property .cpd-section-nav a,
        .customer-property .cpd-section-nav button {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0;
            border: 0;
            background: transparent;
            color: #9A8351;
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            font-family: inherit;
            text-decoration: none;
            text-transform: uppercase;
            white-space: nowrap;
            cursor: pointer;
        }

        .customer-property .cpd-section-nav a:hover,
        .customer-property .cpd-section-nav button:hover {
            color: #715B2B;
        }

        .customer-property .cpd-section-nav svg {
            width: 0.85rem;
            height: 0.85rem;
        }

        .customer-property .cpd-details-modal {
            width: min(78rem, calc(100vw - 2rem));
            padding: clamp(1.25rem, 3vw, 2.25rem);
            border-color: #E8E0D2;
            border-radius: 1.4rem;
        }

        .customer-property .cpd-details-modal-content {
            display: grid;
            gap: 1.75rem;
            margin-top: 1.5rem;
        }

        .customer-property .cpd-details-modal-section h4 {
            margin: 0 0 0.8rem;
            color: var(--el-navy);
            font-size: 1.05rem;
            font-weight: 700;
        }

        .customer-property .cpd-details-information-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 2rem;
        }

        .customer-property .cpd-details-information-grid > div {
            display: flex;
            min-width: 0;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.7rem 0;
            border-bottom: 1px solid var(--el-line);
        }

        .customer-property .cpd-details-information-grid dt {
            color: var(--el-muted);
        }

        .customer-property .cpd-details-information-grid dd {
            margin: 0;
            color: var(--el-ink);
            font-weight: 650;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-details-specifications {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--el-line);
        }

        .customer-property .cpd-details-specifications h5 {
            margin: 0 0 0.7rem;
            color: var(--el-ink);
            font-size: 0.9rem;
            font-weight: 700;
        }

        .customer-property .cpd-details-specifications ul {
            display: grid;
            gap: 0.55rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .customer-property .cpd-details-specifications li {
            position: relative;
            padding-left: 0.9rem;
            color: var(--el-text);
            font-size: 0.88rem;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-details-specifications li::before {
            position: absolute;
            top: 0.62em;
            left: 0;
            width: 0.3rem;
            height: 0.3rem;
            border-radius: 50%;
            background: var(--el-accent);
            content: "";
        }

        .customer-property .cpd-description-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            margin-top: 0.55rem;
            padding: 0;
            border: 0;
            background: transparent;
            color: #315B72;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
        }

        .customer-property .cpd-description-toggle:hover {
            color: var(--el-navy);
        }

        .customer-property .cpd-description-toggle svg {
            width: 0.9rem;
            height: 0.9rem;
            transition: transform 160ms ease;
        }

        .customer-property .cpd-description-toggle[aria-expanded="true"] svg {
            transform: rotate(180deg);
        }

        .customer-property .cpd-about-copy.is-collapsed {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 3;
        }

        .customer-property .cpd-facts {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.5rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .customer-property .cpd-fact {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            min-height: 5.75rem;
            padding: 0.4rem 0.35rem;
            border: 1px solid #E8E2D6;
            border-radius: 0.95rem;
            background: #FBFAF7;
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.035);
            text-align: center;
        }

        .customer-property .cpd-fact-label {
            display: block;
            order: 3;
            font-size: 0.76rem;
            font-weight: 500;
            letter-spacing: 0;
            color: var(--el-muted);
        }

        .customer-property .cpd-fact-icon {
            display: inline-flex;
            width: 1.25rem;
            height: 1.25rem;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.15rem;
            color: #A88A4A;
        }

        .customer-property .cpd-fact-icon svg {
            width: 1.15rem;
            height: 1.15rem;
        }

        .customer-property .cpd-fact-value {
            display: block;
            order: 2;
            margin-top: 0;
            font-size: 1.08rem;
            font-weight: 700;
            line-height: 1.3;
            overflow-wrap: anywhere;
            color: var(--el-navy);
        }

        .customer-property .cpd-fact-note {
            display: block;
            order: 4;
            color: var(--el-muted);
            font-size: 0.68rem;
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
            top: 5.75rem;
            align-self: start;
        }

        .customer-property .cpd-assigned-agent-list {
            display: grid;
            gap: 0.75rem;
            max-height: none;
            overflow: visible;
            padding-right: 0;
        }

        .customer-property .cpd-assigned-agent-list:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.48);
            outline-offset: 3px;
        }

        .customer-property .cpd-agent-contact-card {
            margin: 0;
            padding: 0;
            border: 0;
            border-radius: 0;
            background: transparent;
        }

        .customer-property .cpd-agent-profile {
            display: grid;
            grid-template-columns: 88px minmax(0, 1fr);
            grid-template-rows: auto auto;
            align-items: center;
            justify-items: start;
            column-gap: 0.9rem;
            row-gap: 0.25rem;
            margin-bottom: 0.8rem;
            padding: 0.15rem 0 0.85rem;
            border-bottom: 1px solid var(--el-line);
            text-align: left;
        }

        .customer-property .cpd-agent-profile-avatar {
            display: inline-flex;
            grid-row: 1 / span 2;
            width: 84px;
            height: 84px;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 3px solid #FFFFFF;
            border-radius: 50%;
            background: linear-gradient(145deg, #F2E8D5, #DCC69F);
            box-shadow: 0 0 0 1px rgba(198, 161, 91, 0.42), 0 8px 18px rgba(15, 23, 42, 0.1);
            color: var(--el-navy);
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.04em;
        }

        .customer-property .cpd-agent-profile-avatar img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .customer-property .cpd-agent-profile h4 {
            align-self: end;
            margin: 0;
            color: var(--el-navy);
            font-size: 1rem;
            font-weight: 800;
        }

        .customer-property .cpd-agent-profile-role {
            align-self: start;
            margin: 0;
            color: var(--el-muted);
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .customer-property .cpd-agent-contact-details {
            display: grid;
            gap: 0.55rem;
            margin: 0.65rem 0 1rem;
        }

        .customer-property .cpd-agent-contact-details dt {
            color: var(--el-muted);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .customer-property .cpd-agent-contact-details dd {
            margin: 0.12rem 0 0;
            color: var(--el-navy);
            font-size: 0.82rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-agent-contact-details a {
            color: inherit;
            text-decoration: none;
        }

        .customer-property .cpd-agent-contact-details a:hover {
            text-decoration: underline;
        }

        .customer-property .cpd-agent-empty {
            margin: 0;
            padding: 1rem;
            border: 1px dashed var(--el-line);
            border-radius: 0.85rem;
            color: var(--el-muted);
            font-size: 0.85rem;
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
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease;
        }

        .customer-property .cpd-button:hover {
            background: #1F2937;
            border-color: #1F2937;
            transform: translateY(-1px);
        }

        .customer-property .cpd-button-primary {
            border-color: #172033;
            background: #172033;
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(23, 32, 51, 0.14);
        }

        .customer-property .cpd-button-primary:hover {
            border-color: #263650;
            background: #263650;
            color: #FFFFFF;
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

        .customer-property .cpd-viewing-form > div:nth-of-type(3) {
            grid-column: auto;
        }

        .customer-property .cpd-viewing-form > div:nth-of-type(4) {
            grid-column: 1 / -1;
        }

        .customer-property .cpd-viewing-form > div:nth-of-type(5) {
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
            outline: 2px solid rgba(198, 161, 91, 0.35);
            border-color: var(--el-accent);
        }

        .customer-property .cpd-select-wrap {
            position: relative;
        }

        .customer-property .cpd-select-wrap::after {
            position: absolute;
            top: 50%;
            right: 1rem;
            width: 0.55rem;
            height: 0.55rem;
            transform: translateY(-70%) rotate(45deg);
            border-right: 1.5px solid var(--el-muted);
            border-bottom: 1.5px solid var(--el-muted);
            content: "";
            pointer-events: none;
        }

        .customer-property .cpd-select-wrap select {
            padding-right: 2.75rem;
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

        .customer-property .cpd-modal {
            width: min(42rem, calc(100vw - 2rem));
            max-width: calc(100vw - 2rem);
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            margin: auto;
            padding: clamp(1.25rem, 3vw, 2rem);
            border: 1px solid var(--el-line);
            border-radius: 1.1rem;
            background: #FFFFFF;
            color: var(--el-text);
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.28);
        }

        .customer-property #property-inquiry-modal {
            width: min(48rem, calc(100vw - 2rem));
            padding: clamp(1.35rem, 4vw, 2.5rem);
            border: 1px solid #E8E0D2;
            border-top: 3px solid var(--el-accent);
            border-radius: 1.4rem;
            background: linear-gradient(145deg, #FFFEFC 0%, #FFFFFF 72%);
            box-shadow: 0 32px 90px rgba(15, 23, 42, 0.26);
        }

        .customer-property .cpd-modal::backdrop {
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(3px);
        }

        .customer-property #property-inquiry-modal::backdrop {
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(6px);
        }

        .customer-property .cpd-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .customer-property .cpd-inquiry-eyebrow {
            margin: 0 0 0.45rem;
            color: #94723D;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.19em;
            line-height: 1.4;
            text-transform: uppercase;
        }

        .customer-property .cpd-modal-title {
            margin: 0;
            color: var(--el-navy);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(1.45rem, 3vw, 1.8rem);
            font-weight: 600;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .customer-property .cpd-modal-description {
            margin: 0.4rem 0 0;
            color: var(--el-muted);
            font-size: 0.88rem;
            line-height: 1.6;
        }

        .customer-property .cpd-inquiry-property {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-top: 1.35rem;
            padding: 0.8rem 1rem;
            border: 1px solid #EEE7DB;
            border-radius: 0.9rem;
            background: #FAF8F4;
        }

        .customer-property .cpd-inquiry-property-mark {
            display: grid;
            width: 2.5rem;
            height: 2.5rem;
            flex: 0 0 2.5rem;
            place-items: center;
            border: 1px solid rgba(198, 161, 91, 0.32);
            border-radius: 0.75rem;
            background: #FFFFFF;
            color: #94723D;
        }

        .customer-property .cpd-inquiry-property-mark img {
            width: 1.75rem;
            height: 1.75rem;
            object-fit: contain;
        }

        .customer-property .cpd-inquiry-property-label {
            margin: 0;
            color: #8A8174;
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            line-height: 1.4;
            text-transform: uppercase;
        }

        .customer-property .cpd-inquiry-property-title {
            margin: 0.15rem 0 0;
            color: var(--el-navy);
            font-size: 0.88rem;
            font-weight: 700;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .customer-property .cpd-modal-close {
            display: inline-flex;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--el-line);
            border-radius: 999px;
            background: #FFFFFF;
            color: var(--el-navy);
            font-size: 1.4rem;
            cursor: pointer;
        }

        .customer-property .cpd-inquiry-modal .cpd-modal-close {
            border-color: #E8E0D2;
            background: #FAF8F4;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        .customer-property .cpd-inquiry-modal .cpd-modal-close:hover {
            border-color: rgba(198, 161, 91, 0.55);
            background: #F3EBDD;
            color: #806332;
        }

        .customer-property .cpd-modal-close:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.48);
            outline-offset: 2px;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-form {
            grid-template-columns: minmax(0, 1fr);
            gap: 1.15rem;
            margin-top: 1.1rem;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-label {
            margin-bottom: 0.55rem;
            color: #394354;
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-control {
            min-height: 3.25rem;
            padding: 0.85rem 0.95rem;
            border-color: #E7E1D7;
            border-radius: 0.85rem;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-control:focus {
            outline: none;
            border-color: #B9965C;
            box-shadow: 0 0 0 4px rgba(198, 161, 91, 0.16);
        }

        .customer-property .cpd-inquiry-modal textarea.cpd-inquiry-control {
            min-height: 10rem;
            resize: vertical;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-submit-row {
            gap: 1.1rem;
            margin-top: 0.2rem;
            padding-top: 1.15rem;
            border-top: 1px solid #EEE7DB;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-submit-row .cpd-button {
            min-width: 12.5rem;
            min-height: 3.4rem;
            border-color: #172033;
            border-radius: 0.85rem;
            background: #172033;
            box-shadow: 0 8px 18px rgba(23, 32, 51, 0.14);
            letter-spacing: 0.01em;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-submit-row .cpd-button:hover {
            border-color: #263650;
            background: #263650;
        }

        .customer-property .cpd-inquiry-modal .cpd-inquiry-submit-row p {
            color: #79756E;
            font-size: 0.74rem;
        }

        .customer-property #property-viewing-modal {
            width: min(48rem, calc(100vw - 2rem));
            padding: clamp(1.35rem, 4vw, 2.5rem);
            border: 1px solid #E8E0D2;
            border-top: 3px solid var(--el-accent);
            border-radius: 1.4rem;
            background: linear-gradient(145deg, #FFFEFC 0%, #FFFFFF 72%);
            box-shadow: 0 32px 90px rgba(15, 23, 42, 0.26);
        }

        .customer-property #property-viewing-modal::backdrop {
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(6px);
        }

        .customer-property .cpd-viewing-modal .cpd-modal-close {
            border-color: #E8E0D2;
            background: #FAF8F4;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        .customer-property .cpd-viewing-modal .cpd-modal-close:hover {
            border-color: rgba(198, 161, 91, 0.55);
            background: #F3EBDD;
            color: #806332;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-form {
            gap: 1rem;
            margin-top: 1.1rem;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-property {
            margin-top: 0;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-label {
            margin-bottom: 0.55rem;
            color: #394354;
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-control {
            border-color: #E7E1D7;
            border-radius: 0.85rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-control:focus {
            outline: none;
            border-color: #B9965C;
            box-shadow: 0 0 0 4px rgba(198, 161, 91, 0.16);
        }

        .customer-property .cpd-viewing-slot-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.55rem;
        }

        .customer-property .cpd-viewing-slot {
            min-width: 0;
            min-height: 3.1rem;
            border: 1px solid #E7E1D7;
            border-radius: 0.75rem;
            background: #FFFFFF;
            color: #172033;
            cursor: pointer;
            font-size: 0.76rem;
            font-weight: 700;
            line-height: 1.25;
            padding: 0.55rem 0.4rem;
            text-align: center;
            transition: border-color 160ms ease, background-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
        }

        .customer-property .cpd-viewing-slot:hover:not(:disabled) {
            transform: translateY(-1px);
            border-color: #B9965C;
            background: #FAF6EE;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.07);
        }

        .customer-property .cpd-viewing-slot[aria-pressed="true"] {
            border-color: #172033;
            background: #172033;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.2);
            color: #FFFFFF;
        }

        .customer-property .cpd-viewing-slot:disabled {
            border-color: #E7E5E1;
            background: #F5F4F1;
            color: #98958E;
            cursor: not-allowed;
        }

        .customer-property .cpd-viewing-slot:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.55);
            outline-offset: 2px;
        }

        .customer-property .cpd-viewing-slot-status {
            margin: 0.55rem 0 0;
            color: #79756E;
            font-size: 0.75rem;
            line-height: 1.45;
        }

        .customer-property .cpd-viewing-slot-status.is-error {
            color: #B4233B;
        }

        .customer-property .cpd-viewing-modal textarea.cpd-inquiry-control {
            min-height: 7.5rem;
            resize: vertical;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row {
            gap: 1rem;
            margin-top: 0.2rem;
            padding-top: 1rem;
            border-top: 1px solid #EEE7DB;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row .cpd-button {
            width: auto;
            min-width: 0;
            min-height: 2.85rem;
            flex: 0 0 auto;
            padding: 0.65rem 1rem;
            border-color: #172033;
            border-radius: 0.8rem;
            background: #172033;
            box-shadow: 0 6px 14px rgba(23, 32, 51, 0.12);
            font-size: 0.82rem;
            line-height: 1.35;
            white-space: nowrap;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row .cpd-button:hover {
            border-color: #263650;
            background: #263650;
        }

        .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row p {
            color: #79756E;
            font-size: 0.74rem;
        }

        .customer-property .cpd-modal .cpd-inquiry-form {
            margin-top: 1.25rem;
        }

        .customer-property #property-inquiry-modal .cpd-inquiry-form {
            margin-top: 1.1rem;
        }

        @media (max-width: 900px) {
            .customer-property {
                grid-template-columns: minmax(0, 1fr);
            }

            .customer-property .cpd-back,
            .customer-property .cpd-main-column,
            .customer-property .cpd-sidebar,
            .customer-property .cpd-aside {
                grid-column: 1;
                grid-row: auto;
            }

            .customer-property .cpd-visual {
                aspect-ratio: 16 / 9;
                min-height: 18rem;
            }

            .customer-property .cpd-aside {
                position: static;
            }

        }

        @media (max-width: 479px) {
            .customer-property .cpd-viewing-slot-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .customer-property .cpd-viewing-slot {
                transition: none;
            }
        }

        @media (max-width: 640px) {
            .customer-property {
                gap: 1rem;
            }

            .customer-property .cpd-visual {
                min-height: 15rem;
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

            .customer-property .cpd-gallery-counter {
                top: 0.65rem;
                right: 0.65rem;
            }

            .customer-property .cpd-summary,
            .customer-property .cpd-panel {
                padding: 1.1rem;
                border-radius: 1rem;
            }

            .customer-property .cpd-section-header {
                align-items: flex-start;
                flex-direction: column;
                gap: 0.65rem;
            }

            .customer-property .cpd-section-nav {
                flex-wrap: wrap;
                gap: 0.8rem;
            }

            .customer-property .cpd-details-information-grid,
            .customer-property .cpd-details-specifications {
                grid-template-columns: minmax(0, 1fr);
                gap: 0.85rem;
            }

            .customer-property .cpd-details-information-grid > div {
                padding: 0.6rem 0;
            }

            .customer-property .cpd-details-panel {
                margin-top: 1rem;
                padding-top: 1rem;
            }

            .customer-property .cpd-gallery-grid,
            .customer-property .cpd-inquiry-form {
                grid-template-columns: 1fr;
            }

            .customer-property .cpd-facts {
                grid-template-columns: repeat(2, minmax(0, 1fr));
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

            .customer-property #property-inquiry-modal .cpd-inquiry-submit-row {
                flex-direction: column;
                align-items: stretch;
            }

            .customer-property #property-inquiry-modal .cpd-inquiry-submit-row .cpd-button {
                width: 100%;
            }

            .customer-property .cpd-inquiry-property {
                margin-top: 1.1rem;
            }

            .customer-property .cpd-inquiry-modal .cpd-inquiry-submit-row {
                padding-top: 1rem;
            }

            .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row {
                align-items: flex-start;
            }

            .customer-property .cpd-viewing-modal .cpd-inquiry-submit-row .cpd-button {
                align-self: flex-start;
                width: auto;
            }

            .customer-property .cpd-title {
                font-size: 1.65rem;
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

            .customer-property .cpd-listing-agent-body {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .customer-property .cpd-agent-photo {
                margin-inline: auto;
            }

            .customer-property .cpd-agent-actions {
                justify-content: center;
            }
        }

    </style>
@endpush

@section('content')
    @php
        $primaryImage = $property['image'] ?? null;
        $inquiryListings = $property['listings'] ?? [];
        $selectedInquiryListingId = count($inquiryListings) === 1
            ? $inquiryListings[0]['id']
            : old('property_listing_id', '');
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
        $showInquiryModal = $errors->hasAny(['property_listing_id', 'subject', 'message'])
            || old('subject') === 'Property inquiry';
        $showViewingModal = $errors->hasAny(['property_id', 'preferred_date', 'preferred_time', 'customer_message'])
            || (string) old('property_id') === (string) $property['id'];
        $aboutDescription = filled($property['description'])
            ? (string) $property['description']
            : 'A private residence offered through the '.$agencyName.' collection. Full details are available on request.';
        $aboutDescriptionNeedsExpansion = \Illuminate\Support\Str::length($aboutDescription) > 240;
    @endphp

    <div class="customer-property">
        <a href="{{ route('role.properties.index') }}" class="cpd-back">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to the collection
        </a>

        <section class="cpd-hero" aria-labelledby="property-heading">
            <div class="cpd-main-column">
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

            <div class="cpd-panel cpd-property-info" role="group" aria-label="Residence overview">
            <section class="cpd-details-panel" aria-labelledby="details-heading">
                <h3 id="details-heading" class="cpd-heading">Key Features</h3>
                <ul class="cpd-facts">
                    @if ($property['bedrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6"/><path d="M3 14h18M5 10V7a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3M3 18v2m18-2v2"/></svg>
                            </span>
                            <span class="cpd-fact-label">Bedrooms</span>
                            <span class="cpd-fact-value">{{ $property['bedrooms'] }}</span>
                            <span class="cpd-fact-note">En-suite</span>
                        </li>
                    @endif

                    @if ($property['bathrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3ZM6 12V6a2 2 0 0 1 4 0v1M3 20l1.5-1.5M21 20l-1.5-1.5"/></svg>
                            </span>
                            <span class="cpd-fact-label">Bathrooms</span>
                            <span class="cpd-fact-value">{{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }}</span>
                            <span class="cpd-fact-note">Full baths</span>
                        </li>
                    @endif

                    @if ($property['garage_spaces'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m5 11 1.5-4.5A2 2 0 0 1 8.4 5h7.2a2 2 0 0 1 1.9 1.5L19 11"/><path d="M3 11h18v7H3zM6 18v2m12-2v2M6 14h2m8 0h2"/></svg>
                            </span>
                            <span class="cpd-fact-label">Parking</span>
                            <span class="cpd-fact-value">{{ $property['garage_spaces'] }}</span>
                            <span class="cpd-fact-note">Secure garage</span>
                        </li>
                    @endif

                    @if ($property['floor_area'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8v3m4-3v2m4-2v3M8 16h3m-3-4h2"/></svg>
                            </span>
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
                    <h3 class="cpd-heading">Amenities</h3>
                    <ul class="cpd-features">
                        @foreach ($property['features'] as $feature)
                            <li class="cpd-feature">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#C6A15B]"></span>
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                @endif

            </section>

            <section class="cpd-about-panel" aria-labelledby="about-heading">
                <div class="cpd-section-header">
                    <h3 id="about-heading" class="cpd-heading">About this residence</h3>
                    <nav class="cpd-section-nav" aria-label="Residence sections">
                        <a href="#about-heading" aria-current="location">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            Overview
                        </a>
                        <button type="button" data-modal-open="property-details-modal" aria-haspopup="dialog">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16M8 7h2m4 0h2M8 11h2m4 0h2M8 15h2m4 0h2M2 21h20"/></svg>
                            Residence details
                        </button>
                    </nav>
                </div>
                <p
                    id="about-copy"
                    @class(['cpd-copy', 'cpd-about-copy', 'is-collapsed' => $aboutDescriptionNeedsExpansion])
                >
                    {!! nl2br(e($aboutDescription)) !!}
                </p>
                @if ($aboutDescriptionNeedsExpansion)
                    <button type="button" class="cpd-description-toggle" data-about-toggle aria-expanded="false" aria-controls="about-copy">
                        <span data-about-toggle-label>Read more</span>
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                @endif
            </section>
            </div>
            </div>

            <div class="cpd-sidebar">
                <div class="cpd-summary">
                <p class="cpd-eyebrow">
                    <span class="cpd-eyebrow-line" aria-hidden="true"></span>
                    Available residence
                </p>
                <h2 id="property-heading" class="cpd-title">{{ $property['title'] }}</h2>
                <p class="cpd-location">{{ $property['location'] }}</p>

                <div class="cpd-badges">
                    <span class="cpd-badge">{{ $property['category'] }}</span>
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

                @if (($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME)
                    <button
                        type="button"
                        class="cpd-button cpd-button-primary"
                        data-modal-open="property-viewing-modal"
                    >
                        Schedule a viewing
                    </button>
                @endif
            </div>
                <aside class="cpd-panel cpd-aside" aria-labelledby="assigned-agents-heading">
                <h3 id="assigned-agents-heading" class="cpd-heading">Assigned Agents</h3>

                <div class="cpd-assigned-agent-list" role="region" aria-label="Assigned Agents" tabindex="0">
                    @forelse ($property['assigned_agents'] as $agentIndex => $assignedAgent)
                        <section class="cpd-agent-contact-card" aria-labelledby="assigned-agent-{{ $agentIndex }}-heading">
                            @php
                                $agentInitials = collect(preg_split('/\s+/', trim((string) $assignedAgent['name'])))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $word): string => strtoupper(substr($word, 0, 1)))
                                    ->implode('');
                                $maskedPhone = preg_replace(
                                    '/\d(?=(?:\D*\d){0,3}\D*$)/',
                                    '*',
                                    (string) ($assignedAgent['phone'] ?? '')
                                );
                            @endphp
                            <div class="cpd-agent-profile">
                                <div class="cpd-agent-profile-avatar" aria-hidden="true">
                                    @if (filled($assignedAgent['image_url']))
                                        <img src="{{ $assignedAgent['image_url'] }}" alt="" loading="lazy">
                                    @else
                                        {{ $agentInitials ?: 'A' }}
                                    @endif
                                </div>
                                <h4 id="assigned-agent-{{ $agentIndex }}-heading">{{ $assignedAgent['name'] }}</h4>
                                <p class="cpd-agent-profile-role">Estate Luxe · Property Consultant</p>
                            </div>
                            <dl class="cpd-agent-contact-details">
                                <div>
                                    <dt>Phone</dt>
                                    <dd>
                                        @if (filled($assignedAgent['phone']))
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $assignedAgent['phone']) }}">
                                                {{ $maskedPhone }}
                                            </a>
                                        @else
                                            Not provided
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt>Email</dt>
                                    <dd>
                                        @if (filled($assignedAgent['email']))
                                            <a href="mailto:{{ $assignedAgent['email'] }}">{{ $assignedAgent['email'] }}</a>
                                        @else
                                            Not provided
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                            <button
                                type="button"
                                class="cpd-button cpd-button-primary"
                                data-modal-open="property-inquiry-modal"
                                aria-label="Contact {{ $assignedAgent['name'] }}"
                            >
                                Contact Agent
                            </button>
                        </section>
                    @empty
                        <p class="cpd-agent-empty">No agents are currently assigned to this property.</p>
                    @endforelse
                </div>
                </aside>
            </div>
        </section>

        <dialog id="property-details-modal" class="cpd-modal cpd-details-modal" aria-labelledby="property-details-heading">
            <div class="cpd-modal-header">
                <div>
                    <p class="cpd-inquiry-eyebrow">Estate Luxe · Residence dossier</p>
                    <h3 id="property-details-heading" class="cpd-modal-title">Residence details</h3>
                    <p class="cpd-modal-description">{{ $property['title'] }} · {{ $property['location'] }}</p>
                </div>
                <button type="button" class="cpd-modal-close" data-modal-close aria-label="Close residence details">&times;</button>
            </div>

            <div class="cpd-details-modal-content">
                <section class="cpd-details-modal-section" aria-labelledby="property-information-heading">
                    <h4 id="property-information-heading">Property Information</h4>
                    <dl class="cpd-details-information-grid">
                        <div>
                            <dt>Property Type</dt>
                            <dd>{{ $property['property_type'] }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd>{{ ucfirst(strtolower((string) ($property['listings'][0]['listing_status'] ?? 'Available'))) }}</dd>
                        </div>
                        <div>
                            <dt>Property ID</dt>
                            <dd>{{ $property['property_code'] }}</dd>
                        </div>
                        @if ($property['floor_area'] !== null)
                            <div>
                                <dt>Total Floor Area</dt>
                                <dd>{{ $formatAreaNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</dd>
                            </div>
                        @endif
                        @if ($property['land_area'] !== null)
                            <div>
                                <dt>Lot / Land Size</dt>
                                <dd>{{ $formatAreaNumber($property['land_area']) }} {{ $formatAreaUnit($property['land_area_unit']) }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section class="cpd-details-modal-section" aria-labelledby="detailed-specifications-heading">
                    <h4 id="detailed-specifications-heading">Detailed Specifications</h4>
                    <div class="cpd-details-specifications">
                        <section>
                            <h5>Interior &amp; Build</h5>
                            <ul>
                                @if ($property['bedrooms'] !== null)
                                    <li>Bedrooms: {{ $property['bedrooms'] }}</li>
                                @endif
                                @if ($property['bathrooms'] !== null)
                                    <li>Bathrooms: {{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }}</li>
                                @endif
                                @if ($property['floor_area'] !== null)
                                    <li>Floor area: {{ $formatAreaNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</li>
                                @endif
                            </ul>
                        </section>
                        <section>
                            <h5>Amenities &amp; Features</h5>
                            <ul>
                                @forelse ($property['features'] as $feature)
                                    <li>{{ $feature }}</li>
                                @empty
                                    <li>No additional features listed.</li>
                                @endforelse
                            </ul>
                        </section>
                        <section>
                            <h5>Parking &amp; Exterior</h5>
                            <ul>
                                @if ($property['garage_spaces'] !== null)
                                    <li>Parking spaces: {{ $property['garage_spaces'] }}</li>
                                @endif
                                @if ($property['land_area'] !== null)
                                    <li>Land size: {{ $formatAreaNumber($property['land_area']) }} {{ $formatAreaUnit($property['land_area_unit']) }}</li>
                                @endif
                            </ul>
                        </section>
                    </div>
                </section>
            </div>
        </dialog>

        <dialog id="property-inquiry-modal" class="cpd-modal cpd-inquiry-modal" aria-labelledby="inquiry-heading">
            <div class="cpd-modal-header">
                <div>
                    <p class="cpd-inquiry-eyebrow">Estate Luxe · Private Inquiry</p>
                    <h3 id="inquiry-heading" class="cpd-modal-title">Contact the Agent</h3>
                    <p class="cpd-modal-description">Send a message about this property. Viewing requests are submitted separately.</p>
                </div>
                <button type="button" class="cpd-modal-close" data-modal-close aria-label="Close contact form">&times;</button>
            </div>
            <div class="cpd-inquiry-property">
                <span class="cpd-inquiry-property-mark" aria-hidden="true">
                    @if (($agencySetting ?? null)?->profile_image_path)
                        <img src="{{ route('agency.profile-image') }}" alt="" class="h-7 w-7 rounded object-contain" aria-hidden="true">
                    @else
                        <x-icon name="house" class="h-5 w-5" />
                    @endif
                </span>
                <div class="min-w-0">
                    <p class="cpd-inquiry-property-label">Property of interest</p>
                    <p class="cpd-inquiry-property-title">{{ $property['title'] }}</p>
                </div>
            </div>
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
                        @if (count($inquiryListings) !== 1)
                            <option value="">Select Sale or Rental</option>
                        @endif
                        @foreach ($property['listings'] as $listing)
                            <option
                                value="{{ $listing['id'] }}"
                                @selected((string) $selectedInquiryListingId === (string) $listing['id'])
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

                <input type="hidden" name="subject" value="Property inquiry">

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
                    <button type="submit" class="cpd-button">Send Message →</button>
                    <p>By submitting you agree to our terms of service.</p>
                </div>
            </form>
        </dialog>

        @if (($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME)
            <dialog id="property-viewing-modal" class="cpd-modal cpd-viewing-modal" aria-labelledby="viewing-heading">
                <div class="cpd-modal-header">
                    <div>
                        <p class="cpd-inquiry-eyebrow">Estate Luxe · Private Viewing</p>
                        <h3 id="viewing-heading" class="cpd-modal-title">Request a Property Viewing</h3>
                        <p class="cpd-modal-description">Choose your preferred date and time. The property's assigned Agent will review your request; if no Agent is assigned, an Admin will assign one to the property.</p>
                    </div>
                    <button type="button" class="cpd-modal-close" data-modal-close aria-label="Close appointment form">&times;</button>
                </div>
                <form
                    method="POST"
                    data-recaptcha-action="customer_appointment"
                    data-availability-url="{{ route('role.customer-appointments.availability', ['roleSlug' => request()->route('roleSlug'), 'property' => $property['id']]) }}"
                    action="{{ route('role.customer-appointments.store', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="cpd-inquiry-form cpd-viewing-form"
                >
                    @csrf
                    <input type="hidden" name="recaptcha_token" value="">
                    <input type="hidden" name="property_id" value="{{ $property['id'] }}">

                    <div class="cpd-inquiry-property cpd-viewing-property sm:col-span-2">
                        <span class="cpd-inquiry-property-mark" aria-hidden="true">
                            @if (($agencySetting ?? null)?->profile_image_path)
                                <img src="{{ route('agency.profile-image') }}" alt="" class="h-7 w-7 rounded object-contain" aria-hidden="true">
                            @else
                                <x-icon name="house" class="h-5 w-5" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="cpd-inquiry-property-label">Property of interest</p>
                            <p class="cpd-inquiry-property-title">{{ $property['title'] }}</p>
                        </div>
                    </div>
                    @error('property_id')
                        <p class="cpd-inquiry-error" role="alert">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="viewing-preferred-date" class="cpd-inquiry-label">Preferred date</label>
                        <input
                            id="viewing-preferred-date"
                            type="date"
                            name="preferred_date"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('preferred_date') }}"
                            required
                            class="cpd-inquiry-control"
                            @error('preferred_date') aria-invalid="true" aria-describedby="viewing-preferred-date-error" @enderror
                        >
                        @error('preferred_date')
                            <p id="viewing-preferred-date-error" class="cpd-inquiry-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label id="viewing-preferred-time-label" class="cpd-inquiry-label">Available viewing times (60 minutes)</label>
                        <input
                            id="viewing-preferred-time"
                            type="hidden"
                            name="preferred_time"
                            value=""
                        >
                        <div
                            id="viewing-time-slots"
                            class="cpd-viewing-slot-grid"
                            role="group"
                            aria-labelledby="viewing-preferred-time-label"
                            aria-describedby="viewing-slot-status"
                        ></div>
                        <p id="viewing-slot-status" class="cpd-viewing-slot-status" role="status" aria-live="polite">Choose a date to see available one-hour appointments.</p>
                        @error('preferred_time')
                            <p id="viewing-preferred-time-error" class="cpd-inquiry-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="viewing-location" class="cpd-inquiry-label">Preferred viewing location</label>
                        <div class="cpd-select-wrap">
                            <select
                                id="viewing-location"
                                name="location"
                                required
                                class="cpd-inquiry-control"
                                @error('location') aria-invalid="true" aria-describedby="viewing-location-error" @enderror
                            >
                                <option value="">Choose a viewing location</option>
                                <option value="At property location" disabled>At property location (Unavailable)</option>
                                <option value="At agency office" @selected(old('location', 'At agency office') === 'At agency office')>At agency office</option>
                            </select>
                        </div>
                        @error('location')
                            <p id="viewing-location-error" class="cpd-inquiry-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="viewing-customer-message" class="cpd-inquiry-label">Additional message (optional)</label>
                        <textarea
                            id="viewing-customer-message"
                            name="customer_message"
                            rows="4"
                            maxlength="2000"
                            class="cpd-inquiry-control"
                            @error('customer_message') aria-invalid="true" aria-describedby="viewing-customer-message-error" @enderror
                        >{{ old('customer_message') }}</textarea>
                        @error('customer_message')
                            <p id="viewing-customer-message-error" class="cpd-inquiry-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @error('recaptcha_token')
                        <p class="cpd-inquiry-error" role="alert">{{ $message }}</p>
                    @enderror

                    <div class="cpd-inquiry-submit-row">
                        <button type="submit" class="cpd-button">Request Viewing →</button>
                        <p>Your Agent can confirm the requested time, suggest another time, or reject the request with a reason.</p>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const openModal = (id) => {
                const modal = document.getElementById(id);
                if (modal instanceof HTMLDialogElement && !modal.open) {
                    modal.showModal();
                }
            };

            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', () => openModal(button.dataset.modalOpen));
            });

            document.querySelectorAll('.cpd-modal').forEach((modal) => {
                modal.querySelectorAll('[data-modal-close]').forEach((button) => {
                    button.addEventListener('click', () => modal.close());
                });

                modal.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        modal.close();
                    }
                });
            });

            @if ($showInquiryModal)
                openModal('property-inquiry-modal');
            @endif

            @if ($showViewingModal && (($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME))
                openModal('property-viewing-modal');
            @endif

            const viewingForm = document.querySelector('.cpd-viewing-form');
            const viewingDate = document.getElementById('viewing-preferred-date');
            const viewingTime = document.getElementById('viewing-preferred-time');
            const viewingSlots = document.getElementById('viewing-time-slots');
            const viewingSlotStatus = document.getElementById('viewing-slot-status');

            if (viewingForm && viewingDate && viewingTime && viewingSlots && viewingSlotStatus) {
                let availabilityRequest = 0;
                let preferredTimeToRestore = @json(old('preferred_time', ''));

                const setSlotStatus = (text, isError = false) => {
                    viewingSlotStatus.textContent = text;
                    viewingSlotStatus.classList.toggle('is-error', isError);
                    viewingSlotStatus.setAttribute('role', isError ? 'alert' : 'status');
                };

                const loadViewingSlots = async () => {
                    const requestId = ++availabilityRequest;
                    const date = viewingDate.value;
                    viewingTime.value = '';
                    viewingSlots.replaceChildren();
                    viewingSlots.setAttribute('aria-busy', 'false');
                    viewingSlotStatus.classList.remove('is-error');

                    if (!date) {
                        setSlotStatus('Choose a date to see available one-hour appointments.');
                        return;
                    }

                    viewingSlots.setAttribute('aria-busy', 'true');
                    setSlotStatus('Checking appointment availability...');

                    try {
                        const url = new URL(viewingForm.dataset.availabilityUrl, window.location.origin);
                        url.searchParams.set('date', date);

                        const response = await fetch(url, {
                            credentials: 'same-origin',
                            headers: { Accept: 'application/json' },
                        });
                        if (!response.ok) {
                            throw new Error(`Availability request failed with status ${response.status}.`);
                        }

                        const result = await response.json();
                        if (!result || !Array.isArray(result.slots)) {
                            throw new Error('Availability response did not contain time slots.');
                        }
                        if (requestId !== availabilityRequest) return;

                        const restoreTime = preferredTimeToRestore;
                        preferredTimeToRestore = '';

                        result.slots.forEach((slot) => {
                            if (
                                !slot
                                || typeof slot.time !== 'string'
                                || typeof slot.label !== 'string'
                                || typeof slot.available !== 'boolean'
                            ) {
                                throw new Error('Availability response contained an invalid time slot.');
                            }

                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'cpd-viewing-slot';
                            button.textContent = slot.label;
                            button.dataset.time = slot.time;
                            button.disabled = !slot.available;
                            button.setAttribute('aria-pressed', 'false');

                            if (!slot.available) {
                                const unavailableReason = slot.reason === 'past'
                                    ? 'This time has already passed.'
                                    : 'This time is already booked.';
                                button.setAttribute('aria-label', `${slot.label}. ${unavailableReason}`);
                                button.title = unavailableReason;
                            }

                            button.addEventListener('click', () => {
                                viewingTime.value = slot.time;
                                viewingSlots.querySelectorAll('.cpd-viewing-slot').forEach((candidate) => {
                                    candidate.setAttribute('aria-pressed', String(candidate === button));
                                });
                                setSlotStatus(`Selected ${slot.label}. Each viewing is 60 minutes.`);
                            });

                            viewingSlots.append(button);
                            if (slot.available && slot.time === restoreTime) {
                                button.click();
                            }
                        });

                        if (!viewingTime.value) {
                            setSlotStatus(
                                result.message
                                    || 'Choose an available one-hour viewing time.'
                            );
                        }
                    } catch (error) {
                        if (requestId !== availabilityRequest) return;

                        console.error('Could not load customer viewing availability.', error);
                        preferredTimeToRestore = '';
                        viewingTime.value = '';
                        viewingSlots.replaceChildren();
                        setSlotStatus('Could not load available times. Please choose another date or try again.', true);
                    } finally {
                        if (requestId === availabilityRequest) {
                            viewingSlots.setAttribute('aria-busy', 'false');
                        }
                    }
                };

                viewingDate.addEventListener('change', () => {
                    preferredTimeToRestore = '';
                    loadViewingSlots();
                });

                viewingForm.addEventListener('submit', (event) => {
                    if (viewingTime.value) return;

                    event.preventDefault();
                    setSlotStatus('Select an available one-hour time slot before submitting.', true);
                    (viewingSlots.querySelector('button:not(:disabled)') || viewingDate).focus();
                });

                if (viewingDate.value) {
                    loadViewingSlots();
                }
            }

            document.querySelectorAll('[data-about-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const copy = document.getElementById(button.getAttribute('aria-controls'));
                    const label = button.querySelector('[data-about-toggle-label]');
                    const expanded = button.getAttribute('aria-expanded') === 'true';

                    button.setAttribute('aria-expanded', String(!expanded));
                    copy?.classList.toggle('is-collapsed', expanded);
                    if (label) label.textContent = expanded ? 'Read more' : 'Read less';
                });
            });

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

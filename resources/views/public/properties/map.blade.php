@extends('layouts.public')

@section('title', 'Map Search')

@section('public-footer')
    <div hidden aria-hidden="true"></div>
@endsection

@push('head')
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css"
    >
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css"
    >
    <style>
        body {
            padding-top: 0 !important;
        }

        #mainHeader {
            z-index: 1200 !important;
        }

        .map-search-shell {
            position: relative;
            height: 100vh;
            min-height: 600px;
            overflow: hidden;
            background: #e8ece8;
        }

        #property-map {
            width: 100%;
            height: 100%;
        }

        .map-filter-panel {
            position: absolute;
            z-index: 500;
            top: 156px;
            bottom: 16px;
            left: 16px;
            width: min(350px, calc(100% - 32px));
            overflow-y: auto;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 18px 50px rgba(15, 23, 42, 0.18);
        }

        .desktop-filter-toggle {
            display: inline-flex;
            position: absolute;
            z-index: 700;
            top: 92px;
            left: 16px;
            width: 52px;
            height: 52px;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(15, 23, 42, 0.12);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.18);
            color: #1e293b;
        }

        @media (min-width: 768px) {
            .map-search-shell.filters-collapsed .map-filter-panel {
                display: none;
            }

            .map-search-shell.filters-collapsed .desktop-filter-toggle {
                left: 16px;
            }
        }

        @media (max-width: 767px) {
            .desktop-filter-toggle {
                display: none;
            }

            .map-filter-panel {
                top: auto;
            }
        }

        .map-filter-panel #map-search-form {
            padding: 22px;
        }

        .map-filter-panel input[type="number"],
        .map-filter-panel select,
        .map-filter-panel input[type="search"] {
            min-height: 46px;
        }

        .map-filter-panel .property-type-chip + span {
            min-height: 46px;
            display: flex !important;
            align-items: center;
            justify-content: center;
        }

        .map-search-shell .leaflet-control-zoom {
            border: 0;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16);
            display: none;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible,
        [tabindex]:focus-visible {
            outline: 3px solid #2563eb;
            outline-offset: 3px;
        }

        .map-property-popup {
            width: 280px;
            overflow: hidden;
            color: #0F172A;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            line-height: 1.15;
        }

        .map-property-popup img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            background: #e2e8f0;
        }

        .map-property-popup__body {
            padding: 8px 12px;
        }

        .map-property-popup__category {
            margin: 0 0 3px;
            color: #C6A15B;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .map-property-popup__title {
            margin: 0;
            color: #0F172A;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.18;
        }

        .map-property-popup__facts,
        .map-property-popup .popup-location {
            color: #64748B;
            font-size: 12px;
        }

        .map-property-popup__facts {
            margin: 4px 0 0;
        }

        .map-property-popup__price {
            margin: 5px 0 0;
            color: #0F172A;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: 15px;
            font-weight: 700;
        }

        .map-property-popup .popup-location {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 1;
            margin: 4px 0 0;
            line-height: 1.2;
        }

        .map-search-shell .leaflet-container .map-property-popup__link,
        .map-property-popup__link {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            justify-content: center;
            margin-top: 5px;
            border-radius: 8px;
            border: 1px solid #D8C6A0;
            background: #FBF8F1;
            padding: 0 16px;
            color: #8A6A32;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }

        .map-search-shell .leaflet-container .map-property-popup__link:hover,
        .map-property-popup__link:hover {
            background: #F4EBD8;
            color: #8A6A32;
        }

        .map-search-shell .leaflet-popup-content-wrapper {
            overflow: hidden;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.16);
        }

        .map-search-shell .leaflet-popup-content {
            margin: 0;
        }

        .map-search-shell .leaflet-popup-tip {
            background: #FFFFFF;
        }

        .map-search-shell .leaflet-container a.leaflet-popup-close-button {
            top: 8px;
            right: 8px;
            z-index: 5;
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.94);
            color: #0F172A;
            font-size: 20px;
            line-height: 26px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.16);
        }

        .map-mobile-price-inputs {
            display: block;
        }

        /* Shared filter polish: desktop uses the compact range presentation below;
           the mobile sheet has its own overrides in the media query. */
        .map-mobile-price-control {
            display: block;
            margin: 12px 0 18px;
        }

        .map-mobile-price-title {
            display: block;
            margin-bottom: 10px;
            color: #0f172a;
            font-size: 16px;
            font-weight: 800;
        }

        .map-mobile-price-track {
            position: relative;
            height: 8px;
        }

        .map-mobile-price-track::before {
            content: "";
            position: absolute;
            top: 1px;
            right: 0;
            left: 0;
            height: 6px;
            border-radius: 999px;
            background: linear-gradient(90deg, #22c55e 0%, #84cc16 38%, #f59e0b 68%, #ef4444 100%);
        }

        .map-mobile-price-track input[type="range"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 18px;
            margin: 0;
            appearance: none;
            background: transparent;
            pointer-events: none;
        }

        .map-mobile-price-track input[type="range"]::-webkit-slider-thumb {
            width: 18px;
            height: 18px;
            appearance: none;
            border: 2px solid #fff;
            border-radius: 999px;
            background: #334155;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.28);
            pointer-events: auto;
        }

        .map-mobile-price-track input[type="range"]::-moz-range-thumb {
            width: 18px;
            height: 18px;
            border: 2px solid #fff;
            border-radius: 999px;
            background: #334155;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.28);
            pointer-events: auto;
        }

        .map-mobile-price-labels {
            position: relative;
            height: 18px;
            margin-top: 8px;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
        }

        .map-mobile-price-labels [data-mobile-price-min-label],
        .map-mobile-price-labels [data-mobile-price-mid-label],
        .map-mobile-price-labels [data-mobile-price-max-thumb-label],
        .map-mobile-price-labels [data-mobile-price-max-label] {
            position: absolute;
            top: 0;
            white-space: nowrap;
        }

        .map-mobile-price-labels [data-mobile-price-min-label] {
            left: 0;
            transform: none;
        }

        .map-mobile-price-labels [data-mobile-price-mid-label],
        .map-mobile-price-labels [data-mobile-price-max-thumb-label] {
            transform: translateX(-50%);
        }

        .map-mobile-price-labels [data-mobile-price-max-label] {
            right: 0;
            transform: none;
        }

        .map-mobile-price-header {
            display: flex;
        }

        .map-mobile-bedrooms select,
        .map-mobile-bathrooms select {
            display: none;
        }

        .map-mobile-bedroom-chip-row,
        .map-mobile-bathroom-chip-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 4px;
        }

        .map-mobile-filter-chip {
            min-height: 38px;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }

        .map-mobile-filter-chip.is-selected {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .map-price-legend {
            position: absolute;
            z-index: 600;
            top: 92px;
            left: 50%;
            display: flex;
            width: max-content;
            max-width: calc(100% - 520px);
            transform: translateX(-50%);
            gap: 8px;
            overflow: hidden;
            padding: 7px;
            border: 1px solid rgba(15, 23, 42, 0.10);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);
            backdrop-filter: blur(12px);
        }

        .map-price-legend-item {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 7px;
            padding: 5px 9px;
            border-radius: 9px;
            color: #1e293b;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .map-zoom-controls {
            position: absolute;
            z-index: 650;
            right: 24px;
            bottom: 24px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.12);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.24);
        }

        .map-zoom-controls button {
            display: grid;
            width: 52px;
            height: 52px;
            place-items: center;
            color: #334155;
            font-size: 28px;
            font-weight: 400;
            line-height: 1;
        }

        .map-zoom-controls button + button {
            border-top: 1px solid #e2e8f0;
        }

        .map-price-legend-dot {
            width: 13px;
            height: 13px;
            border-radius: 999px;
        }

        .price-cluster-icon {
            display: grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border: 3px solid var(--cluster-color);
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.93);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.22);
            color: #1e293b;
            font-size: 14px;
            font-weight: 700;
        }

        .listing-tab[aria-selected="true"] {
            color: #fff;
            background: #1f2937;
        }

        .property-type-chip:checked + span {
            border-color: #1f2937;
            color: #1f2937;
            background: #f8fafc;
            box-shadow: 0 0 0 1px #1f2937;
        }

        .map-layer-control {
            position: absolute;
            z-index: 600;
            top: 92px;
            right: 24px;
        }

        .map-layer-button,
        .map-layer-panel {
            border: 1px solid rgba(15, 23, 42, 0.10);
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.18);
            backdrop-filter: blur(16px);
        }

        .map-layer-button {
            width: 52px;
            height: 52px;
            border-radius: 14px;
        }

        .map-layer-panel {
            position: absolute;
            top: 62px;
            right: 0;
            width: 360px;
            max-width: calc(100vw - 24px);
            padding: 12px;
            border-radius: 18px;
        }

        #map-layer-panel {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        #map-layer-panel.hidden {
            display: none;
        }

        .map-style-option {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: stretch;
            gap: 7px;
            padding: 0;
            border: 0;
            border-radius: 11px;
            background: transparent;
            text-align: center;
        }

        .map-style-option > span:last-child {
            font-size: 13px;
            line-height: 1.1;
        }

        .map-style-option.is-selected {
            color: #1d4ed8;
        }

        .map-style-option:focus-visible .map-style-preview {
            outline: 3px solid #1d4ed8;
            outline-offset: 3px;
        }

        .map-style-preview {
            height: 58px;
            width: 100%;
            border: 2px solid transparent;
            border-radius: 11px;
            background-color: #dbe3e1;
            background-position: center;
            background-size: cover;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.12);
        }

        .map-style-option.is-selected .map-style-preview {
            border-color: #2f80ed;
            box-shadow: 0 0 0 1px #fff, 0 0 0 3px #2f80ed;
        }

        .map-style-preview.standard {
            background-color: #edf1e8;
            background-image:
                linear-gradient(28deg, transparent 43%, #ffffff 44%, #ffffff 48%, transparent 49%),
                linear-gradient(118deg, transparent 57%, #d8dde1 58%, #d8dde1 61%, transparent 62%),
                linear-gradient(145deg, transparent 34%, #ffffff 35%, #ffffff 39%, transparent 40%),
                linear-gradient(90deg, rgba(157, 193, 195, 0.45) 0 14%, transparent 14%),
                linear-gradient(135deg, #edf1e8 0 48%, #dfe8d7 48% 100%);
            background-position: center;
            background-size: cover;
        }

        .map-style-preview.satellite {
            background-color: #39513a;
            background-image:
                radial-gradient(circle at 20% 25%, rgba(170, 174, 117, 0.75) 0 8%, transparent 9%),
                radial-gradient(circle at 78% 18%, rgba(104, 129, 78, 0.9) 0 15%, transparent 16%),
                radial-gradient(circle at 58% 78%, rgba(151, 152, 96, 0.7) 0 12%, transparent 13%),
                linear-gradient(135deg, #315342 0%, #71805a 38%, #3e5741 64%, #263e34 100%);
        }

        .map-style-preview.hybrid {
            background-color: #31483d;
            background-image:
                linear-gradient(28deg, transparent 43%, #f5d64a 44%, #f5d64a 47%, transparent 48%),
                linear-gradient(118deg, transparent 57%, rgba(255,255,255,.95) 58%, rgba(255,255,255,.95) 61%, transparent 62%),
                radial-gradient(circle at 20% 20%, rgba(125, 140, 91, 0.95) 0 18%, transparent 19%),
                radial-gradient(circle at 78% 78%, rgba(93, 115, 76, 0.95) 0 20%, transparent 21%),
                linear-gradient(135deg, #4d6548 0%, #263d35 100%);
        }

        .map-mobile-filter-toggle,
        .map-mobile-filter-backdrop,
        .map-mobile-filter-header,
        .map-mobile-filter-actions,
        .map-mobile-price-launcher,
        .map-mobile-price-control,
        .map-mobile-property-preview {
            display: none;
        }

        .map-mobile-price-control {
            display: block;
        }

        @media (max-width: 767px) {
            html,
            body {
                overflow-x: hidden;
            }

            body.map-filter-sheet-open {
                overflow: hidden;
            }

            body.map-filter-sheet-open .map-layer-control {
                visibility: hidden;
                pointer-events: none;
            }

            body.map-filter-sheet-open .map-mobile-price-launcher {
                visibility: hidden;
            }

            body > .flex {
                min-width: 0;
            }

            .map-search-shell {
                width: 100%;
                max-width: 100%;
                height: 100vh;
                height: 100dvh;
                min-height: 0;
                margin: 0;
                overflow: hidden;
                background: #fff;
            }

            .map-filter-panel {
                display: none;
                position: absolute;
                z-index: 910;
                top: auto;
                right: 0;
                bottom: 0;
                left: 0;
                width: auto;
                max-height: min(88dvh, 680px);
                overflow: hidden;
                overscroll-behavior: contain;
                border: 1px solid rgba(15, 23, 42, 0.12);
                border-bottom: 0;
                border-radius: 20px 20px 0 0;
                background: rgba(255, 255, 255, 0.99);
                box-shadow: 0 20px 60px rgba(15, 23, 42, 0.3);
                -webkit-overflow-scrolling: touch;
            }

            .map-filter-panel.is-open {
                display: block;
                animation: map-filter-sheet-in 180ms ease-out;
            }

            @keyframes map-filter-sheet-in {
                from { transform: translateY(100%); }
                to { transform: translateY(0); }
            }

            .map-filter-panel #map-search-form {
                padding: 16px;
            }

            .map-filter-panel #map-search-form {
                display: flex;
                flex-direction: column;
                height: 100%;
                overflow-y: auto;
                overscroll-behavior: contain;
                padding-bottom: 16px;
            }

            .map-filter-panel.is-open {
                display: flex;
                flex-direction: column;
            }

            .map-filter-panel.is-open #map-search-form {
                flex: 1 1 auto;
                height: auto;
                min-height: 0;
            }

            .map-mobile-filter-header {
                display: none;
            }

            .map-mobile-price-control {
                order: 1;
                margin: 0 0 22px;
            }

            .map-mobile-price-control .map-mobile-price-track {
                height: 8px;
            }

            .map-mobile-price-control .map-mobile-price-track::before {
                top: 1px;
                height: 6px;
            }

            .map-mobile-price-control .map-mobile-price-labels {
                margin-top: 8px;
            }

            .map-mobile-price-title {
                margin-bottom: 14px;
            }

            .map-mobile-price-inputs {
                order: 2;
                display: block !important;
                margin: 0 0 22px;
            }

            .map-mobile-price-inputs input {
                min-height: 52px;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                background: #fff;
                padding: 0 14px;
            }

            .map-mobile-property-types {
                order: 3;
            }

            .map-mobile-bedrooms {
                order: 4;
            }

            .map-mobile-active {
                order: 5;
            }

            .map-mobile-location {
                order: 6;
            }

            .map-mobile-purpose {
                order: 7;
            }

            .map-mobile-property-types legend,
            .map-mobile-bedrooms legend,
            .map-mobile-bathrooms legend,
            .map-mobile-location label,
            .map-mobile-purpose label {
                color: #0f172a;
                font-size: 16px;
                font-weight: 800;
                letter-spacing: 0;
                text-transform: none;
            }

            .map-mobile-property-types {
                margin-top: 0;
            }

            .map-mobile-property-types > div {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 12px 10px;
            }

            .map-mobile-property-types label span {
                min-height: 36px;
                border: 0 !important;
                border-radius: 999px;
                background: transparent;
                padding: 7px 4px !important;
                color: #334155;
                font-size: 13px;
                line-height: 1.05;
                box-shadow: none !important;
                white-space: normal;
            }

            .map-mobile-price-control .map-mobile-price-track input[type="range"] {
                opacity: 0;
            }

            .map-mobile-property-types .property-type-chip:checked + span {
                background: #eff6ff;
                color: #1d4ed8;
                box-shadow: none !important;
            }

            .map-mobile-bedroom-chip-row,
            .map-mobile-bathroom-chip-row {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                gap: 4px;
            }

            .map-mobile-bathroom-chip-row {
                grid-template-columns: repeat(7, minmax(0, 1fr));
            }

            .map-mobile-filter-chip {
                min-height: 38px;
                border: 0;
                border-radius: 999px;
                background: transparent;
                color: #334155;
                font-size: 14px;
                font-weight: 600;
            }

            .map-mobile-filter-chip.is-selected {
                background: #eff6ff;
                color: #1d4ed8;
            }

            .map-mobile-bedrooms select,
            .map-mobile-bathrooms select {
                display: none;
            }

            .map-mobile-bedrooms,
            .map-mobile-bathrooms {
                margin-top: 18px;
            }

            .map-filter-panel #map-search-form > div.mt-5.grid {
                display: block;
                order: 4;
            }

            .map-mobile-bedroom-chip-row,
            .map-mobile-bathroom-chip-row {
                width: 100%;
            }

            .map-mobile-active {
                margin-top: 18px;
                border: 0;
                padding: 0;
            }

            .map-mobile-location {
                margin-top: 18px;
            }

            .map-mobile-location input {
                min-height: 52px;
                border-radius: 10px;
            }

            .map-mobile-purpose {
                margin-top: 18px;
            }

            .map-mobile-purpose select {
                min-height: 52px;
                border-radius: 10px;
            }

            .map-mobile-filter-actions {
                position: relative;
                flex: 0 0 auto;
                grid-template-columns: 1fr;
                margin: 0;
                padding: 10px 16px calc(10px + env(safe-area-inset-bottom));
            }

            .map-mobile-filter-reset {
                display: none;
            }

            .map-mobile-filter-apply {
                width: 100%;
                background: #172b88;
            }

            .map-mobile-filter-backdrop {
                display: block;
                position: absolute;
                z-index: 900;
                inset: 0;
                width: 100%;
                border: 0;
                background: rgba(15, 23, 42, 0.36);
            }

            .map-mobile-filter-backdrop[hidden] {
                display: none;
            }

            .map-mobile-filter-toggle {
                display: inline-flex;
                position: absolute;
                z-index: 700;
                top: 88px;
                left: calc(12px + env(safe-area-inset-left));
                min-width: 104px;
                min-height: 48px;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 0 14px;
                border: 1px solid rgba(15, 23, 42, 0.12);
                border-radius: 14px;
                background: rgba(255, 255, 255, 0.97);
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
                color: #0f172a;
                font-size: 14px;
                font-weight: 700;
            }

            .map-mobile-price-launcher {
                display: block;
                position: absolute;
                z-index: 690;
                top: 148px;
                right: calc(12px + env(safe-area-inset-right));
                left: calc(12px + env(safe-area-inset-left));
                min-width: 0;
                overflow: visible;
                border: 1px solid rgba(15, 23, 42, 0.10);
                border-radius: 16px;
                background: rgba(255, 255, 255, 0.98);
                box-shadow: 0 12px 30px rgba(15, 23, 42, 0.18);
            }

            .map-mobile-price-launcher-body {
                padding: 12px 14px 8px;
                overflow: hidden;
                border-radius: 16px 16px 0 0;
                background: rgba(255, 255, 255, 0.98);
            }

            .map-mobile-price-launcher-track {
                height: 5px;
                border-radius: 999px;
                background: linear-gradient(90deg, #22c55e 0%, #84cc16 38%, #f59e0b 68%, #ef4444 100%);
            }

            .map-mobile-price-launcher-labels {
                display: flex;
                justify-content: space-between;
                margin-top: 8px;
                color: #334155;
                font-size: 12px;
                font-weight: 700;
            }

            .map-mobile-price-launcher-open {
                display: grid;
                width: 44px;
                height: 44px;
                margin: 0 auto -22px;
                place-items: center;
                border: 1px solid rgba(15, 23, 42, 0.10);
                border-radius: 999px;
                background: #fff;
                color: #334155;
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
            }

            .map-mobile-price-control {
                display: block;
                margin: 4px 0 18px;
            }

            .map-mobile-price-title {
                margin-bottom: 10px;
                color: #0f172a;
                font-size: 16px;
                font-weight: 800;
            }

            .map-mobile-price-track {
                position: relative;
                height: 18px;
            }

            .map-mobile-price-track::before {
                content: "";
                position: absolute;
                top: 7px;
                right: 0;
                left: 0;
                height: 5px;
                border-radius: 999px;
                background: linear-gradient(90deg, #22c55e 0%, #84cc16 38%, #f59e0b 68%, #ef4444 100%);
            }

            .map-mobile-price-track input[type="range"] {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 18px;
                margin: 0;
                appearance: none;
                background: transparent;
                pointer-events: none;
            }

            .map-mobile-price-track input[type="range"]::-webkit-slider-thumb {
                width: 18px;
                height: 18px;
                appearance: none;
                border: 2px solid #fff;
                border-radius: 999px;
                background: #334155;
                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.28);
                pointer-events: auto;
            }

            .map-mobile-price-track input[type="range"]::-moz-range-thumb {
                width: 18px;
                height: 18px;
                border: 2px solid #fff;
                border-radius: 999px;
                background: #334155;
                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.28);
                pointer-events: auto;
            }

            .map-mobile-price-labels {
                position: relative;
                height: 18px;
                margin-top: 4px;
                color: #334155;
                font-size: 12px;
                font-weight: 700;
            }

            .map-mobile-price-labels [data-mobile-price-min-label],
            .map-mobile-price-labels [data-mobile-price-mid-label],
            .map-mobile-price-labels [data-mobile-price-max-thumb-label],
            .map-mobile-price-labels [data-mobile-price-max-label] {
                position: absolute;
                top: 0;
                white-space: nowrap;
            }

            .map-mobile-price-labels [data-mobile-price-min-label] {
                left: 0;
            }

            .map-mobile-price-labels [data-mobile-price-mid-label],
            .map-mobile-price-labels [data-mobile-price-max-thumb-label] {
                transform: translateX(-50%);
            }

            .map-mobile-price-labels [data-mobile-price-max-label] {
                right: 0;
            }

            .map-mobile-price-inputs {
                display: none;
            }

            .map-mobile-price-header {
                display: none;
            }

            .map-mobile-filter-count {
                display: inline-grid;
                min-width: 22px;
                height: 22px;
                place-items: center;
                padding: 0 5px;
                border-radius: 999px;
                background: #1d4ed8;
                color: white;
                font-size: 12px;
                line-height: 1;
            }

            .map-mobile-filter-count.hidden {
                display: none;
            }

            .map-mobile-filter-header {
                display: flex;
                position: sticky;
                z-index: 1;
                top: -16px;
                align-items: center;
                justify-content: space-between;
                margin: -16px -16px 18px;
                padding: 14px 16px;
                border-bottom: 1px solid #e2e8f0;
                background: #fff;
            }

            .map-mobile-filter-header {
                display: none !important;
            }

            .map-mobile-filter-close {
                display: grid;
                width: 44px;
                height: 44px;
                flex: 0 0 44px;
                place-items: center;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                color: #334155;
            }

            .map-filter-panel #reset-map-filters,
            .map-filter-panel > #map-search-form > button[type="submit"] {
                display: none;
            }

            .map-mobile-filter-actions {
                display: grid;
                position: relative;
                z-index: 1;
                bottom: auto;
                width: 100%;
                box-sizing: border-box;
                grid-template-columns: 1fr;
                gap: 10px;
                margin: 0;
                padding: 10px 16px calc(10px + env(safe-area-inset-bottom));
                border-top: 1px solid #e2e8f0;
                background: #fff;
            }

            .map-mobile-filter-actions button {
                min-height: 48px;
                border-radius: 12px;
                font-size: 14px;
                font-weight: 700;
            }

            .map-mobile-filter-reset {
                border: 1px solid #cbd5e1;
                background: #fff;
                color: #334155;
            }

            .map-mobile-filter-apply {
                background: #0f172a;
                color: #fff;
            }

            #property-map {
                position: absolute;
                inset: 0;
                height: auto;
                min-height: 0;
            }

            .map-search-shell .leaflet-top.leaflet-left {
                top: calc(142px + env(safe-area-inset-top));
                left: calc(12px + env(safe-area-inset-left));
            }

            .map-search-shell .leaflet-control-zoom a {
                width: 44px;
                height: 44px;
                line-height: 44px;
                font-size: 22px;
            }

            .map-price-legend {
                top: 88px;
                right: auto;
                left: 50%;
                max-width: calc(100% - 24px);
                transform: translateX(-50%);
                gap: 4px;
                padding: 4px;
                border-radius: 12px;
                overflow-x: auto;
            }

            .map-price-legend-item {
                gap: 5px;
                padding: 5px 7px;
                font-size: 10px;
            }

            .map-zoom-controls {
                right: calc(12px + env(safe-area-inset-right));
                bottom: calc(12px + env(safe-area-inset-bottom));
            }

            .map-zoom-controls button {
                width: 48px;
                height: 48px;
            }

            .map-layer-control {
                top: 88px;
                right: calc(12px + env(safe-area-inset-right));
            }

            .map-layer-button {
                width: 52px;
                height: 52px;
            }

            .map-layer-panel {
                width: min(330px, calc(100vw - 24px));
                right: 0;
            }

            #map-layer-panel {
                gap: 8px;
            }

            .map-style-option {
                min-height: 44px;
            }

            .map-style-preview {
                height: 50px;
            }

            .map-mobile-property-preview {
                display: block;
                position: absolute;
                z-index: 680;
                right: calc(12px + env(safe-area-inset-right));
                bottom: calc(70px + env(safe-area-inset-bottom));
                left: calc(12px + env(safe-area-inset-left));
                max-width: 430px;
                margin: 0 auto;
                overflow: hidden;
                border: 1px solid rgba(15, 23, 42, 0.10);
                border-radius: 18px;
                background: #fff;
                box-shadow: 0 16px 44px rgba(15, 23, 42, 0.28);
                opacity: 0;
                transform: translateY(18px);
                transition: opacity 180ms ease, transform 180ms ease;
            }

            .map-mobile-property-preview.is-open {
                opacity: 1;
                transform: translateY(0);
            }

            .map-mobile-property-preview[hidden] {
                display: none;
            }

            .map-mobile-preview-media {
                position: relative;
                height: 112px;
                overflow: hidden;
                background: #e2e8f0;
            }

            .map-mobile-preview-image {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .map-mobile-preview-fallback {
                display: grid;
                width: 100%;
                height: 100%;
                place-items: center;
                color: #64748b;
                background: linear-gradient(135deg, #eef2f6, #dfe6ed);
                font-size: 12px;
                font-weight: 700;
            }

            .map-mobile-preview-fallback[hidden],
            .map-mobile-preview-image[hidden] {
                display: none;
            }

            .map-mobile-preview-close {
                position: absolute;
                z-index: 2;
                top: 8px;
                right: 8px;
                display: grid;
                width: 44px;
                height: 44px;
                place-items: center;
                border: 1px solid rgba(15, 23, 42, 0.12);
                border-radius: 999px;
                background: rgba(255, 255, 255, 0.94);
                color: #334155;
                font-size: 24px;
                line-height: 1;
                box-shadow: 0 4px 14px rgba(15, 23, 42, 0.16);
            }

            .map-mobile-preview-body {
                min-width: 0;
                padding: 10px 12px 12px;
            }

            .map-mobile-preview-heading {
                display: flex;
                min-width: 0;
                align-items: flex-start;
                justify-content: space-between;
                gap: 8px;
            }

            .map-mobile-preview-copy {
                min-width: 0;
            }

            .map-mobile-preview-title,
            .map-mobile-preview-location {
                overflow-wrap: anywhere;
            }

            .map-mobile-preview-title {
                color: #0f172a;
                font-size: 14px;
                font-weight: 800;
                line-height: 1.25;
            }

            .map-mobile-preview-purpose {
                display: inline-flex;
                flex: 0 0 auto;
                min-height: 26px;
                align-items: center;
                border-radius: 999px;
                background: #eff6ff;
                padding: 4px 8px;
                color: #1d4ed8;
                font-size: 11px;
                font-weight: 800;
                text-transform: capitalize;
            }

            .map-mobile-preview-purpose[hidden] {
                display: none;
            }

            .map-mobile-preview-price {
                margin-top: 4px;
                color: #b7791f;
                font-size: 15px;
                font-weight: 800;
            }

            .map-mobile-preview-location {
                margin-top: 3px;
                color: #64748b;
                font-size: 11px;
                line-height: 1.35;
            }

            .map-mobile-preview-location[hidden],
            .map-mobile-preview-price[hidden] {
                display: none;
            }

            .map-mobile-preview-facts {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }

            .map-mobile-preview-fact {
                border-radius: 8px;
                background: #f1f5f9;
                padding: 5px 7px;
                color: #475569;
                font-size: 11px;
                font-weight: 700;
            }

            .map-mobile-preview-fact[hidden] {
                display: none;
            }

            .map-mobile-preview-link {
                display: flex;
                min-height: 44px;
                align-items: center;
                justify-content: center;
                margin-top: 10px;
                border-radius: 11px;
                border: 1px solid #D8C6A0;
                background: #FBF8F1;
                color: #8A6A32;
                font-size: 13px;
                font-weight: 800;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            }

            .map-search-shell.has-mobile-preview .leaflet-top.leaflet-left {
                top: auto;
                bottom: calc(350px + env(safe-area-inset-bottom));
            }

            .map-property-popup {
                width: min(280px, calc(100vw - 64px));
                max-height: min(55vh, 380px);
                overflow-x: hidden;
                overflow-y: auto;
                overscroll-behavior: contain;
                -webkit-overflow-scrolling: touch;
            }

            .map-search-shell .leaflet-popup {
                max-width: calc(100vw - 32px);
            }

            .map-search-shell .leaflet-popup-content {
                max-width: calc(100vw - 64px);
            }
        }

        @media (max-width: 359px) {
            .map-price-legend {
                top: 184px;
                right: 10px;
                left: 10px;
            }

            .map-search-shell .leaflet-top.leaflet-left {
                top: calc(202px + env(safe-area-inset-top));
                left: calc(12px + env(safe-area-inset-left));
            }

            .map-search-shell.has-mobile-preview .leaflet-top.leaflet-left {
                top: auto;
                bottom: calc(350px + env(safe-area-inset-bottom));
            }
        }
    </style>
@endpush

@section('content')
    <div class="map-search-shell filters-collapsed">
        <button id="desktop-filter-toggle" class="desktop-filter-toggle" type="button" aria-label="Open filters" aria-expanded="false" aria-controls="map-filter-panel">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 5h16M7 12h10M10 19h4"/>
            </svg>
        </button>
        <button id="mobile-map-filters-toggle" class="map-mobile-filter-toggle" type="button" aria-expanded="false" aria-controls="map-filter-panel">
            <span>Filters</span>
            <span id="mobile-map-filter-count" class="map-mobile-filter-count" aria-label="Active filters">0</span>
        </button>
        <section id="mobile-map-price-launcher" class="map-mobile-price-launcher" aria-label="Price range">
            <div class="map-mobile-price-launcher-body">
                <div class="map-mobile-price-launcher-track" aria-hidden="true"></div>
                <div class="map-mobile-price-launcher-labels">
                    <span data-mobile-launcher-min>0</span>
                    <span data-mobile-launcher-max>20M</span>
                </div>
            </div>
            <button id="mobile-map-price-open" class="map-mobile-price-launcher-open" type="button" aria-label="Open price and map filters" aria-expanded="false" aria-controls="map-filter-panel">
                <span aria-hidden="true">⌄</span>
            </button>
        </section>
        <button id="mobile-map-filter-backdrop" class="map-mobile-filter-backdrop" type="button" aria-label="Close filters" hidden></button>
        <aside id="map-filter-panel" class="map-filter-panel" aria-label="Search filters">
            <form id="map-search-form" class="p-5 sm:p-6">
                <div class="map-mobile-filter-header">
                    <div>
                        <p id="map-filter-sheet-title" class="text-base font-bold text-slate-900">Search Filters</p>
                        <p class="text-xs text-slate-500">Choose what you want to see</p>
                    </div>
                    <button id="mobile-map-filter-close" class="map-mobile-filter-close" type="button" aria-label="Close filters">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="map-mobile-price-header flex items-center justify-between">
                    <label class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Price range (MMK)</label>
                    <button id="reset-map-filters" type="reset" class="text-xs font-semibold text-slate-500 underline underline-offset-4 hover:text-slate-900">Reset</button>
                </div>

                <div class="map-mobile-price-control">
                    <p class="map-mobile-price-title">Price range</p>
                    <div class="map-mobile-price-track">
                        <input data-mobile-price-min type="range" min="0" max="20000000" step="100000" value="0" aria-label="Minimum price">
                        <input data-mobile-price-max type="range" min="0" max="20000000" step="100000" value="20000000" aria-label="Maximum price">
                    </div>
                    <div class="map-mobile-price-labels">
                        <span data-mobile-price-min-label>0</span>
                        <span data-mobile-price-mid-label></span>
                        <span data-mobile-price-max-thumb-label></span>
                        <span data-mobile-price-max-label>20M</span>
                    </div>
                </div>
                <input name="min_price" type="hidden" value="0">
                <input name="max_price" type="hidden" value="">

                <fieldset class="map-mobile-property-types mt-5">
                    <legend class="mb-2 text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Property type</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @forelse (($propertyTypes ?? collect()) as $propertyType)
                            <label class="cursor-pointer">
                                <input class="property-type-chip sr-only" type="checkbox" name="property_types[]" value="{{ $propertyType }}">
                                <span class="block rounded-xl border border-slate-200 px-3 py-2 text-center text-sm text-slate-600">{{ $propertyType }}</span>
                            </label>
                        @empty
                            <p class="col-span-2 text-xs text-slate-500">No active property types are available.</p>
                        @endforelse
                    </div>
                </fieldset>

                <div class="map-mobile-purpose mt-5">
                    <label for="map-purpose" class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Listing purpose</label>
                    <select id="map-purpose" name="purpose" class="w-full rounded-xl border-slate-200 text-sm focus:border-accent focus:ring-accent">
                        <option value="">Sale and rent</option>
                        <option value="sale">For sale</option>
                        <option value="rent">For rent</option>
                    </select>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="map-mobile-bedrooms">
                        <label for="bedrooms" class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Bedrooms</label>
                        <select id="bedrooms" name="bedrooms" class="w-full rounded-xl border-slate-200 text-sm focus:border-accent focus:ring-accent">
                            <option value="">Any</option>
                            <option value="studio">Studio</option>
                            @for ($bedrooms = 1; $bedrooms <= 4; $bedrooms++)
                                <option value="{{ $bedrooms }}">{{ $bedrooms }}</option>
                            @endfor
                            <option value="5+">5+</option>
                        </select>
                        <div class="map-mobile-bedroom-chip-row" data-mobile-bedroom-chips aria-label="Bedrooms">
                            <button type="button" class="map-mobile-filter-chip is-selected" data-bedrooms-value="">Any</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="studio">Studio</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="1">1</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="2">2</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="3">3</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="4">4</button>
                            <button type="button" class="map-mobile-filter-chip" data-bedrooms-value="5+">5+</button>
                        </div>
                    </div>
                    <div class="map-mobile-bathrooms">
                        <label for="bathrooms" class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Bathrooms</label>
                        <select id="bathrooms" name="bathrooms" class="w-full rounded-xl border-slate-200 text-sm focus:border-accent focus:ring-accent">
                            <option value="">Any</option>
                            @for ($bathrooms = 1; $bathrooms <= 5; $bathrooms++)
                                <option value="{{ $bathrooms }}">{{ $bathrooms }}+</option>
                            @endfor
                        </select>
                        <div class="map-mobile-bathroom-chip-row" data-mobile-bathroom-chips aria-label="Bathrooms">
                            <button type="button" class="map-mobile-filter-chip is-selected" data-bathrooms-value="">Any</button>
                            @for ($bathrooms = 1; $bathrooms <= 5; $bathrooms++)
                                <button type="button" class="map-mobile-filter-chip" data-bathrooms-value="{{ $bathrooms }}">{{ $bathrooms }}</button>
                            @endfor
                            <button type="button" class="map-mobile-filter-chip" data-bathrooms-value="5+">5+</button>
                        </div>
                    </div>
                </div>

                <div class="map-mobile-location mt-5">
                    <label for="map-location" class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600">Location</label>
                    <input id="map-location" name="location" type="search" placeholder="City, township or address" class="w-full rounded-xl border-slate-200 text-sm focus:border-accent focus:ring-accent">
                </div>

                <label class="map-mobile-active mt-5 flex items-center justify-between rounded-xl border border-slate-200 px-3 py-3">
                    <span class="text-sm font-semibold text-slate-700">Active listings</span>
                    <input type="checkbox" name="active_listings" value="1" checked class="h-5 w-9 rounded-full border-slate-300 bg-slate-200 text-accent focus:ring-accent">
                </label>

                <button type="submit" class="mt-5 w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">Search this area</button>
                <p id="map-filter-status" class="mt-3 hidden text-center text-xs text-slate-500" role="status" aria-live="polite" aria-atomic="true"></p>
            </form>
            <div class="map-mobile-filter-actions">
                <button type="reset" form="map-search-form" class="map-mobile-filter-reset">Reset filters</button>
                <button type="submit" form="map-search-form" class="map-mobile-filter-apply">Apply filters</button>
            </div>
        </aside>

        <div id="property-map" aria-label="Property map"></div>
        <div id="map-price-legend" class="map-price-legend hidden" aria-label="Price color ranges"></div>
        <section id="mobile-map-property-preview" class="map-mobile-property-preview" aria-label="Selected property" aria-live="polite" inert hidden>
            <div class="map-mobile-preview-media">
                <img class="map-mobile-preview-image" data-mobile-preview-image alt="" hidden>
                <div class="map-mobile-preview-fallback" data-mobile-preview-fallback>Property image unavailable</div>
                <button class="map-mobile-preview-close" data-mobile-preview-close type="button" aria-label="Close property preview"><span aria-hidden="true">×</span></button>
            </div>
            <div class="map-mobile-preview-body">
                <div class="map-mobile-preview-heading">
                    <div class="map-mobile-preview-copy">
                        <p class="map-mobile-preview-title" data-mobile-preview-title></p>
                    </div>
                    <span class="map-mobile-preview-purpose" data-mobile-preview-purpose hidden></span>
                </div>
                <p class="map-mobile-preview-price" data-mobile-preview-price></p>
                <p class="map-mobile-preview-location" data-mobile-preview-location hidden></p>
                <div class="map-mobile-preview-facts" aria-label="Property details">
                    <span class="map-mobile-preview-fact" data-mobile-preview-bedrooms hidden></span>
                    <span class="map-mobile-preview-fact" data-mobile-preview-bathrooms hidden></span>
                    <span class="map-mobile-preview-fact" data-mobile-preview-area hidden></span>
                </div>
                <a class="map-mobile-preview-link" data-mobile-preview-link href="#">View Details</a>
            </div>
        </section>
        <div class="map-zoom-controls" aria-label="Map zoom controls">
            <button type="button" data-map-zoom="in" aria-label="Zoom in" title="Zoom in">+</button>
            <button type="button" data-map-zoom="out" aria-label="Zoom out" title="Zoom out">−</button>
        </div>
        <div class="map-layer-control" data-map-layer-control>
            <button type="button" class="map-layer-button flex items-center justify-center text-slate-800" aria-label="Choose map style" aria-expanded="false" aria-controls="map-layer-panel" title="Choose map style">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
                    <path d="m3 12 9 5 9-5"/>
                    <path d="m3 16 9 5 9-5"/>
                </svg>
            </button>
            <div id="map-layer-panel" class="map-layer-panel hidden" role="dialog" aria-label="Map styles">
                <button type="button" class="map-style-option is-selected" data-map-style="standard" aria-pressed="true">
                    <span class="map-style-preview standard" aria-hidden="true"></span>
                    <span class="text-sm font-semibold">Standard</span>
                </button>
                <button type="button" class="map-style-option" data-map-style="hybrid" aria-pressed="false">
                    <span class="map-style-preview hybrid" aria-hidden="true"></span>
                    <span class="text-sm font-semibold text-slate-800">Hybrid</span>
                </button>
                <button type="button" class="map-style-option" data-map-style="satellite" aria-pressed="false">
                    <span class="map-style-preview satellite" aria-hidden="true"></span>
                    <span class="text-sm font-semibold text-slate-800">Satellite</span>
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    @if (filled($arcgisApiKey))
        <script src="https://unpkg.com/esri-leaflet@3.0.19/dist/esri-leaflet.js"></script>
        <script src="https://unpkg.com/esri-leaflet-vector@5.0.0/dist/esri-leaflet-vector.js" crossorigin=""></script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.L) return;

            const map = L.map('property-map', {
                zoomControl: false,
                scrollWheelZoom: true,
                minZoom: 11,
                maxBounds: [[16.70, 96.00], [17.25, 96.45]],
                maxBoundsViscosity: 1
            }).setView(@json($mapCenter), {{ (int) $mapZoom }});
            map.setMaxBounds([[16.70, 96.00], [17.25, 96.45]]);
            document.querySelectorAll('[data-map-zoom]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (button.dataset.mapZoom === 'in') {
                        map.zoomIn();
                    } else {
                        map.zoomOut();
                    }
                });
            });

            const standardTileFallbackSubdomains = ['a', 'b', 'c'];
            const standardTileLayer = L.tileLayer('https://tile.openstreetmap.de/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            });
            standardTileLayer.on('tileerror', function (event) {
                const tile = event.tile;
                const coords = event.coords;
                if (!tile || !coords) return;
                if (tile.dataset.fallbackTried === 'true') {
                    showMapLayerMessage('Some standard map tiles could not be loaded. Check your connection.');
                    return;
                }
                tile.dataset.fallbackTried = 'true';
                const subdomain = standardTileFallbackSubdomains[Math.abs(coords.x + coords.y) % standardTileFallbackSubdomains.length];
                tile.src = 'https://' + subdomain + '.tile.openstreetmap.fr/osmfr/' + coords.z + '/' + coords.x + '/' + coords.y + '.png';
            });
            const standardGroup = L.layerGroup([standardTileLayer]).addTo(map);
            const arcgisApiKey = @json($arcgisApiKey ?? null);
            const satelliteGroup = arcgisApiKey && L.esri && L.esri.Vector
                ? L.layerGroup([L.esri.Vector.vectorBasemapLayer('arcgis/imagery/standard', { token: arcgisApiKey })])
                : null;
            const hybridGroup = arcgisApiKey && L.esri && L.esri.Vector
                ? L.layerGroup([L.esri.Vector.vectorBasemapLayer('arcgis/imagery', { token: arcgisApiKey })])
                : null;

            function showMapLayerMessage(message) {
                const status = document.getElementById('map-filter-status');
                status.textContent = message;
                status.classList.remove('hidden');
            }

            [satelliteGroup, hybridGroup].filter(Boolean).forEach(function (group) {
                group.eachLayer(function (layer) {
                    layer.on('tileerror', function () {
                        showMapLayerMessage('Some map tiles could not be loaded. Check your connection and map provider configuration.');
                    });
                    layer.on('error', function () {
                        showMapLayerMessage('Some map tiles could not be loaded. Check your connection and map provider configuration.');
                    });
                });
            });

            let activeBaseGroup = standardGroup;

            function selectMapStyle(style) {
                const nextGroup = style === 'satellite' ? satelliteGroup : style === 'hybrid' ? hybridGroup : standardGroup;
                if (!nextGroup) {
                    showMapLayerMessage('Satellite and Hybrid maps require an ArcGIS API key. Configure ARCGIS_API_KEY to enable them.');
                    return false;
                }

                if (activeBaseGroup !== nextGroup) {
                    map.removeLayer(activeBaseGroup);
                    nextGroup.addTo(map);
                    activeBaseGroup = nextGroup;
                }

                document.querySelectorAll('[data-map-style]').forEach(function (option) {
                    const selected = option.dataset.mapStyle === style;
                    option.classList.toggle('is-selected', selected);
                    option.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
                return true;
            }

            const layerControl = document.querySelector('[data-map-layer-control]');
            const layerButton = layerControl.querySelector('.map-layer-button');
            const layerPanel = document.getElementById('map-layer-panel');

            function closeLayerPanel() {
                layerPanel.classList.add('hidden');
                layerButton.setAttribute('aria-expanded', 'false');
            }

            layerButton.addEventListener('click', function () {
                const open = layerPanel.classList.toggle('hidden') === false;
                layerButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            document.querySelectorAll('[data-map-style]').forEach(function (option) {
                option.addEventListener('click', function () {
                    if (selectMapStyle(option.dataset.mapStyle)) closeLayerPanel();
                });
            });

            document.addEventListener('click', function (event) {
                if (!layerControl.contains(event.target)) closeLayerPanel();
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !layerPanel.classList.contains('hidden')) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    closeLayerPanel();
                    layerButton.focus();
                }
            });

            const priceColors = {
                low: '#48a868',
                middle: '#ff914d',
                high: '#e23b32'
            };
            let priceBands = null;

            function priceColor(price) {
                if (!priceBands || !Number.isFinite(price)) return priceColors.low;
                if (price <= priceBands.lowMax) return priceColors.low;
                if (price <= priceBands.middleMax) return priceColors.middle;
                return priceColors.high;
            }

            function formatPrice(price) {
                return new Intl.NumberFormat('en', { maximumFractionDigits: 0 }).format(price);
            }

            function renderPriceLegend(properties) {
                const legend = document.getElementById('map-price-legend');
                const pricedProperties = properties
                    .map(function (property) {
                        return {
                            price: Number(String(property.price || '').replace(/,/g, '')),
                            currency: property.currency || ''
                        };
                    })
                    .filter(function (item) { return Number.isFinite(item.price); });
                if (!pricedProperties.length) return;

                const prices = pricedProperties.map(function (item) { return item.price; });
                const maximum = Math.max.apply(null, prices);
                const bandMaximum = Math.max(0, maximum);
                const lowMax = Math.floor(bandMaximum / 3);
                const middleMax = Math.floor(bandMaximum * 2 / 3);
                priceBands = {
                    lowMax: lowMax,
                    middleMax: middleMax
                };
                const currency = 'MMK';
                const ranges = [
                    { color: priceColors.low, start: 0, end: priceBands.lowMax },
                    { color: priceColors.middle, start: priceBands.lowMax + 1, end: priceBands.middleMax },
                    { color: priceColors.high, start: priceBands.middleMax + 1, end: bandMaximum }
                ];
                legend.replaceChildren();
                ranges.forEach(function (range, index) {
                    const item = document.createElement('span');
                    item.className = 'map-price-legend-item';
                    const dot = document.createElement('span');
                    dot.className = 'map-price-legend-dot';
                    dot.style.backgroundColor = range.color;
                    const label = document.createElement('span');
                    label.textContent = (currency ? currency + ' ' : '')
                        + formatPrice(range.start) + ' – ' + formatPrice(range.end);
                    item.append(dot, label);
                    legend.append(item);
                });
                legend.classList.remove('hidden');
            }

            const markers = L.markerClusterGroup({
                iconCreateFunction: function (cluster) {
                    const childMarkers = cluster.getAllChildMarkers();
                    const prices = childMarkers
                        .map(function (marker) { return marker.options.priceValue; })
                        .filter(Number.isFinite);
                    const averagePrice = prices.length
                        ? prices.reduce(function (sum, value) { return sum + value; }, 0) / prices.length
                        : NaN;
                    const color = priceColor(averagePrice);
                    return L.divIcon({
                        html: '<div class="price-cluster-icon" style="--cluster-color:' + color + '">' + cluster.getChildCount() + '</div>',
                        className: '',
                        iconSize: [44, 44]
                    });
                }
            });
            map.addLayer(markers);

            const form = document.getElementById('map-search-form');
            const status = document.getElementById('map-filter-status');
            const filterPanel = document.getElementById('map-filter-panel');
            const filterToggle = document.getElementById('mobile-map-filters-toggle');
            const desktopFilterToggle = document.getElementById('desktop-filter-toggle');
            const mapSearchShell = document.querySelector('.map-search-shell');
            const filterBackdrop = document.getElementById('mobile-map-filter-backdrop');
            const filterClose = document.getElementById('mobile-map-filter-close');
            const filterCount = document.getElementById('mobile-map-filter-count');
            const priceOpen = document.getElementById('mobile-map-price-open');
            const mobileMinRange = document.querySelector('[data-mobile-price-min]');
            const mobileMaxRange = document.querySelector('[data-mobile-price-max]');
            const mobileMinLabel = document.querySelector('[data-mobile-price-min-label]');
            const mobileMaxLabel = document.querySelector('[data-mobile-price-max-label]');
            const mobileMidLabel = document.querySelector('[data-mobile-price-mid-label]');
            const mobileMaxThumbLabel = document.querySelector('[data-mobile-price-max-thumb-label]');
            const launcherMinLabel = document.querySelector('[data-mobile-launcher-min]');
            const launcherMaxLabel = document.querySelector('[data-mobile-launcher-max]');
            const minPriceInput = form.elements.min_price;
            const maxPriceInput = form.elements.max_price;
            const mobileMedia = window.matchMedia('(max-width: 767px)');
            const mobilePreview = document.getElementById('mobile-map-property-preview');
            const mobilePreviewImage = mobilePreview.querySelector('[data-mobile-preview-image]');
            const mobilePreviewTitle = mobilePreview.querySelector('[data-mobile-preview-title]');
            const mobilePreviewPrice = mobilePreview.querySelector('[data-mobile-preview-price]');
            const mobilePreviewLocation = mobilePreview.querySelector('[data-mobile-preview-location]');
            const mobilePreviewPurpose = mobilePreview.querySelector('[data-mobile-preview-purpose]');
            const mobilePreviewBedrooms = mobilePreview.querySelector('[data-mobile-preview-bedrooms]');
            const mobilePreviewBathrooms = mobilePreview.querySelector('[data-mobile-preview-bathrooms]');
            const mobilePreviewArea = mobilePreview.querySelector('[data-mobile-preview-area]');
            const mobilePreviewFallback = mobilePreview.querySelector('[data-mobile-preview-fallback]');
            const mobilePreviewLink = mobilePreview.querySelector('[data-mobile-preview-link]');
            const mobilePreviewClose = mobilePreview.querySelector('[data-mobile-preview-close]');
            let filterSheetOpen = false;
            let filterOpenSnapshot = null;
            let filterResetApplied = false;
            let filterOpener = null;
            let activeMapRequest = null;
            let programmaticMapFit = false;
            let mobilePriceRangeConfigured = false;
            let mobilePreviewCloseTimer = null;
            let mobilePreviewOpener = null;

            desktopFilterToggle.addEventListener('click', function () {
                const collapsed = mapSearchShell.classList.toggle('filters-collapsed');
                desktopFilterToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                desktopFilterToggle.setAttribute('aria-label', collapsed ? 'Open filters' : 'Close filters');
            });

            function formatPriceCompact(value) {
                const numericValue = Number(value || 0);
                if (numericValue >= 1000000000000) {
                    const trillions = numericValue / 1000000000000;
                    return (Number.isInteger(trillions) ? trillions : trillions.toFixed(1)) + 'T';
                }
                if (numericValue >= 1000000000) {
                    const billions = numericValue / 1000000000;
                    return (Number.isInteger(billions) ? billions : billions.toFixed(1)) + 'B';
                }
                if (numericValue >= 1000000) {
                    const millions = numericValue / 1000000;
                    return (Number.isInteger(millions) ? millions : millions.toFixed(1)) + 'M';
                }
                if (numericValue >= 1000) {
                    const thousands = numericValue / 1000;
                    return (Number.isInteger(thousands) ? thousands : thousands.toFixed(1)) + 'K';
                }
                return String(numericValue);
            }

            function syncMobilePriceLabels() {
                const minValue = Number(mobileMinRange.value);
                const maxValue = Number(mobileMaxRange.value);
                const rangeMaximum = Number(mobileMaxRange.max);
                const minPercent = rangeMaximum > 0 ? (minValue / rangeMaximum) * 100 : 0;
                const maxPercent = rangeMaximum > 0 ? (maxValue / rangeMaximum) * 100 : 0;

                mobileMinLabel.textContent = '0';
                mobileMaxLabel.textContent = formatPriceCompact(rangeMaximum);
                mobileMidLabel.style.left = Math.min(100, Math.max(0, minPercent)) + '%';
                mobileMidLabel.textContent = formatPriceCompact(minValue);
                mobileMidLabel.hidden = minValue <= 0;
                mobileMaxThumbLabel.style.left = Math.min(100, Math.max(0, maxPercent)) + '%';
                mobileMaxThumbLabel.textContent = maxValue >= rangeMaximum ? '' : formatPriceCompact(maxValue);
                launcherMinLabel.textContent = minValue > 0 ? formatPriceCompact(minValue) : '0';
                launcherMaxLabel.textContent = maxValue >= rangeMaximum ? formatPriceCompact(rangeMaximum) : formatPriceCompact(maxValue);
            }

            function configureMobilePriceRange(properties) {
                mobilePriceRangeConfigured = true;
                const prices = (properties || []).map(function (property) {
                    return Number(String(property.price || '').replace(/[^0-9.-]/g, '')) || 0;
                });
                const highestPropertyPrice = prices.length ? Math.max(...prices) : 0;
                const fallbackMaximum = 20000000;
                const step = highestPropertyPrice >= 100000000 ? 1000000 : 100000;
                const rangeMaximum = highestPropertyPrice > 0
                    ? Math.ceil(highestPropertyPrice / step) * step
                    : fallbackMaximum;
                mobileMinRange.min = '0';
                mobileMinRange.max = String(rangeMaximum);
                mobileMaxRange.min = '0';
                mobileMaxRange.max = String(rangeMaximum);
                mobileMinRange.step = String(step);
                mobileMaxRange.step = String(step);
                syncMobileRangesFromInputs();
            }

            function syncMobileRangesFromInputs() {
                mobileMinRange.value = minPriceInput.value ? String(Number(minPriceInput.value)) : '0';
                mobileMaxRange.value = maxPriceInput.value ? String(Number(maxPriceInput.value)) : mobileMaxRange.max;
                minPriceInput.value = String(Number(mobileMinRange.value));
                maxPriceInput.value = Number(mobileMaxRange.value) >= Number(mobileMaxRange.max)
                    ? ''
                    : String(Number(mobileMaxRange.value));
                syncMobilePriceLabels();
            }

            mobileMinRange.addEventListener('input', function () {
                if (Number(mobileMinRange.value) > Number(mobileMaxRange.value)) {
                    mobileMinRange.value = mobileMaxRange.value;
                }
                minPriceInput.value = String(Number(mobileMinRange.value));
                minPriceInput.dispatchEvent(new Event('input', { bubbles: true }));
                syncMobilePriceLabels();
            });
            mobileMaxRange.addEventListener('input', function () {
                if (Number(mobileMaxRange.value) < Number(mobileMinRange.value)) {
                    mobileMaxRange.value = mobileMinRange.value;
                }
                maxPriceInput.value = Number(mobileMaxRange.value) >= Number(mobileMaxRange.max)
                    ? ''
                    : String(Number(mobileMaxRange.value));
                maxPriceInput.dispatchEvent(new Event('input', { bubbles: true }));
                syncMobilePriceLabels();
            });
            minPriceInput.addEventListener('input', function () {
                if (minPriceInput.value !== '') {
                    mobileMinRange.value = String(Number(minPriceInput.value));
                }
                syncMobilePriceLabels();
            });
            maxPriceInput.addEventListener('input', function () {
                if (maxPriceInput.value !== '') {
                    mobileMaxRange.value = String(Number(maxPriceInput.value));
                } else {
                    mobileMaxRange.value = mobileMaxRange.max;
                }
                syncMobilePriceLabels();
            });
            syncMobileRangesFromInputs();

            function hideMobilePropertyPreview(restoreFocus) {
                window.clearTimeout(mobilePreviewCloseTimer);
                mobilePreview.classList.remove('is-open');
                mobilePreview.setAttribute('inert', '');
                document.querySelector('.map-search-shell').classList.remove('has-mobile-preview');
                mobilePreviewCloseTimer = window.setTimeout(function () {
                    mobilePreview.hidden = true;
                }, 180);
                if (restoreFocus && mobilePreviewOpener && typeof mobilePreviewOpener.focus === 'function') {
                    mobilePreviewOpener.focus();
                }
            }

            function setOptionalPreviewField(element, value) {
                if (value === null || value === undefined || value === '') {
                    element.hidden = true;
                    element.textContent = '';
                    return false;
                }
                element.textContent = String(value);
                element.hidden = false;
                return true;
            }

            function showMobilePropertyPreview(property) {
                if (!mobileMedia.matches) return;
                window.clearTimeout(mobilePreviewCloseTimer);
                mobilePreviewOpener = document.activeElement;
                mobilePreviewTitle.textContent = property.title || property.property_type || 'Property';
                setOptionalPreviewField(mobilePreviewPrice, [property.currency, property.price].filter(Boolean).join(' '));
                setOptionalPreviewField(mobilePreviewLocation, property.location);

                const purpose = property.purpose ? String(property.purpose).toLowerCase() : '';
                if (purpose === 'sale' || purpose === 'rent') {
                    mobilePreviewPurpose.textContent = purpose === 'sale' ? 'For Sale' : 'For Rent';
                    mobilePreviewPurpose.hidden = false;
                } else {
                    mobilePreviewPurpose.hidden = true;
                    mobilePreviewPurpose.textContent = '';
                }

                setOptionalPreviewField(mobilePreviewBedrooms, property.bedrooms !== null && property.bedrooms !== undefined && property.bedrooms !== ''
                    ? property.bedrooms + ' bed'
                    : null);
                setOptionalPreviewField(mobilePreviewBathrooms, property.bathrooms !== null && property.bathrooms !== undefined && property.bathrooms !== ''
                    ? property.bathrooms + ' bath'
                    : null);
                const area = property.area ?? property.area_sqm ?? property.floor_area ?? property.floor_area_sqm ?? null;
                setOptionalPreviewField(mobilePreviewArea, area !== null && area !== '' ? area + ' area' : null);

                mobilePreviewLink.href = typeof property.detail_url === 'string' && (/^https?:\/\//.test(property.detail_url) || property.detail_url.startsWith('/'))
                    ? property.detail_url
                    : '#';
                if (property.image_url) {
                    mobilePreviewImage.src = property.image_url;
                    mobilePreviewImage.alt = property.title || 'Property';
                    mobilePreviewImage.classList.remove('hidden');
                    mobilePreviewImage.hidden = false;
                    mobilePreviewFallback.hidden = true;
                } else {
                    mobilePreviewImage.removeAttribute('src');
                    mobilePreviewImage.alt = '';
                    mobilePreviewImage.classList.add('hidden');
                    mobilePreviewImage.hidden = true;
                    mobilePreviewFallback.hidden = false;
                }
                mobilePreview.hidden = false;
                mobilePreview.removeAttribute('inert');
                document.querySelector('.map-search-shell').classList.add('has-mobile-preview');
                window.requestAnimationFrame(function () {
                    mobilePreview.classList.add('is-open');
                });
            }

            mobilePreviewClose.addEventListener('click', function () { hideMobilePropertyPreview(true); });
            mobilePreviewImage.addEventListener('load', function () {
                mobilePreviewImage.hidden = false;
                mobilePreviewFallback.hidden = true;
            });
            mobilePreviewImage.addEventListener('error', function () {
                mobilePreviewImage.hidden = true;
                mobilePreviewFallback.hidden = false;
            });

            function captureFilterState() {
                return Array.from(form.elements).map(function (element) {
                    return { element: element, value: element.value, checked: element.checked };
                });
            }

            function restoreFilterState(snapshot) {
                snapshot.forEach(function (item) {
                    item.element.value = item.value;
                    item.element.checked = item.checked;
                });
            }

            function updateActiveFilterCount() {
                const data = new FormData(form);
                let count = 0;
                ['min_price', 'max_price', 'purpose', 'bedrooms', 'bathrooms', 'location'].forEach(function (name) {
                    if (String(data.get(name) || '').trim()) count++;
                });
                count += data.getAll('property_types[]').length;
                if (!form.elements.active_listings.checked) count++;
                filterCount.textContent = String(count);
                filterCount.classList.toggle('hidden', count === 0);
            }

            function syncMobileSpecChips() {
                document.querySelectorAll('[data-bedrooms-value]').forEach(function (chip) {
                    chip.classList.toggle('is-selected', chip.dataset.bedroomsValue === form.elements.bedrooms.value);
                });
                document.querySelectorAll('[data-bathrooms-value]').forEach(function (chip) {
                    chip.classList.toggle('is-selected', chip.dataset.bathroomsValue === form.elements.bathrooms.value);
                });
            }

            document.querySelectorAll('[data-bedrooms-value]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    form.elements.bedrooms.value = chip.dataset.bedroomsValue;
                    form.elements.bedrooms.dispatchEvent(new Event('change', { bubbles: true }));
                    syncMobileSpecChips();
                });
            });
            document.querySelectorAll('[data-bathrooms-value]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    form.elements.bathrooms.value = chip.dataset.bathroomsValue;
                    form.elements.bathrooms.dispatchEvent(new Event('change', { bubbles: true }));
                    syncMobileSpecChips();
                });
            });
            syncMobileSpecChips();

            function configureFilterSemantics() {
                if (mobileMedia.matches) {
                    filterPanel.setAttribute('role', 'dialog');
                    filterPanel.setAttribute('aria-modal', 'false');
                    filterPanel.setAttribute('aria-labelledby', 'map-filter-sheet-title');
                    filterPanel.setAttribute('aria-hidden', filterSheetOpen ? 'false' : 'true');
                    if (!filterSheetOpen) filterPanel.setAttribute('inert', '');
                } else {
                    filterPanel.removeAttribute('role');
                    filterPanel.removeAttribute('aria-modal');
                    filterPanel.removeAttribute('aria-labelledby');
                    filterPanel.removeAttribute('aria-hidden');
                    filterPanel.removeAttribute('inert');
                    hideMobilePropertyPreview(false);
                    if (filterSheetOpen) closeFilterSheet(true);
                }
            }

            function openFilterSheet() {
                if (!mobileMedia.matches || filterSheetOpen) return;
                filterOpener = document.activeElement;
                filterOpenSnapshot = captureFilterState();
                filterResetApplied = false;
                filterSheetOpen = true;
                filterPanel.classList.add('is-open');
                filterBackdrop.hidden = false;
                filterToggle.setAttribute('aria-expanded', 'true');
                filterPanel.setAttribute('aria-hidden', 'false');
                filterPanel.setAttribute('aria-modal', 'true');
                filterPanel.removeAttribute('inert');
                priceOpen.setAttribute('aria-expanded', 'true');
                layerControl.style.visibility = 'hidden';
                closeLayerPanel();
                document.body.classList.add('map-filter-sheet-open');
                window.setTimeout(function () { filterClose.focus(); }, 0);
            }

            function closeFilterSheet(restoreDraft) {
                if (!filterSheetOpen) return;
                if (restoreDraft && filterOpenSnapshot && !filterResetApplied) {
                    restoreFilterState(filterOpenSnapshot);
                    updateActiveFilterCount();
                }
                filterSheetOpen = false;
                filterPanel.classList.remove('is-open');
                filterBackdrop.hidden = true;
                filterToggle.setAttribute('aria-expanded', 'false');
                filterPanel.setAttribute('aria-hidden', 'true');
                filterPanel.setAttribute('aria-modal', 'false');
                filterPanel.setAttribute('inert', '');
                priceOpen.setAttribute('aria-expanded', 'false');
                layerControl.style.visibility = '';
                document.body.classList.remove('map-filter-sheet-open');
                if (filterOpener && typeof filterOpener.focus === 'function') filterOpener.focus();
            }

            function trapFilterFocus(event) {
                if (!filterSheetOpen || event.key !== 'Tab') return;
                const focusable = Array.from(filterPanel.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), [href], [tabindex]:not([tabindex="-1"])'))
                    .filter(function (element) { return element.offsetParent !== null; });
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }

            filterToggle.addEventListener('click', openFilterSheet);
            priceOpen.addEventListener('click', openFilterSheet);
            filterBackdrop.addEventListener('click', function () { closeFilterSheet(true); });
            filterClose.addEventListener('click', function () { closeFilterSheet(true); });
            filterPanel.addEventListener('keydown', trapFilterFocus);
            document.addEventListener('keydown', function (event) {
                if (filterSheetOpen && event.key === 'Escape') {
                    event.preventDefault();
                    closeFilterSheet(true);
                }
            });
            mobileMedia.addEventListener('change', configureFilterSemantics);
            configureFilterSemantics();
            updateActiveFilterCount();
            form.addEventListener('input', updateActiveFilterCount);
            form.addEventListener('change', updateActiveFilterCount);

            function normalizeLongitude(longitude) {
                return ((longitude + 180) % 360 + 360) % 360 - 180;
            }

            function getVisibleBounds() {
                const bounds = map.getBounds();
                const rawWest = bounds.getWest();
                const rawEast = bounds.getEast();
                let west;
                let east;
                if (rawEast - rawWest >= 360) {
                    west = -180;
                    east = 180;
                } else {
                    west = normalizeLongitude(rawWest);
                    east = normalizeLongitude(rawEast);
                }

                return {
                    north: Math.min(90, bounds.getNorth()),
                    south: Math.max(-90, bounds.getSouth()),
                    east: Number(east.toFixed(6)),
                    west: Number(west.toFixed(6))
                };
            }

            function loadMapProperties(options) {
                options = options || {};
                const searchBounds = options.withinBounds ? getVisibleBounds() : null;
                if (activeMapRequest) activeMapRequest.abort();
                const requestController = new AbortController();
                activeMapRequest = requestController;
                const query = new URLSearchParams(new FormData(form));
                if (searchBounds) {
                    Object.entries(searchBounds).forEach(function (entry) {
                        query.set(entry[0], String(entry[1]));
                    });
                }
                markers.clearLayers();
                document.getElementById('map-price-legend').classList.add('hidden');
                status.textContent = searchBounds
                    ? 'Searching this map area…'
                    : 'Loading matching properties…';
                status.classList.remove('hidden');
                fetch(@json(route('properties.map.data')) + '?' + query.toString(), {
                    headers: { 'Accept': 'application/json' },
                    signal: requestController.signal
                })
                .then(function (response) {
                    if (response.status === 422) {
                        return response.json().then(function (body) {
                            throw new Error(Object.values(body.errors || {}).flat()[0] || 'Check the selected filters.');
                        });
                    }
                    if (!response.ok) throw new Error('Unable to load matching properties.');
                    return response.json();
                })
                .then(function (properties) {
                    configureMobilePriceRange(properties);
                    renderPriceLegend(properties);
                    properties.forEach(function (property) {
                        const popup = document.createElement('div');
                        popup.className = 'map-property-popup';

                        if (property.image_url) {
                            const image = document.createElement('img');
                            image.src = property.image_url;
                            image.alt = property.title || 'Property';
                            popup.appendChild(image);
                        }

                        const body = document.createElement('div');
                        body.className = 'map-property-popup__body';

                        if (property.property_type) {
                            const category = document.createElement('p');
                            category.className = 'map-property-popup__category';
                            category.textContent = property.property_type;
                            body.appendChild(category);
                        }

                        const title = document.createElement('p');
                        title.className = 'map-property-popup__title';
                        title.textContent = property.title;
                        body.appendChild(title);

                        const detailsText = [
                            property.purpose ? (property.purpose === 'rent' ? 'For Rent' : 'For Sale') : null,
                            property.bedrooms !== null ? property.bedrooms + ' bed' : null,
                            property.bathrooms !== null ? property.bathrooms + ' bath' : null
                        ].filter(Boolean).join(' · ');
                        if (detailsText) {
                            const propertyDetails = document.createElement('p');
                            propertyDetails.className = 'map-property-popup__facts';
                            propertyDetails.textContent = detailsText;
                            body.appendChild(propertyDetails);
                        }

                        if (property.price) {
                            const price = document.createElement('p');
                            price.className = 'map-property-popup__price';
                            price.textContent = [property.currency, property.price].filter(Boolean).join(' ');
                            body.appendChild(price);
                        }

                        if (property.location) {
                            const location = document.createElement('p');
                            location.className = 'popup-location';
                            location.textContent = property.location;
                            body.appendChild(location);
                        }

                        const details = document.createElement('a');
                        details.href = property.detail_url;
                        details.className = 'map-property-popup__link';
                        details.textContent = 'View Details';
                        body.appendChild(details);
                        popup.appendChild(body);

                        const numericPrice = Number(String(property.price || '').replace(/,/g, ''));
                        const marker = L.marker([property.latitude, property.longitude]);
                        marker.options.priceValue = Number.isFinite(numericPrice) ? numericPrice : NaN;
                        marker.on('click', function () {
                            showMobilePropertyPreview(property);
                        });
                        markers.addLayer(
                            marker.bindPopup(popup, {
                                maxWidth: 280,
                                keepInView: true,
                                autoPan: true,
                                autoPanPaddingTopLeft: L.point(20, 170),
                                autoPanPaddingBottomRight: L.point(20, 20)
                            })
                        );
                    });

                    if (!searchBounds && markers.getBounds().isValid()) {
                        programmaticMapFit = true;
                        map.fitBounds(markers.getBounds(), { padding: [40, 40], maxZoom: 15, animate: false });
                        programmaticMapFit = false;
                    }
                    status.textContent = properties.length === 0
                        ? (searchBounds
                            ? 'No eligible properties match this area and your filters.'
                            : 'No eligible properties match your filters.')
                        : properties.length === 1
                        ? 'Showing 1 matching property.'
                        : 'Showing ' + properties.length + ' matching properties.';
                })
                .catch(function (error) {
                    if (error.name === 'AbortError') return;
                    status.textContent = error.message || 'Unable to load matching properties.';
                    status.classList.remove('hidden');
                    console.error(error);
                })
                .finally(function () {
                    if (activeMapRequest !== requestController) return;
                    activeMapRequest = null;
                });
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (activeMapRequest) return;
                loadMapProperties();
                if (mobileMedia.matches && filterSheetOpen) closeFilterSheet(false);
            });

            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    if (mobileMedia.matches && filterSheetOpen) {
                        filterResetApplied = true;
                        filterOpenSnapshot = captureFilterState();
                    }
                    syncMobileRangesFromInputs();
                    updateActiveFilterCount();
                    syncMobileSpecChips();
                    loadMapProperties();
                }, 0);
            });

            loadMapProperties();

            let resizeFrame = null;
            window.addEventListener('resize', function () {
                if (resizeFrame) window.cancelAnimationFrame(resizeFrame);
                resizeFrame = window.requestAnimationFrame(function () {
                    map.invalidateSize({ pan: false });
                    resizeFrame = null;
                });
            });
        });
    </script>
@endpush

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kitchen &amp; Counter | {{ config('brand.name') }}</title>
    @include('admin._brand-head')
    <style>
        :root {
            color-scheme: light;
            --brand: {{ config('brand.colors.primary') }};
            --brand-dark: {{ config('brand.colors.secondary') }};
            --ink: #172033;
            --muted: #667085;
            --line: #e4e9f0;
            --page: #f3f6fa;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--page);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        button,
        input {
            font: inherit;
        }

        .kitchen-header {
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px clamp(16px, 3vw, 40px);
            background: var(--brand);
            color: white;
        }

        .brand-lockup,
        .header-actions,
        .connection-state,
        .kitchen-title,
        .order-top,
        .order-footer {
            display: flex;
            align-items: center;
        }

        .brand-lockup {
            min-width: 0;
            gap: 12px;
        }

        .brand-lockup img {
            width: 48px;
            height: 48px;
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: 12px;
            background: white;
            object-fit: contain;
        }

        .brand-lockup strong,
        .brand-lockup small {
            display: block;
        }

        .brand-lockup strong {
            font-size: 1rem;
        }

        .brand-lockup small {
            margin-top: 3px;
            color: rgba(255, 255, 255, .82);
            font-size: .82rem;
        }

        .header-actions {
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 10px;
        }

        .header-button {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            padding: 9px 15px;
            border: 1px solid rgba(255, 255, 255, .72);
            border-radius: 10px;
            background: transparent;
            color: white;
            font-weight: 750;
            text-decoration: none;
            cursor: pointer;
        }

        .header-button:hover,
        .header-button:focus-visible {
            background: white;
            color: var(--brand-dark);
        }

        .header-button:focus-visible,
        .kitchen-tab:focus-visible,
        .order-action:focus-visible,
        .prep-time:focus-visible {
            outline: 3px solid #111827;
            outline-offset: 3px;
        }

        .kitchen-shell {
            width: min(100%, 1720px);
            margin: 0 auto;
            padding: clamp(16px, 2.5vw, 36px);
        }

        .kitchen-title {
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 22px;
        }

        .kitchen-title h1 {
            margin: 0 0 5px;
            font-size: clamp(1.7rem, 3vw, 2.5rem);
            letter-spacing: -.04em;
        }

        .kitchen-title p {
            margin: 0;
            color: var(--muted);
        }

        .connection-state {
            min-height: 44px;
            flex: 0 0 auto;
            gap: 9px;
            padding: 8px 13px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: white;
            color: #475467;
            font-size: .9rem;
            font-weight: 700;
        }

        .connection-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #d97706;
        }

        .connection-state[data-state="live"] .connection-dot {
            background: #16a34a;
        }

        .connection-state[data-state="error"] .connection-dot {
            background: #dc2626;
        }

        .alert-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }

        .alert-tool {
            min-height: 50px;
            padding: 10px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            background: white;
            color: var(--ink);
            font-weight: 800;
            cursor: pointer;
        }

        .alert-tool.primary {
            border-color: var(--brand);
            background: var(--brand);
            color: white;
        }

        .alert-tool:hover:not(:disabled) {
            filter: brightness(.95);
        }

        .alert-tool:disabled {
            cursor: not-allowed;
            opacity: .48;
        }

        .stock-drawer-backdrop {
            position: fixed;
            z-index: 40;
            inset: 0;
            background: rgba(15, 23, 42, .42);
        }

        .stock-drawer-backdrop[hidden] {
            display: none;
        }

        .stock-drawer {
            position: absolute;
            top: 0;
            right: 0;
            width: min(420px, 92vw);
            height: 100%;
            overflow: auto;
            padding: 18px;
            background: white;
            box-shadow: -16px 0 40px rgba(15, 23, 42, .22);
        }

        .stock-drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .stock-drawer-header h2 {
            margin: 0;
        }

        .stock-list {
            display: grid;
            gap: 8px;
        }

        .stock-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 10px;
        }

        .stock-row strong {
            display: block;
        }

        .stock-row small {
            color: var(--muted);
        }

        .stock-toggle {
            min-width: 116px;
            min-height: 44px;
            border: 0;
            border-radius: 9px;
            background: #16a34a;
            color: white;
            font-weight: 800;
            cursor: pointer;
        }

        .stock-toggle[data-available="false"] {
            background: #dc2626;
        }

        .alert-note {
            align-self: center;
            color: var(--muted);
            font-size: .88rem;
        }

        .order-management-tools {
            display: grid;
            gap: 12px;
            margin-bottom: 18px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: white;
        }

        .order-filters,
        .report-tools {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 10px;
        }

        .filter-field {
            display: grid;
            min-width: 150px;
            flex: 1 1 160px;
            gap: 5px;
            color: #344054;
            font-size: .82rem;
            font-weight: 750;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .filter-field.search-field {
            flex-basis: 280px;
        }

        .filter-input {
            width: 100%;
            min-height: 48px;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: white;
            color: var(--ink);
            font-weight: 500;
        }

        .filter-input:focus-visible,
        .tool-button:focus-visible,
        .pagination-button:focus-visible,
        .status-control:focus-visible {
            outline: 3px solid #9e1b22;
            outline-offset: 2px;
        }

        .tool-button,
        .pagination-button {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: white;
            color: var(--ink);
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .tool-button.primary {
            border-color: #a90c20;
            background: #a90c20;
            color: white;
        }

        .tool-button:hover:not(:disabled),
        .pagination-button:hover:not(:disabled) {
            filter: brightness(.95);
        }

        .tool-button:disabled,
        .pagination-button:disabled {
            cursor: not-allowed;
            opacity: .5;
        }

        .result-summary {
            align-self: center;
            color: var(--muted);
            font-size: .9rem;
            font-weight: 700;
        }

        .feedback {
            display: none;
            margin: 0 0 16px;
            padding: 13px 15px;
            border: 1px solid #fecaca;
            border-radius: 10px;
            background: #fef2f2;
            color: #991b1b;
            font-weight: 650;
        }

        .feedback[data-visible="true"] {
            display: block;
        }

        .kitchen-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 5px 3px 12px;
            scrollbar-width: thin;
        }

        .kitchen-tab {
            display: inline-flex;
            min-height: 56px;
            flex: 0 0 auto;
            align-items: center;
            gap: 10px;
            padding: 10px 17px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: white;
            color: #344054;
            font-weight: 800;
            cursor: pointer;
        }

        .kitchen-tab[aria-selected="true"] {
            border-color: var(--brand);
            background: var(--brand);
            color: white;
        }

        .tab-count {
            display: inline-grid;
            min-width: 28px;
            min-height: 28px;
            place-items: center;
            padding: 2px 6px;
            border-radius: 999px;
            background: rgba(15, 23, 42, .08);
            font-size: .85rem;
        }

        .kitchen-tab[aria-selected="true"] .tab-count {
            background: rgba(255, 255, 255, .2);
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 360px), 1fr));
            align-items: start;
            gap: 16px;
            padding-top: 8px;
        }

        .order-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: white;
            box-shadow: 0 5px 18px rgba(16, 24, 40, .05);
        }

        .order-top {
            justify-content: space-between;
            gap: 12px;
            padding: 17px 18px;
            border-bottom: 1px solid var(--line);
        }

        .order-number {
            font-size: 1.18rem;
            font-weight: 900;
        }

        .order-time {
            margin-top: 4px;
            color: var(--muted);
            font-size: .88rem;
        }

        .status-pill {
            max-width: 48%;
            padding: 7px 10px;
            border-radius: 999px;
            background: #fff7ed;
            color: #9a3412;
            font-size: .75rem;
            font-weight: 850;
            text-align: center;
            text-transform: uppercase;
        }

        .status-pill[data-status="preparing"] {
            background: #fefce8;
            color: #854d0e;
        }

        .status-pill[data-status="out_for_delivery"] {
            background: #ecfeff;
            color: #155e75;
        }

        .status-pill[data-status="completed"],
        .status-pill[data-status="delivered"] {
            background: #ecfdf5;
            color: #166534;
        }

        .status-pill[data-status="cancelled"] {
            background: #fef2f2;
            color: #991b1b;
        }

        .order-body {
            padding: 16px 18px 18px;
        }

        .order-meta {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 8px 14px;
            margin-bottom: 14px;
            color: #475467;
        }

        .order-meta strong,
        .order-total {
            color: var(--ink);
        }

        .order-total {
            font-size: 1.05rem;
            font-weight: 900;
        }

        .item-list {
            display: grid;
            gap: 10px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .item-row {
            padding: 11px 12px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .item-name {
            font-size: 1rem;
            font-weight: 800;
        }

        .item-quantity {
            float: right;
            font-weight: 900;
        }

        .item-note,
        .order-note,
        .delivery-address,
        .customer-contact,
        .payment-details,
        .item-price,
        .gst-breakdown {
            margin-top: 7px;
            color: #475467;
            font-size: .9rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .order-note,
        .delivery-address,
        .payment-details,
        .payment-warning {
            margin-top: 12px;
            padding: 11px 12px;
            border-radius: 10px;
            background: #f1f5f9;
        }

        .customer-contact a {
            color: #9e1b22;
            font-weight: 700;
        }

        .payment-warning {
            background: #fff7ed;
            color: #9a3412;
            font-weight: 750;
        }

        .cash-to-collect {
            margin-top: 10px;
            padding: 12px;
            border: 2px solid var(--theme-success);
            border-radius: 10px;
            background: var(--theme-success-bg);
            color: var(--theme-success);
            font-size: 1.05rem;
            font-weight: 850;
        }

        .order-footer {
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 15px;
        }

        .status-form {
            display: flex;
            flex: 1 1 100%;
            flex-wrap: wrap;
            gap: 8px;
        }

        .status-control {
            min-width: 180px;
            min-height: 50px;
            flex: 1 1 180px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: white;
        }

        .order-tax-table {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
            font-size: .86rem;
        }

        .order-tax-table th,
        .order-tax-table td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--line);
            text-align: right;
        }

        .order-tax-table th:first-child,
        .order-tax-table td:first-child {
            text-align: left;
        }

        .prep-time {
            width: 104px;
            min-height: 50px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }

        .order-action {
            min-height: 50px;
            flex: 1 1 132px;
            padding: 9px 13px;
            border: 0;
            border-radius: 10px;
            background: var(--brand);
            color: white;
            font-weight: 850;
            cursor: pointer;
        }

        .order-action.secondary {
            border: 1px solid #cbd5e1;
            background: white;
            color: #344054;
        }

        .order-action.danger {
            border: 1px solid #fecaca;
            background: #fff;
            color: #b91c1c;
        }

        .order-action:disabled {
            cursor: wait;
            opacity: .6;
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: clamp(28px, 6vw, 72px) 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            background: rgba(255, 255, 255, .72);
            color: var(--muted);
            font-size: 1.05rem;
            text-align: center;
        }

        .pagination-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 18px;
        }

        .print-header {
            display: none;
        }

        .kot-print-count {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 2px 7px;
            border: 1px solid var(--line);
            border-radius: 999px;
            color: var(--muted);
            font-size: .75rem;
            font-weight: 800;
        }

        .kot-print-count[hidden] {
            display: none;
        }

        .kot-modal-backdrop[hidden] {
            display: none;
        }

        .kot-modal-backdrop {
            position: fixed;
            z-index: 60;
            inset: 0;
            display: grid;
            place-items: center;
            overflow: auto;
            padding: 20px;
            background: rgba(15, 23, 42, .62);
        }

        .kot-dialog {
            width: min(100%, 560px);
            max-height: calc(100vh - 40px);
            overflow: auto;
            padding: 18px;
            border-radius: 14px;
            background: white;
            color: #111827;
            box-shadow: 0 24px 70px rgba(0, 0, 0, .3);
        }

        .kot-dialog-header,
        .kot-dialog-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .kot-dialog-header {
            margin-bottom: 14px;
        }

        .kot-dialog-header h2 {
            margin: 0;
            font-size: 1.1rem;
        }

        .kot-dialog-actions {
            justify-content: flex-end;
            margin-top: 14px;
        }

        .kot-ticket {
            width: min(100%, 420px);
            margin: 0 auto;
            padding: 14px;
            border: 1px dashed #9ca3af;
            background: #fff;
            color: #000;
            font-family: "Noto Sans Bengali", "Nirmala UI", Vrinda, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .kot-modal-backdrop[data-roll-width="58"] .kot-ticket {
            width: min(100%, 300px);
        }

        .kot-ticket *,
        .kot-ticket *::before,
        .kot-ticket *::after {
            color: #000;
            font-family: inherit;
        }

        .kot-ticket-header {
            padding-bottom: 8px;
            border-bottom: 2px solid #000;
            text-align: center;
        }

        .kot-ticket-title {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            letter-spacing: .12em;
        }

        .kot-ticket-token {
            margin: 2px 0;
            font-size: 32px;
            font-weight: 900;
            line-height: 1.05;
        }

        .kot-modal-backdrop[data-roll-width="58"] .kot-ticket-token {
            font-size: 26px;
        }

        .kot-ticket-flag {
            display: inline-block;
            margin-top: 3px;
            padding: 2px 8px;
            border: 2px solid #000;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .06em;
        }

        .kot-ticket-flag[data-flag="ADD-ON"] {
            border-style: dashed;
        }

        .kot-ticket-flag[data-flag="REPRINT"],
        .kot-ticket-flag[data-flag="CANCELLED"] {
            border: 3px double #000;
        }

        .kot-ticket-flag[data-flag="CANCELLED"] {
            text-decoration: line-through;
        }

        .kot-ticket-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px 8px;
            padding: 7px 0;
            border-bottom: 1px dashed #000;
            font-size: 11px;
        }

        .kot-ticket-meta strong {
            font-weight: 900;
        }

        .kot-ticket-handoff {
            padding: 6px 0;
            border-bottom: 1px dashed #000;
            font-size: 12px;
        }

        .kot-ticket-items {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .kot-ticket-item {
            padding: 7px 0;
            border-bottom: 1px dashed #777;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .kot-ticket-item-heading {
            display: flex;
            align-items: baseline;
            gap: 5px;
            font-size: 15px;
            font-weight: 900;
        }

        .kot-ticket-quantity {
            flex: 0 0 auto;
            white-space: nowrap;
        }

        .kot-ticket-name {
            flex: 1 1 auto;
        }

        .kot-ticket-bengali {
            margin: 2px 0 0 30px;
            font-size: 13px;
        }

        .kot-ticket-detail {
            margin: 3px 0 0 30px;
            padding-left: 8px;
            border-left: 1px solid #555;
            font-size: 11px;
        }

        .kot-ticket-note {
            margin-top: 7px;
            padding: 7px;
            border: 2px solid #000;
            font-size: 12px;
            font-weight: 750;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .kot-ticket-footer {
            margin-top: 7px;
            padding-top: 6px;
            border-top: 2px solid #000;
            font-size: 12px;
            font-weight: 900;
            text-align: right;
        }

        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body[data-print-size="thermal"] {
                width: 74mm;
                margin: 0 auto;
                font-size: 10px;
            }

            @page kot80 {
                size: 80mm auto;
                margin: 0;
            }

            @page kot58 {
                size: 58mm auto;
                margin: 0;
            }

            @page thermal {
                size: 80mm 120mm;
                margin: 3mm;
            }

            body[data-print-size="thermal"] {
                page: thermal;
            }

            .kitchen-header,
            .kitchen-title,
            .alert-tools,
            .order-management-tools,
            .kitchen-tabs,
            .feedback,
            .pagination-controls,
            .order-footer,
            .payment-warning,
            .connection-state {
                display: none !important;
            }

            .kitchen-shell {
                width: 100%;
                padding: 0;
            }

            .orders-grid {
                display: block;
            }

            .order-card {
                margin: 0 0 12px;
                break-inside: avoid;
                box-shadow: none;
            }

            .order-card[data-print-hidden="true"] {
                display: none !important;
            }

            body[data-print-type="kot"] {
                page: kot80;
                width: 80mm;
                min-width: 0;
                min-height: 0;
                height: auto;
                margin: 0;
                background: #fff;
            }

            body[data-print-type="kot"][data-kot-roll="58"] {
                page: kot58;
                width: 58mm;
            }

            body[data-print-type="kot"] > :not(#kot-modal-backdrop) {
                display: none !important;
            }

            body[data-print-type="kot"] #kot-modal-backdrop,
            body[data-print-type="kot"] #kot-dialog {
                position: static;
                display: block !important;
                width: 100%;
                max-width: none;
                max-height: none;
                overflow: visible;
                margin: 0;
                padding: 0;
                border: 0;
                border-radius: 0;
                background: #fff;
                box-shadow: none;
            }

            body[data-print-type="kot"] .kot-dialog-header,
            body[data-print-type="kot"] .kot-dialog-actions {
                display: none !important;
            }

            body[data-print-type="kot"] .kot-ticket {
                width: 76mm;
                max-width: none;
                margin: 0;
                padding: 3mm 2mm;
                border: 0;
                font-size: 11px;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            body[data-print-type="kot"][data-kot-roll="58"] .kot-ticket {
                width: 54mm;
                padding: 2mm;
            }

            .print-header {
                display: flex;
                align-items: center;
                gap: 14px;
                margin-bottom: 18px;
                padding-bottom: 12px;
                border-bottom: 2px solid var(--brand);
            }

            .print-header img {
                width: 70px;
                height: 70px;
                object-fit: contain;
            }

            .print-header h1,
            .print-header p {
                margin: 0 0 3px;
            }

            .order-items-table {
                width: 100%;
                border-collapse: collapse;
            }

            .order-items-table th,
            .order-items-table td {
                padding: 5px;
                border-bottom: 1px solid #cbd5e1;
                text-align: left;
            }

            body[data-print-size="thermal"] .print-header {
                display: block;
                text-align: center;
            }

            body[data-print-size="thermal"] .print-header img {
                display: none;
            }

            body[data-print-size="thermal"] .order-card {
                border: 0;
                border-bottom: 1px dashed #777;
                border-radius: 0;
            }
        }

        @media (max-width: 680px) {
            .kitchen-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .header-actions {
                width: 100%;
                justify-content: stretch;
            }

            .header-button {
                flex: 1;
            }

            .kitchen-title {
                align-items: flex-start;
                flex-direction: column;
            }

            .connection-state {
                align-self: flex-start;
            }
        }

        @media (orientation: landscape) and (min-width: 900px) {
            .kitchen-shell {
                padding-top: 22px;
            }

            .orders-grid {
                grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
    <header class="print-header">
        <img src="{{ asset(config('brand.assets.logo')) }}" alt="">
        <div>
            <h1>{{ config('brand.name') }}</h1>
            @if($brandSettings->display_phone)
                <p>Phone: {{ $brandSettings->display_phone }}</p>
            @endif
            @if($brandSettings->support_email)
                <p>Email: {{ $brandSettings->support_email }}</p>
            @endif
            @if($brandSettings->business_gstin)
                <p>GSTIN: {{ $brandSettings->business_gstin }}</p>
            @endif
        </div>
    </header>

    <header class="kitchen-header">
        <div class="brand-lockup">
            <img src="{{ asset(config('brand.assets.logo')) }}" alt="">
            <span>
                <strong>{{ config('brand.name') }} Kitchen</strong>
                <small>Signed in as {{ $adminName }}</small>
            </span>
        </div>
        <div class="header-actions">
            @if(session('admin_role') === 'owner')
                <a class="header-button" href="{{ route('admin.dashboard') }}">Owner dashboard</a>
                <button type="button" class="header-button" id="open-stock-drawer">Menu stock</button>
            @endif
            <button type="button" class="header-button" id="wake-lock-toggle" aria-pressed="false">Keep screen awake</button>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="header-button" type="submit">Log out</button>
            </form>
        </div>
    </header>

    <main class="kitchen-shell">
        <section class="kitchen-title" aria-labelledby="kitchen-heading">
            <div>
                <h1 id="kitchen-heading">Kitchen &amp; Counter</h1>
                <p>Incoming orders update automatically. Keep this dashboard open during service.</p>
            </div>
            <div class="connection-state" id="connection-state" data-state="connecting" role="status" aria-live="polite">
                <span class="connection-dot" aria-hidden="true"></span>
                <span id="connection-label">Connecting to live orders…</span>
            </div>
        </section>

        <section class="alert-tools" aria-label="Order sound alert controls">
            <button type="button" class="alert-tool primary" id="sound-toggle" aria-pressed="false">
                Enable sound alerts
            </button>
            <button type="button" class="alert-tool" id="silence-alert" disabled>
                Acknowledge / silence
            </button>
            <span class="alert-note">Tap Enable once, then keep the tablet volume up for continuous new-order alerts.</span>
        </section>

        <section class="order-management-tools" aria-label="Order search, filters, and reporting">
            <form class="order-filters" id="order-filters">
                <label class="filter-field search-field">
                    Search orders
                    <input class="filter-input" id="order-search" type="search" maxlength="100" placeholder="Order ID, customer, phone, address, item">
                </label>
                <label class="filter-field">
                    Status
                    <select class="filter-input" id="status-filter">
                        <option value="">All statuses in selected tab</option>
                        @foreach($statusLabels as $status => $label)
                            <option value="{{ $status }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="filter-field">
                    Sort
                    <select class="filter-input" id="sort-filter">
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                    </select>
                </label>
                <label class="filter-field">
                    Per page
                    <select class="filter-input" id="page-size-filter">
                        <option value="10">10</option>
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
                <button type="button" class="tool-button" id="reset-filters">Reset filters</button>
            </form>
            <div class="report-tools">
                <label class="filter-field" style="flex: 0 1 180px;">
                    Invoice paper
                    <select class="filter-input" id="print-size">
                        <option value="a4">A4</option>
                        <option value="thermal">80 mm thermal</option>
                    </select>
                </label>
                <button type="button" class="tool-button primary" id="print-orders">Print visible orders</button>
                <a class="tool-button" id="export-orders" href="{{ $exportUrl }}">Export CSV</a>
                <span class="result-summary" id="result-summary" aria-live="polite">Loading orders…</span>
            </div>
        </section>

        <div class="feedback" id="feedback" role="alert" data-visible="false"></div>

        <div class="kitchen-tabs" role="tablist" aria-label="Order status">
            <button type="button" class="kitchen-tab" id="tab-new" role="tab" aria-selected="true" aria-controls="orders-panel" data-tab="new">
                New Orders <span class="tab-count" data-count="new">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-preparing" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="preparing">
                Preparing <span class="tab-count" data-count="preparing">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-delivery" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="delivery">
                Out for Delivery <span class="tab-count" data-count="delivery">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-completed" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="completed">
                Completed / Cancelled <span class="tab-count" data-count="completed">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-all" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="all">
                All Orders <span class="tab-count" data-count="all">0</span>
            </button>
        </div>

        <section class="orders-grid" id="orders-panel" role="tabpanel" aria-labelledby="tab-new" aria-live="polite">
            <div class="empty-state">Loading orders…</div>
        </section>
        <nav class="pagination-controls" aria-label="Order pages">
            <button type="button" class="pagination-button" id="previous-page" disabled>Previous</button>
            <span class="result-summary" id="page-summary" aria-live="polite">Page 1 of 1</span>
            <button type="button" class="pagination-button" id="next-page" disabled>Next</button>
        </nav>
    </main>

    @if(session('admin_role') === 'owner')
        <div class="stock-drawer-backdrop" id="stock-drawer-backdrop" hidden>
            <aside class="stock-drawer" role="dialog" aria-modal="true" aria-labelledby="stock-drawer-title">
                <div class="stock-drawer-header">
                    <h2 id="stock-drawer-title">Live menu stock</h2>
                    <button type="button" class="tool-button" id="close-stock-drawer">Close</button>
                </div>
                <div class="stock-list" id="stock-list">
                    <div class="empty-state">Loading menu items…</div>
                </div>
            </aside>
        </div>
    @endif

    <div class="kot-modal-backdrop" id="kot-modal-backdrop" hidden>
        <section class="kot-dialog" id="kot-dialog" role="dialog" aria-modal="true" aria-labelledby="kot-dialog-title">
            <header class="kot-dialog-header">
                <h2 id="kot-dialog-title">Kitchen Order Ticket preview</h2>
                <button type="button" class="tool-button" id="close-kot-preview">Close</button>
            </header>
            <div class="kot-ticket" id="kot-ticket"></div>
            <div class="kot-dialog-actions">
                <label class="filter-field" for="kot-roll-width">
                    KOT roll width
                    <select class="filter-input" id="kot-roll-width">
                        <option value="80">80 mm</option>
                        <option value="58">58 mm compact</option>
                    </select>
                </label>
                <button type="button" class="tool-button primary" id="confirm-kot-print">Print KOT</button>
            </div>
        </section>
    </div>

    <script>
        (() => {
            const streamUrl = @json($streamUrl);
            const exportUrl = @json($exportUrl);
            const statusUrlTemplate = @json($statusUrl);
            const paymentVerifyUrlTemplate = @json($paymentVerifyUrl);
            const menuApiUrl = @json($menuApiUrl);
            const menuStockUrlTemplate = @json($menuStockUrlTemplate);
            const statusLabels = @json($statusLabels);
            const invoiceDetails = @json($invoiceDetails);
            const canVerifyPayments = @json($canVerifyPayments);
            const initialFilters = @json($initialFilters);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const panel = document.getElementById('orders-panel');
            const kotModalBackdrop = document.getElementById('kot-modal-backdrop');
            const kotTicket = document.getElementById('kot-ticket');
            const kotPrintCounts = (() => {
                try {
                    const counts = JSON.parse(localStorage.getItem('msp-kot-print-counts') || '{}');
                    return counts && typeof counts === 'object' && !Array.isArray(counts) ? counts : {};
                } catch (error) {
                    console.warn('Unable to read saved KOT print counts.', error);
                    return {};
                }
            })();
            const connection = document.getElementById('connection-state');
            const connectionLabel = document.getElementById('connection-label');
            const feedback = document.getElementById('feedback');
            const soundToggle = document.getElementById('sound-toggle');
            const silenceButton = document.getElementById('silence-alert');
            const tabs = Array.from(document.querySelectorAll('.kitchen-tab'));
            const searchInput = document.getElementById('order-search');
            const statusFilter = document.getElementById('status-filter');
            const sortFilter = document.getElementById('sort-filter');
            const pageSizeFilter = document.getElementById('page-size-filter');
            const resultSummary = document.getElementById('result-summary');
            const pageSummary = document.getElementById('page-summary');
            const previousButton = document.getElementById('previous-page');
            const nextButton = document.getElementById('next-page');
            const exportLink = document.getElementById('export-orders');
            const statusesByTab = {
                new: ['pending', 'pending_payment_verification', 'confirmed'],
                preparing: ['preparing'],
                delivery: ['out_for_delivery'],
                completed: ['delivered', 'completed', 'cancelled'],
                all: Object.keys(statusLabels),
            };
            const filters = {
                tab: initialFilters.tab,
                status: initialFilters.status,
                search: initialFilters.search,
                sort: initialFilters.sort,
                page: Number(initialFilters.page),
                per_page: Number(initialFilters.per_page),
            };

            let currentSnapshot = {
                orders: [],
                counts: {},
                new_order_count: 0,
                new_order_ids: [],
                pagination: { current_page: 1, last_page: 1, per_page: 20, total: 0 },
            };
            let audioContext = null;
            let soundEnabled = false;
            let alertTimer = null;
            let eventSource = null;
            let searchTimer = null;
            let hasReceivedSnapshot = false;
            let wakeLock = null;
            let wakeFallbackTimer = null;
            let activeKotOrderId = null;
            let kotTrigger = null;
            const knownOrderIds = new Set();
            const alertingOrderIds = new Set();

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);
            }

            function setFeedback(message) {
                feedback.textContent = message;
                feedback.dataset.visible = 'true';
            }

            function clearFeedback() {
                feedback.textContent = '';
                feedback.dataset.visible = 'false';
            }

            function formatTime(value) {
                if (!value) {
                    return 'Not recorded';
                }

                const date = new Date(value);
                return Number.isNaN(date.getTime())
                    ? 'Not recorded'
                    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
            }

            function getKotPrintCount(orderId) {
                return Math.max(0, Number(kotPrintCounts[String(orderId)] || 0) || 0);
            }

            function saveKotPrintCount(orderId) {
                const key = String(orderId);
                kotPrintCounts[key] = getKotPrintCount(key) + 1;
                try {
                    localStorage.setItem('msp-kot-print-counts', JSON.stringify(kotPrintCounts));
                } catch (error) {
                    console.warn('Unable to save the KOT reprint count.', error);
                    setFeedback('KOT opened for printing, but this browser could not save its reprint count.');
                }

                const card = Array.from(panel.querySelectorAll('.order-card'))
                    .find((candidate) => candidate.dataset.orderId === key);
                if (card) {
                    const indicator = card.querySelector('[data-kot-print-count]');
                    if (indicator) {
                        indicator.hidden = false;
                        indicator.textContent = `Printed: ${kotPrintCounts[key]}`;
                    }
                    const button = card.querySelector('[data-print-type="kot"]');
                    if (button) {
                        button.textContent = 'Reprint KOT';
                    }
                }
            }

            function firstName(value) {
                const name = String(value || '').trim();
                return name ? name.split(/\s+/)[0] : '';
            }

            function kotStatusFlag(order, printCount) {
                if (['cancelled', 'rejected'].includes(String(order.status || '').toLowerCase())) {
                    return 'CANCELLED';
                }
                if (order.is_add_on || order.is_addon || order.order_kind === 'add_on' || order.type === 'add_on') {
                    return 'ADD-ON';
                }
                return printCount > 0 ? 'REPRINT' : 'NEW';
            }

            function kotOrderType(order) {
                const type = String(order.order_type || order.fulfillment_type || '').toLowerCase().replace(/[\s_-]+/g, '');
                if (['dinein', 'takeaway', 'delivery'].includes(type)) {
                    return type === 'dinein' ? 'DINE-IN' : type.toUpperCase();
                }
                return 'DELIVERY';
            }

            function kotModifierLabels(item) {
                const customizations = item.customizations && typeof item.customizations === 'object'
                    ? item.customizations
                    : {};
                const labels = [];
                const appendName = (value) => {
                    if (!value) {
                        return;
                    }
                    if (typeof value === 'string') {
                        labels.push(value);
                        return;
                    }
                    const name = value.name || value.label || '';
                    const bengali = value.name_bn || '';
                    if (name || bengali) {
                        labels.push(name && bengali ? `${name} / ${bengali}` : name || bengali);
                    }
                };

                appendName(item.variant || item.variant_name || item.portion);
                appendName(customizations.variant);
                (Array.isArray(customizations.add_ons) ? customizations.add_ons : []).forEach(appendName);
                (Array.isArray(item.add_ons) ? item.add_ons : []).forEach(appendName);
                (Array.isArray(customizations.customizations) ? customizations.customizations : []).forEach((choice) => {
                    if (!choice) {
                        return;
                    }
                    const option = choice.option || {};
                    const optionName = option.name || choice.option_name || '';
                    const optionBengali = option.name_bn || choice.option_name_bn || '';
                    const groupName = choice.name || choice.label || '';
                    const selected = optionName && optionBengali
                        ? `${optionName} / ${optionBengali}`
                        : optionName || optionBengali;
                    const label = [groupName, selected].filter(Boolean).join(': ');
                    if (label) {
                        labels.push(label);
                    }
                });
                (Array.isArray(item.modifiers) ? item.modifiers : []).forEach(appendName);

                return [...new Set(labels)];
            }

            function renderKotItem(item) {
                const quantity = Number(item.quantity) || 0;
                const name = item.name || item.name_en || 'Item';
                const bengaliName = item.name_bn || '';
                const variants = kotModifierLabels(item);
                const details = [
                    ...variants.map((label) => `<div class="kot-ticket-detail">${escapeHtml(label)}</div>`),
                    item.special_instructions
                        ? `<div class="kot-ticket-detail"><strong>Item note:</strong> ${escapeHtml(item.special_instructions)}</div>`
                        : '',
                ].filter(Boolean).join('');

                return `
                    <li class="kot-ticket-item">
                        <div class="kot-ticket-item-heading">
                            <span class="kot-ticket-quantity">${escapeHtml(quantity)} ×</span>
                            <span class="kot-ticket-name">${escapeHtml(name)}</span>
                        </div>
                        ${bengaliName ? `<div class="kot-ticket-bengali" lang="bn">${escapeHtml(bengaliName)}</div>` : ''}
                        ${details}
                    </li>
                `;
            }

            function renderKotTicket(order) {
                const items = Array.isArray(order.items) ? order.items : [];
                const printCount = getKotPrintCount(order.id);
                const flag = kotStatusFlag(order, printCount);
                const token = order.token_number || order.sequence_number || order.id;
                const tableOrCounter = order.table_number
                    ? `Table: ${order.table_number}`
                    : order.counter_label || order.counter_name || '';
                const channel = order.channel || order.order_channel || 'ONLINE';
                const stationGroups = new Map();
                items.forEach((item) => {
                    const station = item.station || item.prep_station || '';
                    const course = item.course || item.course_name || '';
                    const groupName = [station, course].filter(Boolean).join(' · ');
                    if (!stationGroups.has(groupName)) {
                        stationGroups.set(groupName, []);
                    }
                    stationGroups.get(groupName).push(item);
                });
                const itemMarkup = Array.from(stationGroups.entries()).map(([groupName, groupItems]) => `
                    ${groupName ? `<li class="kot-ticket-detail"><strong>${escapeHtml(groupName)}</strong></li>` : ''}
                    ${groupItems.map(renderKotItem).join('')}
                `).join('');
                const itemCount = items.reduce((total, item) => total + (Number(item.quantity) || 0), 0);
                const orderNotes = [order.notes, order.allergies]
                    .flatMap((note) => Array.isArray(note) ? note : [note])
                    .map((note) => String(note || '').trim())
                    .filter(Boolean);
                const handoffName = firstName(order.waiter_name || order.staff_name || order.customer_name) || 'Walk-in';
                const type = kotOrderType(order);

                return `
                    <div class="kot-ticket-header">
                        <h3 class="kot-ticket-title">KOT</h3>
                        <div class="kot-ticket-token">${escapeHtml(token)}</div>
                        <span class="kot-ticket-flag" data-flag="${escapeHtml(flag)}">${escapeHtml(flag)}</span>
                    </div>
                    <div class="kot-ticket-meta">
                        <div><strong>Type:</strong> ${escapeHtml(type)}</div>
                        <div><strong>${tableOrCounter ? 'Table / Counter:' : 'Channel:'}</strong> ${escapeHtml(tableOrCounter || channel)}</div>
                        <div><strong>Order ID:</strong> #${escapeHtml(order.id)}</div>
                        <div><strong>Date / Time:</strong> ${escapeHtml(formatTime(order.created_at))}</div>
                    </div>
                    <div class="kot-ticket-handoff"><strong>Handoff:</strong> ${escapeHtml(handoffName)}</div>
                    <ul class="kot-ticket-items">${itemMarkup || '<li class="kot-ticket-item">No item details available.</li>'}</ul>
                    ${orderNotes.length ? `<div class="kot-ticket-note"><strong>ORDER NOTES / ALLERGIES</strong><br>${orderNotes.map(escapeHtml).join('<br>')}</div>` : ''}
                    <div class="kot-ticket-footer">Total Items: ${escapeHtml(itemCount)}</div>
                `;
            }

            function openKotPreview(orderId) {
                const order = currentSnapshot.orders.find((candidate) => String(candidate.id) === String(orderId));
                if (!order) {
                    setFeedback('This order is no longer available. Refresh the order list and try again.');
                    return;
                }
                kotTicket.innerHTML = renderKotTicket(order);
                activeKotOrderId = String(order.id);
                kotModalBackdrop.dataset.rollWidth = document.getElementById('kot-roll-width').value;
                kotModalBackdrop.hidden = false;
                document.getElementById('confirm-kot-print').focus();
            }

            function closeKotPreview() {
                kotModalBackdrop.hidden = true;
                kotTicket.replaceChildren();
                activeKotOrderId = null;
                if (kotTrigger) {
                    kotTrigger.focus();
                    kotTrigger = null;
                }
            }

            function formatMoney(value) {
                return `₹${Number(value || 0).toFixed(2)}`;
            }

            function formatCustomizations(value) {
                if (!value || typeof value !== 'object') {
                    return '';
                }

                const values = [];
                if (value.variant && value.variant.name) {
                    values.push(value.variant.name_bn
                        ? `${value.variant.name} / ${value.variant.name_bn}`
                        : value.variant.name);
                }
                (Array.isArray(value.add_ons) ? value.add_ons : []).forEach((addon) => {
                    if (addon && addon.name) {
                        values.push(addon.name_bn ? `${addon.name} / ${addon.name_bn}` : addon.name);
                    }
                });
                (Array.isArray(value.customizations) ? value.customizations : []).forEach((choice) => {
                    if (!choice) {
                        return;
                    }
                    const selected = choice.option && choice.option.name;
                    const label = choice.name || choice.label;
                    values.push([label, selected].filter(Boolean).join(': '));
                });

                return values.join(' · ');
            }

            function renderItem(item) {
                const customizations = formatCustomizations(item.customizations);
                return `
                    <li class="item-row">
                        <span class="item-name">${escapeHtml(item.name)}</span>
                        ${item.name_bn ? `<span class="item-name-bengali" lang="bn">${escapeHtml(item.name_bn)}</span>` : ''}
                        <span class="item-quantity">× ${escapeHtml(item.quantity)}</span>
                        ${customizations ? `<div class="item-note">${escapeHtml(customizations)}</div>` : ''}
                        ${item.special_instructions ? `<div class="item-note"><strong>Special instructions:</strong> ${escapeHtml(item.special_instructions)}</div>` : ''}
                        <div class="item-price">
                            Unit ${formatMoney(item.price)} · Line ${formatMoney(item.total)}
                            ${item.gst_applicable ? ` · GST ${escapeHtml(item.gst_rate)}%` : ''}
                        </div>
                    </li>
                `;
            }

            function renderStatusOptions(order) {
                return Object.entries(statusLabels).map(([status, label]) => {
                    const isUnsupportedTransition = status === 'pending_payment_verification';
                    const isBlocked = order.payment_mode === 'upi'
                        && order.payment_status !== 'verified'
                        && status !== 'cancelled';
                    const disabled = isUnsupportedTransition || isBlocked;
                    return `<option value="${escapeHtml(status)}" ${order.status === status ? 'selected' : ''} ${disabled ? 'disabled' : ''}>${escapeHtml(label)}</option>`;
                }).join('');
            }

            function renderActions(order) {
                const paymentBlocked = order.payment_mode === 'upi' && order.payment_status !== 'verified';
                const terminal = ['completed', 'delivered', 'cancelled'].includes(order.status);
                const buttons = [];

                if (!terminal && !paymentBlocked) {
                    const nextStatus = {
                        pending: 'preparing',
                        confirmed: 'preparing',
                        preparing: 'out_for_delivery',
                        out_for_delivery: 'delivered',
                    }[order.status];
                    if (nextStatus) {
                        const actionLabels = {
                            preparing: 'Accept & start prep',
                            out_for_delivery: 'Mark out for delivery',
                            delivered: 'Mark delivered',
                        };
                        buttons.push(`<button type="button" class="order-action" data-action-status="${nextStatus}">${actionLabels[nextStatus]}</button>`);
                    }
                }

                if (!terminal) {
                    buttons.push('<button type="button" class="order-action danger" data-action-status="cancelled">Reject order</button>');
                }

                const paymentWarning = paymentBlocked
                    ? '<div class="payment-warning">Verify the UPI payment before starting preparation.</div>'
                    : '';
                const verificationButton = canVerifyPayments && paymentBlocked && order.status !== 'cancelled'
                    ? '<button type="button" class="order-action" data-verify-payment>Verify &amp; confirm payment</button>'
                    : '';
                const kotPrintCount = getKotPrintCount(order.id);
                const statusForm = !paymentBlocked ? `
                    <form class="status-form" data-status-form>
                        <label class="sr-only" for="status-${escapeHtml(order.id)}">Update order status</label>
                        <select class="status-control" id="status-${escapeHtml(order.id)}" name="status">${renderStatusOptions(order)}</select>
                        <button type="submit" class="order-action secondary">Save status</button>
                    </form>
                ` : '';

                return `
                    ${paymentWarning}
                    <div class="order-footer">
                        ${!terminal && !paymentBlocked ? `<input class="prep-time" type="number" min="1" max="180" inputmode="numeric" aria-label="Preparation time in minutes" placeholder="Prep mins" value="${escapeHtml(order.preparation_time || '')}">` : ''}
                        ${buttons.join('')}
                        ${verificationButton}
                        ${statusForm}
                        <button type="button" class="order-action secondary" data-print-type="kot">${kotPrintCount > 0 ? 'Reprint KOT' : 'Print KOT'}</button>
                        <span class="kot-print-count" data-kot-print-count ${kotPrintCount > 0 ? '' : 'hidden'}>Printed: ${kotPrintCount}</span>
                        <button type="button" class="order-action secondary" data-print-type="bill">Print bill</button>
                    </div>
                `;
            }

            function renderPayment(order) {
                const modeLabel = order.payment_mode === 'upi' ? 'UPI' : 'Cash / pay on delivery';
                const paymentStatus = order.payment_mode === 'upi'
                    ? (order.payment_status === 'verified' ? 'Verified' : 'Awaiting verification')
                    : 'Not required';
                const paymentDetails = [
                    `<div><strong>Payment:</strong> ${escapeHtml(modeLabel)} — ${escapeHtml(paymentStatus)}</div>`,
                    order.payment_mode === 'cash_on_delivery'
                        ? `<div class="cash-to-collect">Cash to Collect: ${formatMoney(order.total)}</div>`
                        : '',
                    order.delivery_fee > 0 ? `<div><strong>Delivery fee:</strong> ${formatMoney(order.delivery_fee)}</div>` : '',
                    order.utr ? `<div><strong>Customer UTR:</strong> ${escapeHtml(order.utr)}</div>` : '',
                    order.payment_claimed_at ? `<div><strong>Customer marked paid:</strong> ${escapeHtml(formatTime(order.payment_claimed_at))}</div>` : '',
                    order.payment_verified_at ? `<div><strong>Verified:</strong> ${escapeHtml(formatTime(order.payment_verified_at))}${order.payment_verified_by ? ` by ${escapeHtml(order.payment_verified_by)}` : ''}</div>` : '',
                ].filter(Boolean);

                return `<div class="payment-details">${paymentDetails.join('')}</div>`;
            }

            function renderTaxBreakdown(order) {
                const taxes = Array.isArray(order.gst_breakdown) ? order.gst_breakdown : [];
                if (!taxes.length) {
                    return '';
                }

                return `
                    <table class="order-tax-table">
                        <thead><tr><th>GST included</th><th>Taxable value</th><th>Tax amount</th></tr></thead>
                        <tbody>${taxes.map((tax) => `
                            <tr>
                                <td>${escapeHtml(tax.rate)}%</td>
                                <td>${formatMoney(tax.taxable_amount)}</td>
                                <td>${formatMoney(tax.tax_amount)}</td>
                            </tr>
                        `).join('')}</tbody>
                    </table>
                `;
            }

            function renderOrder(order) {
                const status = order.status_label || statusLabels[order.status] || String(order.status).replaceAll('_', ' ');
                const items = Array.isArray(order.items) ? order.items : [];
                return `
                    <article class="order-card" data-order-id="${escapeHtml(order.id)}">
                        <div class="order-top">
                            <div>
                                <div class="order-number">Order #${escapeHtml(order.id)}</div>
                                <div class="order-time">Placed ${escapeHtml(formatTime(order.created_at))}</div>
                            </div>
                            <span class="status-pill" data-status="${escapeHtml(order.status)}">${escapeHtml(status)}</span>
                        </div>
                        <div class="order-body">
                            <div class="order-meta">
                                <span><strong>${escapeHtml(order.customer_name || 'Customer')}</strong></span>
                                <span class="order-total">${formatMoney(order.total)}</span>
                            </div>
                            <div class="customer-contact">
                                ${order.phone ? `<div><strong>Phone:</strong> <a href="tel:${escapeHtml(order.phone)}">${escapeHtml(order.phone)}</a></div>` : '<div><strong>Phone:</strong> Not provided</div>'}
                                ${order.customer_email ? `<div><strong>Email:</strong> <a href="mailto:${escapeHtml(order.customer_email)}">${escapeHtml(order.customer_email)}</a></div>` : ''}
                            </div>
                            ${renderPayment(order)}
                            <div class="delivery-address"><strong>Delivery / fulfilment address:</strong><br>${escapeHtml(order.delivery_address || 'Not provided')}</div>
                            ${order.notes ? `<div class="order-note"><strong>Customer notes:</strong> ${escapeHtml(order.notes)}</div>` : ''}
                            <ul class="item-list">${items.length ? items.map(renderItem).join('') : '<li class="item-row">No item details available.</li>'}</ul>
                            ${renderTaxBreakdown(order)}
                            ${order.preparation_time ? `<div class="item-note"><strong>Preparation:</strong> ${escapeHtml(order.preparation_time)} minutes</div>` : ''}
                            ${invoiceDetails.footer ? `<div class="item-note invoice-footer-note">${escapeHtml(invoiceDetails.footer)}</div>` : ''}
                            ${renderActions(order)}
                        </div>
                    </article>
                `;
            }

            function statusCount(statuses) {
                return statuses.reduce((count, status) => count + Number(currentSnapshot.counts[status] || 0), 0);
            }

            function updateExportUrl() {
                const url = new URL(exportUrl, window.location.origin);
                Object.entries(filters).forEach(([key, value]) => {
                    if (key !== 'page' && key !== 'per_page' && value !== '') {
                        url.searchParams.set(key, value);
                    }
                });
                exportLink.href = url.toString();
            }

            function render() {
                Object.keys(statusesByTab).forEach((tab) => {
                    const badge = document.querySelector(`[data-count="${tab}"]`);
                    badge.textContent = statusCount(statusesByTab[tab]);
                });

                const visibleOrders = currentSnapshot.orders;
                panel.setAttribute('aria-labelledby', `tab-${filters.tab}`);
                panel.innerHTML = visibleOrders.length
                    ? visibleOrders.map(renderOrder).join('')
                    : `<div class="empty-state">${filters.search || filters.status ? 'No orders match these filters.' : 'No orders in this stage.'}</div>`;

                const pagination = currentSnapshot.pagination;
                resultSummary.textContent = `${pagination.total} matching order${pagination.total === 1 ? '' : 's'}`;
                pageSummary.textContent = `Page ${pagination.current_page} of ${pagination.last_page}`;
                previousButton.disabled = pagination.current_page <= 1;
                nextButton.disabled = pagination.current_page >= pagination.last_page;
                updateExportUrl();
            }

            function playAlertTone() {
                if (!soundEnabled || !audioContext || audioContext.state !== 'running') {
                    return;
                }

                [880, 660].forEach((frequency, index) => {
                    const startAt = audioContext.currentTime + index * 0.28;
                    const oscillator = audioContext.createOscillator();
                    const gain = audioContext.createGain();
                    oscillator.type = 'square';
                    oscillator.frequency.value = frequency;
                    gain.gain.setValueAtTime(0.0001, startAt);
                    gain.gain.exponentialRampToValueAtTime(0.8, startAt + 0.025);
                    gain.gain.exponentialRampToValueAtTime(0.0001, startAt + 0.23);
                    oscillator.connect(gain);
                    gain.connect(audioContext.destination);
                    oscillator.start(startAt);
                    oscillator.stop(startAt + 0.24);
                });
            }

            function syncAlert() {
                const shouldAlert = soundEnabled && alertingOrderIds.size > 0;
                silenceButton.disabled = alertingOrderIds.size === 0;

                if (shouldAlert && !alertTimer) {
                    playAlertTone();
                    alertTimer = window.setInterval(playAlertTone, 1500);
                } else if (!shouldAlert && alertTimer) {
                    window.clearInterval(alertTimer);
                    alertTimer = null;
                }
            }

            function updateSnapshot(snapshot) {
                if (!snapshot || !Array.isArray(snapshot.orders)) {
                    throw new Error('Invalid live order snapshot.');
                }

                currentSnapshot = snapshot;
                if (snapshot.pagination.current_page > snapshot.pagination.last_page) {
                    filters.page = snapshot.pagination.last_page;
                    connectToOrders();
                    return;
                }
                const activeNewIds = new Set((snapshot.new_order_ids || []).map(String));
                activeNewIds.forEach((id) => {
                    if (!hasReceivedSnapshot || !knownOrderIds.has(id)) {
                        alertingOrderIds.add(id);
                    }
                    knownOrderIds.add(id);
                });
                Array.from(alertingOrderIds).forEach((id) => {
                    if (!activeNewIds.has(id)) {
                        alertingOrderIds.delete(id);
                    }
                });

                hasReceivedSnapshot = true;
                connection.dataset.state = 'live';
                connectionLabel.textContent = 'Connected';
                render();
                syncAlert();
            }

            function makeStreamUrl() {
                const url = new URL(streamUrl, window.location.origin);
                Object.entries(filters).forEach(([key, value]) => {
                    if (value !== '') {
                        url.searchParams.set(key, value);
                    }
                });
                return url.toString();
            }

            async function enableWakeLock() {
                const button = document.getElementById('wake-lock-toggle');
                try {
                    if ('wakeLock' in navigator) {
                        wakeLock = await navigator.wakeLock.request('screen');
                        wakeLock.addEventListener('release', () => {
                            button.setAttribute('aria-pressed', 'false');
                            button.textContent = 'Keep screen awake';
                        });
                        button.setAttribute('aria-pressed', 'true');
                        button.textContent = 'Screen kept awake';
                    } else {
                        wakeFallbackTimer = wakeFallbackTimer || window.setInterval(() => {
                            document.documentElement.dataset.wakeFallbackPulse = String(Date.now());
                        }, 25000);
                        button.setAttribute('aria-pressed', 'true');
                        button.textContent = 'Best-effort wake mode';
                        setFeedback('Screen Wake Lock is unavailable; best-effort fallback is active.');
                    }
                } catch (error) {
                    setFeedback(`Screen Wake Lock could not be enabled: ${error.message || error}`);
                }
            }

            async function disableWakeLock() {
                const button = document.getElementById('wake-lock-toggle');
                if (wakeLock) {
                    await wakeLock.release();
                    wakeLock = null;
                }
                if (wakeFallbackTimer) {
                    window.clearInterval(wakeFallbackTimer);
                    wakeFallbackTimer = null;
                }
                button.setAttribute('aria-pressed', 'false');
                button.textContent = 'Keep screen awake';
            }

            async function openStockDrawer() {
                const backdrop = document.getElementById('stock-drawer-backdrop');
                const list = document.getElementById('stock-list');
                if (!backdrop) {
                    return;
                }
                backdrop.hidden = false;
                list.innerHTML = '<div class="empty-state">Loading menu items…</div>';
                try {
                    const response = await fetch(menuApiUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    if (!response.ok) {
                        throw new Error('Menu stock could not be loaded.');
                    }
                    const menus = await response.json();
                    list.innerHTML = menus.length ? menus.map((menu) => `
                        <div class="stock-row" data-menu-id="${escapeHtml(menu.id)}">
                            <span>
                                <strong>${escapeHtml(menu.name_en || menu.name)}</strong>
                                <small>${escapeHtml(menu.category?.name || 'Uncategorised')}</small>
                            </span>
                            <button type="button" class="stock-toggle"
                                data-available="${menu.is_available ? 'true' : 'false'}"
                                data-menu-id="${escapeHtml(menu.id)}">
                                ${menu.is_available ? 'In stock' : 'Out of stock'}
                            </button>
                        </div>
                    `).join('') : '<div class="empty-state">No menu items found.</div>';
                } catch (error) {
                    list.innerHTML = `<div class="empty-state">${escapeHtml(error.message || 'Menu stock could not be loaded.')}</div>`;
                }
            }

            async function toggleMenuStock(button) {
                const menuId = button.dataset.menuId;
                const isAvailable = button.dataset.available !== 'true';
                button.disabled = true;
                try {
                    const response = await postOrderAction(
                        menuStockUrlTemplate.replace('__MENU__', encodeURIComponent(menuId)),
                        { is_available: isAvailable }
                    );
                    button.dataset.available = String(Boolean(response.is_available));
                    button.textContent = response.is_available ? 'In stock' : 'Out of stock';
                } catch (error) {
                    setFeedback(error.message || 'Menu stock could not be updated.');
                } finally {
                    button.disabled = false;
                }
            }

            function connectToOrders() {
                if (eventSource) {
                    eventSource.close();
                }

                eventSource = new EventSource(makeStreamUrl(), { withCredentials: true });
                eventSource.addEventListener('orders.snapshot', (event) => {
                    try {
                        updateSnapshot(JSON.parse(event.data));
                        clearFeedback();
                    } catch (error) {
                        connection.dataset.state = 'error';
                        connectionLabel.textContent = 'Could not read live orders';
                        setFeedback(`Live order data could not be read: ${error.message || error}`);
                    }
                });
                eventSource.onopen = () => {
                    connection.dataset.state = 'live';
                    connectionLabel.textContent = 'Connected';
                };
                eventSource.onerror = () => {
                    connection.dataset.state = 'connecting';
                    connectionLabel.textContent = 'Reconnecting...';
                };
            }

            async function postOrderAction(url, payload) {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'The order action could not be completed.');
                }
                return result;
            }

            async function changeStatus(orderId, status, button) {
                button.disabled = true;
                clearFeedback();
                const card = button.closest('.order-card');
                const prepTime = card.querySelector('.prep-time');
                const order = currentSnapshot.orders.find((item) => String(item.id) === String(orderId));
                const payload = {
                    status,
                    expected_status_version: order ? order.status_version : undefined,
                };
                if (prepTime && prepTime.value) {
                    payload.preparation_time = Number(prepTime.value);
                }
                if (status === 'cancelled') {
                    const reason = window.prompt('Enter the reason for rejecting this order (required):');
                    if (!reason || reason.trim().length < 3) {
                        setFeedback('A rejection reason is required.');
                        button.disabled = false;
                        return;
                    }
                    payload.rejection_reason = reason.trim();
                }

                try {
                    const result = await postOrderAction(
                        statusUrlTemplate.replace('__ORDER__', encodeURIComponent(orderId)),
                        payload
                    );
                    currentSnapshot.orders = currentSnapshot.orders.map((order) => String(order.id) === String(orderId)
                        ? {
                            ...order,
                            status: result.status,
                            status_label: statusLabels[result.status],
                            preparation_time: result.preparation_time,
                            status_version: result.status_version,
                            rejection_reason: result.rejection_reason,
                        }
                        : order);
                    alertingOrderIds.delete(String(orderId));
                    render();
                    syncAlert();
                    connectToOrders();
                } catch (error) {
                    setFeedback(error.message || 'The order status could not be updated. Check the connection and try again.');
                    button.disabled = false;
                }
            }

            async function verifyPayment(orderId, button) {
                button.disabled = true;
                clearFeedback();

                try {
                    await postOrderAction(paymentVerifyUrlTemplate.replace('__ORDER__', encodeURIComponent(orderId)), {});
                    alertingOrderIds.delete(String(orderId));
                    connectToOrders();
                } catch (error) {
                    setFeedback(error.message || 'Payment verification failed. Check the connection and try again.');
                    button.disabled = false;
                }
            }

            function updateFilters(reconnect = true) {
                filters.status = statusFilter.value;
                filters.sort = sortFilter.value;
                filters.per_page = Number(pageSizeFilter.value);
                filters.search = searchInput.value.trim();
                filters.page = 1;
                if (reconnect) {
                    connectToOrders();
                }
                updateExportUrl();
            }

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    filters.tab = tab.dataset.tab;
                    filters.page = 1;
                    statusFilter.value = '';
                    filters.status = '';
                    tabs.forEach((candidate) => {
                        candidate.setAttribute('aria-selected', String(candidate === tab));
                    });
                    connectToOrders();
                });
            });

            statusFilter.addEventListener('change', () => updateFilters());
            sortFilter.addEventListener('change', () => updateFilters());
            pageSizeFilter.addEventListener('change', () => updateFilters());
            searchInput.addEventListener('input', () => {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(() => updateFilters(), 300);
            });

            document.getElementById('reset-filters').addEventListener('click', () => {
                searchInput.value = '';
                statusFilter.value = '';
                sortFilter.value = 'newest';
                pageSizeFilter.value = '20';
                updateFilters();
            });

            previousButton.addEventListener('click', () => {
                filters.page = Math.max(1, currentSnapshot.pagination.current_page - 1);
                connectToOrders();
            });
            nextButton.addEventListener('click', () => {
                filters.page = currentSnapshot.pagination.current_page + 1;
                connectToOrders();
            });

            panel.addEventListener('click', (event) => {
                const printButton = event.target.closest('[data-print-type]');
                if (printButton) {
                    const card = printButton.closest('.order-card');
                    const printType = printButton.dataset.printType;
                    if (printType === 'kot') {
                        kotTrigger = printButton;
                        openKotPreview(card.dataset.orderId);
                        return;
                    }
                    document.querySelectorAll('.order-card').forEach((candidate) => {
                        candidate.dataset.printHidden = String(candidate !== card);
                    });
                    document.body.dataset.printSize = document.getElementById('print-size').value;
                    document.body.dataset.printType = printType;
                    window.print();
                    window.setTimeout(() => {
                        document.querySelectorAll('.order-card').forEach((candidate) => {
                            delete candidate.dataset.printHidden;
                        });
                        delete document.body.dataset.printSize;
                        delete document.body.dataset.printType;
                    }, 1000);
                    return;
                }

                const button = event.target.closest('[data-action-status], [data-verify-payment]');
                if (!button) {
                    return;
                }

                const orderId = button.closest('.order-card').dataset.orderId;
                if (button.hasAttribute('data-verify-payment')) {
                    verifyPayment(orderId, button);
                } else {
                    changeStatus(orderId, button.dataset.actionStatus, button);
                }
            });

            document.getElementById('close-kot-preview').addEventListener('click', closeKotPreview);
            kotModalBackdrop.addEventListener('click', (event) => {
                if (event.target === kotModalBackdrop) {
                    closeKotPreview();
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !kotModalBackdrop.hidden) {
                    closeKotPreview();
                }
            });
            document.getElementById('kot-roll-width').addEventListener('change', (event) => {
                kotModalBackdrop.dataset.rollWidth = event.currentTarget.value;
            });
            document.getElementById('confirm-kot-print').addEventListener('click', () => {
                if (!activeKotOrderId) {
                    return;
                }
                saveKotPrintCount(activeKotOrderId);
                document.body.dataset.printType = 'kot';
                document.body.dataset.kotRoll = document.getElementById('kot-roll-width').value;
                window.print();
                window.setTimeout(() => {
                    delete document.body.dataset.printType;
                    delete document.body.dataset.kotRoll;
                }, 1000);
            });

            panel.addEventListener('submit', (event) => {
                const form = event.target.closest('[data-status-form]');
                if (!form) {
                    return;
                }
                event.preventDefault();
                const card = form.closest('.order-card');
                const button = form.querySelector('[type="submit"]');
                changeStatus(card.dataset.orderId, form.elements.status.value, button);
            });

            document.getElementById('print-orders').addEventListener('click', () => {
                document.body.dataset.printSize = document.getElementById('print-size').value;
                window.print();
                window.setTimeout(() => delete document.body.dataset.printSize, 1000);
            });

            document.getElementById('wake-lock-toggle').addEventListener('click', async (event) => {
                if (event.currentTarget.getAttribute('aria-pressed') === 'true') {
                    await disableWakeLock();
                } else {
                    await enableWakeLock();
                }
            });

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && document.getElementById('wake-lock-toggle').getAttribute('aria-pressed') === 'true' && 'wakeLock' in navigator && !wakeLock) {
                    enableWakeLock();
                }
            });

            const openStockDrawerButton = document.getElementById('open-stock-drawer');
            if (openStockDrawerButton) {
                openStockDrawerButton.addEventListener('click', openStockDrawer);
                document.getElementById('close-stock-drawer').addEventListener('click', () => {
                    document.getElementById('stock-drawer-backdrop').hidden = true;
                });
                document.getElementById('stock-drawer-backdrop').addEventListener('click', (event) => {
                    if (event.target === event.currentTarget) {
                        event.currentTarget.hidden = true;
                    }
                });
                document.getElementById('stock-list').addEventListener('click', (event) => {
                    const button = event.target.closest('.stock-toggle');
                    if (button) {
                        toggleMenuStock(button);
                    }
                });
            }

            soundToggle.addEventListener('click', async () => {
                if (!soundEnabled) {
                    try {
                        audioContext = audioContext || new window.AudioContext();
                        await audioContext.resume();
                        soundEnabled = true;
                        soundToggle.textContent = 'Sound alerts enabled';
                        soundToggle.setAttribute('aria-pressed', 'true');
                        syncAlert();
                    } catch (error) {
                        setFeedback(`Sound could not be enabled: ${error.message || error}`);
                    }
                    return;
                }

                soundEnabled = false;
                soundToggle.textContent = 'Enable sound alerts';
                soundToggle.setAttribute('aria-pressed', 'false');
                syncAlert();
            });

            silenceButton.addEventListener('click', () => {
                alertingOrderIds.clear();
                syncAlert();
            });

            tabs.forEach((tab) => {
                tab.setAttribute('aria-selected', String(tab.dataset.tab === filters.tab));
            });
            searchInput.value = filters.search;
            statusFilter.value = filters.status;
            sortFilter.value = filters.sort;
            pageSizeFilter.value = String(filters.per_page);
            connectToOrders();
        })();
    </script>
</body>

</html>

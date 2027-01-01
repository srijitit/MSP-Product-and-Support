<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code &amp; Sharing | {{ config('brand.name') }}</title>
    @include('admin._brand-head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite('resources/js/qr-code-manager.js')
    <style>
        :root {
            --brand-primary: {{ config('brand.colors.primary') }};
            --brand-secondary: {{ config('brand.colors.secondary') }};
            --brand-soft: {{ config('brand.colors.primary_soft') }};
            --brand-accent: {{ config('brand.colors.accent') }};
            --brand-text: {{ config('brand.colors.text') }};
            --brand-muted: {{ config('brand.colors.text_muted') }};
            --brand-border: {{ config('brand.colors.border') }};
        }

        body {
            min-height: 100vh;
            background: {{ config('brand.colors.background') }};
            color: var(--brand-text);
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .qr-main {
            max-width: 1280px;
            padding: 40px 24px 64px;
        }

        .qr-heading {
            margin-bottom: 24px;
        }

        .qr-heading h1 {
            margin: 0 0 8px;
            color: var(--brand-primary);
            font-size: clamp(1.7rem, 3vw, 2.2rem);
            font-weight: 800;
        }

        .qr-heading p,
        .qr-muted {
            color: var(--brand-muted);
        }

        .qr-card {
            height: 100%;
            padding: 24px;
            border: 1px solid var(--brand-border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(34, 34, 34, 0.06);
        }

        .qr-card h2 {
            margin: 0 0 18px;
            color: var(--brand-text);
            font-size: 1.12rem;
            font-weight: 800;
        }

        .form-label {
            font-weight: 700;
        }

        .form-control:focus {
            border-color: var(--brand-primary);
            box-shadow: 0 0 0 3px rgba(183, 16, 46, 0.15);
        }

        .qr-preview-frame {
            display: grid;
            min-height: 300px;
            place-items: center;
            padding: 20px;
            border: 1px solid var(--brand-border);
            border-radius: 14px;
            background: #fff;
        }

        #qr-preview {
            width: min(100%, 300px);
            height: auto;
            image-rendering: pixelated;
        }

        .qr-actions {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .qr-primary-button {
            border-color: var(--brand-primary);
            background: var(--brand-primary);
            color: white;
            font-weight: 750;
        }

        .qr-primary-button:hover,
        .qr-primary-button:focus {
            border-color: var(--brand-secondary);
            background: var(--brand-secondary);
            color: white;
        }

        .qr-primary-button:focus-visible,
        .qr-export-button:focus-visible {
            outline: 3px solid var(--brand-primary);
            outline-offset: 2px;
        }

        .qr-export-button {
            min-height: 42px;
            border: 1px solid var(--brand-primary);
            border-radius: 9px;
            background: white;
            color: var(--brand-primary);
            font-size: 0.86rem;
            font-weight: 750;
        }

        .qr-export-button:hover:not(:disabled) {
            background: var(--brand-soft);
        }

        .qr-export-button:disabled {
            cursor: not-allowed;
            opacity: 0.48;
        }

        .qr-status {
            min-height: 24px;
            margin: 12px 0 0;
            color: var(--brand-muted);
            font-size: 0.88rem;
            overflow-wrap: anywhere;
        }

        .qr-url-preview {
            display: block;
            max-height: 80px;
            margin-top: 12px;
            overflow: auto;
            color: var(--brand-muted);
            font-size: 0.78rem;
            overflow-wrap: anywhere;
        }

        .qr-badge {
            display: inline-flex;
            align-items: center;
            min-height: 28px;
            padding: 4px 9px;
            border-radius: 999px;
            background: var(--brand-soft);
            color: var(--brand-secondary);
            font-size: 0.76rem;
            font-weight: 800;
        }

        .qr-warning {
            padding: 13px 15px;
            border: 1px solid #f4d28a;
            border-radius: 10px;
            background: #fff9e9;
            color: #624814;
        }

        .qr-asset-list {
            margin-top: 26px;
        }

        .qr-asset-list table {
            min-width: 680px;
        }

        .qr-destination {
            display: block;
            max-width: 430px;
            color: var(--brand-muted);
            font-size: 0.8rem;
            overflow-wrap: anywhere;
        }

        .qr-delete-button {
            border: 0;
            background: transparent;
            color: #a61b32;
            font-weight: 700;
        }

        .qr-delete-button:focus-visible {
            outline: 3px solid var(--brand-primary);
            outline-offset: 2px;
        }

        @media (max-width: 900px) {
            .qr-main {
                padding: 28px 16px 48px;
            }
        }

        @media (max-width: 480px) {
            .qr-card {
                padding: 18px;
            }

            .qr-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    @include('admin._sidebar')

    <main class="admin-main container-fluid qr-main">
        <header class="qr-heading">
            <h1>QR Code &amp; Sharing</h1>
            <p>Create branded, print-ready ordering codes for tables, counters, posters, and takeout bags.</p>
        </header>

        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if(!$customerUrl)
            <div class="qr-warning mb-4" role="status">
                Set <code>CUSTOMER_APP_URL</code> in the backend environment to your public customer ordering URL.
                You can also enter the URL below for this asset. Do not use the admin or localhost URL for printed QR codes.
            </div>
        @endif

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="qr-card" aria-labelledby="qr-config-heading">
                    <h2 id="qr-config-heading">Create an ordering QR code</h2>
                    <form id="qr-asset-form" method="POST" action="{{ route('admin.qr-codes.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="qr-name">Asset name</label>
                            <input
                                id="qr-name"
                                class="form-control"
                                type="text"
                                name="name"
                                maxlength="100"
                                value="{{ old('name', 'Counter stand') }}"
                                placeholder="e.g. Table 1, Counter, Takeout bags"
                                required
                            >
                            @error('name')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="customer-url">Customer ordering page URL</label>
                            <input
                                id="customer-url"
                                class="form-control"
                                type="url"
                                name="customer_url"
                                maxlength="2048"
                                value="{{ old('customer_url', $customerUrl) }}"
                                placeholder="https://your-live-ordering-site.example"
                                autocomplete="url"
                                required
                            >
                            <div class="form-text">Use the live customer PWA URL so printed codes keep working after deployment.</div>
                            @error('customer_url')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="qr-source">Source tag <span class="qr-muted fw-normal">(optional)</span></label>
                                <input
                                    id="qr-source"
                                    class="form-control"
                                    type="text"
                                    name="source"
                                    maxlength="60"
                                    pattern="[A-Za-z0-9][A-Za-z0-9_\-]*"
                                    value="{{ old('source', 'counter') }}"
                                    list="qr-source-presets"
                                    placeholder="counter, table1, takeout"
                                >
                                <datalist id="qr-source-presets">
                                    <option value="counter">
                                    <option value="table1">
                                    <option value="takeout">
                                </datalist>
                                @error('source')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="qr-utm-source">UTM source <span class="qr-muted fw-normal">(optional)</span></label>
                                <input id="qr-utm-source" class="form-control" type="text" name="utm_source" maxlength="100" value="{{ old('utm_source') }}" placeholder="e.g. restaurant_print">
                                @error('utm_source')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="qr-utm-medium">UTM medium <span class="qr-muted fw-normal">(optional)</span></label>
                                <input id="qr-utm-medium" class="form-control" type="text" name="utm_medium" maxlength="100" value="{{ old('utm_medium') }}" placeholder="e.g. table_tent">
                                @error('utm_medium')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="qr-utm-campaign">UTM campaign <span class="qr-muted fw-normal">(optional)</span></label>
                                <input id="qr-utm-campaign" class="form-control" type="text" name="utm_campaign" maxlength="100" value="{{ old('utm_campaign') }}" placeholder="e.g. new_year_menu">
                                @error('utm_campaign')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <span class="qr-badge">Error correction: H (30%)</span>
                            <span class="qr-badge">White quiet zone</span>
                            <span class="qr-badge">PNG: 300 DPI</span>
                            <span class="qr-badge">PDF: A4 tent card + A5 poster</span>
                        </div>

                        <button class="btn qr-primary-button w-100 mt-4 py-2" type="submit">Save QR asset</button>
                    </form>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="qr-card" aria-labelledby="qr-preview-heading">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 id="qr-preview-heading" class="mb-0">Live preview</h2>
                        <span class="qr-badge">MSP logo centered</span>
                    </div>
                    <div class="qr-preview-frame">
                        <canvas id="qr-preview" width="480" height="480" role="img" aria-label="Branded customer ordering QR code preview"></canvas>
                        <span id="qr-logo-error" class="qr-muted d-none">Logo could not be loaded.</span>
                    </div>
                    <div class="qr-actions mt-3">
                        <button class="qr-export-button" type="button" data-export="svg" disabled>Download SVG</button>
                        <button class="qr-export-button" type="button" data-export="png" disabled>Download PNG</button>
                        <button class="qr-export-button" type="button" data-export="pdf" disabled>Download PDF</button>
                    </div>
                    <p id="qr-status" class="qr-status" role="status" aria-live="polite">Enter the live customer URL to generate your QR code.</p>
                    <code id="qr-destination-preview" class="qr-url-preview"></code>
                    <p class="qr-muted small mt-3 mb-0">Print the QR with its full white margin. For best scanning, keep the center logo and surrounding quiet zone unobstructed.</p>
                </section>
            </div>
        </div>

        <section class="qr-card qr-asset-list" aria-labelledby="saved-assets-heading">
            <h2 id="saved-assets-heading">Saved QR assets</h2>
            @if($qrCodeAssets->isEmpty())
                <p class="qr-muted mb-0">Saved codes will appear here. Load an asset to regenerate and download its SVG, PNG, or poster PDF.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Asset</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Saved</th>
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($qrCodeAssets as $qrCodeAsset)
                                <tr>
                                    <td>
                                        <strong>{{ $qrCodeAsset->name }}</strong>
                                        @if($qrCodeAsset->source)
                                            <span class="d-block qr-muted small">src={{ $qrCodeAsset->source }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <code class="qr-destination">{{ $qrCodeAsset->destination_url }}</code>
                                    </td>
                                    <td class="text-nowrap">{{ $qrCodeAsset->created_at->format('M j, Y') }}</td>
                                    <td class="text-nowrap">
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="button"
                                            data-load-asset
                                            data-name="{{ $qrCodeAsset->name }}"
                                            data-customer-url="{{ $qrCodeAsset->customer_url }}"
                                            data-source="{{ $qrCodeAsset->source }}"
                                            data-utm-source="{{ $qrCodeAsset->utm_source }}"
                                            data-utm-medium="{{ $qrCodeAsset->utm_medium }}"
                                            data-utm-campaign="{{ $qrCodeAsset->utm_campaign }}"
                                        >Load</button>
                                        <form class="d-inline" method="POST" action="{{ route('admin.qr-codes.destroy', $qrCodeAsset) }}" onsubmit="return confirm('Delete this saved QR asset?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="qr-delete-button" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>

    <img
        id="qr-brand-logo"
        src="{{ asset(config('brand.assets.logo')) }}"
        alt=""
        hidden
        crossorigin="anonymous"
    >
</body>

</html>

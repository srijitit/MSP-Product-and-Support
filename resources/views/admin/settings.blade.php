<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brand Settings | {{ config('brand.name') }}</title>
    @include('admin._brand-head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: {{ config('brand.colors.primary') }};
            --brand-secondary: {{ config('brand.colors.secondary') }};
            --brand-soft: {{ config('brand.colors.primary_soft') }};
            --brand-accent: {{ config('brand.colors.accent') }};
            --brand-text: {{ config('brand.colors.text') }};
            --brand-muted: {{ config('brand.colors.text_muted') }};
        }

        body {
            min-height: 100vh;
            background: {{ config('brand.colors.background') }};
            color: var(--brand-text);
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .settings-main {
            padding: 48px 28px 72px;
        }

        .settings-shell {
            max-width: 920px;
            margin: 0 auto;
        }

        .settings-card {
            padding: 28px;
            border: 1px solid {{ config('brand.colors.border') }};
            border-radius: 16px;
            background: {{ config('brand.colors.surface') }};
            box-shadow: 0 8px 24px rgba(34, 34, 34, 0.08);
        }

        .settings-card h1 {
            margin: 0 0 8px;
            color: var(--brand-primary);
            font-size: clamp(1.8rem, 3vw, 2.35rem);
        }

        .settings-card p {
            color: var(--brand-muted);
        }

        .form-label {
            color: var(--brand-text);
            font-weight: 700;
        }

        .form-control:focus {
            border-color: var(--brand-primary);
            box-shadow: 0 0 0 3px rgba(183, 16, 46, 0.16);
        }

        .banner-preview {
            width: 100%;
            max-height: 260px;
            border: 1px solid {{ config('brand.colors.border') }};
            border-radius: 12px;
            background: var(--brand-soft);
            object-fit: cover;
        }

        .save-button {
            border: 0;
            border-radius: 10px;
            background: var(--brand-primary);
            color: white;
            font-weight: 800;
            padding: 11px 18px;
        }

        .save-button:hover {
            background: var(--brand-secondary);
            color: white;
        }

        .save-button:focus-visible,
        .form-control:focus-visible {
            outline: 3px solid var(--brand-primary);
            outline-offset: 2px;
        }

        .alert-success {
            border-color: #86efac;
            background: #f0fdf4;
            color: #166534;
        }

        @media (max-width: 900px) {
            .settings-main {
                padding: 28px 16px 48px;
            }
        }
    </style>
</head>

<body>
    @include('admin._sidebar')

    <main class="admin-main settings-main">
        <div class="settings-shell">
            <section class="settings-card">
                <h1>Brand Settings</h1>
                <p>Manage customer contact details, invoice information, and the MSP branding shown across the customer and admin experiences.</p>

                @if(session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4">
                        <label class="form-label" for="tagline">Tagline</label>
                        <input
                            id="tagline"
                            name="tagline"
                            type="text"
                            maxlength="160"
                            value="{{ old('tagline', $brandSettings->tagline) }}"
                            class="form-control"
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="active_announcement_text">Active announcement</label>
                        <textarea
                            id="active_announcement_text"
                            name="active_announcement_text"
                            rows="3"
                            maxlength="500"
                            class="form-control"
                        >{{ old('active_announcement_text', $brandSettings->active_announcement_text) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="support_phone">Support phone (E.164)</label>
                        <input
                            id="support_phone"
                            name="support_phone"
                            type="tel"
                            inputmode="tel"
                            maxlength="13"
                            value="{{ old('support_phone', $brandSettings->support_phone) }}"
                            class="form-control"
                            placeholder="+91XXXXXXXXXX"
                            pattern="\+91[6-9][0-9]{9}"
                            aria-describedby="support-phone-help"
                        >
                        <small class="text-muted" id="support-phone-help">Use +91 followed by a valid 10-digit Indian mobile number.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="display_phone">Display phone</label>
                        <input
                            id="display_phone"
                            name="display_phone"
                            type="tel"
                            inputmode="tel"
                            maxlength="24"
                            value="{{ old('display_phone', $brandSettings->display_phone) }}"
                            class="form-control"
                            placeholder="+91 XXXXX XXXXX"
                            aria-describedby="display-phone-help"
                        >
                        <small class="text-muted" id="display-phone-help">Shown to customers; must represent the same number as the support phone.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="support_email">Official support email</label>
                        <input
                            id="support_email"
                            name="support_email"
                            type="email"
                            inputmode="email"
                            maxlength="254"
                            value="{{ old('support_email', $brandSettings->support_email) }}"
                            class="form-control"
                            autocomplete="email"
                            aria-describedby="support-email-help"
                        >
                        <small class="text-muted" id="support-email-help">Leave blank to hide the official email from customer contact links and invoices.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="business_gstin">Business GSTIN</label>
                        <input
                            id="business_gstin"
                            name="business_gstin"
                            type="text"
                            maxlength="15"
                            value="{{ old('business_gstin', $brandSettings->business_gstin) }}"
                            class="form-control"
                            autocomplete="off"
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="invoice_footer_note">Invoice footer note</label>
                        <textarea
                            id="invoice_footer_note"
                            name="invoice_footer_note"
                            rows="3"
                            maxlength="500"
                            class="form-control"
                        >{{ old('invoice_footer_note', $brandSettings->invoice_footer_note) }}</textarea>
                    </div>

                    <h2 class="h5 mt-5 mb-3">WhatsApp ordering and support</h2>
                    <div class="mb-4">
                        <label class="form-label" for="whatsapp_number">WhatsApp number (E.164)</label>
                        <input
                            id="whatsapp_number"
                            name="whatsapp_number"
                            type="tel"
                            inputmode="tel"
                            maxlength="16"
                            value="{{ old('whatsapp_number', $brandSettings->whatsapp_number) }}"
                            class="form-control"
                            placeholder="+919876543210"
                            pattern="\+[1-9][0-9]{7,14}"
                            aria-describedby="whatsapp-number-help"
                        >
                        <small class="text-muted" id="whatsapp-number-help">Use the international number with a leading +. Leave blank to hide WhatsApp actions.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="whatsapp_support_greeting">WhatsApp support greeting</label>
                        <textarea
                            id="whatsapp_support_greeting"
                            name="whatsapp_support_greeting"
                            rows="3"
                            maxlength="500"
                            class="form-control"
                            placeholder="{{ \App\Models\StoreSetting::WHATSAPP_SUPPORT_GREETING_DEFAULT }}"
                        >{{ old('whatsapp_support_greeting', $brandSettings->whatsapp_support_greeting) }}</textarea>
                        <small class="text-muted">Supports the {brand} placeholder. Bengali text is supported.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="whatsapp_order_greeting">WhatsApp order greeting</label>
                        <textarea
                            id="whatsapp_order_greeting"
                            name="whatsapp_order_greeting"
                            rows="3"
                            maxlength="500"
                            class="form-control"
                            placeholder="{{ \App\Models\StoreSetting::WHATSAPP_ORDER_GREETING_DEFAULT }}"
                        >{{ old('whatsapp_order_greeting', $brandSettings->whatsapp_order_greeting) }}</textarea>
                        <small class="text-muted">Supports {brand} and {order_id}; order ID, items, total, and payment mode are appended automatically.</small>
                    </div>

                    <h2 class="h5 mt-5 mb-3">Cash on Delivery</h2>
                    <p class="text-muted">Allow customers to pay cash when their order arrives, up to the configured grand-total limit.</p>
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="cod_enabled" value="0">
                        <input
                            id="cod_enabled"
                            name="cod_enabled"
                            type="checkbox"
                            value="1"
                            class="form-check-input"
                            role="switch"
                            {{ old('cod_enabled', $brandSettings->cod_enabled ?? true) ? 'checked' : '' }}
                        >
                        <label class="form-check-label fw-bold" for="cod_enabled">Enable Cash on Delivery at customer checkout</label>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="cod_max_order_amount">Maximum COD order amount (₹)</label>
                        <input
                            id="cod_max_order_amount"
                            name="cod_max_order_amount"
                            type="number"
                            min="0.01"
                            max="99999999.99"
                            step="0.01"
                            inputmode="decimal"
                            required
                            value="{{ old('cod_max_order_amount', $brandSettings->cod_max_order_amount ?? '1000.00') }}"
                            class="form-control"
                            aria-describedby="cod-max-help"
                        >
                        <small class="text-muted" id="cod-max-help">COD is available when the full order total, including delivery, does not exceed this amount.</small>
                    </div>

                    <h2 class="h5 mt-5 mb-3">Direct UPI payments</h2>
                    <p class="text-muted">Enter the merchant VPA printed on the payment QR. UPI is off until enabled; orders remain pending until an administrator checks and verifies the received transaction.</p>
                    <div class="mb-4">
                        <label class="form-label" for="merchant_upi_id">Merchant UPI ID (VPA)</label>
                        <input
                            id="merchant_upi_id"
                            name="merchant_upi_id"
                            type="text"
                            maxlength="100"
                            value="{{ old('merchant_upi_id', $brandSettings->merchant_upi_id) }}"
                            class="form-control"
                            placeholder="merchant@bank"
                            pattern="[A-Za-z0-9][A-Za-z0-9._-]{1,63}@[A-Za-z][A-Za-z0-9.-]{1,63}"
                            autocomplete="off"
                            aria-describedby="merchant-upi-help"
                        >
                        <small class="text-muted" id="merchant-upi-help">Use the merchant VPA that receives UPI funds. It is included in each order's payment URI.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="merchant_payee_name">UPI payee name</label>
                        <input
                            id="merchant_payee_name"
                            name="merchant_payee_name"
                            type="text"
                            maxlength="100"
                            value="{{ old('merchant_payee_name', $brandSettings->merchant_payee_name) }}"
                            class="form-control"
                            autocomplete="organization"
                        >
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input type="hidden" name="upi_enabled" value="0">
                        <input
                            id="upi_enabled"
                            name="upi_enabled"
                            type="checkbox"
                            value="1"
                            class="form-check-input"
                            role="switch"
                            {{ old('upi_enabled', $brandSettings->upi_enabled) ? 'checked' : '' }}
                        >
                        <label class="form-check-label fw-bold" for="upi_enabled">Enable UPI at customer checkout</label>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="banner_image_url">Banner image URL</label>
                        <input
                            id="banner_image_url"
                            name="banner_image_url"
                            type="text"
                            maxlength="2048"
                            value="{{ old('banner_image_url', $brandSettings->banner_image_url) }}"
                            class="form-control"
                            placeholder="https://example.com/banner.webp"
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="banner_image">Upload optimized banner</label>
                        <input
                            id="banner_image"
                            name="banner_image"
                            type="file"
                            accept="image/webp,image/svg+xml"
                            class="form-control"
                        >
                        <small class="text-muted">WebP or SVG, maximum 2 MB.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="banner-preview">Banner preview</label>
                        <img
                            id="banner-preview"
                            src="{{ asset($brandSettings->banner_image_url ?: config('brand.assets.banner')) }}"
                            alt="Current MSP banner preview"
                            class="banner-preview"
                            onerror="this.onerror=null;this.src='{{ asset(config('brand.assets.banner')) }}';"
                        >
                    </div>

                    <button type="submit" class="save-button">Save brand settings</button>
                </form>
            </section>
        </div>
    </main>

    <script>
        const fallbackBanner = @json(asset(config('brand.assets.banner')));
        const preview = document.getElementById('banner-preview');
        const urlInput = document.getElementById('banner_image_url');
        const fileInput = document.getElementById('banner_image');
        let uploadedPreviewUrl = null;

        const showPreview = (url) => {
            preview.onerror = () => {
                preview.onerror = null;
                preview.src = fallbackBanner;
            };
            preview.src = url || fallbackBanner;
        };

        urlInput.addEventListener('input', () => {
            if (!uploadedPreviewUrl) {
                showPreview(urlInput.value.trim());
            }
        });

        fileInput.addEventListener('change', () => {
            if (uploadedPreviewUrl) {
                URL.revokeObjectURL(uploadedPreviewUrl);
            }

            const file = fileInput.files && fileInput.files[0];
            uploadedPreviewUrl = file ? URL.createObjectURL(file) : null;
            showPreview(uploadedPreviewUrl);
        });
    </script>
</body>

</html>

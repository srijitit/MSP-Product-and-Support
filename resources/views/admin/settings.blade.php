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
                <p>Update the MSP tagline, banner, and active announcement shown across the customer and admin experiences.</p>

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

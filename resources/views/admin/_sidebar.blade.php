<style>
    body {
        display: flex;
    }

    .admin-sidebar {
        position: sticky;
        top: 0;
        width: 282px;
        height: 100vh;
        flex: 0 0 282px;
        padding: 28px 22px;
        overflow-y: auto;
        background: var(--bg-sidebar);
        color: var(--theme-sidebar-text);
    }

    .admin-sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        color: inherit;
        text-decoration: none;
    }

    .admin-sidebar-logo {
        width: 52px;
        height: 52px;
        border: 1px solid rgba(255, 255, 255, 0.45);
        border-radius: 14px;
        background: white;
        object-fit: contain;
    }

    .admin-sidebar-name {
        display: block;
        font-size: 0.92rem;
        font-weight: 800;
        line-height: 1.25;
    }

    .admin-sidebar-tagline {
        display: block;
        margin-top: 4px;
        color: var(--theme-sidebar-text);
        font-size: 0.73rem;
        line-height: 1.35;
    }

    .admin-sidebar-announcement {
        margin: 22px 0;
        padding: 12px;
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.12);
        font-size: 0.82rem;
        line-height: 1.45;
    }

    .admin-sidebar-nav {
        display: grid;
        gap: 8px;
        margin-top: 28px;
    }

    .admin-sidebar-link {
        padding: 11px 12px;
        border-radius: 9px;
        color: var(--theme-sidebar-text);
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
    }

    .admin-sidebar-link:hover,
    .admin-sidebar-link:focus-visible {
        background: var(--theme-sidebar-hover);
        color: var(--theme-sidebar-text);
    }

    .admin-sidebar-link:focus-visible {
        outline: 3px solid var(--theme-sidebar-text);
        outline-offset: 2px;
    }

    .admin-sidebar-logout {
        width: 100%;
        margin-top: 22px;
        padding: 10px 12px;
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 9px;
        background: transparent;
        color: var(--theme-sidebar-text);
        font-weight: 700;
    }

    .admin-main {
        min-width: 0;
        flex: 1;
    }

    @media (max-width: 900px) {
        body {
            display: block;
        }

        .admin-sidebar {
            position: static;
            width: 100%;
            height: auto;
            padding: 18px;
        }

        .admin-sidebar-nav {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            margin-top: 18px;
        }

        .admin-sidebar-announcement {
            margin: 16px 0 0;
        }
    }
</style>

<aside class="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-sidebar-brand" href="{{ route('admin.dashboard') }}">
        <img
            src="{{ asset(config('brand.assets.logo')) }}"
            srcset="{{ asset('/images/msp-logo-480.webp') }} 480w, {{ asset('/images/msp-logo-960.webp') }} 960w"
            sizes="52px"
            alt="{{ config('brand.name') }} logo"
            class="admin-sidebar-logo"
            onerror="this.onerror=null;this.src='{{ asset(config('brand.assets.logo')) }}';this.removeAttribute('srcset');"
        >
        <span>
            <span class="admin-sidebar-name">{{ config('brand.name') }} Admin</span>
            <span class="admin-sidebar-tagline">{{ $brandSettings->tagline ?: config('brand.tagline') }}</span>
        </span>
    </a>

    @if($brandSettings->active_announcement_text)
        <div class="admin-sidebar-announcement" role="status">
            {{ $brandSettings->active_announcement_text }}
        </div>
    @endif

    <nav class="admin-sidebar-nav">
        @if(session('admin_role') === 'owner')
            <a class="admin-sidebar-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
        @endif
        <a class="admin-sidebar-link" href="{{ route('admin.kitchen') }}">Kitchen &amp; Counter</a>
        @if(session('admin_role') === 'owner')
            <a class="admin-sidebar-link" href="{{ route('admin.categories') }}">Categories</a>
            <a class="admin-sidebar-link" href="{{ route('admin.menu') }}">Menu</a>
            <a class="admin-sidebar-link" href="{{ route('admin.qr-codes') }}">QR Code &amp; Sharing</a>
            <a class="admin-sidebar-link" href="{{ route('admin.settings') }}">Brand Settings</a>
        @endif
    </nav>

    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="admin-sidebar-logout">Logout</button>
    </form>
</aside>

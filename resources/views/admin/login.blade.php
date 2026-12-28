<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | {{ config('brand.name') }}</title>
    @include('admin._brand-head')

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, {{ config('brand.colors.background') }}, {{ config('brand.colors.primary_soft') }});
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.12);
        }

        .restaurant-icon {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: block;
            background: white;
        }

        .login-title {
            font-weight: 700;
            color: #1f2937;
        }

        .login-subtitle {
            color: {{ config('brand.colors.text_muted') }};
            font-size: 14px;
        }

        .login-announcement {
            margin-bottom: 20px;
            padding: 12px;
            border: 1px solid {{ config('brand.colors.border') }};
            border-radius: 10px;
            background: {{ config('brand.colors.primary_soft') }};
            color: {{ config('brand.colors.text') }};
            font-size: 14px;
            text-align: center;
        }

        .form-control {
            height: 48px;
            border-radius: 10px;
        }

        .form-control:focus {
            border-color: {{ config('brand.colors.primary') }};
            box-shadow: 0 0 0 0.2rem rgba(183, 16, 46, 0.15);
        }

        .login-btn {
            height: 48px;
            border: none;
            border-radius: 10px;
            background: {{ config('brand.colors.primary') }};
            color: white;
            font-weight: 600;
            width: 100%;
        }

        .login-btn:hover {
            background: {{ config('brand.colors.secondary') }};
        }

        .login-btn:focus-visible {
            outline: 3px solid {{ config('brand.colors.primary') }};
            outline-offset: 3px;
        }

        .error-message {
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 8px;
            padding: 10px;
            font-size: 14px;
        }

        .footer-text {
            font-size: 13px;
            color: #9ca3af;
            text-align: center;
            margin-top: 25px;
        }
    </style>
</head>

<body>

    <div class="login-card">

        <!-- Brand logo -->
        <img
            src="{{ asset(config('brand.assets.logo')) }}"
            srcset="{{ asset('/images/msp-logo-480.webp') }} 480w, {{ asset('/images/msp-logo-960.webp') }} 960w"
            sizes="70px"
            alt="{{ config('brand.name') }}"
            class="restaurant-icon"
            onerror="this.onerror=null;this.src='{{ asset(config('brand.assets.logo')) }}';this.removeAttribute('srcset');"
        >

        <!-- Heading -->
        <div class="text-center mb-4">
            <h2 class="login-title">{{ config('brand.name') }}</h2>
            <p class="login-subtitle">
                {{ $brandSettings->tagline ?: config('brand.tagline') }}
            </p>
        </div>

        @if($brandSettings->active_announcement_text)
            <div class="login-announcement" role="status">
                {{ $brandSettings->active_announcement_text }}
            </div>
        @endif

        <!-- Error Message -->
        @if(session('error'))
            <div class="error-message mb-3">
                {{ session('error') }}
            </div>
        @endif

        <!-- Login Form -->
        <form method="POST" action="{{ route('admin.login.submit') }}">

            @csrf

            <!-- Email -->
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email"
                    required
                >
            </div>

            <!-- Password -->
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <!-- Login Button -->
            <button type="submit" class="login-btn">
                Login
            </button>

        </form>

        <div class="footer-text">
            {{ config('brand.name') }} Management System
        </div>

    </div>

</body>

</html>


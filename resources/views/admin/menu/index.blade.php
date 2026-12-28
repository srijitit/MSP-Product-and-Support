<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Menu | {{ config('brand.name') }}</title>
    @include('admin._brand-head')

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        :root {
            color-scheme: light;
            --brand-orange: #f97316;
            --brand-orange-dark: #ea580c;
            --ink: #172033;
            --muted: #667085;
            --line: #e8edf3;
            --page: #f6f8fb;
        }

        body {
            min-height: 100vh;
            background: var(--page);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .admin-navbar {
            min-height: 72px;
            background: var(--brand-orange);
            box-shadow: 0 3px 14px rgba(124, 45, 18, 0.14);
        }

        .navbar-brand {
            color: white !important;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .page-container {
            max-width: 1160px;
            padding: 44px 20px 64px;
        }

        .page-heading {
            margin-bottom: 26px;
        }

        .page-title {
            margin: 0 0 8px;
            color: var(--ink);
            font-size: clamp(1.75rem, 3vw, 2.2rem);
            font-weight: 750;
            letter-spacing: -0.04em;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
        }

        .back-btn {
            border-radius: 9px;
            font-weight: 600;
            padding: 9px 13px;
        }

        .add-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 9px 15px;
            border: 1px solid var(--brand-orange);
            border-radius: 9px;
            background: var(--brand-orange);
            color: white;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .add-btn:hover {
            transform: translateY(-1px);
            border-color: var(--brand-orange-dark);
            background: var(--brand-orange-dark);
            color: white;
        }

        .menu-card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(16, 24, 40, 0.045);
        }

        .menu-card-body {
            padding: 10px 22px 18px;
        }

        .menu-table {
            margin-bottom: 0;
            border-color: var(--line);
            vertical-align: middle;
        }

        .menu-table thead th {
            padding: 14px;
            border-bottom: 1px solid #fed7aa;
            background: #fff7ed;
            color: #344054;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.055em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .menu-table td {
            padding: 14px;
            color: #475467;
        }

        .menu-row {
            transition: background-color 140ms ease;
        }

        .menu-row:hover {
            background: #fffaf5;
        }

        .food-image,
        .no-image {
            width: 96px;
            height: 76px;
            border-radius: 11px;
        }

        .food-image {
            border: 1px solid var(--line);
            object-fit: cover;
        }

        .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #64748b;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .food-name {
            color: var(--ink);
            font-size: 0.95rem;
            font-weight: 700;
        }

        .food-name-bn {
            display: block;
            margin-top: 3px;
            color: #667085;
            font-size: 0.82rem;
        }

        .dietary-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 800;
        }

        .dietary-veg {
            background: #ecfdf3;
            color: #166534;
        }

        .dietary-non-veg {
            background: #fef2f2;
            color: #b91c1c;
        }

        .category-badge {
            display: inline-block;
            padding: 6px 10px;
            border: 1px solid #ffedd5;
            border-radius: 999px;
            background: #fff7ed;
            color: #c2410c;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .price {
            color: var(--ink);
            font-weight: 750;
            white-space: nowrap;
        }

        .available,
        .unavailable,
        .visible,
        .hidden-status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .available,
        .visible {
            background: #ecfdf3;
            color: #166534;
        }

        .unavailable {
            background: #fef2f2;
            color: #b91c1c;
        }

        .hidden-status {
            background: #f1f5f9;
            color: #475467;
        }

        .action-btn {
            border-radius: 8px;
            padding: 6px 11px;
            font-weight: 600;
            transition: background-color 160ms ease, color 160ms ease;
        }

        .edit-btn {
            border-color: #fdba74;
            color: #c2410c;
        }

        .edit-btn:hover {
            border-color: var(--brand-orange);
            background: var(--brand-orange);
            color: #fff;
        }

        @media (max-width: 767.98px) {
            .page-container {
                padding: 34px 16px 48px;
            }

            .menu-card-body {
                padding: 8px 12px 14px;
            }
        }
    </style>

</head>


<body>


<!-- Navbar -->

<nav class="navbar admin-navbar">

    <div class="container">

        <a
            class="navbar-brand"
            href="{{ route('admin.dashboard') }}"
        >
            {{ config('brand.name') }} Admin
        </a>

    </div>

</nav>


<!-- Main Content -->

<main class="container page-container">


    <!-- Heading -->

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 page-heading">

        <div>

            <h1 class="page-title">
                Menu Items
            </h1>

            <p class="text-muted mb-0">
                Manage your restaurant menu.
            </p>

        </div>


        <div class="d-flex flex-wrap gap-2">
            <a
                href="{{ route('admin.dashboard') }}"
                class="btn btn-outline-dark back-btn"
            >
                Back to Dashboard
            </a>

            <a
                href="{{ route('admin.menu.create') }}"
                class="btn add-btn"
            >
                + Add Menu Item
            </a>
        </div>
    </div>


    <!-- Menu Card -->

    <div class="card menu-card">

        <div class="card-body menu-card-body">

            <div class="table-responsive">

                <table class="table table-hover menu-table">


                    <!-- Table Header -->

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Image</th>

                            <th>Name</th>

                            <th>Dietary</th>

                            <th>Category</th>

                            <th>Price</th>

                            <th>GST</th>

                            <th>Serving</th>

                            <th>Availability</th>

                            <th>Visibility</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <!-- Table Body -->

                    <tbody>


                        @forelse($menus as $menu)


                            <tr class="menu-row">


                                <!-- Number -->

                                <td>

                                    {{ $loop->iteration }}

                                </td>


                                <!-- Image -->

                                <td>

                                    @if($menu->image)

                                        <img
                                            src="{{ asset('uploads/menu/' . $menu->image) }}"
                                            alt="{{ $menu->name }}"
                                            class="food-image"
                                        >

                                    @else

                                        <div class="no-image">
                                            No Image
                                        </div>

                                    @endif

                                </td>


                                <!-- Name -->

                                <td>

                                    <span class="food-name">

                                        {{ $menu->name_en ?: $menu->name }}

                                    </span>

                                    <span class="food-name-bn">
                                        {{ $menu->name_bn ?: $menu->name }}
                                    </span>

                                </td>

                                <td>
                                    <span class="dietary-badge {{ $menu->dietary_type === 'veg' ? 'dietary-veg' : 'dietary-non-veg' }}">
                                        {{ $menu->dietary_type === 'veg' ? 'Veg' : 'Non-Veg' }}
                                    </span>
                                </td>


                                <!-- Category -->

                                <td>

                                    <span class="category-badge">

                                        {{ $menu->category->name }}

                                    </span>

                                </td>

                                <!-- Price -->

                                <td>

                                    <span class="price">

                                        ₹{{ number_format($menu->price, 2) }}

                                    </span>

                                </td>

                                <td>
                                    {{ $menu->gst_applicable ? 'Yes' : 'No' }}
                                </td>

                                <td>
                                    {{ str_replace('_', ' ', ucfirst($menu->serving_size)) }}
                                    @if($menu->serving_capacity)
                                        ({{ $menu->serving_capacity }} persons)
                                    @endif
                                </td>


                                <!-- Availability -->

                                <td>

                                    @if($menu->is_available)

                                        <span class="available">
                                            ● Available
                                        </span>

                                    @else

                                        <span class="unavailable">
                                            ● Out of Stock
                                        </span>

                                    @endif

                                </td>


                                <!-- Visibility -->

                                <td>

                                    @if($menu->is_visible)

                                        <span class="visible">
                                            Visible
                                        </span>

                                    @else

                                        <span class="hidden-status">
                                            Hidden
                                        </span>

                                    @endif

                                </td>


                                <!-- Actions -->

                                <td>

                                    <div class="d-flex gap-2">

                                        <a
                                            href="{{ route('admin.menu.edit', $menu->id) }}"
                                            class="btn btn-sm btn-outline-primary action-btn edit-btn"
                                        >
                                            Edit
                                        </a>


                                        {{--
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger action-btn delete-btn"
                                        >
                                            Delete
                                        </button>
                                        --}}

                                    </div>

                                </td>


                            </tr>


                        @empty


                            <tr>

                                <td
                                    colspan="11"
                                    class="text-center py-5 text-muted"
                                >

                                    No menu items found.

                                </td>

                            </tr>


                        @endforelse


                    </tbody>

                </table>

            </div>

        </div>

    </div>


</main>


</body>

</html>
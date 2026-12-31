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

        .credits-link {
            color: #9a3412;
            font-size: 0.9rem;
            font-weight: 600;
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
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 800;
        }

        .dietary-mark {
            position: relative;
            display: inline-block;
            flex: 0 0 auto;
        }

        .dietary-mark-veg {
            width: 14px;
            height: 14px;
            border: 2px solid #166534;
            border-radius: 2px;
            background: white;
        }

        .dietary-mark-veg::after {
            position: absolute;
            top: 3px;
            left: 3px;
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #166534;
            content: "";
        }

        .dietary-mark-both {
            width: 14px;
            height: 14px;
            border: 1px solid #475569;
            border-radius: 2px;
        }

        .dietary-mark-both::before,
        .dietary-mark-both::after {
            position: absolute;
            top: 4px;
            width: 3px;
            height: 3px;
            border-radius: 50%;
            background: #475569;
            content: "";
        }

        .dietary-mark-both::before {
            left: 2px;
        }

        .dietary-mark-both::after {
            right: 2px;
        }

        .dietary-mark-non-veg {
            width: 0;
            height: 0;
            border-right: 8px solid transparent;
            border-bottom: 14px solid #b91c1c;
            border-left: 8px solid transparent;
        }

        .dietary-mark-non-veg::before {
            position: absolute;
            top: 4px;
            left: -5px;
            width: 0;
            height: 0;
            border-right: 5px solid transparent;
            border-bottom: 9px solid white;
            border-left: 5px solid transparent;
            content: "";
        }

        .dietary-mark-non-veg::after {
            position: absolute;
            top: 7px;
            left: -1.5px;
            width: 3px;
            height: 3px;
            border-radius: 50%;
            background: #b91c1c;
            content: "";
        }

        .dietary-veg {
            background: #ecfdf3;
            color: #166534;
        }

        .dietary-non-veg {
            background: #fef2f2;
            color: #b91c1c;
        }

        .dietary-both {
            background: #f1f5f9;
            color: #475569;
        }

        .archived-status {
            display: inline-block;
            margin-top: 5px;
            padding: 5px 8px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 700;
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
            background: #f1f5f9;
            color: #64748b;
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
            <a class="credits-link" href="{{ asset('image-credits.html') }}">Menu photo credits</a>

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

    <div
        class="alert {{ $activeItemCount >= $activeItemCapLimit ? 'alert-danger' : ($activeItemCapLimit - $activeItemCount <= 10 ? 'alert-warning' : 'alert-info') }}"
        role="status"
    >
        <strong>Active catalog: {{ $activeItemCount }} / {{ $activeItemCapLimit }}</strong>
        <span class="ms-2">
            {{ max(0, $activeItemCapLimit - $activeItemCount) }} active item slots remaining.
        </span>
        @if($activeItemCount >= $activeItemCapLimit)
            <span class="d-block mt-1">The active-item limit is reached. Deactivate an item before adding or restoring another.</span>
        @elseif($activeItemCapLimit - $activeItemCount <= 10)
            <span class="d-block mt-1">Warning: the catalog is near its active-item limit.</span>
        @endif
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a
            href="{{ route('admin.menu') }}"
            class="btn {{ $showArchived ? 'btn-outline-secondary' : 'btn-secondary' }}"
        >Active Menu</a>
        <a
            href="{{ route('admin.menu', ['archived' => 1]) }}"
            class="btn {{ $showArchived ? 'btn-secondary' : 'btn-outline-secondary' }}"
        >Archived</a>
    </div>

    <form method="GET" action="{{ route('admin.menu') }}" class="row g-2 mb-3">
        @if($showArchived)
            <input type="hidden" name="archived" value="1">
        @endif
        <div class="col-sm-6 col-lg-3">
            <select name="category_id" class="form-select" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <select name="dietary_type" class="form-select" aria-label="Filter by dietary tag">
                <option value="">All dietary tags</option>
                <option value="veg" @selected(request('dietary_type') === 'veg')>Veg</option>
                <option value="non_veg" @selected(request('dietary_type') === 'non_veg')>Non-Veg</option>
                <option value="both" @selected(request('dietary_type') === 'both')>Both options</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <select name="is_available" class="form-select" aria-label="Filter by stock status">
                <option value="">All stock states</option>
                <option value="1" @selected(request('is_available') === '1')>In Stock</option>
                <option value="0" @selected(request('is_available') === '0')>Out of Stock</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-dark">Filter</button>
            <a
                href="{{ route('admin.menu', $showArchived ? ['archived' => 1] : []) }}"
                class="btn btn-light"
            >Clear</a>
        </div>
    </form>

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


                            <tr class="menu-row {{ $menu->archived_at ? 'table-secondary' : '' }}">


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
                                    <span class="dietary-badge {{ $menu->dietary_type === 'veg' ? 'dietary-veg' : ($menu->dietary_type === 'non_veg' ? 'dietary-non-veg' : 'dietary-both') }}">
                                        <span
                                            class="dietary-mark {{ $menu->dietary_type === 'veg' ? 'dietary-mark-veg' : ($menu->dietary_type === 'non_veg' ? 'dietary-mark-non-veg' : 'dietary-mark-both') }}"
                                            role="img"
                                            aria-label="{{ $menu->dietary_type === 'veg' ? 'Vegetarian' : ($menu->dietary_type === 'non_veg' ? 'Non-vegetarian' : 'Vegetarian or non-vegetarian options') }}"
                                        ></span>
                                        {{ $menu->dietary_type === 'veg' ? 'Veg' : ($menu->dietary_type === 'non_veg' ? 'Non-Veg' : 'Both') }}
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
                                            ● Sold Out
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
                                    @if($menu->archived_at)
                                        <span class="archived-status">Archived</span>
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

                                        @if($menu->archived_at)
                                            <form method="POST" action="{{ route('admin.menu.restore', $menu) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success action-btn">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.menu.availability', $menu) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary action-btn">
                                                    {{ $menu->is_available ? 'Out of Stock' : 'In Stock' }}
                                                </button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.menu.archive', $menu) }}"
                                                onsubmit="return confirm('Archive this menu item?')"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger action-btn">
                                                    Archive
                                                </button>
                                            </form>
                                        @endif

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

            {{ $menus->links() }}

        </div>

    </div>


</main>


</body>

</html>
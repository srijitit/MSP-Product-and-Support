<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories | {{ config('brand.name') }}</title>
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
            margin-bottom: 24px;
        }

        .page-heading h1 {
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

        .content-card {
            overflow: hidden;
            padding: 8px 22px 18px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(16, 24, 40, 0.045);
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

        .category-table {
            margin: 0;
            border-color: var(--line);
        }

        .category-table thead th {
            padding: 14px 16px;
            border-bottom: 1px solid #fed7aa;
            background: #fff7ed;
            color: #344054;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.055em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .category-table tbody td {
            padding: 15px 16px;
            color: #475467;
        }

        .category-table tbody tr {
            transition: background-color 140ms ease;
        }

        .category-table tbody tr:hover {
            background: #fffaf5;
        }

        .category-name {
            color: var(--ink);
            font-weight: 700;
        }

        .status-active,
        .status-inactive {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-active {
            background: #ecfdf3;
            color: #166534;
        }

        .status-inactive {
            background: #fef2f2;
            color: #b91c1c;
        }

        .category-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .category-actions .btn {
            border-radius: 8px;
            font-weight: 600;
        }

        .category-edit-btn {
            border-color: #fdba74;
            color: #c2410c;
        }

        .category-edit-btn:hover {
            border-color: var(--brand-orange);
            background: var(--brand-orange);
            color: #fff;
        }

        @media (max-width: 767.98px) {
            .page-container {
                padding: 34px 16px 48px;
            }

            .content-card {
                padding: 4px 14px 14px;
            }
        }
    </style>
</head>

<body>

    <!-- Navbar -->

    <nav class="navbar admin-navbar">
        <div class="container">

            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">
                {{ config('brand.name') }} Admin
            </a>

        </div>
    </nav>


    <!-- Page -->

    <main class="container page-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 page-heading">
            <div>
                <h1>Categories</h1>
                <p>Manage your restaurant food categories.</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-dark back-btn">
                    Back to Dashboard
                </a>
                <a href="{{ route('admin.categories.create') }}" class="add-btn">
                    + Add Category
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="content-card">


            <!-- Category Table -->

            <div class="table-responsive">

                <table class="table table-hover align-middle category-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($categories as $category)

                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <strong class="category-name">{{ $category->name }}</strong>
                                </td>

                                <td>
                                    {{ $category->description ?? 'No description' }}
                                </td>

                                <td>

                                    @if($category->status)
                                        <span class="status-active">
                                            ● Active
                                        </span>
                                    @else
                                        <span class="status-inactive">
                                            ● Inactive
                                        </span>
                                    @endif

                                </td>

                                <td>

                                    <div class="category-actions">
                                    <a href="{{ route('admin.categories.edit', $category) }}"
                                       class="btn btn-sm btn-outline-primary category-edit-btn">
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.categories.destroy', $category) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>
                                    </form>
                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No categories found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</body>

</html>


```html
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Category | {{ config('brand.name') }}</title>
    @include('admin._brand-head')

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f8fafc;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #f97316;
        }

        .navbar-brand {
            color: white !important;
            font-weight: 700;
        }

        .page-container {
            padding: 40px 20px;
        }

        .form-card {
            background: white;
            max-width: 650px;
            margin: auto;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
        }

        .save-btn {
            background: #f97316;
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 8px;
        }

        .save-btn:hover {
            background: #ea580c;
            color: white;
        }

        .back-btn {
            text-decoration: none;
            color: #6b7280;
        }

        .form-control {
            border-radius: 8px;
        }

    </style>

</head>

<body>

    <!-- Navbar -->

    <nav class="navbar">

        <div class="container">

            <a
                class="navbar-brand"
                href="{{ route('admin.dashboard') }}"
            >
                {{ config('brand.name') }} Admin
            </a>

        </div>

    </nav>


    <!-- Page -->

    <div class="container page-container">

        <div class="form-card">

            <h2 class="mb-2">
                Add Category
            </h2>

            <p class="text-muted mb-4">
                Create a new food category for your restaurant.
            </p>


            <!-- Validation Errors -->

            @if ($errors->any())

                <div class="alert alert-danger">

                    <ul class="mb-0">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif


            <!-- Form -->

            <form
                method="POST"
                action="{{ route('admin.categories.store') }}"
            >

                @csrf


                <!-- Name -->

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Category Name
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Example: Pizza"
                        value="{{ old('name') }}"
                        required
                    >

                </div>


                <!-- Description -->

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Description
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        rows="4"
                        placeholder="Enter category description"
                    >{{ old('description') }}</textarea>

                </div>


                <!-- Status -->

                <div class="form-check mb-4">

                    <input
                        type="checkbox"
                        name="status"
                        class="form-check-input"
                        id="status"
                        checked
                    >

                    <label
                        class="form-check-label"
                        for="status"
                    >
                        Active Category
                    </label>

                </div>


                <!-- Buttons -->

                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="save-btn"
                    >
                        Save Category
                    </button>

                    <a
                        href="{{ route('admin.categories') }}"
                        class="btn btn-light"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</body>

</html>
```

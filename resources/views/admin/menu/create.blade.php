<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Menu Item | {{ config('brand.name') }}</title>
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
            max-width: 750px;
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

    </style>

</head>

<body>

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


<div class="container page-container">

    <div class="form-card">

        <h2 class="mb-2">
            Add Menu Item
        </h2>

        <p class="text-muted mb-4">
            Add a new food item to your restaurant menu.
        </p>


        @if ($errors->any())

            <div class="alert alert-danger">

                <ul class="mb-0">

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif


        <form
            method="POST"
            action="{{ route('admin.menu.store') }}"
            enctype="multipart/form-data"
        >

            @csrf


            <!-- Category -->

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Category
                </label>

                <select
                    name="category_id"
                    class="form-select"
                    required
                >

                    <option value="">
                        Select Category
                    </option>

                    @foreach($categories as $category)

                        <option
                            value="{{ $category->id }}"
                            {{ old('category_id') == $category->id ? 'selected' : '' }}
                        >
                            {{ $category->name }}
                        </option>

                    @endforeach

                </select>

            </div>


            <!-- Name -->

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Menu Item Name
                </label>

                <input
                    type="text"
                    name="name"
                    class="form-control"
                    placeholder="Example: Chicken Pizza"
                    value="{{ old('name') }}"
                    required
                >

            </div>


            <!-- Price -->

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Price (₹)
                </label>

                <input
                    type="number"
                    name="price"
                    class="form-control"
                    step="0.01"
                    min="0"
                    placeholder="Example: 249.00"
                    value="{{ old('price') }}"
                    required
                >

            </div>


            <!-- Image -->

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Food Image
                </label>

                <input
                    type="file"
                    name="image"
                    class="form-control"
                    accept="image/*"
                >

                <small class="text-muted">
                    JPG, JPEG, PNG or WEBP. Maximum 2MB.
                </small>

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
                    placeholder="Describe the food item..."
                >{{ old('description') }}</textarea>

            </div>


            <!-- Preparation Time -->

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Preparation Time (minutes)
                </label>

                <input
                    type="number"
                    name="preparation_time"
                    class="form-control"
                    min="0"
                    placeholder="Example: 20"
                    value="{{ old('preparation_time') }}"
                >

            </div>


            <!-- Available -->

            <div class="form-check mb-3">

                <input
                    type="checkbox"
                    name="is_available"
                    class="form-check-input"
                    id="is_available"
                    checked
                >

                <label
                    class="form-check-label"
                    for="is_available"
                >
                    Available
                </label>

            </div>


            <!-- Visible -->

            <div class="form-check mb-4">

                <input
                    type="checkbox"
                    name="is_visible"
                    class="form-check-input"
                    id="is_visible"
                    checked
                >

                <label
                    class="form-check-label"
                    for="is_visible"
                >
                    Visible in Mobile App
                </label>

            </div>


            <!-- Buttons -->

            <div class="d-flex gap-2">

                <button
                    type="submit"
                    class="save-btn"
                >
                    Save Menu Item
                </button>

                <a
                    href="{{ route('admin.menu') }}"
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

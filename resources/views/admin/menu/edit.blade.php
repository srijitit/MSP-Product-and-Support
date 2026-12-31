<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


<title>Edit Menu Item | {{ config('brand.name') }}</title>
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

    .current-image {
        width: 150px;
        height: 120px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #ddd;
    }
</style>
```

</head>

<body>

<nav class="navbar">
    <div class="container">

```
    <a
        class="navbar-brand"
        href="{{ route('admin.dashboard') }}"
    >
        {{ config('brand.name') }} Admin
    </a>

</div>
```

</nav>

<div class="container page-container">

```
<div class="form-card">

    <h2 class="mb-2">
        Edit Menu Item
    </h2>

    <p class="text-muted mb-4">
        Update the details of your restaurant menu item.
    </p>


    {{-- Validation Errors --}}
    @if ($errors->any())

        <div class="alert alert-danger">

            <ul class="mb-0">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- Success Message --}}
    @if (session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif


    <form
        method="POST"
        action="{{ route('admin.menu.update', $menu->id) }}"
        enctype="multipart/form-data"
    >

        @csrf

        @method('PUT')


        {{-- Category --}}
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
                        {{ old('category_id', $menu->category_id) == $category->id ? 'selected' : '' }}
                    >
                        {{ $category->name }}
                    </option>

                @endforeach

            </select>

        </div>


        {{-- English Name --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Menu Item Name (English)
            </label>

            <input
                type="text"
                name="name_en"
                class="form-control"
                placeholder="Example: Chicken Pizza"
                value="{{ old('name_en', $menu->name_en ?: $menu->name) }}"
                required
            >

        </div>

        {{-- Bengali Name --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Menu Item Name (Bengali)
            </label>

            <input
                type="text"
                name="name_bn"
                class="form-control"
                value="{{ old('name_bn', $menu->name_bn) }}"
                required
            >

        </div>

        {{-- Dietary Type --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Dietary Type
            </label>

            <select name="dietary_type" class="form-select" required>
                <option value="">Select dietary type</option>
                <option value="veg" {{ old('dietary_type', $menu->dietary_type) === 'veg' ? 'selected' : '' }}>Veg</option>
                <option value="non_veg" {{ old('dietary_type', $menu->dietary_type) === 'non_veg' ? 'selected' : '' }}>Non-Veg</option>
                <option value="both" {{ old('dietary_type', $menu->dietary_type) === 'both' ? 'selected' : '' }}>Both options</option>
            </select>

        </div>


        {{-- Price --}}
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
                value="{{ old('price', $menu->price) }}"
                required
            >

        </div>

        <div class="form-check mb-3">

            <input type="hidden" name="gst_applicable" value="0">
            <input
                type="checkbox"
                name="gst_applicable"
                class="form-check-input"
                id="gst_applicable"
                value="1"
                {{ old('gst_applicable', $menu->gst_applicable) ? 'checked' : '' }}
            >

            <label class="form-check-label" for="gst_applicable">
                GST applicable
            </label>

        </div>

        <div class="mb-3">
            <label for="gst_rate" class="form-label fw-semibold">GST rate (%)</label>
            <input
                id="gst_rate"
                type="number"
                name="gst_rate"
                class="form-control"
                min="0"
                max="100"
                step="0.01"
                value="{{ old('gst_rate', $menu->gst_rate) }}"
            >
        </div>

        {{-- Customizations --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Customizations (JSON)
            </label>

            <textarea
                name="customizations"
                class="form-control"
                rows="7"
            >{{ old('customizations', json_encode($menu->customizations ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>

            <small class="text-muted">
                Store customization groups and options as a JSON array. Name a group Portion, Size, Variant, or Serving to show options such as Half, Full, and Family as menu badges.
            </small>

        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Variants (JSON)</label>
            <textarea name="variants" class="form-control" rows="4" placeholder='[{"id":"half","name":"Half","price":80},{"id":"full","name":"Full","price":140}]'>{{ old('variants', json_encode($variants, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
            <small class="text-muted">Optional sizes and prices. Use price for a full price or price_adjustment for an amount added to the base price.</small>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Add-ons (JSON)</label>
            <textarea name="add_ons" class="form-control" rows="4" placeholder='[{"id":"extra-paneer","name":"Extra paneer","price":25}]'>{{ old('add_ons', json_encode($addOns, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
            <small class="text-muted">Optional extras with their additional prices.</small>
        </div>

        {{-- Serving Size --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Serving Size
            </label>

            <select name="serving_size" class="form-select" required>
                <option value="per_item" {{ old('serving_size', $menu->serving_size) === 'per_item' ? 'selected' : '' }}>Per item</option>
                <option value="single_plate" {{ old('serving_size', $menu->serving_size) === 'single_plate' ? 'selected' : '' }}>Single plate</option>
                <option value="family_pack" {{ old('serving_size', $menu->serving_size) === 'family_pack' ? 'selected' : '' }}>Family pack</option>
            </select>

        </div>

        <div class="mb-3">

            <label class="form-label fw-semibold">
                Serving Capacity
            </label>

            <input
                type="number"
                name="serving_capacity"
                class="form-control"
                min="1"
                max="20"
                value="{{ old('serving_capacity', $menu->serving_capacity) }}"
            >

        </div>


        {{-- Current Image --}}
        @if($menu->image)

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Current Food Image
                </label>

                <div class="mb-2">

                    <img
                        src="{{ asset('uploads/menu/' . $menu->image) }}"
                        alt="{{ $menu->name }}"
                        class="current-image"
                    >

                </div>

                <small class="text-muted">
                    Current image of this menu item.
                </small>

            </div>

        @endif


        {{-- New Image --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Replace Food Image
            </label>

            <input
                type="file"
                name="image"
                class="form-control"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <small class="text-muted">
                Leave empty to keep the current image.
                JPG, JPEG, PNG or WEBP. Maximum 2MB.
            </small>

        </div>

        {{-- Bengali Description --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Description (Bengali)
            </label>

            <textarea
                name="description_bn"
                class="form-control"
                rows="4"
            >{{ old('description_bn', $menu->description_bn) }}</textarea>

        </div>


        {{-- Description --}}
        <div class="mb-3">

            <label class="form-label fw-semibold">
                Description
            </label>

            <textarea
                name="description"
                class="form-control"
                rows="4"
                placeholder="Describe the food item..."
            >{{ old('description', $menu->description) }}</textarea>

        </div>


        {{-- Preparation Time --}}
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
                value="{{ old('preparation_time', $menu->preparation_time) }}"
            >

        </div>


        {{-- Available --}}
        <div class="form-check mb-3">

            <input
                type="hidden"
                name="is_available"
                value="0"
            >

            <input
                type="checkbox"
                name="is_available"
                class="form-check-input"
                id="is_available"
                value="1"
                {{ old('is_available', $menu->is_available) ? 'checked' : '' }}
            >

            <label
                class="form-check-label"
                for="is_available"
            >
                Available
            </label>

        </div>


        {{-- Visible --}}
        <div class="form-check mb-4">

            <input
                type="hidden"
                name="is_visible"
                value="0"
            >

            <input
                type="checkbox"
                name="is_visible"
                class="form-check-input"
                id="is_visible"
                value="1"
                {{ old('is_visible', $menu->is_visible) ? 'checked' : '' }}
            >

            <label
                class="form-check-label"
                for="is_visible"
            >
                Visible in Mobile App
            </label>

        </div>

        <div class="form-check mb-4">
            <input type="hidden" name="is_active" value="0">
            <input
                type="checkbox"
                name="is_active"
                class="form-check-input"
                id="is_active"
                value="1"
                {{ old('is_active', $menu->is_active) ? 'checked' : '' }}
            >
            <label class="form-check-label" for="is_active">Active in menu</label>
        </div>


        {{-- Buttons --}}
        <div class="d-flex gap-2">

            <button
                type="submit"
                class="save-btn"
            >
                Update Menu Item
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

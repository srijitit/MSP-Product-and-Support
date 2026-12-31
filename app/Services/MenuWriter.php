<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

class MenuWriter
{
    public function __construct(
        private readonly MenuImageProcessor $imageProcessor,
        private readonly MenuActiveItemCap $activeItemCap,
        private readonly MenuOptionWriter $optionWriter
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function validate(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $validated = $request->validate([
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'name_en' => [$required, 'string', 'max:255'],
            'name_bn' => [$required, 'string', 'max:255'],
            'price' => [$required, 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'dietary_type' => [$required, Rule::in(['veg', 'non_veg', 'both'])],
            'gst_applicable' => ['sometimes', 'boolean'],
            'gst_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'customizations' => [$partial ? 'sometimes' : 'nullable'],
            'variants' => [$partial ? 'sometimes' : 'nullable'],
            'add_ons' => [$partial ? 'sometimes' : 'nullable'],
            'serving_size' => [$required, Rule::in(['single_plate', 'family_pack', 'per_item'])],
            'serving_capacity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'preparation_time' => ['nullable', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'is_visible' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        foreach (['customizations', 'variants', 'add_ons'] as $field) {
            if ($partial && ! $request->exists($field)) {
                continue;
            }

            $validated[$field] = $this->decodeList(
                $request->input($field),
                $field
            );
            $this->validateListItems($validated[$field], $field);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function save(array $validated, ?Menu $menu = null): Menu
    {
        $menu ??= new Menu;
        $data = array_intersect_key($validated, array_flip([
            'category_id',
            'name_en',
            'name_bn',
            'price',
            'description',
            'description_bn',
            'dietary_type',
            'gst_applicable',
            'gst_rate',
            'customizations',
            'serving_size',
            'serving_capacity',
            'preparation_time',
            'is_available',
            'is_active',
            'is_visible',
        ]));

        if (array_key_exists('name_en', $data)) {
            $data['name'] = $data['name_en'];
        }

        $uploadedImage = $validated['image'] ?? null;
        $storedImage = $uploadedImage
            ? $this->imageProcessor->store($uploadedImage)
            : null;

        if ($storedImage !== null) {
            $data['image'] = $storedImage;
        }

        try {
            return DB::transaction(function () use ($menu, $data, $validated): Menu {
                if (($data['is_active'] ?? ($menu->exists ? $menu->is_active : true))) {
                    $this->activeItemCap->assertCanActivate($menu);
                }

                $menu->fill($data);
                if (! $menu->exists && ! array_key_exists('is_active', $data)) {
                    $menu->is_active = true;
                }
                $menu->save();

                if (array_key_exists('variants', $validated)) {
                    $this->optionWriter->syncVariants($menu, $validated['variants']);
                }

                if (array_key_exists('add_ons', $validated)) {
                    $this->optionWriter->syncAddons($menu, $validated['add_ons']);
                }

                return $menu->fresh()->load(['category', 'itemVariants', 'itemAddons']);
            });
        } catch (Throwable $exception) {
            if ($storedImage !== null) {
                $this->imageProcessor->delete($storedImage);
            }

            throw $exception;
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function decodeList(mixed $value, string $field): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw ValidationException::withMessages([
                    $field => 'This field must contain a valid JSON array.',
                ]);
            }
        }

        if (! is_array($value) || ! array_is_list($value)) {
            throw ValidationException::withMessages([
                $field => 'This field must be a JSON array.',
            ]);
        }

        return $value;
    }

    /**
     * @param  array<int, mixed>  $items
     */
    private function validateListItems(array $items, string $field): void
    {
        $rules = match ($field) {
            'variants' => [
                'items' => ['array'],
                'items.*' => ['array'],
                'items.*.id' => ['nullable', 'string', 'max:100'],
                'items.*.code' => ['nullable', 'string', 'max:100'],
                'items.*.name' => ['nullable', 'string', 'max:150'],
                'items.*.name_en' => ['nullable', 'string', 'max:150'],
                'items.*.name_bn' => ['nullable', 'string', 'max:150'],
                'items.*.price' => ['nullable', 'numeric', 'min:0'],
                'items.*.price_adjustment' => ['nullable', 'numeric', 'min:0'],
                'items.*.price_type' => ['nullable', Rule::in(['fixed', 'adjustment'])],
            ],
            'add_ons' => [
                'items' => ['array'],
                'items.*' => ['array'],
                'items.*.id' => ['nullable', 'string', 'max:100'],
                'items.*.code' => ['nullable', 'string', 'max:100'],
                'items.*.name' => ['nullable', 'string', 'max:150'],
                'items.*.name_en' => ['nullable', 'string', 'max:150'],
                'items.*.name_bn' => ['nullable', 'string', 'max:150'],
                'items.*.price' => ['required', 'numeric', 'min:0'],
            ],
            default => [
                'items' => ['array'],
                'items.*' => ['array'],
                'items.*.id' => ['required', 'string', 'max:80'],
                'items.*.label_en' => ['required', 'string', 'max:120'],
                'items.*.label_bn' => ['nullable', 'string', 'max:120'],
                'items.*.options' => ['required', 'array', 'min:1'],
                'items.*.options.*.id' => ['required', 'string', 'max:80'],
                'items.*.options.*.label_en' => ['required', 'string', 'max:120'],
                'items.*.options.*.label_bn' => ['nullable', 'string', 'max:120'],
                'items.*.options.*.price' => ['nullable', 'numeric', 'min:0'],
            ],
        };

        $validator = Validator::make(['items' => $items], $rules);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                $field => $validator->errors()->first(),
            ]);
        }

        $codes = [];
        foreach ($items as $option) {
            $name = $option['name_en'] ?? $option['name'] ?? '';
            if ($name === '') {
                throw ValidationException::withMessages([
                    $field => 'Each option needs an English name.',
                ]);
            }

            $code = (string) ($option['id'] ?? $option['code'] ?? sha1(mb_strtolower($name)));
            if (isset($codes[$code])) {
                throw ValidationException::withMessages([
                    $field => 'Option IDs must be unique per menu item.',
                ]);
            }
            $codes[$code] = true;

            if ($field === 'variants' && ! isset($option['price']) && ! isset($option['price_adjustment'])) {
                throw ValidationException::withMessages([
                    $field => 'Each variant needs a price or price adjustment.',
                ]);
            }
        }
    }
}

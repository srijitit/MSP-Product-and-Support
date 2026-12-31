<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Shuchkin\SimpleXLSX;

class MenuCatalogImportService
{
    public function __construct(
        private readonly MenuActiveItemCap $activeItemCap,
        private readonly MenuOptionWriter $optionWriter
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readFile(string $path, ?string $extension = null): array
    {
        $extension = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'xlsx') {
            $workbook = SimpleXLSX::parse($path);
            if ($workbook === false) {
                throw ValidationException::withMessages([
                    'file' => 'The Excel workbook could not be read: '.SimpleXLSX::parseError(),
                ]);
            }

            return $this->rowsFromRecords($workbook->rows());
        }

        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Upload a CSV or XLSX Excel workbook.',
            ]);
        }

        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded catalog could not be opened.',
            ]);
        }

        try {
            $records = [];
            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $records[] = $values;
            }

            return $this->rowsFromRecords($records);
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $records
     * @return array<int, array<string, mixed>>
     */
    private function rowsFromRecords(array $records): array
    {
        $headers = array_shift($records);
        if (! is_array($headers) || $headers === []) {
            throw ValidationException::withMessages([
                'file' => 'The catalog file must include a header row.',
            ]);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(static fn ($header): string => trim((string) $header), $headers);
        if (count(array_unique($headers)) !== count($headers) || in_array('', $headers, true)) {
            throw ValidationException::withMessages([
                'file' => 'The catalog header row contains empty or duplicate column names.',
            ]);
        }

        $rows = [];
        foreach ($records as $index => $values) {
            $line = $index + 2;
            if ($values === [null] || count(array_filter($values, static fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (count($values) !== count($headers)) {
                throw ValidationException::withMessages([
                    'file' => "Catalog row {$line} has a different number of columns than the header.",
                ]);
            }

            $row = array_combine($headers, $values);
            $row['_row_number'] = $line;
            $rows[] = $this->decodeCsvRow($row);
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    public function import(array $rows, bool $dryRun = false): array
    {
        $preview = $this->inspect($rows);
        if ($dryRun) {
            return $this->publicResult($preview, true);
        }

        if ($preview['errors'] !== []) {
            throw ValidationException::withMessages([
                'catalog' => collect($preview['errors'])
                    ->map(fn (array $error): string => 'Row '.$error['row'].': '.implode(' ', $error['messages']))
                    ->all(),
            ]);
        }

        return DB::transaction(function () use ($rows): array {
            $this->activeItemCap->lock();
            $plan = $this->inspect($rows);

            if ($plan['errors'] !== []) {
                throw ValidationException::withMessages([
                    'catalog' => collect($plan['errors'])
                        ->map(fn (array $error): string => 'Row '.$error['row'].': '.implode(' ', $error['messages']))
                        ->all(),
                ]);
            }

            $inserted = 0;
            $updated = 0;

            foreach ($plan['valid_rows'] as $row) {
                $category = Category::query()->firstOrCreate(
                    ['name' => $row['category']],
                    [
                        'description' => $row['category_description'] ?? null,
                        'status' => true,
                    ]
                );
                if (! $category->wasRecentlyCreated) {
                    $category->fill([
                        'description' => $row['category_description'] ?? $category->description,
                        'status' => true,
                    ])->save();
                }

                $catalogKey = $row['catalog_key'] ?: MenuCatalogKey::make(
                    $category->id,
                    $row['name_en'],
                    $row['dietary_type'],
                    $row['serving_size'],
                    $row['serving_capacity']
                );

                $menu = Menu::query()->where('catalog_key', $catalogKey)->first();
                if ($menu === null) {
                    $menu = Menu::query()
                        ->where('category_id', $category->id)
                        ->where('name_en', $row['name_en'])
                        ->where('dietary_type', $row['dietary_type'])
                        ->where('serving_size', $row['serving_size'])
                        ->where('serving_capacity', $row['serving_capacity'])
                        ->first();
                }

                $isNew = $menu === null;
                $menu ??= new Menu;
                $menu->fill([
                    'category_id' => $category->id,
                    'catalog_key' => $catalogKey,
                    'name' => $row['name_en'],
                    'name_en' => $row['name_en'],
                    'name_bn' => $row['name_bn'],
                    'price' => $row['price'],
                    'description' => $row['description'] ?? null,
                    'description_bn' => $row['description_bn'] ?? null,
                    'dietary_type' => $row['dietary_type'],
                    'gst_applicable' => $row['gst_applicable'],
                    'gst_rate' => $row['gst_rate'],
                    'customizations' => $row['customizations'] ?? ($menu->customizations ?? []),
                    'serving_size' => $row['serving_size'],
                    'serving_capacity' => $row['serving_capacity'],
                    'preparation_time' => $row['preparation_time'] ?? $menu->preparation_time,
                    'is_available' => $row['is_available'],
                    'is_active' => $row['is_active'],
                    'is_visible' => $row['is_visible'],
                ])->save();

                if (array_key_exists('variants', $row)) {
                    $this->optionWriter->syncVariants($menu, $row['variants']);
                }

                if (array_key_exists('add_ons', $row)) {
                    $this->optionWriter->syncAddons($menu, $row['add_ons']);
                }

                $isNew ? $inserted++ : $updated++;
            }

            $result = [
                'dry_run' => false,
                'row_count' => count($rows),
                'inserted_count' => $inserted,
                'updated_count' => $updated,
                'active_count' => $this->activeItemCap->count(),
                'active_item_cap' => $this->activeItemCap->limit(),
                'remaining_active_slots' => max(0, $this->activeItemCap->limit() - $this->activeItemCap->count()),
                'errors' => [],
            ];

            Log::info('Menu catalog import completed', [
                'inserted_count' => $inserted,
                'updated_count' => $updated,
                'active_count' => $result['active_count'],
                'active_item_cap' => $result['active_item_cap'],
            ]);

            return $result;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function inspect(array $rows): array
    {
        if (! array_is_list($rows)) {
            throw ValidationException::withMessages([
                'catalog' => 'The catalog must be a list of menu item rows.',
            ]);
        }

        if ($rows === []) {
            return [
                'row_count' => 0,
                'valid_count' => 0,
                'valid_rows' => [],
                'errors' => [[
                    'row' => 0,
                    'messages' => ['The catalog contains no menu items.'],
                ]],
                'inserted_count' => 0,
                'updated_count' => 0,
                'active_count' => $this->activeItemCap->count(),
                'projected_active_count' => $this->activeItemCap->count(),
                'active_item_cap' => $this->activeItemCap->limit(),
                'remaining_active_slots' => max(0, $this->activeItemCap->limit() - $this->activeItemCap->count()),
            ];
        }

        $validRows = [];
        $errors = [];
        $seenBatchKeys = [];
        $seenCatalogKeys = [];
        $activeDelta = 0;
        $inserted = 0;
        $updated = 0;

        foreach ($rows as $index => $input) {
            $line = (int) ($input['_row_number'] ?? $index + 2);
            if (! is_array($input)) {
                $errors[] = ['row' => $line, 'messages' => ['Each catalog row must be an object.']];

                continue;
            }

            $row = $this->normalizeRow($input);
            $validator = Validator::make($row, [
                'category' => ['required', 'string', 'max:255'],
                'category_description' => ['nullable', 'string'],
                'name_en' => ['required', 'string', 'max:255'],
                'name_bn' => ['required', 'string', 'max:255'],
                'catalog_key' => ['nullable', 'string', 'max:64'],
                'price' => ['required', 'numeric', 'min:0'],
                'description' => ['nullable', 'string'],
                'description_bn' => ['nullable', 'string'],
                'dietary_type' => ['required', Rule::in(['veg', 'non_veg', 'both'])],
                'gst_applicable' => ['required', 'boolean'],
                'gst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
                'customizations' => ['array'],
                'variants' => ['array'],
                'variants.*' => ['array'],
                'variants.*.id' => ['nullable', 'string', 'max:100'],
                'variants.*.code' => ['nullable', 'string', 'max:100'],
                'variants.*.name' => ['nullable', 'string', 'max:150'],
                'variants.*.name_en' => ['nullable', 'string', 'max:150'],
                'variants.*.name_bn' => ['nullable', 'string', 'max:150'],
                'variants.*.price' => ['nullable', 'numeric', 'min:0'],
                'variants.*.price_adjustment' => ['nullable', 'numeric', 'min:0'],
                'variants.*.price_type' => ['nullable', Rule::in(['fixed', 'adjustment'])],
                'add_ons' => ['array'],
                'add_ons.*' => ['array'],
                'add_ons.*.id' => ['nullable', 'string', 'max:100'],
                'add_ons.*.code' => ['nullable', 'string', 'max:100'],
                'add_ons.*.name' => ['nullable', 'string', 'max:150'],
                'add_ons.*.name_en' => ['nullable', 'string', 'max:150'],
                'add_ons.*.name_bn' => ['nullable', 'string', 'max:150'],
                'add_ons.*.price' => ['required_with:add_ons', 'numeric', 'min:0'],
                'serving_size' => ['required', Rule::in(['per_item', 'single_plate', 'family_pack'])],
                'serving_capacity' => ['nullable', 'integer', 'min:1', 'max:20'],
                'preparation_time' => ['nullable', 'integer', 'min:0'],
                'is_active' => ['required', 'boolean'],
                'is_available' => ['required', 'boolean'],
                'is_visible' => ['required', 'boolean'],
            ]);

            foreach ($row['variants'] as $variantIndex => $variant) {
                if (empty($variant['name_en'] ?? $variant['name'] ?? null)) {
                    $validator->errors()->add("variants.{$variantIndex}.name_en", 'Each variant needs an English name.');
                }
                if (! isset($variant['price']) && ! isset($variant['price_adjustment'])) {
                    $validator->errors()->add("variants.{$variantIndex}.price", 'Each variant needs a price or price adjustment.');
                }
            }

            $variantCodes = [];
            foreach ($row['variants'] as $variantIndex => $variant) {
                $name = (string) ($variant['name_en'] ?? $variant['name'] ?? '');
                $code = (string) ($variant['id'] ?? $variant['code'] ?? sha1(mb_strtolower($name)));
                if (isset($variantCodes[$code])) {
                    $validator->errors()->add("variants.{$variantIndex}.id", 'Variant IDs must be unique per item.');
                }
                $variantCodes[$code] = true;
            }

            foreach ($row['add_ons'] as $addonIndex => $addon) {
                if (empty($addon['name_en'] ?? $addon['name'] ?? null)) {
                    $validator->errors()->add("add_ons.{$addonIndex}.name_en", 'Each add-on needs an English name.');
                }
            }

            $addonCodes = [];
            foreach ($row['add_ons'] as $addonIndex => $addon) {
                $name = (string) ($addon['name_en'] ?? $addon['name'] ?? '');
                $code = (string) ($addon['id'] ?? $addon['code'] ?? sha1(mb_strtolower($name)));
                if (isset($addonCodes[$code])) {
                    $validator->errors()->add("add_ons.{$addonIndex}.id", 'Add-on IDs must be unique per item.');
                }
                $addonCodes[$code] = true;
            }

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $line,
                    'name_en' => $row['name_en'] ?? null,
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $categoryId = Category::query()->where('name', $row['category'])->value('id');
            $key = $categoryId
                ? MenuCatalogKey::make(
                    (int) $categoryId,
                    $row['name_en'],
                    $row['dietary_type'],
                    $row['serving_size'],
                    $row['serving_capacity']
                )
                : implode('|', [
                    mb_strtolower(trim($row['category'])),
                    mb_strtolower(trim($row['name_en'])),
                    $row['dietary_type'],
                    $row['serving_size'],
                    $row['serving_capacity'] ?? '',
                ]);

            if (isset($seenBatchKeys[$key])) {
                $errors[] = [
                    'row' => $line,
                    'name_en' => $row['name_en'],
                    'messages' => ['This catalog contains a duplicate menu item identity.'],
                ];

                continue;
            }
            $seenBatchKeys[$key] = true;
            if ($row['catalog_key'] && isset($seenCatalogKeys[$row['catalog_key']])) {
                $errors[] = [
                    'row' => $line,
                    'name_en' => $row['name_en'],
                    'messages' => ['The catalog key is duplicated in this file.'],
                ];

                continue;
            }
            if ($row['catalog_key']) {
                $seenCatalogKeys[$row['catalog_key']] = true;
            }

            $existing = $categoryId
                ? Menu::query()->where('catalog_key', $key)->first()
                : null;
            if ($existing === null && $categoryId !== null) {
                $existing = Menu::query()
                    ->where('category_id', $categoryId)
                    ->where('name_en', $row['name_en'])
                    ->where('dietary_type', $row['dietary_type'])
                    ->where('serving_size', $row['serving_size'])
                    ->where('serving_capacity', $row['serving_capacity'])
                    ->first();
            }
            $row['is_active'] = array_key_exists('is_active', $input)
                ? $row['is_active']
                : ($existing?->is_active ?? true);
            $row['is_available'] = array_key_exists('is_available', $input)
                ? $row['is_available']
                : ($existing?->is_available ?? true);
            $row['is_visible'] = array_key_exists('is_visible', $input)
                ? $row['is_visible']
                : ($existing?->is_visible ?? true);

            $currentActive = $existing?->is_active && $existing->archived_at === null;
            $activeDelta += (int) $row['is_active'] - (int) $currentActive;
            $existing ? $updated++ : $inserted++;
            $row['_row_number'] = $line;
            $validRows[] = $row;
        }

        $activeCount = $this->activeItemCap->count();
        $projectedActive = $activeCount + $activeDelta;
        if ($projectedActive > $this->activeItemCap->limit() && $validRows !== []) {
            $errors[] = [
                'row' => $validRows[array_key_last($validRows)]['_row_number'],
                'name_en' => $validRows[array_key_last($validRows)]['name_en'],
                'messages' => [
                    sprintf(
                        'Import would exceed the active menu item cap of %d (projected count: %d).',
                        $this->activeItemCap->limit(),
                        $projectedActive
                    ),
                ],
            ];
        }

        return [
            'row_count' => count($rows),
            'valid_count' => count($validRows),
            'valid_rows' => $validRows,
            'errors' => $errors,
            'inserted_count' => $inserted,
            'updated_count' => $updated,
            'active_count' => $activeCount,
            'projected_active_count' => $projectedActive,
            'active_item_cap' => $this->activeItemCap->limit(),
            'remaining_active_slots' => max(0, $this->activeItemCap->limit() - $projectedActive),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeRow(array $input): array
    {
        if (! isset($input['category']) && isset($input['category_name'])) {
            $input['category'] = $input['category_name'];
        }

        foreach (['variants', 'add_ons', 'customizations'] as $field) {
            if (! array_key_exists($field, $input)) {
                $input[$field] = [];
            }

            if ($input[$field] === null) {
                $input[$field] = [];
            }

            if (! is_array($input[$field]) || ! array_is_list($input[$field])) {
                throw ValidationException::withMessages([
                    $field => 'This field must be a JSON array.',
                ]);
            }

            foreach ($input[$field] as &$option) {
                if (is_array($option) && ! isset($option['name_en']) && isset($option['name'])) {
                    $option['name_en'] = $option['name'];
                }
            }
            unset($option);
        }

        $input['serving_size'] = $input['serving_size'] ?: 'per_item';
        foreach (['category', 'name_en', 'name_bn'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = trim($input[$field]);
            }
        }
        $input['serving_capacity'] = ($input['serving_capacity'] ?? '') === ''
            ? null
            : $input['serving_capacity'];
        $input['gst_applicable'] = $input['gst_applicable'] ?? false;
        $input['gst_rate'] = ($input['gst_rate'] ?? '') === '' ? 0 : $input['gst_rate'];
        $input['is_active'] = $input['is_active'] ?? true;
        $input['is_available'] = $input['is_available'] ?? true;
        $input['is_visible'] = $input['is_visible'] ?? true;
        $input['category_description'] = ($input['category_description'] ?? '') === ''
            ? null
            : $input['category_description'];
        $input['description'] = ($input['description'] ?? '') === '' ? null : $input['description'];
        $input['description_bn'] = ($input['description_bn'] ?? '') === '' ? null : $input['description_bn'];
        $input['preparation_time'] = ($input['preparation_time'] ?? '') === ''
            ? null
            : $input['preparation_time'];
        $input['catalog_key'] = trim((string) ($input['catalog_key'] ?? '')) ?: null;

        return $input;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function decodeCsvRow(array $row): array
    {
        foreach (['variants', 'add_ons', 'customizations'] as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value === '') {
                $row[$field] = [];

                continue;
            }

            try {
                $row[$field] = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw ValidationException::withMessages([
                    'file' => "CSV row {$row['_row_number']} has invalid JSON in the {$field} column.",
                ]);
            }
        }

        foreach (['gst_applicable', 'is_active', 'is_available', 'is_visible'] as $field) {
            if (! array_key_exists($field, $row) || trim((string) $row[$field]) === '') {
                unset($row[$field]);

                continue;
            }

            $parsed = filter_var($row[$field], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                $row[$field] = $parsed;
            }
        }

        foreach (['price', 'gst_rate', 'serving_capacity', 'preparation_time'] as $field) {
            if (isset($row[$field]) && trim((string) $row[$field]) !== '' && is_numeric($row[$field])) {
                $row[$field] = $field === 'serving_capacity' || $field === 'preparation_time'
                    ? (int) $row[$field]
                    : (float) $row[$field];
            }
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function publicResult(array $result, bool $dryRun): array
    {
        unset($result['valid_rows'], $result['projected_active_count']);

        return [
            ...$result,
            'dry_run' => $dryRun,
            'warning' => $result['remaining_active_slots'] <= 10
                ? 'The active item cap is near.'
                : null,
        ];
    }
}

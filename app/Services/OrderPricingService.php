<?php

namespace App\Services;

use App\Models\ItemAddon;
use App\Models\ItemVariant;
use App\Models\Menu;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OrderPricingService
{
    private const DELIVERY_FEE_PAISE = 4000;

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{items: array<int, array<string, mixed>>, subtotal_paise: int, delivery_fee_paise: int, total_paise: int}
     */
    public function price(array $items): array
    {
        $pricedItems = [];
        $subtotalPaise = 0;

        foreach ($items as $index => $item) {
            $menu = Menu::query()
                ->with(['itemVariants', 'itemAddons'])
                ->find($item['menu_id']);

            if (! $menu || ! $menu->is_available || ! $menu->is_active || ! $menu->is_visible) {
                throw ValidationException::withMessages([
                    "items.{$index}.menu_id" => 'This menu item is no longer available.',
                ]);
            }

            $variant = $this->resolveVariant($menu, $item['variant_id'] ?? null, $index);
            $unitPricePaise = $variant
                ? ($variant->price_type === 'adjustment'
                    ? $this->toPaise($menu->price) + $this->toPaise($variant->price)
                    : $this->toPaise($variant->price))
                : $this->toPaise($menu->price);

            $selectedAddons = $this->resolveAddons(
                $menu->itemAddons,
                $item['add_on_ids'] ?? [],
                $index
            );
            foreach ($selectedAddons as $addon) {
                $unitPricePaise += $this->toPaise($addon->price);
            }

            $selectedCustomizations = $this->resolveCustomizations(
                $menu->customizations ?? [],
                $item['customizations'] ?? [],
                $index
            );
            foreach ($selectedCustomizations as $customization) {
                $unitPricePaise += $customization['price_paise'];
            }

            $quantity = (int) $item['quantity'];
            $lineTotalPaise = $unitPricePaise * $quantity;
            $subtotalPaise += $lineTotalPaise;

            $pricedItems[] = [
                'menu' => $menu,
                'quantity' => $quantity,
                'unit_price_paise' => $unitPricePaise,
                'line_total_paise' => $lineTotalPaise,
                'customizations' => [
                    'variant' => $variant ? [
                        'id' => $variant->code,
                        'name' => $variant->name_en,
                        'name_bn' => $variant->name_bn,
                    ] : null,
                    'add_ons' => $selectedAddons->map(fn (ItemAddon $addon): array => [
                        'id' => $addon->code,
                        'name' => $addon->name_en,
                        'name_bn' => $addon->name_bn,
                    ])->values()->all(),
                    'customizations' => array_map(
                        static fn (array $selected): array => [
                            'id' => $selected['id'],
                            'name' => $selected['name'],
                            'option' => [
                                'id' => $selected['option_id'],
                                'name' => $selected['option_name'],
                            ],
                        ],
                        $selectedCustomizations
                    ),
                ],
            ];
        }

        return [
            'items' => $pricedItems,
            'subtotal_paise' => $subtotalPaise,
            'delivery_fee_paise' => self::DELIVERY_FEE_PAISE,
            'total_paise' => $subtotalPaise + self::DELIVERY_FEE_PAISE,
        ];
    }

    private function resolveVariant(Menu $menu, ?string $code, int $index): ?ItemVariant
    {
        $variants = $menu->itemVariants;

        if ($variants->isEmpty()) {
            if ($code !== null && $code !== '' && $code !== 'regular') {
                throw ValidationException::withMessages([
                    "items.{$index}.variant_id" => 'The selected variant is not available.',
                ]);
            }

            return null;
        }

        $variant = $code === null || $code === ''
            ? $variants->first()
            : $variants->firstWhere('code', $code);

        if (! $variant) {
            throw ValidationException::withMessages([
                "items.{$index}.variant_id" => 'The selected variant is not available.',
            ]);
        }

        return $variant;
    }

    /**
     * @param  Collection<int, ItemAddon>  $addons
     * @param  array<int, string>  $codes
     * @return Collection<int, ItemAddon>
     */
    private function resolveAddons(Collection $addons, array $codes, int $index): Collection
    {
        $selected = collect();
        $seenCodes = [];

        foreach ($codes as $code) {
            if (isset($seenCodes[$code])) {
                throw ValidationException::withMessages([
                    "items.{$index}.add_on_ids" => 'An add-on cannot be selected more than once.',
                ]);
            }
            $seenCodes[$code] = true;

            $addon = $addons->firstWhere('code', $code);
            if (! $addon) {
                throw ValidationException::withMessages([
                    "items.{$index}.add_on_ids" => 'One or more selected add-ons are not available.',
                ]);
            }

            $selected->push($addon);
        }

        return $selected;
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     * @param  array<int, array{id: string, option_id: string}>  $selections
     * @return array<int, array{id: string, name: string, option_id: string, option_name: string, price_paise: int}>
     */
    private function resolveCustomizations(array $groups, array $selections, int $index): array
    {
        $selected = [];
        $seenGroups = [];

        foreach ($selections as $selection) {
            if (isset($seenGroups[$selection['id']])) {
                throw ValidationException::withMessages([
                    "items.{$index}.customizations" => 'Choose only one option for each customization.',
                ]);
            }
            $seenGroups[$selection['id']] = true;

            $group = collect($groups)->firstWhere('id', $selection['id']);
            $option = collect($group['options'] ?? [])->firstWhere('id', $selection['option_id']);

            if (! $group || ! $option) {
                throw ValidationException::withMessages([
                    "items.{$index}.customizations" => 'One or more selected options are not available.',
                ]);
            }

            $selected[] = [
                'id' => (string) $group['id'],
                'name' => (string) (
                    $group['label_en']
                    ?? $group['name_en']
                    ?? $group['name']
                    ?? $group['label']
                    ?? $group['id']
                ),
                'option_id' => (string) $option['id'],
                'option_name' => (string) (
                    $option['label_en']
                    ?? $option['name_en']
                    ?? $option['name']
                    ?? $option['label']
                    ?? $option['id']
                ),
                'price_paise' => $this->toPaise($option['price'] ?? 0),
            ];
        }

        return $selected;
    }

    private function toPaise(mixed $amount): int
    {
        return (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP);
    }
}

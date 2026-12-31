<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Validation\ValidationException;

class MenuActiveItemCap
{
    public function limit(): int
    {
        return max(1, (int) config('menu.active_item_cap', 80));
    }

    public function count(): int
    {
        return Menu::query()
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->count();
    }

    public function lock(): void
    {
        Category::query()
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    public function assertCanActivate(?Menu $menu): void
    {
        if ($menu?->exists && $menu->is_active && $menu->archived_at === null) {
            return;
        }

        $this->lock();

        $activeCount = Menu::query()
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->when($menu?->exists, fn ($query) => $query->whereKeyNot($menu->getKey()))
            ->count();

        if ($activeCount >= $this->limit()) {
            throw ValidationException::withMessages([
                'is_active' => sprintf(
                    'The active menu item cap of %d has been reached. Deactivate an item before adding or restoring another.',
                    $this->limit()
                ),
            ]);
        }
    }
}

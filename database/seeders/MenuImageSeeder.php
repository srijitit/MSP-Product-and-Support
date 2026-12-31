<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use RuntimeException;

class MenuImageSeeder extends Seeder
{
    public function run(): void
    {
        Menu::query()
            ->where('is_visible', true)
            ->get()
            ->each(function (Menu $menu): void {
                $image = $this->imageFor($menu);
                $path = public_path('uploads/menu/'.$image);

                if (! is_file($path)) {
                    throw new RuntimeException("Menu image is missing: {$path}");
                }

                $menu->image = $image;
                $menu->save();
            });
    }

    private function imageFor(Menu $menu): string
    {
        $name = mb_strtolower($menu->name_en ?: $menu->name);
        $isNonVeg = $menu->dietary_type === 'non_veg';

        if (str_contains($name, 'thali')) {
            if (! $isNonVeg) {
                return 'unsplash-thali.jpg';
            }

            return str_contains($name, 'atta') ? 'indian-roti-meal.jpg' : 'fish-rice-curry.jpg';
        }

        if (str_contains($name, 'biriyani') || str_contains($name, 'biryani')) {
            return 'mutton-dum-biryani.jpg';
        }

        if (str_contains($name, 'khichuri') || str_contains($name, 'khichdi')) {
            return 'khichuri-vegetarian.jpg';
        }

        if (str_contains($name, 'paneer') && str_contains($name, 'palang')) {
            return 'palak-paneer.jpg';
        }

        if (str_contains($name, 'paneer')) {
            return 'unsplash-paneer.jpg';
        }

        if (str_contains($name, 'luchi') || str_contains($name, 'paratha') || str_contains($name, 'roti')) {
            return $isNonVeg ? 'indian-roti-meal.jpg' : 'unsplash-thali.jpg';
        }

        if (str_contains($name, 'polao') || str_contains($name, 'pulao') || str_contains($name, 'fried rice')) {
            return $isNonVeg ? 'pulao-platter.jpg' : 'unsplash-indian-food.jpg';
        }

        if ($isNonVeg && str_contains($name, 'chicken')) {
            return 'unsplash-curry.jpg';
        }

        if ($isNonVeg && str_contains($name, 'mutton')) {
            return 'mutton-curry-platter.jpg';
        }

        if (str_contains($name, 'dal') || str_contains($name, 'dhoka')) {
            return 'unsplash-indian-food.jpg';
        }

        return 'aloo-gobi.jpg';
    }
}

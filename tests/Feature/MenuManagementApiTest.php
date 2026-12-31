<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function menuManagementCategory(): Category
{
    return Category::create([
        'name' => 'Menu Management Test',
        'description' => 'Test menu items',
        'status' => true,
    ]);
}

function menuManagementItem(Category $category, array $overrides = []): Menu
{
    return Menu::create(array_merge([
        'category_id' => $category->id,
        'name' => 'Test dish',
        'name_en' => 'Test dish',
        'name_bn' => 'পরীক্ষার খাবার',
        'price' => 100,
        'dietary_type' => 'veg',
        'serving_size' => 'per_item',
        'is_available' => true,
        'is_visible' => true,
    ], $overrides));
}

test('public menu filters by category dietary tag and stock', function () {
    $category = menuManagementCategory();
    $veg = menuManagementItem($category);
    menuManagementItem($category, [
        'name' => 'Non-veg dish',
        'name_en' => 'Non-veg dish',
        'dietary_type' => 'non_veg',
        'is_available' => false,
    ]);
    menuManagementItem($category, [
        'name' => 'Both dish',
        'name_en' => 'Both dish',
        'dietary_type' => 'both',
    ]);

    $this->getJson("/api/menu?category_id={$category->id}&dietary_type=veg&is_available=1")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $veg->id);

    $this->getJson("/api/menu?category_id={$category->id}&is_available=0")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.dietary_type', 'non_veg');
});

test('admin can create and archive menu items with variants and add-ons', function () {
    $admin = Admin::create([
        'name' => 'Menu Admin',
        'email' => 'menu-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $category = menuManagementCategory();
    $this->withSession(['admin_id' => $admin->id]);

    $response = $this->postJson('/api/admin/menus', [
        'category_id' => $category->id,
        'name_en' => 'Half and full meal',
        'name_bn' => 'হাফ এবং ফুল মিল',
        'price' => 80,
        'dietary_type' => 'both',
        'serving_size' => 'per_item',
        'is_available' => true,
        'is_visible' => true,
        'variants' => [
            ['id' => 'half', 'name' => 'Half', 'price' => 80],
            ['id' => 'full', 'name' => 'Full', 'price' => 140],
        ],
        'add_ons' => [
            ['id' => 'extra-paneer', 'name' => 'Extra paneer', 'price' => 25],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('dietary_type', 'both')
        ->assertJsonPath('variants.0.name', 'Half')
        ->assertJsonPath('add_ons.0.name', 'Extra paneer');

    $menuId = $response->json('id');
    $this->deleteJson("/api/admin/menus/{$menuId}")
        ->assertOk()
        ->assertJsonPath('archived_at', fn ($value) => $value !== null);

    $this->getJson('/api/menu')
        ->assertOk()
        ->assertJsonMissing(['id' => $menuId]);
});

test('admin stock updates require an admin session and affect menu filters', function () {
    $category = menuManagementCategory();
    $menu = menuManagementItem($category);
    $url = "/api/admin/menus/{$menu->id}/stock";

    $this->patchJson($url, ['is_available' => false])
        ->assertUnauthorized();
    $this->postJson('/api/admin/menus', [])
        ->assertUnauthorized();
    $this->patchJson("/api/admin/menus/{$menu->id}", [])
        ->assertUnauthorized();
    $this->deleteJson("/api/admin/menus/{$menu->id}")
        ->assertUnauthorized();

    $admin = Admin::create([
        'name' => 'Stock Admin',
        'email' => 'stock-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $this->withSession(['admin_id' => $admin->id])
        ->patchJson($url, ['is_available' => false])
        ->assertOk()
        ->assertJsonPath('is_available', false);

    $this->getJson("/api/menu?category_id={$category->id}&is_available=0")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $menu->id);

    $this->patch("/admin/menu/{$menu->id}/availability")
        ->assertRedirect('/admin/menu');
    expect($menu->fresh()->is_available)->toBeTrue();
});

test('menu image uploads are resized and stored as webp', function () {
    if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
        $this->markTestSkipped('GD with WebP support is required for this test.');
    }

    $admin = Admin::create([
        'name' => 'Image Admin',
        'email' => 'image-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $category = menuManagementCategory();
    $image = imagecreatetruecolor(2, 2);
    ob_start();
    imagepng($image);
    $png = ob_get_clean();
    imagedestroy($image);
    $this->withSession(['admin_id' => $admin->id]);

    $response = $this->post('/api/admin/menus', [
        'category_id' => $category->id,
        'name_en' => 'Image test dish',
        'name_bn' => 'ছবির পরীক্ষা',
        'price' => 80,
        'dietary_type' => 'veg',
        'serving_size' => 'per_item',
        'image' => UploadedFile::fake()->createWithContent('dish.png', $png),
    ]);

    $response->assertCreated();
    $filename = basename(parse_url($response->json('image'), PHP_URL_PATH));
    $path = public_path('uploads/menu/'.$filename);

    try {
        expect(pathinfo($filename, PATHINFO_EXTENSION))->toBe('webp');
        expect(File::exists($path))->toBeTrue();
    } finally {
        File::delete($path);
    }
});

test('admin web menu writes redirect anonymous users to login', function () {
    $this->post('/admin/menu')
        ->assertRedirect('/admin/login');
});

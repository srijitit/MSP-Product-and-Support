<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Shuchkin\SimpleXLSX;

uses(RefreshDatabase::class);

function menuCatalogImportCsv(array $rows): string
{
    $headers = [
        'category',
        'category_description',
        'name_en',
        'name_bn',
        'description',
        'description_bn',
        'dietary_type',
        'price',
        'gst_applicable',
        'gst_rate',
        'serving_size',
        'serving_capacity',
        'preparation_time',
        'is_active',
        'is_available',
        'is_visible',
        'variants',
        'add_ons',
        'customizations',
    ];
    $stream = fopen('php://temp', 'r+');
    fputcsv($stream, $headers, ',', '"', '');

    foreach ($rows as $row) {
        fputcsv($stream, array_map(
            fn (string $header): string => is_array($row[$header] ?? null)
                ? json_encode($row[$header], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
                : (string) ($row[$header] ?? ''),
            $headers
        ), ',', '"', '');
    }

    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);

    return $csv;
}

function menuCatalogImportRow(string $name = 'Catalog test dish'): array
{
    return [
        'category' => 'Catalog test category',
        'category_description' => 'Catalog test category description',
        'name_en' => $name,
        'name_bn' => 'ক্যাটালগ পরীক্ষা',
        'description' => 'A test menu item',
        'description_bn' => 'পরীক্ষার খাবার',
        'dietary_type' => 'veg',
        'price' => 150,
        'gst_applicable' => true,
        'gst_rate' => 5,
        'serving_size' => 'single_plate',
        'serving_capacity' => 1,
        'preparation_time' => 15,
        'is_active' => true,
        'is_available' => true,
        'is_visible' => true,
        'variants' => [
            ['id' => 'half', 'name' => 'Half', 'price' => 90],
            ['id' => 'full', 'name' => 'Full', 'price_adjustment' => 50],
        ],
        'add_ons' => [
            ['id' => 'extra-paneer', 'name' => 'Extra paneer', 'price' => 25],
        ],
        'customizations' => [],
    ];
}

function menuCatalogAdminSession(): array
{
    $admin = Admin::create([
        'name' => 'Catalog Admin',
        'email' => 'catalog-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);

    return ['admin_id' => $admin->id];
}

test('catalog import previews without writing, then upserts normalized options idempotently', function () {
    $adminSession = menuCatalogAdminSession();
    $csv = menuCatalogImportCsv([menuCatalogImportRow()]);
    $this->withSession($adminSession);

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv),
        'dry_run' => '1',
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('dry_run', true)
        ->assertJsonPath('valid_count', 1)
        ->assertJsonPath('inserted_count', 1);

    expect(Menu::query()->count())->toBe(0);

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('inserted_count', 1)
        ->assertJsonPath('updated_count', 0)
        ->assertJsonPath('active_count', 1);

    $menu = Menu::query()->firstOrFail();
    expect($menu->gst_rate)->toBe('5.00');
    expect($menu->itemVariants()->count())->toBe(2);
    expect($menu->itemVariants()->where('price_type', 'adjustment')->value('price'))->toBe('50.00');
    expect($menu->itemAddons()->count())->toBe(1);

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('inserted_count', 0)
        ->assertJsonPath('updated_count', 1);

    expect(Menu::query()->count())->toBe(1);
});

test('catalog import rejects active items beyond the configured cap without partial writes', function () {
    config(['menu.active_item_cap' => 1]);
    $adminSession = menuCatalogAdminSession();
    $csv = menuCatalogImportCsv([
        menuCatalogImportRow('First catalog dish'),
        menuCatalogImportRow('Second catalog dish'),
    ]);
    $this->withSession($adminSession);

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv),
        'dry_run' => '1',
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('active_item_cap', 1)
        ->assertJsonPath('remaining_active_slots', 0)
        ->assertJsonCount(1, 'errors');

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable();

    expect(Menu::query()->count())->toBe(0);
});

test('catalog export returns a valid Excel workbook and requires an admin session', function () {
    $this->get('/api/admin/menus/export')->assertUnauthorized();
    $adminSession = menuCatalogAdminSession();
    $this->withSession($adminSession);
    $category = Category::create([
        'name' => 'Excel category',
        'status' => true,
    ]);
    $menu = Menu::create([
        'category_id' => $category->id,
        'name' => 'Excel test dish',
        'name_en' => 'Excel test dish',
        'name_bn' => 'এক্সেল পরীক্ষা',
        'price' => 100,
        'dietary_type' => 'veg',
        'serving_size' => 'per_item',
        'is_active' => true,
        'is_available' => true,
        'is_visible' => true,
    ]);
    $menu->itemVariants()->create([
        'code' => 'half',
        'name_en' => 'Half',
        'price' => 60,
        'price_type' => 'fixed',
    ]);

    $response = $this->get('/api/admin/menus/export?format=xlsx');
    $response->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $workbook = SimpleXLSX::parseData($response->getContent());
    expect($workbook)->not->toBeFalse();
    expect($workbook->rows()[0][0])->toBe('category');
    expect($workbook->rows()[1][2])->toBe('Excel test dish');

    $this->post('/api/admin/menus/import', [
        'file' => UploadedFile::fake()->createWithContent('catalog.xlsx', $response->getContent()),
        'dry_run' => '1',
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('valid_count', 1)
        ->assertJsonPath('updated_count', 1);

    $this->get('/admin/menu')
        ->assertOk()
        ->assertSee('Active catalog: 1 / 80');
});

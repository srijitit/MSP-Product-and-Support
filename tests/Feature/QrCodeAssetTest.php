<?php

use App\Models\Admin;
use App\Models\QrCodeAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createQrAssetAdmin(): Admin
{
    return Admin::create([
        'name' => 'QR Admin',
        'email' => 'qr-admin@example.com',
        'password' => bcrypt('admin123'),
    ]);
}

test('QR asset manager requires an admin session', function () {
    $this->get('/admin/qr-codes')->assertRedirect('/admin/login');
});

test('admin can save a QR asset with source and campaign tags', function () {
    $this->withSession(['admin_id' => createQrAssetAdmin()->id]);

    $this->post('/admin/qr-codes', [
        'name' => 'Counter stand',
        'customer_url' => 'https://menu.example/order?lang=en',
        'source' => 'counter',
        'utm_source' => 'poster',
        'utm_medium' => 'print',
        'utm_campaign' => 'winter',
    ])->assertRedirect('/admin/qr-codes');

    $asset = QrCodeAsset::query()->sole();

    expect($asset->destination_url)->toBe(
        'https://menu.example/order?lang=en&src=counter&utm_source=poster&utm_medium=print&utm_campaign=winter'
    );

    $this->get('/admin/qr-codes')
        ->assertOk()
        ->assertSee('Counter stand')
        ->assertSee('https://menu.example/order?lang=en&src=counter');
});

test('admin cannot save a QR asset with a non-web URL or invalid source tag', function () {
    $this->withSession(['admin_id' => createQrAssetAdmin()->id]);

    $this->from('/admin/qr-codes')->post('/admin/qr-codes', [
        'name' => 'Invalid QR',
        'customer_url' => 'javascript:alert(1)',
        'source' => 'table 1',
    ])->assertRedirect('/admin/qr-codes')
        ->assertSessionHasErrors(['customer_url', 'source']);

    expect(QrCodeAsset::query()->count())->toBe(0);
});

test('admin cannot save a customer URL containing login credentials', function () {
    $this->withSession(['admin_id' => createQrAssetAdmin()->id]);

    $this->from('/admin/qr-codes')->post('/admin/qr-codes', [
        'name' => 'Credential URL',
        'customer_url' => 'https://user:password@menu.example/order',
        'source' => 'counter',
    ])->assertRedirect('/admin/qr-codes')
        ->assertSessionHasErrors(['customer_url']);

    expect(QrCodeAsset::query()->count())->toBe(0);
});

test('admin can remove a saved QR asset', function () {
    $this->withSession(['admin_id' => createQrAssetAdmin()->id]);

    $asset = QrCodeAsset::query()->create([
        'name' => 'Takeout bag',
        'customer_url' => 'https://menu.example/order',
        'destination_url' => 'https://menu.example/order?src=takeout',
        'source' => 'takeout',
    ]);

    $this->delete('/admin/qr-codes/'.$asset->id)
        ->assertRedirect('/admin/qr-codes');

    expect(QrCodeAsset::query()->count())->toBe(0);
});

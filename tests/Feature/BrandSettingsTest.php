<?php

use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public brand settings endpoint returns cached MSP metadata', function () {
    StoreSetting::create([
        'tagline' => 'A custom MSP tagline',
        'banner_image_url' => '/storage/branding/banner.webp',
        'active_announcement_text' => 'Open for orders',
    ]);

    $response = $this->getJson('/api/brand-settings');

    $response->assertOk()
        ->assertJson([
            'name' => 'MSP PRODUCTS & PUBLISHING',
            'tagline' => 'A custom MSP tagline',
            'active_announcement_text' => 'Open for orders',
            'banner_image_url' => '/storage/branding/banner.webp',
        ])
        ->assertHeader('Cache-Control', 'public, max-age=300, s-maxage=300, stale-while-revalidate=60');

    expect($response->headers->get('ETag'))->not->toBeNull();
});

test('admin can update brand settings', function () {
    session(['admin_id' => 1]);

    $response = $this->from('/admin/settings')->post('/admin/settings', [
        'tagline' => 'Come, Ask, Order and Celebrate',
        'banner_image_url' => '/images/msp-banner.webp',
        'active_announcement_text' => 'Fresh orders are open',
    ]);

    $response->assertRedirect('/admin/settings');

    expect(StoreSetting::query()->first()->only([
        'tagline',
        'banner_image_url',
        'active_announcement_text',
    ]))->toBe([
        'tagline' => 'Come, Ask, Order and Celebrate',
        'banner_image_url' => '/images/msp-banner.webp',
        'active_announcement_text' => 'Fresh orders are open',
    ]);
});

test('brand settings page requires an admin session', function () {
    $this->get('/admin/settings')->assertRedirect('/admin/login');

    session(['admin_id' => 1]);

    $this->get('/admin/settings')
        ->assertOk()
        ->assertSee('Brand Settings')
        ->assertSee('MSP PRODUCTS & PUBLISHING');
});

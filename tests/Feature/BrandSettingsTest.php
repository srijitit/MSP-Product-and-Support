<?php

use App\Models\Admin;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public brand settings endpoint returns cached MSP metadata', function () {
    StoreSetting::create([
        'tagline' => 'A custom MSP tagline',
        'banner_image_url' => '/storage/branding/banner.webp',
        'active_announcement_text' => 'Open for orders',
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43210',
    ]);

    $response = $this->getJson('/api/brand-settings');

    $response->assertOk()
        ->assertJson([
            'name' => 'MSP PRODUCTS & PUBLISHING',
            'tagline' => 'A custom MSP tagline',
            'active_announcement_text' => 'Open for orders',
            'banner_image_url' => '/storage/branding/banner.webp',
            'support_phone' => '+919876543210',
            'display_phone' => '+91 98765 43210',
        ])
        ->assertHeader('Cache-Control', 'max-age=300, public, s-maxage=300, stale-while-revalidate=60');

    expect($response->headers->get('ETag'))->not->toBeNull();
});

test('admin can update brand settings', function () {
    $admin = Admin::create([
        'name' => 'Settings Admin',
        'email' => 'settings-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $this->withSession(['admin_id' => $admin->id]);

    $response = $this->from('/admin/settings')->post('/admin/settings', [
        'tagline' => 'Come, Ask, Order and Celebrate',
        'banner_image_url' => '/images/msp-banner.webp',
        'active_announcement_text' => 'Fresh orders are open',
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43210',
        'support_email' => 'official@example.com',
        'invoice_footer_note' => 'Thank you for your order.',
        'business_gstin' => '19BKSPP7387N1ZQ',
        'whatsapp_number' => '+919812345678',
        'whatsapp_support_greeting' => 'Hello {brand}, I need help.',
        'whatsapp_order_greeting' => 'Hi {brand}, order {order_id}:',
    ]);

    $response->assertRedirect('/admin/settings');

    expect(StoreSetting::query()->first()->only([
        'tagline',
        'banner_image_url',
        'active_announcement_text',
        'support_phone',
        'display_phone',
        'support_email',
        'invoice_footer_note',
        'business_gstin',
        'whatsapp_number',
        'whatsapp_support_greeting',
        'whatsapp_order_greeting',
    ]))->toBe([
        'tagline' => 'Come, Ask, Order and Celebrate',
        'banner_image_url' => '/images/msp-banner.webp',
        'active_announcement_text' => 'Fresh orders are open',
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43210',
        'support_email' => 'official@example.com',
        'invoice_footer_note' => 'Thank you for your order.',
        'business_gstin' => '19BKSPP7387N1ZQ',
        'whatsapp_number' => '+919812345678',
        'whatsapp_support_greeting' => 'Hello {brand}, I need help.',
        'whatsapp_order_greeting' => 'Hi {brand}, order {order_id}:',
    ]);
});

test('admin phone settings require matching Indian E.164 support and display numbers', function () {
    $admin = Admin::create([
        'name' => 'Phone Settings Admin',
        'email' => 'phone-settings-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);
    $this->withSession(['admin_id' => $admin->id]);

    $this->from('/admin/settings')->post('/admin/settings', [
        'support_phone' => '9876543210',
        'display_phone' => '+91 98765 43210',
    ])->assertSessionHasErrors('support_phone');

    $this->from('/admin/settings')->post('/admin/settings', [
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43211',
    ])->assertSessionHasErrors('display_phone');

    $this->from('/admin/settings')->post('/admin/settings', [
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43210',
    ])->assertRedirect('/admin/settings');

    expect(StoreSetting::query()->first()->support_phone)->toBe('+919876543210')
        ->and(StoreSetting::query()->first()->display_phone)->toBe('+91 98765 43210');
});

test('public settings expose cached support phone fields', function () {
    StoreSetting::create([
        'support_phone' => '+919876543210',
        'display_phone' => '+91 98765 43210',
    ]);

    $this->getJson('/api/brand-settings')
        ->assertOk()
        ->assertJson([
            'support_phone' => '+919876543210',
            'display_phone' => '+91 98765 43210',
            'whatsapp_number' => '',
            'whatsapp_support_greeting' => StoreSetting::WHATSAPP_SUPPORT_GREETING_DEFAULT,
            'whatsapp_order_greeting' => StoreSetting::WHATSAPP_ORDER_GREETING_DEFAULT,
        ]);
});

test('admin can configure WhatsApp number and greeting templates', function () {
    $admin = Admin::create([
        'name' => 'WhatsApp Settings Admin',
        'email' => 'whatsapp-settings-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->post('/admin/settings', [
            'whatsapp_number' => '+919812345678',
            'whatsapp_support_greeting' => 'হ্যালো {brand}',
            'whatsapp_order_greeting' => 'Hi {brand}, order {order_id}',
        ])
        ->assertRedirect('/admin/settings');

    $this->getJson('/api/brand-settings')
        ->assertOk()
        ->assertJson([
            'whatsapp_number' => '+919812345678',
            'whatsapp_support_greeting' => 'হ্যালো {brand}',
            'whatsapp_order_greeting' => 'Hi {brand}, order {order_id}',
        ]);
});

test('admin can configure UPI and the public endpoint exposes only its enablement', function () {
    $admin = Admin::create([
        'name' => 'UPI Settings Admin',
        'email' => 'upi-settings@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->post('/admin/settings', [
            'merchant_upi_id' => 'merchant.1@bank',
            'merchant_payee_name' => 'MSP Products',
            'upi_enabled' => '1',
        ])
        ->assertRedirect('/admin/settings');

    $this->getJson('/api/brand-settings')
        ->assertOk()
        ->assertJsonPath('upi_enabled', true)
        ->assertJsonMissingPath('merchant_upi_id')
        ->assertJsonMissingPath('merchant_payee_name');

    expect(StoreSetting::query()->first()->merchant_upi_id)->toBe('merchant.1@bank')
        ->and(StoreSetting::query()->first()->upi_enabled)->toBeTrue();
});

test('admin can configure COD availability and maximum grand total', function () {
    $admin = Admin::create([
        'name' => 'COD Settings Admin',
        'email' => 'cod-settings@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->post('/admin/settings', [
            'cod_enabled' => '1',
            'cod_max_order_amount' => '1500.00',
        ])
        ->assertRedirect('/admin/settings');

    $this->getJson('/api/brand-settings')
        ->assertOk()
        ->assertJsonPath('cod_enabled', true)
        ->assertJsonPath('cod_max_order_amount', 1500);

    expect(StoreSetting::query()->first()->cod_enabled)->toBeTrue()
        ->and((float) StoreSetting::query()->first()->cod_max_order_amount)->toBe(1500.0);
});

test('COD cannot be enabled with a missing or invalid maximum amount', function () {
    $admin = Admin::create([
        'name' => 'Invalid COD Settings Admin',
        'email' => 'invalid-cod-settings@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->from('/admin/settings')
        ->post('/admin/settings', [
            'cod_enabled' => '1',
        ])
        ->assertSessionHasErrors('cod_max_order_amount');

    $this->from('/admin/settings')
        ->post('/admin/settings', [
            'cod_enabled' => '1',
            'cod_max_order_amount' => '1000.001',
        ])
        ->assertSessionHasErrors('cod_max_order_amount');
});

test('UPI cannot be enabled with an invalid VPA or without a payee name', function () {
    $admin = Admin::create([
        'name' => 'Invalid UPI Settings Admin',
        'email' => 'invalid-upi-settings@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->from('/admin/settings')
        ->post('/admin/settings', [
            'merchant_upi_id' => 'not-a-vpa',
            'merchant_payee_name' => '',
            'upi_enabled' => '1',
        ])
        ->assertSessionHasErrors(['merchant_upi_id', 'merchant_payee_name']);
});

test('admin WhatsApp number must be a valid international E.164 number', function () {
    $admin = Admin::create([
        'name' => 'Invalid WhatsApp Admin',
        'email' => 'invalid-whatsapp-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->from('/admin/settings')
        ->post('/admin/settings', [
            'whatsapp_number' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('whatsapp_number');
});

test('brand settings page requires an admin session', function () {
    $this->get('/admin/settings')->assertRedirect('/admin/login');

    $admin = Admin::create([
        'name' => 'Page Admin',
        'email' => 'page-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->get('/admin/settings')
        ->assertOk()
        ->assertSee('Brand Settings')
        ->assertSee('support_phone')
        ->assertSee('display_phone')
        ->assertSee('support_email')
        ->assertSee('invoice_footer_note')
        ->assertSee('business_gstin')
        ->assertSee('whatsapp_number')
        ->assertSee('whatsapp_support_greeting')
        ->assertSee('whatsapp_order_greeting')
        ->assertSee('cod_enabled')
        ->assertSee('cod_max_order_amount')
        ->assertSee('MSP PRODUCTS & PUBLISHING');
});

test('admin official email must be a valid RFC email address', function () {
    $admin = Admin::create([
        'name' => 'Invalid Email Admin',
        'email' => 'invalid-email-admin@example.com',
        'password' => bcrypt('securepass'),
    ]);

    $this->withSession(['admin_id' => $admin->id])
        ->from('/admin/settings')
        ->post('/admin/settings', [
            'support_email' => 'not-an-email',
        ])
        ->assertSessionHasErrors('support_email');
});

test('public brand settings expose official invoice contact fields', function () {
    StoreSetting::create([
        'support_email' => 'official@example.com',
        'invoice_footer_note' => 'Thank you for your order.',
        'business_gstin' => '19BKSPP7387N1ZQ',
    ]);

    $this->getJson('/api/brand-settings')
        ->assertOk()
        ->assertJson([
            'support_email' => 'official@example.com',
            'invoice_footer_note' => 'Thank you for your order.',
            'business_gstin' => '19BKSPP7387N1ZQ',
        ]);
});

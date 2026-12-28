<?php

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder creates the default admin account', function () {
    $this->artisan('db:seed')->assertSuccessful();

    expect(Admin::where('email', 'admin@restaurant.com')->exists())->toBeTrue();
    expect(Admin::where('email', 'admin@restaurant.com')->first()->email)->toBe('admin@restaurant.com');
});

test('seeded admin can log in with the default credentials', function () {
    $this->artisan('db:seed')->assertSuccessful();

    $response = $this->post('/admin/login', [
        'email' => 'admin@restaurant.com',
        'password' => 'Admin@12345',
    ]);

    $response->assertRedirect('/admin/dashboard');
    expect(session('admin_id'))->toBe(Admin::where('email', 'admin@restaurant.com')->value('id'));
});

test('admin can log out and clear the session', function () {
    $admin = Admin::create([
        'name' => 'Logout Admin',
        'email' => 'logout@restaurant.com',
        'password' => bcrypt('Admin@12345'),
    ]);

    session(['admin_id' => $admin->id]);

    $response = $this->post('/admin/logout');

    $response->assertRedirect('/admin/login');
    expect(session('admin_id'))->toBeNull();
});

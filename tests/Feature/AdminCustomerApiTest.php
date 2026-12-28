<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can list customers', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    User::create([
        'name' => 'Alice Customer',
        'email' => 'alice@example.com',
        'password' => bcrypt('securepass'),
        'phone' => '0771111111',
        'address' => 'No 10, Galle Road',
    ]);

    $response = $this->getJson('/api/admin/customers');

    $response->assertOk()
        ->assertJsonFragment(['email' => 'alice@example.com'])
        ->assertJsonFragment(['name' => 'Alice Customer']);
});

test('admin can view a specific customer detail', function () {
    $admin = Admin::create([
        'name' => 'Admin User',
        'email' => 'admin2@example.com',
        'password' => bcrypt('admin123'),
    ]);

    session(['admin_id' => $admin->id]);

    $user = User::create([
        'name' => 'Bob Customer',
        'email' => 'bob@example.com',
        'password' => bcrypt('securepass'),
        'phone' => '0772222222',
        'address' => 'No 20, Kandy Road',
    ]);

    $response = $this->getJson('/api/admin/customers/'.$user->id);

    $response->assertOk()
        ->assertJsonPath('customer.email', 'bob@example.com')
        ->assertJsonPath('customer.address', 'No 20, Kandy Road');
});

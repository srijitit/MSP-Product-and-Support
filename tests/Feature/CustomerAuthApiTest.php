<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('customer can register with address', function () {
    $response = $this->postJson('/api/customer/register', [
        'name' => 'Ahmed Ali',
        'email' => 'ahmed@example.com',
        'password' => 'password123',
        'phone' => '0771234567',
        'address' => '123 Main Street, Colombo',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.name', 'Ahmed Ali')
        ->assertJsonPath('user.address', '123 Main Street, Colombo');
});

test('customer can login with email and address', function () {
    User::create([
        'name' => 'Nimal Perera',
        'email' => 'nimal@example.com',
        'password' => bcrypt('secret123'),
        'phone' => '0779876543',
        'address' => '45 Lake Road, Kandy',
    ]);

    $response = $this->postJson('/api/customer/login', [
        'email' => 'nimal@example.com',
        'password' => 'secret123',
        'address' => '45 Lake Road, Kandy',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.email', 'nimal@example.com')
        ->assertJsonPath('user.address', '45 Lake Road, Kandy');
});

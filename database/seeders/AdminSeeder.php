<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Admin::firstOrNew([
            'email' => 'admin@restaurant.com',
        ]);

        $admin->fill([
            'name' => 'Admin',
            'password' => Hash::make('Admin@12345'),
            'role' => Admin::ROLE_OWNER,
        ]);

        $admin->save();
    }
}

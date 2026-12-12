<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->firstOrCreate(
            ['name' => 'admin', 'slug' => 'admin'],
            ['name' => 'admin', 'description' => 'System administrator']
        );

        $existingAdmin = User::query()->where('username', 'admin')->first();
        if ($existingAdmin) {
            $existingAdmin->update([
                'is_active' => true,
                'role_id' => $adminRole->id,
            ]);
            return;
        }

        $adminUser = User::create([
            'name' => 'System Administrator',
            'username' => 'admin',
            'email' => 'admin@resqlink.local',
            'password' => Hash::make('Admin@1234'),
            'is_active' => true,
            'role_id' => $adminRole->id,
            'must_change_password' => true,
        ]);
    }
}
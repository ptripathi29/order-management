<?php
namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew([
            'email' => 'admin@example.com',
        ]);

        $admin->name = 'System Admin';
        $admin->password = 'Admin@12345';
        $admin->role = UserRole::ADMIN;
        $admin->save();
    }
}


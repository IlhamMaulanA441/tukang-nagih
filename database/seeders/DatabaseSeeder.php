<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ganti lewat ADMIN_EMAIL / ADMIN_PASSWORD di .env sebelum db:seed kalau mau.
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@patungan.test')],
            [
                'name'      => 'Super Admin',
                'password'  => env('ADMIN_PASSWORD', 'password'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@waysigap.go.id'],
            [
                'name' => 'Admin BPBD Bandar Lampung',
                'password' => Hash::make('AdminWaySigap2026!'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'warga@waysigap.go.id'],
            [
                'name' => 'Warga Bandar Lampung',
                'password' => Hash::make('WargaWaySigap2026!'),
                'role' => 'masyarakat',
                'email_verified_at' => now(),
            ]
        );
    }
}

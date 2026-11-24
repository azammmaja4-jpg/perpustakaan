<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Azam Administrator',
                'username' => 'admin',
                'email' => 'admin@perpustakaan-azam.test',
                'password' => 'Admin#2026',
                'role' => User::ROLE_ADMIN,
                'status' => 'active',
                'phone' => '0812-0000-0001',
                'address' => 'Ruang Administrator Perpustakaan Azam',
            ],
            [
                'name' => 'Alya VVIP',
                'username' => 'vvip',
                'email' => 'vvip@perpustakaan-azam.test',
                'password' => 'Vvip#2026',
                'role' => User::ROLE_VVIP,
                'status' => 'active',
                'phone' => '0812-0000-0002',
                'address' => 'Jl. Literasi Raya No. 7, Jakarta',
            ],
            [
                'name' => 'Bima Pengguna',
                'username' => 'pengguna',
                'email' => 'pengguna@perpustakaan-azam.test',
                'password' => 'Pengguna#2026',
                'role' => User::ROLE_USER,
                'status' => 'active',
                'phone' => '0812-0000-0003',
                'address' => 'Jl. Cendekia No. 12, Bandung',
            ],
            [
                'name' => 'Nadia Rahman',
                'username' => 'nadia',
                'email' => 'nadia@perpustakaan-azam.test',
                'password' => 'Anggota#2026',
                'role' => User::ROLE_USER,
                'status' => 'active',
                'phone' => '0812-0000-0004',
                'address' => 'Jl. Pustaka No. 3, Yogyakarta',
            ],
            [
                'name' => 'Rizky Pratama',
                'username' => 'rizky',
                'email' => 'rizky@perpustakaan-azam.test',
                'password' => 'Anggota#2026',
                'role' => User::ROLE_VVIP,
                'status' => 'active',
                'phone' => '0812-0000-0005',
                'address' => 'Jl. Aksara No. 9, Surabaya',
            ],
            [
                'name' => 'Salsabila Putri',
                'username' => 'salsabila',
                'email' => 'salsabila@perpustakaan-azam.test',
                'password' => 'Anggota#2026',
                'role' => User::ROLE_USER,
                'status' => 'active',
                'phone' => '0812-0000-0006',
                'address' => 'Jl. Cerita No. 21, Medan',
            ],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                $data + ['email_verified_at' => now()],
            );

            if (! $user->created_at || $user->created_at->gt(now()->subMinute())) {
                $user->forceFill([
                    'created_at' => now()->subDays(2 + $user->id),
                ])->saveQuietly();
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) env('ADMIN_EMAIL', 'admin@pcr.ac.id')));
        $admin = User::query()->find(1);

        if ($admin) {
            if ($admin->email !== $email || $admin->role !== UserRole::Admin) {
                throw new RuntimeException('Akun ID 1 harus menjadi Admin utama dengan email ADMIN_EMAIL.');
            }

            return;
        }

        if (User::query()->where('email', $email)->exists()) {
            throw new RuntimeException('Email Admin utama sudah digunakan oleh akun selain ID 1. Seeder tidak mengubah akun tersebut.');
        }

        $name = trim((string) env('ADMIN_NAME', 'Admin RELOO'));
        $password = (string) env('ADMIN_PASSWORD', '');
        if ($name === '' || $password === '') {
            throw new RuntimeException('Isi ADMIN_NAME dan ADMIN_PASSWORD untuk membuat Admin utama pada database baru.');
        }

        User::query()->forceCreate([
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoTeamUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Akun demo tim hanya boleh dibuat di environment local atau testing.');
        }

        $password = config('team.demo_password');

        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Atur TEAM_DEMO_PASSWORD minimal 12 karakter di .env lokal sebelum menjalankan seeder demo tim.');
        }

        foreach ([
            'owner@wevsnap.test' => ['name' => 'Demo Owner', 'role' => 'owner'],
            'admin@wevsnap.test' => ['name' => 'Demo Admin', 'role' => 'admin'],
            'editor@wevsnap.test' => ['name' => 'Demo Videografer / Editor', 'role' => 'editor'],
        ] as $email => $attributes) {
            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    ...$attributes,
                    'aktif' => true,
                    'password' => $password,
                ]
            );
        }
    }
}

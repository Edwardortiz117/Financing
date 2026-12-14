<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('demo.user.email'));
        $name = trim((string) config('demo.user.name'));
        $password = (string) config('demo.user.password');

        if ($email === '' || $name === '' || $password === '') {
            $this->command?->warn('DemoUserSeeder omitido: faltan DEMO_USER_EMAIL, DEMO_USER_NAME o DEMO_USER_PASSWORD.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );

        $this->command?->info("Usuario demo listo: {$email}");
    }
}

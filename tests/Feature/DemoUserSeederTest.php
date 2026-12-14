<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_does_nothing_when_variables_are_missing(): void
    {
        config(['demo.user' => ['email' => null, 'name' => null, 'password' => null]]);

        $this->seed(DemoUserSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_creates_demo_user_from_configuration(): void
    {
        config(['demo.user' => ['email' => 'demo@example.test', 'name' => 'Demo', 'password' => 'clave-temporal']]);

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(1, User::count());
        $user = User::firstOrFail();
        $this->assertSame('Demo', $user->name);
        $this->assertTrue(Hash::check('clave-temporal', $user->password));
    }
}

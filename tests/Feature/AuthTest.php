<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertDontSee('Mis gastos');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'clave-de-prueba']);

        $this->get('/login');
        $sessionBefore = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'clave-de-prueba'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionBefore, session()->getId());
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'clave-de-prueba']);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

        $this->assertGuest();
    }

    public function test_login_validates_fields_in_spanish(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Escribe tu correo electrónico.',
                'password' => 'Escribe tu contraseña.',
            ]);

        $this->from('/login')
            ->post('/login', ['email' => 'no-es-correo', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'Escribe un correo electrónico válido.']);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $user = User::factory()->create(['password' => 'clave-de-prueba']);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrecta']);
        }

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'clave-de-prueba'])
            ->assertStatus(429)
            ->assertSee('Demasiados intentos de inicio de sesión');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/', '/gastos', '/gastos/1', '/historial', '/mas', '/facturas/1'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_guest_json_requests_get_401(): void
    {
        $this->putJson('/budgets/2026/11', ['income' => 1])->assertUnauthorized();
        $this->postJson('/invoices/parse')->assertUnauthorized();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect(route('home'));
    }

    public function test_home_greets_the_real_user_name(): void
    {
        $user = User::factory()->create(['name' => 'Ana Pérez']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Bienvenido Ana Pérez')
            ->assertDontSee('Bienvenido Usuario');
    }
}

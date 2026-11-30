<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BladeFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_blade_frontend_entry_points_render(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertViewIs('productos.index');

        $this->get('/cliente/login')
            ->assertOk()
            ->assertViewIs('auth.cliente-login');

        $this->get('/doctor/login')
            ->assertOk()
            ->assertViewIs('auth.doctor-login');

        $this->get('/admin/login')
            ->assertOk()
            ->assertViewIs('auth.admin-login');
    }

    public function test_legacy_product_api_remains_json(): void
    {
        $this->getJson('/api/productos')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_patient_can_register_and_open_the_blade_portal(): void
    {
        $this->withoutVite();

        $email = 'blade-paciente@example.test';

        $this->post('/cliente/registro', [
            'nombre' => 'Paciente',
            'apellido' => 'Demo',
            'email' => $email,
            'password' => 'Demo-2026!',
            'password_confirmation' => 'Demo-2026!',
        ])->assertRedirect(route('cliente.dashboard'));

        $this->assertAuthenticatedAs(Usuario::where('email', $email)->first(), 'cliente');
        $this->get('/cliente')
            ->assertOk()
            ->assertViewIs('cliente.dashboard');
    }
}

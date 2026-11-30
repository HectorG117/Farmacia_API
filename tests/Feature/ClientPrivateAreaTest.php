<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientPrivateAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_se_registra_consulta_y_actualiza_su_perfil_y_cierra_sesion(): void
    {
        $registro = $this->postJson('/api/v1/client/register', [
            'name' => 'Cliente Uno',
            'email' => 'cliente@example.test',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ])->assertCreated()
            ->assertJsonPath('user.email', 'cliente@example.test');

        $this->assertNotEmpty($registro->json('token'));
        $login = $this->postJson('/api/v1/client/login', [
            'email' => 'cliente@example.test',
            'password' => 'secreto123',
        ])->assertOk()->assertJsonPath('user.id', $registro->json('user.id'));
        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/v1/client/perfil')
            ->assertOk()
            ->assertJsonPath('data.id', $registro->json('user.id'));

        $this->withToken($token)->putJson('/api/v1/client/perfil', [
            'name' => 'Cliente Actualizado',
        ])->assertOk()->assertJsonPath('data.name', 'Cliente Actualizado');

        $this->withToken($token)->postJson('/api/v1/client/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/client/perfil')->assertUnauthorized();
    }

    public function test_un_cliente_solo_lista_y_consulta_sus_registros(): void
    {
        $cliente = $this->crearCliente('cliente@example.test');
        $otroCliente = $this->crearCliente('otro@example.test');
        $registroPropio = $cliente->pedidos()->create([
            'producto' => 'Solicitud propia',
            'monto' => 12.50,
            'estado' => 'pendiente',
        ]);
        $registroAjeno = $otroCliente->pedidos()->create([
            'producto' => 'Solicitud ajena',
            'monto' => 25.00,
            'estado' => 'pendiente',
        ]);
        $producto = Producto::create([
            'nombre' => 'Producto de pedido',
            'precio' => 7.25,
            'stock' => 3,
            'categoria' => 'Medicamentos',
        ]);
        $token = $cliente->createToken('client-token')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/client/mis-registros')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $registroPropio->id);

        $this->withToken($token)->getJson("/api/v1/client/mis-registros/{$registroAjeno->id}")
            ->assertForbidden();

        $creado = $this->withToken($token)->postJson('/api/v1/client/mis-registros', [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
            'observaciones' => 'Creada desde el cliente',
            'user_id' => $otroCliente->id,
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('pedidos', [
            'id' => $creado['id'],
            'user_id' => $cliente->id,
            'producto' => 'Pedido de 1 producto(s)',
        ]);

        $this->withToken($token)->deleteJson("/api/v1/client/mis-registros/{$registroPropio->id}")
            ->assertOk();
    }

    private function crearCliente(string $email): User
    {
        return User::create([
            'name' => 'Cliente',
            'email' => $email,
            'password' => Hash::make('secreto123'),
        ]);
    }
}

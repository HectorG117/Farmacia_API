<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\Client\AgendaController;
use App\Models\Especialidad;
use App\Models\Medico;
use App\Models\Producto;
use App\Models\User;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pedidos_autenticados_calculan_total_desde_catalogo_y_respetan_propiedad(): void
    {
        $cliente = $this->crearCliente('cliente@example.test');
        $otro = $this->crearCliente('otro@example.test');
        $producto = $this->crearProducto('Producto de prueba', 8, 12.50);
        $token = $cliente->createToken('client-token')->plainTextToken;

        $this->postJson('/api/v1/client/mis-registros', [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
            'observaciones' => 'Entregar en mostrador',
            'user_id' => $otro->id,
        ])->assertUnauthorized();

        $creado = $this->withToken($token)->postJson('/api/v1/client/mis-registros', [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
            'observaciones' => 'Entregar en mostrador',
            'user_id' => $otro->id,
            'monto' => 0.01,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $cliente->id)
            ->assertJsonPath('data.monto', 25)
            ->assertJsonPath('data.estado_pago', 'pendiente')
            ->assertJsonPath('data.detalles_pedido.0.cantidad', 2);

        $pedidoId = $creado->json('data.id');
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 6]);
        $this->assertDatabaseHas('pedido_detalles', ['pedido_id' => $pedidoId, 'precio' => 12.50, 'importe' => 25.00]);

        $otroToken = $otro->createToken('client-token')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($otroToken)->getJson('/api/v1/client/mis-registros')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->withToken($otroToken)->getJson("/api/v1/client/mis-registros/{$pedidoId}")
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson("/api/v1/client/mis-registros/{$pedidoId}")
            ->assertOk();
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 8]);
    }

    public function test_apartados_reservan_existencias_temporalmente_y_son_privados(): void
    {
        $cliente = $this->crearCliente('cliente@example.test');
        $otro = $this->crearCliente('otro@example.test');
        $producto = $this->crearProducto('Producto apartado', 3);
        $token = $cliente->createToken('client-token')->plainTextToken;
        $otroToken = $otro->createToken('client-token')->plainTextToken;
        $vence = now()->addDays(2)->toIso8601String();

        $this->withToken($token)->postJson('/api/v1/client/apartados', [
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'fecha_limite' => $vence,
        ])->assertCreated()->assertJsonPath('data.user_id', $cliente->id);

        $this->withToken($token)->postJson('/api/v1/client/mis-registros', [
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        ])->assertUnprocessable();
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock' => 3]);

        $this->app['auth']->forgetGuards();
        $this->withToken($otroToken)->postJson('/api/v1/client/apartados', [
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'fecha_limite' => $vence,
        ])->assertUnprocessable();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/client/apartados')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->app['auth']->forgetGuards();
        $this->withToken($otroToken)->getJson('/api/v1/client/apartados')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_reservaciones_validan_autenticacion_disponibilidad_y_propiedad(): void
    {
        $cliente = $this->crearCliente('cliente@example.test');
        $otro = $this->crearCliente('otro@example.test');
        $medico = $this->crearMedico();
        $token = $cliente->createToken('client-token')->plainTextToken;
        $otroToken = $otro->createToken('client-token')->plainTextToken;
        $fecha = Carbon::now(AgendaController::ZONA)->next(Carbon::MONDAY)->toDateString();
        $datos = [
            'medico_id' => $medico->id_medico,
            'fecha' => $fecha,
            'hora' => '09:00',
            'observaciones' => 'Consulta de seguimiento',
        ];

        $this->postJson('/api/v1/client/reservaciones', $datos)->assertUnauthorized();

        $creada = $this->withToken($token)->postJson('/api/v1/client/reservaciones', $datos)
            ->assertCreated()
            ->assertJsonPath('data.user_id', $cliente->id);

        $this->app['auth']->forgetGuards();
        $this->withToken($otroToken)->getJson('/api/v1/client/reservaciones')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->withToken($otroToken)->postJson('/api/v1/client/reservaciones', $datos)
            ->assertUnprocessable();

        $this->getJson("/api/v1/client/medicos/{$medico->id_medico}/disponibilidad?fecha={$fecha}")
            ->assertOk()
            ->assertJsonPath('data.horarios.0.disponible', false);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->patchJson('/api/v1/client/reservaciones/' . $creada->json('data.id') . '/cancelar')
            ->assertOk();
    }

    public function test_favoritos_persisten_por_cuenta_y_no_se_comparten_entre_usuarios(): void
    {
        $cliente = $this->crearCliente('cliente@example.test');
        $otro = $this->crearCliente('otro@example.test');
        $producto = $this->crearProducto('Favorito de prueba', 4);
        $token = $cliente->createToken('client-token')->plainTextToken;
        $otroToken = $otro->createToken('client-token')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/client/favoritos', [
            'producto_id' => $producto->id,
            'origen' => 'manual',
        ])->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->withToken($otroToken)->getJson('/api/v1/client/favoritos')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/client/favoritos')
            ->assertOk()
            ->assertJsonPath('data.0.producto_id', $producto->id);
    }

    private function crearCliente(string $email): User
    {
        return User::create([
            'name' => 'Cliente',
            'email' => $email,
            'password' => Hash::make('secreto123'),
        ]);
    }

    private function crearProducto(string $nombre, int $stock, float $precio = 20): Producto
    {
        return Producto::create([
            'nombre' => $nombre,
            'precio' => $precio,
            'stock' => $stock,
            'categoria' => 'Medicamentos',
        ]);
    }

    private function crearMedico(): Medico
    {
        $usuario = Usuario::create([
            'nombre' => 'Médico',
            'apellido' => 'De Prueba',
            'email' => 'medico@example.test',
            'password' => Hash::make('secreto123'),
            'activo' => true,
        ]);
        $especialidad = Especialidad::create(['nombre' => 'Medicina general']);

        return Medico::create([
            'id_usuario' => $usuario->id_usuario,
            'cedula' => 'CED-TEST-1',
            'especialidad_id' => $especialidad->id_especialidad,
            'consultorio' => '1',
        ]);
    }
}

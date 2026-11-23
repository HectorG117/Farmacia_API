<?php

namespace Tests\Feature;

use App\Models\Especialidad;
use App\Models\Producto;
use App\Models\ServicioMedico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_publico_lista_productos_activos_sin_token(): void
    {
        Producto::create([
            'nombre' => 'Paracetamol Demo',
            'precio' => 25.50,
            'stock' => 8,
            'categoria' => 'Medicamentos',
        ]);
        $eliminado = Producto::create([
            'nombre' => 'Producto oculto',
            'precio' => 10,
            'stock' => 2,
            'categoria' => 'Medicamentos',
        ]);
        $eliminado->delete();

        $this->getJson('/api/v1/client/catalogo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Paracetamol Demo')
            ->assertJsonPath('data.0.precio', 25.5)
            ->assertJsonPath('data.0.stock', 8);
    }

    public function test_detalle_publico_incluye_galeria_y_hasta_cuatro_relacionados(): void
    {
        $producto = $this->crearProducto('Producto principal', 'Medicamentos', 5, 'productos/principal.jpg');

        foreach (range(1, 5) as $numero) {
            $this->crearProducto("Relacionado {$numero}", 'Medicamentos');
        }

        $this->crearProducto('Otra categoría', 'Vitaminas');

        $this->getJson("/api/v1/client/catalogo/{$producto->id}")
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Producto principal')
            ->assertJsonPath('data.disponible', true)
            ->assertJsonCount(1, 'data.galeria')
            ->assertJsonCount(4, 'relacionados');
    }

    public function test_detalle_publico_devuelve_404_para_un_producto_inexistente(): void
    {
        $this->getJson('/api/v1/client/catalogo/999999')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);
    }

    public function test_informacion_publica_resume_catalogo_servicios_y_especialidades(): void
    {
        $this->crearProducto('Disponible', 'Medicamentos', 3);
        $this->crearProducto('Agotado', 'Vitaminas', 0);
        $eliminado = $this->crearProducto('Eliminado', 'Medicamentos', 9);
        $eliminado->delete();

        ServicioMedico::create([
            'nombre' => 'Consulta general',
            'descripcion' => 'Consulta de prueba',
            'costo' => 150,
            'activo' => true,
        ]);
        ServicioMedico::create([
            'nombre' => 'Servicio inactivo',
            'descripcion' => 'No debe aparecer',
            'costo' => 100,
            'activo' => false,
        ]);
        Especialidad::create(['nombre' => 'Medicina general']);

        $this->getJson('/api/v1/client/informacion')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.resumen.total_productos', 2)
            ->assertJsonPath('data.resumen.disponibles', 1)
            ->assertJsonPath('data.resumen.agotados', 1)
            ->assertJsonPath('data.resumen.total_categorias', 2)
            ->assertJsonPath('data.resumen.unidades_en_stock', 3)
            ->assertJsonPath('data.resumen.servicios_activos', 1)
            ->assertJsonPath('data.resumen.especialidades', 1)
            ->assertJsonPath('data.servicios.0.nombre', 'Consulta general')
            ->assertJsonPath('data.especialidades.0.nombre', 'Medicina general');
    }

    private function crearProducto(
        string $nombre,
        string $categoria,
        int $stock = 4,
        ?string $imagen = null
    ): Producto {
        return Producto::create([
            'nombre' => $nombre,
            'precio' => 20,
            'stock' => $stock,
            'categoria' => $categoria,
            'imagen' => $imagen,
        ]);
    }
}

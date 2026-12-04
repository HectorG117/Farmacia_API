<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StorePedidoRequest;
use App\Http\Resources\Client\PedidoResource;
use App\Models\Apartado;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    use AuthorizesRequests;

    /**
     * Consulta la lista exclusiva de pedidos del cliente autenticado (Eloquent Scope).
     * Endpoint: GET /api/v1/client/mis-registros
     */
    public function index(Request $request): JsonResponse
    {
        $pedidos = Pedido::where('user_id', $request->user()->id_usuario ?? $request->user()->id)
            ->with('detallesPedido')
            ->latest()
            ->get();

        return response()->json([
            'data' => PedidoResource::collection($pedidos),
        ], 200);
    }

    /**
     * Crea un nuevo pedido asignando el user_id desde el backend.
     * Endpoint: POST /api/v1/client/mis-registros
     */
    public function store(StorePedidoRequest $request): JsonResponse
    {
        $this->authorize('create', Pedido::class);
        $datos = $request->validated();

        $pedido = DB::transaction(function () use ($request, $datos) {
            $cantidades = collect($datos['items'])->keyBy('producto_id');
            $productos = Producto::query()
                ->whereIn('id', $cantidades->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $apartadosActivos = Apartado::query()
                ->whereIn('producto_id', $cantidades->keys())
                ->where('estado', 'Pendiente')
                ->where('fecha_limite', '>', now())
                ->selectRaw('producto_id, SUM(cantidad) as total')
                ->groupBy('producto_id')
                ->pluck('total', 'producto_id');

            $renglones = [];
            $total = 0;
            foreach ($cantidades as $id => $item) {
                $producto = $productos->get($id);
                $cantidad = (int) $item['cantidad'];
                $disponible = (int) ($producto?->stock ?? 0) - (int) $apartadosActivos->get($id, 0);

                if (! $producto || $disponible < $cantidad) {
                    throw ValidationException::withMessages([
                        "items.{$id}" => [$producto
                            ? "No hay existencias suficientes de {$producto->nombre}; disponibles: " . max(0, $disponible) . '.'
                            : 'Uno de los productos ya no está disponible.'],
                    ]);
                }

                $precio = (float) $producto->precio;
                $importe = round($precio * $cantidad, 2);
                $total += $importe;
                $renglones[] = compact('producto', 'cantidad', 'precio', 'importe');
            }

            $pedido = $request->user()->pedidos()->create([
                'producto' => 'Pedido de ' . count($renglones) . ' producto(s)',
                'monto' => round($total, 2),
                'detalles' => $datos['observaciones'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'estado' => 'pendiente',
                'estado_pago' => 'pendiente',
            ]);

            foreach ($renglones as $renglon) {
                $renglon['producto']->decrement('stock', $renglon['cantidad']);
                $pedido->detallesPedido()->create([
                    'producto_id' => $renglon['producto']->id,
                    'producto' => $renglon['producto']->nombre,
                    'cantidad' => $renglon['cantidad'],
                    'precio' => $renglon['precio'],
                    'importe' => $renglon['importe'],
                ]);
            }

            return $pedido->load('detallesPedido');
        });

        return response()->json([
            'message' => 'Pedido creado exitosamente.',
            'data' => new PedidoResource($pedido->loadMissing('detallesPedido')),
        ], 201);
    }

    /**
     * Muestra el detalle de un pedido propio (Valida propiedad vía Policy).
     * Endpoint: GET /api/v1/client/mis-registros/{pedido}
     */
    public function show(Pedido $pedido): JsonResponse
    {
        $this->authorize('view', $pedido);

        return response()->json([
            'data' => new PedidoResource($pedido),
        ], 200);
    }

    /**
     * Actualiza un pedido propio (Valida propiedad vía Policy).
     * Endpoint: PUT/PATCH /api/v1/client/mis-registros/{pedido}
     */
    public function update(Request $request, Pedido $pedido): JsonResponse
    {
        $this->authorize('update', $pedido);

        $datos = $request->validate([
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $pedido->update($datos);

        return response()->json([
            'message' => 'Pedido actualizado correctamente.',
            'data'    => new PedidoResource($pedido),
        ], 200);
    }

    /**
     * Cancela/Elimina un pedido propio (Valida propiedad y estado cancelable vía Policy).
     * Endpoint: DELETE /api/v1/client/mis-registros/{pedido}
     */
    public function destroy(Pedido $pedido): JsonResponse
    {
        $this->authorize('delete', $pedido);

        DB::transaction(function () use ($pedido) {
            $pedido = Pedido::query()->with('detallesPedido')->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== 'pendiente') {
                throw ValidationException::withMessages([
                    'pedido' => ['Este pedido ya no se puede cancelar.'],
                ]);
            }

            foreach ($pedido->detallesPedido as $detalle) {
                if ($detalle->producto_id) {
                    Producto::withTrashed()->whereKey($detalle->producto_id)->increment('stock', $detalle->cantidad);
                }
            }

            $pedido->update(['estado' => 'cancelado']);
        });

        return response()->json([
            'message' => 'Pedido cancelado correctamente.',
        ], 200);
    }
}
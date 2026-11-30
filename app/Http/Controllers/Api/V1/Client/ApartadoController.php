<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreApartadoRequest;
use App\Models\Apartado;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApartadoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Apartado::query()
            ->where('user_id', $request->user()->id)
            ->where('estado', 'Pendiente')
            ->where('fecha_limite', '<=', now())
            ->update(['estado' => 'Expirado']);

        return response()->json([
            'data' => $request->user()->apartados()->with('producto')->latest()->get(),
        ]);
    }

    public function store(StoreApartadoRequest $request): JsonResponse
    {
        $datos = $request->validated();
        if (Carbon::parse($datos['fecha_limite'])->gt(now()->addDays(7))) {
            throw ValidationException::withMessages([
                'fecha_limite' => ['La fecha límite no puede exceder los próximos 7 días.'],
            ]);
        }

        $apartado = DB::transaction(function () use ($request, $datos) {
            $producto = Producto::query()->lockForUpdate()->find($datos['producto_id']);
            if (! $producto) {
                throw ValidationException::withMessages([
                    'producto_id' => ['El producto ya no está disponible.'],
                ]);
            }

            $reservado = Apartado::query()
                ->where('producto_id', $producto->id)
                ->where('estado', 'Pendiente')
                ->where('fecha_limite', '>', now())
                ->sum('cantidad');
            $disponible = max(0, $producto->stock - $reservado);
            if ($datos['cantidad'] > $disponible) {
                throw ValidationException::withMessages([
                    'cantidad' => ["Solo quedan {$disponible} unidades disponibles para apartar."],
                ]);
            }

            return $request->user()->apartados()->create([
                'producto_id' => $producto->id,
                'cantidad' => $datos['cantidad'],
                'fecha_limite' => $datos['fecha_limite'],
                'estado' => 'Pendiente',
            ])->load('producto');
        });

        return response()->json([
            'message' => 'Producto apartado hasta la fecha indicada.',
            'data' => $apartado,
        ], 201);
    }

    public function cancelar(Request $request, int $apartado): JsonResponse
    {
        $registro = $request->user()->apartados()->findOrFail($apartado);
        if ($registro->estado === 'Pendiente' && $registro->fecha_limite->lte(now())) {
            $registro->update(['estado' => 'Expirado']);
        }
        if ($registro->estado !== 'Pendiente') {
            throw ValidationException::withMessages([
                'apartado' => ['Solo se pueden cancelar apartados pendientes.'],
            ]);
        }

        $registro->update(['estado' => 'Cancelado']);

        return response()->json(['message' => 'Apartado cancelado correctamente.']);
    }
}

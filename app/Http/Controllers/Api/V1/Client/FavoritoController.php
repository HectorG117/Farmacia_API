<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Favorito;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoritoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->favoritos()->with('producto')->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'origen' => ['sometimes', 'in:manual,receta'],
        ]);

        $favorito = Favorito::firstOrCreate(
            ['user_id' => $request->user()->id, 'producto_id' => $datos['producto_id']],
            ['origen' => $datos['origen'] ?? 'manual']
        )->load('producto');

        return response()->json(['data' => $favorito], 201);
    }

    public function destroy(Request $request, int $producto): JsonResponse
    {
        $request->user()->favoritos()->where('producto_id', $producto)->delete();

        return response()->json(['message' => 'Producto eliminado de favoritos.']);
    }
}

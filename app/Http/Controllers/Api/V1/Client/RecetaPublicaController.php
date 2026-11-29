<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminProductoResource;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Support\RespuestaApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Consulta pública de una receta médica (Actividad 5.7 · Lista de deseos).
 *
 * El visitante todavía no inicia sesión, así que para ver los medicamentos que le
 * recetó el doctor en su cita debe proporcionar DOS datos: el folio de la receta y
 * el correo con el que está registrado como paciente. Con solo el folio no basta,
 * para que nadie pueda ver recetas ajenas probando números consecutivos.
 *
 * Endpoint (sin Authorization: Bearer, con límite de intentos):
 *   POST /api/v1/client/recetas/consulta   { "folio": 12, "email": "paciente@correo.com" }
 *
 * Se usa POST para que el correo no viaje en la URL ni quede en el historial.
 */
class RecetaPublicaController extends Controller
{
    public function consultar(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'folio' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:150'],
        ], [
            'folio.required' => 'Escribe el folio de tu receta.',
            'folio.integer' => 'El folio solo contiene números.',
            'folio.min' => 'El folio no es válido.',
            'email.required' => 'Escribe el correo con el que te registraste como paciente.',
            'email.email' => 'El correo no tiene un formato válido.',
        ]);

        if ($validador->fails()) {
            return RespuestaApi::error('Los datos enviados no son válidos', 422, $validador->errors());
        }

        $correo = mb_strtolower(trim($request->input('email')));

        $receta = Receta::with(['medico.usuario', 'medico.especialidad', 'detalles.producto', 'paciente'])
            ->where('id_receta', (int) $request->input('folio'))
            ->whereHas('paciente', fn ($q) => $q->whereRaw('LOWER(email) = ?', [$correo]))
            ->first();

        // Mismo mensaje si no existe el folio o si el correo no coincide
        if (! $receta) {
            return RespuestaApi::error('No encontramos una receta con ese folio y correo', 404);
        }

        return RespuestaApi::exito('Receta encontrada', [
            'folio' => $receta->id_receta,
            'estado' => $receta->estado,
            'vigente' => $receta->estado === 'Vigente',
            'fecha_emision' => $receta->fecha_emision?->toIso8601String(),
            'medico' => [
                'id' => $receta->medico?->id_medico,
                'nombre' => $receta->medico?->nombre_completo,
                'especialidad' => $receta->medico?->especialidad?->nombre,
            ],
            'indicaciones_generales' => $receta->indicaciones_generales,
            'medicamentos' => $receta->detalles->map(function (RecetaDetalle $d) {
                $producto = $d->producto;

                return [
                    'producto_id' => $d->producto_id,
                    'cantidad' => (int) $d->cantidad,
                    'dosis' => $d->dosis,
                    'frecuencia' => $d->frecuencia,
                    'duracion' => $d->duracion,
                    'instrucciones' => $d->instrucciones,
                    // Disponibilidad actual del producto en el catálogo
                    'en_catalogo' => $producto && ! $producto->trashed(),
                    'producto' => $producto && ! $producto->trashed()
                        ? (new AdminProductoResource($producto))->resolve()
                        : null,
                ];
            })->values(),
        ]);
    }
}

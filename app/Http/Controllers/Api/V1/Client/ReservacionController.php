<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreReservacionRequest;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Reservacion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->reservaciones()->with('medico.usuario', 'medico.especialidad')->latest()->get(),
        ]);
    }

    public function store(StoreReservacionRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $zona = AgendaController::ZONA;
        $hoy = now($zona)->startOfDay();
        $fecha = Carbon::createFromFormat('!Y-m-d', $datos['fecha'], $zona);
        if ($fecha->lt($hoy) || $fecha->gt($hoy->copy()->addDays(AgendaController::DIAS_MAXIMOS))) {
            throw ValidationException::withMessages([
                'fecha' => ['La fecha debe estar entre hoy y los próximos ' . AgendaController::DIAS_MAXIMOS . ' días.'],
            ]);
        }

        $hora = $datos['hora'];
        $bloques = AgendaController::HORARIO[$fecha->dayOfWeek] ?? [];
        $esHorarioAtencion = false;
        foreach ($bloques as [$inicio, $fin]) {
            $minutos = ((int) substr($inicio, 0, 2) * 60) + (int) substr($inicio, 3, 2);
            $finMinutos = ((int) substr($fin, 0, 2) * 60) + (int) substr($fin, 3, 2);
            $solicitados = ((int) substr($hora, 0, 2) * 60) + (int) substr($hora, 3, 2);
            if ($solicitados >= $minutos && $solicitados < $finMinutos
                && ($solicitados - $minutos) % AgendaController::MINUTOS_POR_CITA === 0) {
                $esHorarioAtencion = true;
                break;
            }
        }

        $inicioCita = Carbon::createFromFormat('Y-m-d H:i', "{$datos['fecha']} {$hora}", $zona);
        if (! $esHorarioAtencion || $inicioCita->lte(now($zona))) {
            throw ValidationException::withMessages([
                'hora' => ['El horario elegido no está dentro de la agenda disponible.'],
            ]);
        }

        $reservacion = DB::transaction(function () use ($request, $datos, $fecha, $hora) {
            $medico = Medico::query()->with('usuario')->whereKey($datos['medico_id'])->lockForUpdate()->first();
            if (! $medico || ! $medico->usuario?->activo) {
                throw ValidationException::withMessages([
                    'medico_id' => ['El médico no existe o no está disponible.'],
                ]);
            }

            $citaExistente = Cita::activas()
                ->where('medico_id', $medico->id_medico)
                ->whereDate('fecha', $fecha->toDateString())
                ->whereTime('hora', $hora . ':00')
                ->exists();
            $reservacionExistente = Reservacion::query()
                ->where('medico_id', $medico->id_medico)
                ->whereDate('fecha', $fecha->toDateString())
                ->whereTime('hora', $hora . ':00')
                ->where('estado', '!=', 'Cancelada')
                ->exists();

            if ($citaExistente || $reservacionExistente) {
                throw ValidationException::withMessages([
                    'hora' => ['Ese horario acaba de ocuparse. Elige otro.'],
                ]);
            }

            return $request->user()->reservaciones()->create([
                'medico_id' => $medico->id_medico,
                'fecha' => $fecha->toDateString(),
                'hora' => $hora,
                'estado' => 'Pendiente',
                'observaciones' => $datos['observaciones'] ?? null,
            ])->load('medico.usuario', 'medico.especialidad');
        });

        return response()->json([
            'message' => 'Reservación creada y asociada a tu cuenta.',
            'data' => $reservacion,
        ], 201);
    }

    public function cancelar(Request $request, int $reservacion): JsonResponse
    {
        $registro = $request->user()->reservaciones()->findOrFail($reservacion);
        if ($registro->estado !== 'Pendiente') {
            throw ValidationException::withMessages([
                'reservacion' => ['Solo se pueden cancelar reservaciones pendientes.'],
            ]);
        }

        $registro->update(['estado' => 'Cancelada']);

        return response()->json(['message' => 'Reservación cancelada correctamente.']);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Reservacion;
use App\Support\RespuestaApi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Agenda pública de citas (Actividad 5.7).
 *
 * El visitante, SIN iniciar sesión, puede consultar los médicos activos y los
 * horarios libres de cada uno. La solicitud de cita se guarda temporalmente en
 * el navegador (cookie) y se confirmará cuando el paciente se registre.
 *
 * Endpoints (sin Authorization: Bearer):
 *   GET /api/v1/client/medicos?especialidad={id}
 *   GET /api/v1/client/medicos/{id}
 *   GET /api/v1/client/medicos/{id}/disponibilidad?fecha=YYYY-MM-DD
 */
class AgendaController extends Controller
{
    /** Días que se pueden consultar hacia adelante. */
    public const DIAS_MAXIMOS = 60;

    /** Duración de cada consulta en minutos. */
    public const MINUTOS_POR_CITA = 30;

    /** La app trabaja en UTC; la agenda de la farmacia se calcula con la hora local. */
    public const ZONA = 'America/Mexico_City';

    /**
     * Horario de atención por día de la semana (Carbon: 0 = domingo ... 6 = sábado).
     * Cada bloque es [inicio, fin) en formato HH:MM.
     */
    public const HORARIO = [
        1 => [['09:00', '14:00'], ['16:00', '19:00']],
        2 => [['09:00', '14:00'], ['16:00', '19:00']],
        3 => [['09:00', '14:00'], ['16:00', '19:00']],
        4 => [['09:00', '14:00'], ['16:00', '19:00']],
        5 => [['09:00', '14:00'], ['16:00', '19:00']],
        6 => [['09:00', '13:00']],
    ];

    /** Lista de médicos activos, opcionalmente filtrada por especialidad. */
    public function medicos(Request $request): JsonResponse
    {
        $medicos = Medico::activos()
            ->with(['usuario', 'especialidad'])
            ->when(
                $request->filled('especialidad') && ctype_digit((string) $request->especialidad),
                fn ($q) => $q->where('especialidad_id', (int) $request->especialidad)
            )
            ->get()
            ->sortBy(fn (Medico $m) => $m->nombre_completo)
            ->values()
            ->map(fn (Medico $m) => $this->mapearMedico($m));

        return RespuestaApi::exito('Médicos disponibles para agendar', [
            'medicos' => $medicos,
            'horario' => $this->horarioLegible(),
            'minutos_por_cita' => self::MINUTOS_POR_CITA,
            'dias_maximos' => self::DIAS_MAXIMOS,
        ]);
    }

    /** Datos públicos de un médico (se usa para refrescar las solicitudes guardadas). */
    public function medico(int $id): JsonResponse
    {
        $medico = Medico::activos()->with(['usuario', 'especialidad'])->find($id);

        if (! $medico) {
            return RespuestaApi::error('El médico no existe o no está disponible', 404);
        }

        return RespuestaApi::exito('Médico encontrado', $this->mapearMedico($medico));
    }

    /** Horarios libres de un médico en una fecha. */
    public function disponibilidad(Request $request, int $id): JsonResponse
    {
        $medico = Medico::activos()->with(['usuario', 'especialidad'])->find($id);

        if (! $medico) {
            return RespuestaApi::error('El médico no existe o no está disponible', 404);
        }

        $hoy = now(self::ZONA)->startOfDay();
        $limite = $hoy->copy()->addDays(self::DIAS_MAXIMOS);

        $validador = Validator::make($request->query(), [
            'fecha' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . $hoy->toDateString(),
                'before_or_equal:' . $limite->toDateString(),
            ],
        ], [
            'fecha.required' => 'Indica la fecha de la cita.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'fecha.after_or_equal' => 'No se pueden agendar citas en fechas pasadas.',
            'fecha.before_or_equal' => 'Solo se pueden consultar fechas dentro de los próximos ' . self::DIAS_MAXIMOS . ' días.',
        ]);

        if ($validador->fails()) {
            return RespuestaApi::error('Los datos enviados no son válidos', 422, $validador->errors());
        }

        $fecha = Carbon::createFromFormat('Y-m-d', $request->query('fecha'), self::ZONA)->startOfDay();
        $bloques = self::HORARIO[$fecha->dayOfWeek] ?? [];

        // Horas ya ocupadas por citas activas (las canceladas liberan el horario)
        $ocupadas = Cita::activas()
            ->where('medico_id', $medico->id_medico)
            ->whereDate('fecha', $fecha->toDateString())
            ->pluck('hora')
            ->map(fn ($hora) => substr((string) $hora, 0, 5))
            ->merge(
                Reservacion::query()
                    ->where('medico_id', $medico->id_medico)
                    ->whereDate('fecha', $fecha->toDateString())
                    ->where('estado', '!=', 'Cancelada')
                    ->pluck('hora')
                    ->map(fn ($hora) => substr((string) $hora, 0, 5))
            )
            ->unique()
            ->values()
            ->all();

        $ahora = now(self::ZONA);
        $horarios = [];

        foreach ($bloques as [$inicio, $fin]) {
            $actual = $fecha->copy()->setTimeFromTimeString($inicio);
            $termino = $fecha->copy()->setTimeFromTimeString($fin);

            while ($actual->lt($termino)) {
                $hora = $actual->format('H:i');
                $pasada = $actual->lte($ahora);
                $ocupada = in_array($hora, $ocupadas, true);

                $horarios[] = [
                    'hora' => $hora,
                    'disponible' => ! $pasada && ! $ocupada,
                    'motivo' => $ocupada ? 'ocupado' : ($pasada ? 'pasado' : null),
                ];

                $actual->addMinutes(self::MINUTOS_POR_CITA);
            }
        }

        $libres = count(array_filter($horarios, fn ($h) => $h['disponible']));

        return RespuestaApi::exito(
            $bloques ? 'Horarios del médico' : 'El médico no atiende ese día',
            [
                'medico' => $this->mapearMedico($medico),
                'fecha' => $fecha->toDateString(),
                'atiende' => (bool) $bloques,
                'libres' => $libres,
                'horarios' => $horarios,
            ]
        );
    }

    /** Solo datos públicos: sin correo, teléfono ni cédula completa. */
    private function mapearMedico(Medico $m): array
    {
        return [
            'id' => $m->id_medico,
            'nombre' => $m->nombre_completo,
            'especialidad_id' => $m->especialidad_id,
            'especialidad' => $m->especialidad?->nombre,
            'consultorio' => $m->consultorio,
        ];
    }

    private function horarioLegible(): array
    {
        $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];

        return collect(self::HORARIO)->map(fn ($bloques, $dia) => [
            'dia' => $dias[$dia],
            'bloques' => array_map(fn ($b) => "{$b[0]} - {$b[1]}", $bloques),
        ])->values()->all();
    }
}

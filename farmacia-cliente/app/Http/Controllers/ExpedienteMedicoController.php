<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\ExpedienteMedico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExpedienteMedicoController extends Controller
{
    // Listado de expedientes con búsqueda por paciente o diagnóstico
    public function index(Request $request)
    {
        $buscar = trim((string) $request->buscar);

        $expedientes = ExpedienteMedico::with(['cita.paciente', 'cita.medico.usuario'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('diagnostico', 'like', "%{$buscar}%")
                        ->orWhereHas('cita.paciente', fn ($p) => $p
                            ->where('nombre', 'like', "%{$buscar}%")
                            ->orWhere('apellido', 'like', "%{$buscar}%"));
                });
            })
            ->latest('fecha')
            ->get();

        return view('expedientes.index', compact('expedientes', 'buscar'));
    }

    // Formulario de registro. Puede llegar con ?cita=ID desde el detalle de una cita
    public function create(Request $request)
    {
        $citas = $this->citasDisponibles();
        $citaSeleccionada = $request->integer('cita') ?: null;

        if ($citas->isEmpty()) {
            return redirect()->route('admin.expedientes.index')
                ->with('error', 'No hay citas pendientes de expediente. Primero agenda una cita.');
        }

        return view('expedientes.create', compact('citas', 'citaSeleccionada'));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $cita = Cita::find($datos['id_cita']);

        if ($cita->estado === 'Cancelada') {
            return back()->withInput()
                ->withErrors(['id_cita' => 'No se puede registrar un expediente para una cita cancelada.']);
        }

        $expediente = DB::transaction(function () use ($datos, $cita) {
            $expediente = ExpedienteMedico::create($datos);
            // Al registrar el expediente, la cita queda como completada
            $cita->update(['estado' => 'Completada']);

            return $expediente;
        });

        return redirect()->route('admin.expedientes.show', $expediente->id_expediente)
            ->with('status', '¡Expediente médico registrado correctamente! La cita se marcó como completada.');
    }

    public function show(int $id)
    {
        $expediente = ExpedienteMedico::with(['cita.paciente', 'cita.medico.usuario', 'cita.medico.especialidad'])->find($id);

        if (!$expediente) {
            return redirect()->route('admin.expedientes.index')
                ->with('error', 'El expediente solicitado no existe.');
        }

        return view('expedientes.show', compact('expediente'));
    }

    public function edit(int $id)
    {
        $expediente = ExpedienteMedico::with(['cita.paciente', 'cita.medico.usuario'])->find($id);

        if (!$expediente) {
            return redirect()->route('admin.expedientes.index')
                ->with('error', 'El expediente solicitado no existe.');
        }

        return view('expedientes.edit', compact('expediente'));
    }

    // La cita de un expediente no se cambia; solo su contenido clínico
    public function update(Request $request, int $id)
    {
        $expediente = ExpedienteMedico::find($id);

        if (!$expediente) {
            return redirect()->route('admin.expedientes.index')
                ->with('error', 'El expediente que intentas actualizar no existe.');
        }

        $datos = $this->validar($request, $expediente);
        unset($datos['id_cita']);

        $expediente->update($datos);

        return redirect()->route('admin.expedientes.show', $expediente->id_expediente)
            ->with('status', '¡Expediente actualizado correctamente!');
    }

    public function destroy(int $id)
    {
        $expediente = ExpedienteMedico::with('cita')->find($id);

        if (!$expediente) {
            return redirect()->route('admin.expedientes.index')
                ->with('error', 'El expediente que intentas eliminar no existe.');
        }

        DB::transaction(function () use ($expediente) {
            // Sin expediente, la cita vuelve a quedar confirmada (pendiente de atender)
            $expediente->cita?->update(['estado' => 'Confirmada']);
            $expediente->delete();
        });

        return redirect()->route('admin.expedientes.index')
            ->with('status', "El expediente #{$id} fue eliminado y su cita volvió a estado \"Confirmada\".");
    }

    // ------------------------------------------------------------------

    // Citas no canceladas que todavía no tienen expediente
    private function citasDisponibles()
    {
        return Cita::with(['paciente', 'medico.usuario'])
            ->activas()
            ->whereDoesntHave('expediente')
            ->orderByDesc('fecha')
            ->orderBy('hora')
            ->get();
    }

    private function validar(Request $request, ?ExpedienteMedico $expediente = null): array
    {
        return $request->validate([
            'id_cita'       => $expediente
                ? 'nullable'
                : ['required', 'integer', 'exists:citas,id_cita', Rule::unique('expediente_medico', 'id_cita')],
            'fecha'         => 'required|date|before_or_equal:now',
            'diagnostico'   => 'required|string|min:3|max:2000',
            'tratamiento'   => 'required|string|min:3|max:2000',
            'observaciones' => 'nullable|string|max:2000',
        ], [
            'id_cita.unique'        => 'Esa cita ya tiene un expediente registrado.',
            'fecha.before_or_equal' => 'La fecha del expediente no puede ser futura.',
        ], [
            'id_cita' => 'cita',
        ]);
    }
}

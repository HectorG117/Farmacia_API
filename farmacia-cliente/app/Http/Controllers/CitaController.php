<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    // Listado de citas con filtros opcionales por estado, fecha y médico
    public function index(Request $request)
    {
        $citas = Cita::with(['paciente', 'medico.usuario', 'expediente'])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('fecha'), fn ($q) => $q->whereDate('fecha', $request->fecha))
            ->when($request->filled('medico_id'), fn ($q) => $q->where('medico_id', $request->medico_id))
            ->orderByDesc('fecha')
            ->orderBy('hora')
            ->get();

        $medicos = $this->medicos();

        return view('citas.index', compact('citas', 'medicos'));
    }

    public function create()
    {
        return view('citas.create', [
            'medicos'   => $this->medicos(soloActivos: true),
            'pacientes' => $this->pacientes(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        Cita::create($datos);

        return redirect()->route('admin.citas.index')
            ->with('status', '¡Cita agendada correctamente!');
    }

    public function show(int $id)
    {
        $cita = Cita::with(['paciente', 'medico.usuario', 'medico.especialidad', 'expediente'])->find($id);

        if (!$cita) {
            return redirect()->route('admin.citas.index')
                ->with('error', 'La cita solicitada no existe.');
        }

        return view('citas.show', compact('cita'));
    }

    public function edit(int $id)
    {
        $cita = Cita::find($id);

        if (!$cita) {
            return redirect()->route('admin.citas.index')
                ->with('error', 'La cita solicitada no existe.');
        }

        return view('citas.edit', [
            'cita'      => $cita,
            'medicos'   => $this->medicos(soloActivos: true, incluirId: $cita->medico_id),
            'pacientes' => $this->pacientes($cita->paciente_id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $cita = Cita::find($id);

        if (!$cita) {
            return redirect()->route('admin.citas.index')
                ->with('error', 'La cita que intentas actualizar no existe.');
        }

        $datos = $this->validar($request, $cita);

        // Una cita con expediente ya fue completada: no se puede cancelar ni regresar a pendiente
        if ($cita->expediente && $datos['estado'] !== 'Completada') {
            return back()->withInput()
                ->withErrors(['estado' => 'Esta cita ya tiene expediente médico, su estado debe ser "Completada".']);
        }

        $cita->update($datos);

        return redirect()->route('admin.citas.show', $cita->id_cita)
            ->with('status', '¡Cita actualizada correctamente!');
    }

    public function destroy(int $id)
    {
        $cita = Cita::with('expediente')->find($id);

        if (!$cita) {
            return redirect()->route('admin.citas.index')
                ->with('error', 'La cita que intentas eliminar no existe.');
        }

        if ($cita->expediente) {
            return redirect()->route('admin.citas.show', $cita->id_cita)
                ->with('error', 'No se puede eliminar una cita que ya tiene expediente médico. Puedes eliminar primero el expediente.');
        }

        $cita->delete();

        return redirect()->route('admin.citas.index')
            ->with('status', "La cita #{$id} fue eliminada.");
    }

    // ------------------------------------------------------------------

    // $soloActivos: para agendar solo se ofrecen médicos activos (+ el de la cita al editar)
    private function medicos(bool $soloActivos = false, ?int $incluirId = null)
    {
        return Medico::with(['usuario', 'especialidad'])
            ->when($soloActivos, fn ($q) => $q->where(fn ($q) => $q
                ->activos()
                ->when($incluirId, fn ($q) => $q->orWhere('id_medico', $incluirId))))
            ->get()
            ->sortBy(fn ($medico) => $medico->usuario->nombre ?? '');
    }

    // Usuarios activos que no son médicos (+ el paciente actual al editar, aunque esté inactivo)
    private function pacientes(?int $incluirId = null)
    {
        return Usuario::whereDoesntHave('medico')
            ->where(fn ($q) => $q->where('activo', true)->when($incluirId, fn ($q) => $q->orWhere('id_usuario', $incluirId)))
            ->orderBy('nombre')
            ->orderBy('apellido')
            ->get();
    }

    private function validar(Request $request, ?Cita $cita = null): array
    {
        $datos = $request->validate([
            'paciente_id' => 'required|integer|exists:usuarios,id_usuario',
            'medico_id'   => 'required|integer|exists:medicos,id_medico',
            'fecha'       => $cita ? 'required|date' : 'required|date|after_or_equal:today',
            'hora'        => 'required|date_format:H:i',
            'estado'      => ['required', Rule::in(Cita::ESTADOS)],
            'motivo'      => 'nullable|string|max:1000',
        ], [
            'fecha.after_or_equal' => 'No se pueden agendar citas en fechas pasadas.',
        ], [
            'paciente_id' => 'paciente',
            'medico_id'   => 'médico',
            'motivo'      => 'motivo de consulta',
        ]);

        // El médico no puede tener dos citas activas a la misma fecha y hora
        if ($datos['estado'] !== 'Cancelada') {
            $ocupado = Cita::activas()
                ->where('medico_id', $datos['medico_id'])
                ->whereDate('fecha', $datos['fecha'])
                ->where('hora', 'like', $datos['hora'] . '%')
                ->when($cita, fn ($q) => $q->where('id_cita', '!=', $cita->id_cita))
                ->exists();

            if ($ocupado) {
                throw ValidationException::withMessages([
                    'hora' => 'El médico ya tiene una cita agendada en esa fecha y hora. Elige otro horario.',
                ]);
            }
        }

        return $datos;
    }
}

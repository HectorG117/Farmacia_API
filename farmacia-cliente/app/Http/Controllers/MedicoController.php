<?php

namespace App\Http\Controllers;

use App\Models\Especialidad;
use App\Models\Medico;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MedicoController extends Controller
{
    // Listado de médicos con búsqueda y filtro por especialidad
    public function index(Request $request)
    {
        $buscar = trim((string) $request->buscar);

        $medicos = Medico::with(['usuario', 'especialidad'])
            ->withCount([
                'citas as citas_proximas_count' => fn ($q) => $q->activas()
                    ->where('estado', '!=', 'Completada')
                    ->whereDate('fecha', '>=', today()),
                'recetas',
            ])
            ->when($request->filled('especialidad_id'), fn ($q) => $q->where('especialidad_id', $request->especialidad_id))
            ->when($request->estado === 'activos', fn ($q) => $q->activos())
            ->when($request->estado === 'inactivos', fn ($q) => $q->whereHas('usuario', fn ($u) => $u->where('activo', false)))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('cedula', 'like', "%{$buscar}%")
                        ->orWhere('consultorio', 'like', "%{$buscar}%")
                        ->orWhereHas('usuario', fn ($u) => $u
                            ->where('nombre', 'like', "%{$buscar}%")
                            ->orWhere('apellido', 'like', "%{$buscar}%")
                            ->orWhere('email', 'like', "%{$buscar}%"));
                });
            })
            ->get()
            ->sortBy(fn ($m) => $m->usuario->nombre ?? '');

        $especialidades = Especialidad::orderBy('nombre')->get();

        return view('medicos.index', compact('medicos', 'especialidades', 'buscar'));
    }

    public function create()
    {
        return view('medicos.create', [
            'especialidades'      => Especialidad::orderBy('nombre')->get(),
            'usuariosDisponibles' => $this->usuariosDisponibles(),
        ]);
    }

    // Registra al médico. Puede crear su cuenta de usuario o vincular una existente
    public function store(Request $request)
    {
        $usuarioNuevo = $request->input('tipo_usuario', 'nuevo') === 'nuevo';

        $reglas = $this->reglasProfesionales() + ['tipo_usuario' => 'required|in:nuevo,existente'];

        $reglas += $usuarioNuevo
            ? $this->reglasUsuario() + ['password' => 'required|string|min:8|confirmed']
            : ['id_usuario' => [
                'required', 'integer',
                Rule::exists('usuarios', 'id_usuario'),
                Rule::unique('medicos', 'id_usuario'),
            ]];

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());

        $medico = DB::transaction(function () use ($datos, $usuarioNuevo) {
            if ($usuarioNuevo) {
                $usuario = Usuario::create([
                    'nombre'   => $datos['nombre'],
                    'apellido' => $datos['apellido'],
                    'email'    => $datos['email'],
                    'telefono' => $datos['telefono'] ?? null,
                    'password' => Hash::make($datos['password']),
                    'activo'   => (bool) ($datos['activo'] ?? true),
                ]);
            } else {
                $usuario = Usuario::find($datos['id_usuario']);
            }

            $this->asignarRolMedico($usuario);

            return Medico::create([
                'id_usuario'      => $usuario->id_usuario,
                'cedula'          => $datos['cedula'],
                'especialidad_id' => $datos['especialidad_id'],
                'consultorio'     => $datos['consultorio'],
            ]);
        });

        return redirect()->route('admin.medicos.show', $medico->id_medico)
            ->with('status', '¡Médico registrado correctamente!');
    }

    // Perfil del médico con estadísticas, próximas citas y últimas recetas
    public function show(int $id)
    {
        $medico = Medico::with(['usuario', 'especialidad'])->find($id);

        if (!$medico) {
            return redirect()->route('admin.medicos.index')
                ->with('error', 'El médico solicitado no existe.');
        }

        $conteoCitas = $medico->citas()
            ->select('estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $estadisticas = [
            'Citas totales' => $conteoCitas->sum(),
            'Pendientes'    => ($conteoCitas['Pendiente'] ?? 0) + ($conteoCitas['Confirmada'] ?? 0),
            'Completadas'     => $conteoCitas['Completada'] ?? 0,
            'Recetas'       => $medico->recetas()->count(),
        ];

        $proximasCitas = $medico->citas()
            ->with('paciente')
            ->whereIn('estado', ['Pendiente', 'Confirmada'])
            ->whereDate('fecha', '>=', today())
            ->orderBy('fecha')
            ->orderBy('hora')
            ->limit(5)
            ->get();

        $ultimasRecetas = $medico->recetas()
            ->with('paciente')
            ->withCount('detalles')
            ->latest('fecha_emision')
            ->limit(5)
            ->get();

        return view('medicos.show', compact('medico', 'estadisticas', 'proximasCitas', 'ultimasRecetas'));
    }

    public function edit(int $id)
    {
        $medico = Medico::with('usuario')->find($id);

        if (!$medico) {
            return redirect()->route('admin.medicos.index')
                ->with('error', 'El médico solicitado no existe.');
        }

        return view('medicos.edit', [
            'medico'         => $medico,
            'especialidades' => Especialidad::orderBy('nombre')->get(),
        ]);
    }

    // Actualiza los datos profesionales y los de su cuenta de usuario
    public function update(Request $request, int $id)
    {
        $medico = Medico::with('usuario')->find($id);

        if (!$medico) {
            return redirect()->route('admin.medicos.index')
                ->with('error', 'El médico que intentas actualizar no existe.');
        }

        $reglas = $this->reglasProfesionales($medico)
            + $this->reglasUsuario($medico->id_usuario)
            + ['password' => 'nullable|string|min:8|confirmed'];

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());

        DB::transaction(function () use ($medico, $datos, $request) {
            $datosUsuario = [
                'nombre'   => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'email'    => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'activo'   => $request->boolean('activo'),
            ];

            if (!empty($datos['password'])) {
                $datosUsuario['password'] = Hash::make($datos['password']);
            }

            $medico->usuario->update($datosUsuario);

            $medico->update([
                'cedula'          => $datos['cedula'],
                'especialidad_id' => $datos['especialidad_id'],
                'consultorio'     => $datos['consultorio'],
            ]);
        });

        return redirect()->route('admin.medicos.show', $medico->id_medico)
            ->with('status', '¡Datos del médico actualizados correctamente!');
    }

    // Elimina el perfil de médico (la cuenta de usuario se conserva)
    public function destroy(int $id)
    {
        $medico = Medico::with('usuario')->find($id);

        if (!$medico) {
            return redirect()->route('admin.medicos.index')
                ->with('error', 'El médico que intentas eliminar no existe.');
        }

        if ($medico->tieneHistorial()) {
            return redirect()->route('admin.medicos.show', $medico->id_medico)
                ->with('error', 'No se puede eliminar a un médico que ya tiene citas o recetas registradas. En su lugar, edítalo y márcalo como inactivo.');
        }

        $nombre = $medico->nombre_completo;

        DB::transaction(function () use ($medico) {
            if ($rol = $this->rolMedico()) {
                $medico->usuario?->roles()->detach($rol->id_rol);
            }
            $medico->delete();
        });

        return redirect()->route('admin.medicos.index')
            ->with('status', "Se eliminó el perfil de médico de {$nombre}. Su cuenta de usuario se conserva.");
    }

    // ------------------------------------------------------------------

    // Usuarios que todavía no tienen perfil de médico
    private function usuariosDisponibles()
    {
        return Usuario::whereDoesntHave('medico')
            ->orderBy('nombre')
            ->orderBy('apellido')
            ->get();
    }

    private function rolMedico(): ?Rol
    {
        return Rol::whereIn('nombre', ['Medico', 'Médico', 'medico', 'médico'])->first();
    }

    // Si existe el rol "Medico" en la tabla roles, se le asigna al usuario
    private function asignarRolMedico(Usuario $usuario): void
    {
        if ($rol = $this->rolMedico()) {
            $usuario->roles()->syncWithoutDetaching([$rol->id_rol]);
        }
    }

    private function reglasProfesionales(?Medico $medico = null): array
    {
        return [
            'cedula'          => [
                'required', 'string', 'min:5', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('medicos', 'cedula')->ignore($medico?->id_medico, 'id_medico'),
            ],
            'especialidad_id' => 'required|integer|exists:especialidades,id_especialidad',
            'consultorio'     => 'required|string|max:100',
        ];
    }

    private function reglasUsuario(?int $idUsuario = null): array
    {
        return [
            'nombre'   => 'required|string|min:2|max:100',
            'apellido' => 'required|string|min:2|max:100',
            'email'    => [
                'required', 'email', 'max:150',
                Rule::unique('usuarios', 'email')->ignore($idUsuario, 'id_usuario'),
            ],
            'telefono' => 'nullable|string|max:20|regex:/^[0-9\s\+\-()]+$/',
            'activo'   => 'nullable|boolean',
        ];
    }

    private function mensajes(): array
    {
        return [
            'cedula.unique'      => 'Ya existe un médico registrado con esa cédula profesional.',
            'cedula.regex'       => 'La cédula solo puede contener letras, números y guiones.',
            'email.unique'       => 'Ese correo ya pertenece a otro usuario.',
            'id_usuario.unique'  => 'Ese usuario ya tiene un perfil de médico.',
            'telefono.regex'     => 'El teléfono solo puede contener números, espacios y los signos + - ( ).',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }

    private function atributos(): array
    {
        return [
            'cedula'          => 'cédula profesional',
            'especialidad_id' => 'especialidad',
            'id_usuario'      => 'usuario',
            'email'           => 'correo electrónico',
            'telefono'        => 'teléfono',
            'password'        => 'contraseña',
        ];
    }
}

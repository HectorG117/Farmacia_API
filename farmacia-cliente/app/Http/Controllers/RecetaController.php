<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GestionaRecetas;
use App\Models\Medico;
use App\Models\Receta;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecetaController extends Controller
{
    use GestionaRecetas;

    // Listado de recetas médicas
    public function index()
    {
        $recetas = Receta::with(['medico.usuario', 'paciente'])
            ->withCount('detalles')
            ->latest('fecha_emision')
            ->get();

        return view('recetas.index', compact('recetas'));
    }

    // Formulario para crear una receta
    public function create()
    {
        return view('recetas.create', $this->datosFormulario());
    }

    // Guardar la receta junto con sus productos e instrucciones
    public function store(Request $request)
    {
        $datos = $this->validarReceta($request, soloProductosActivos: true);

        DB::transaction(function () use ($datos) {
            $receta = Receta::create($this->datosEncabezado($datos));
            $this->guardarDetalles($receta, $datos);
        });

        return redirect()->route('admin.recetas-medicas.index')
            ->with('status', '¡Receta médica registrada correctamente!');
    }

    // Ver una receta completa (solo lectura)
    public function show(int $id)
    {
        $receta = Receta::with(['medico.usuario', 'medico.especialidad', 'paciente', 'detalles.producto'])->find($id);

        if (!$receta) {
            return redirect()->route('admin.recetas-medicas.index')
                ->with('error', 'La receta solicitada no existe.');
        }

        return view('recetas.show', compact('receta'));
    }

    // Formulario de edición con los datos existentes
    public function edit(int $id)
    {
        $receta = Receta::with('detalles.producto')->find($id);

        if (!$receta) {
            return redirect()->route('admin.recetas-medicas.index')
                ->with('error', 'La receta solicitada no existe.');
        }

        return view('recetas.edit', array_merge(
            $this->datosFormulario($receta),
            compact('receta')
        ));
    }

    // Actualizar la receta y reemplazar su listado de productos
    public function update(Request $request, int $id)
    {
        $receta = Receta::find($id);

        if (!$receta) {
            return redirect()->route('admin.recetas-medicas.index')
                ->with('error', 'La receta que intentas actualizar no existe.');
        }

        $datos = $this->validarReceta($request, soloProductosActivos: false);

        DB::transaction(function () use ($receta, $datos) {
            $receta->update($this->datosEncabezado($datos));
            $this->guardarDetalles($receta, $datos);
        });

        return redirect()->route('admin.recetas-medicas.show', $receta->id_receta)
            ->with('status', '¡Receta actualizada correctamente!');
    }

    // Eliminar la receta (sus productos se eliminan en cascada)
    public function destroy(int $id)
    {
        $receta = Receta::find($id);

        if (!$receta) {
            return redirect()->route('admin.recetas-medicas.index')
                ->with('error', 'La receta que intentas eliminar no existe.');
        }

        $receta->delete();

        return redirect()->route('admin.recetas-medicas.index')
            ->with('status', "La receta #{$id} fue eliminada.");
    }

    // ------------------------------------------------------------------
    // Métodos de apoyo
    // ------------------------------------------------------------------

    // Catálogos que necesita el formulario: médicos, pacientes y productos
    private function datosFormulario(?Receta $receta = null): array
    {
        // Solo médicos activos (+ el que emitió la receta al editar, aunque hoy esté inactivo)
        $medicos = Medico::with(['usuario', 'especialidad'])
            ->where(fn ($q) => $q->activos()->when($receta, fn ($q) => $q->orWhere('id_medico', $receta->medico_id)))
            ->get()
            ->sortBy(fn ($medico) => $medico->usuario->nombre ?? '');

        // Pacientes: usuarios activos que no están registrados como médicos
        $pacientes = Usuario::where('activo', true)
            ->whereDoesntHave('medico')
            ->orderBy('nombre')
            ->orderBy('apellido')
            ->get();

        $productos = $this->productosParaFormulario($receta);

        return compact('medicos', 'pacientes', 'productos');
    }
}

<?php

namespace Database\Seeders;

use App\Models\Especialidad;
use App\Models\Medico;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de prueba para la Actividad 5.7: productos del catálogo y médicos con agenda.
 *
 *   php artisan db:seed --class=CatalogoMedicosSeeder
 *
 * Se puede ejecutar varias veces: busca cada registro por su nombre / correo / cédula
 * y lo actualiza en lugar de duplicarlo. Las imágenes ya existen en public/pictures/Productos.
 */
class CatalogoMedicosSeeder extends Seeder
{
    /** Contraseña de prueba de las cuentas de médico (solo para desarrollo). */
    private const PASSWORD_MEDICOS = 'Medico2026!';

    public function run(): void
    {
        DB::transaction(function () {
            $this->productos();
            $especialidades = $this->especialidades();
            $this->medicos($especialidades);
        });

        $this->command?->info('Productos: ' . Producto::count() . ' · Especialidades: ' . Especialidad::count() . ' · Médicos: ' . Medico::count());
        $this->command?->line('Cuentas de médico: *@farmaciavital.test  ·  contraseña: ' . self::PASSWORD_MEDICOS);
    }

    private function productos(): void
    {
        $productos = [
            ['Paracetamol 500 mg (20 tabletas)',      35.50, 40, 'Medicamentos',       'pictures/Productos/paracetamol.webp'],
            ['Ibuprofeno 400 mg (10 tabletas)',       48.00,  4, 'Medicamentos',       'pictures/Productos/ibuprofeno.png'],
            ['Amoxicilina 500 mg (12 cápsulas)',     145.00, 15, 'Medicamentos',       'pictures/Productos/amoxicilina.webp'],
            ['Omeprazol 20 mg (14 cápsulas)',         89.90,  0, 'Medicamentos',       'pictures/Productos/omeprazol.png'],
            ['Suero oral 625 ml',                     32.00, 25, 'Medicamentos',       'pictures/Productos/suero.webp'],
            ['Vitamina C 1 g (30 tabletas)',         120.00, 18, 'Vitaminas',          'pictures/Productos/vitaminaC.jpg'],
            ['Complejo B (30 tabletas)',              95.00,  3, 'Vitaminas',          'pictures/Productos/complejoB.jpg'],
            ['Termómetro digital',                   199.00, 10, 'Equipo médico',      'pictures/Productos/termometro-digital.jpg'],
            ['Baumanómetro digital de brazo',        749.00,  6, 'Equipo médico',      'pictures/Productos/tensiometro.png'],
            ['Curitas (caja con 40)',                 42.00, 30, 'Material de curación', 'pictures/Productos/curitas.webp'],
        ];

        foreach ($productos as [$nombre, $precio, $stock, $categoria, $imagen]) {
            $producto = Producto::withTrashed()->updateOrCreate(
                ['nombre' => $nombre],
                compact('precio', 'stock', 'categoria', 'imagen')
            );

            if ($producto->trashed()) {
                $producto->restore();
            }
        }
    }

    /** @return array<string, int> nombre => id_especialidad */
    private function especialidades(): array
    {
        $especialidades = [
            'Medicina general' => 'Consulta de primer contacto, diagnóstico y tratamiento de padecimientos comunes.',
            'Pediatría'        => 'Atención médica de bebés, niñas, niños y adolescentes.',
            'Cardiología'      => 'Prevención y tratamiento de enfermedades del corazón y la presión arterial.',
            'Dermatología'     => 'Diagnóstico y tratamiento de afecciones de la piel, cabello y uñas.',
            'Ginecología'      => 'Salud reproductiva y control ginecológico de la mujer.',
        ];

        $ids = [];
        foreach ($especialidades as $nombre => $descripcion) {
            $ids[$nombre] = Especialidad::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion])->id_especialidad;
        }

        return $ids;
    }

    private function medicos(array $especialidades): void
    {
        $rol = Rol::whereIn('nombre', ['Medico', 'Médico', 'medico', 'médico'])->first()
            ?? Rol::create(['nombre' => 'Medico', 'descripcion' => 'Médico que atiende citas y emite recetas']);

        $medicos = [
            ['Ana',       'Ruiz Herrera',     'ana.ruiz@farmaciavital.test',       '3311112201', 'CED-4521873', 'Medicina general', 'Consultorio 101'],
            ['Luis',      'Gómez Navarro',    'luis.gomez@farmaciavital.test',     '3311112202', 'CED-5873214', 'Pediatría',        'Consultorio 102'],
            ['Mariana',   'Torres Salcedo',   'mariana.torres@farmaciavital.test', '3311112203', 'CED-6198452', 'Cardiología',      'Consultorio 201'],
            ['Jorge',     'Mendoza Ávila',    'jorge.mendoza@farmaciavital.test',  '3311112204', 'CED-7034519', 'Dermatología',     'Consultorio 202'],
            ['Sofía',     'Castillo Ibarra',  'sofia.castillo@farmaciavital.test', '3311112205', 'CED-8261937', 'Ginecología',      'Consultorio 203'],
            ['Ricardo',   'Lozano Peña',      'ricardo.lozano@farmaciavital.test', '3311112206', 'CED-9147365', 'Medicina general', 'Consultorio 103'],
        ];

        foreach ($medicos as [$nombre, $apellido, $email, $telefono, $cedula, $especialidad, $consultorio]) {
            $usuario = Usuario::updateOrCreate(
                ['email' => $email],
                [
                    'nombre'   => $nombre,
                    'apellido' => $apellido,
                    'telefono' => $telefono,
                    'password' => Hash::make(self::PASSWORD_MEDICOS),
                    'activo'   => true,
                ]
            );

            $usuario->roles()->syncWithoutDetaching([$rol->id_rol]);

            Medico::updateOrCreate(
                ['id_usuario' => $usuario->id_usuario],
                [
                    'cedula'          => $cedula,
                    'especialidad_id' => $especialidades[$especialidad],
                    'consultorio'     => $consultorio,
                ]
            );
        }
    }
}

<?php $__env->startSection('content'); ?>
    <?php
        $colorEstado = [
            'Pendiente'  => 'bg-orange-50 text-orange-700',
            'Confirmada' => 'bg-blue-50 text-blue-700',
            'Atendida'   => 'bg-teal-50 text-teal-700',
            'Cancelada'  => 'bg-red-50 text-red-700',
        ];
        $hayFiltros = request()->hasAny(['estado', 'fecha', 'medico_id']) && collect(request()->only(['estado', 'fecha', 'medico_id']))->filter()->isNotEmpty();
    ?>

    <div class="mx-auto max-w-7xl">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <a href="<?php echo e(route('admin.dashboard')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">← Resumen</a>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Citas</h1>
                <p class="mt-2 text-slate-500">Consulta y programa las citas médicas de los pacientes.</p>
            </div>
            <a href="<?php echo e(route('citas.create')); ?>" class="inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800">+ Agendar cita</a>
        </div>

        <?php if(session('exito')): ?>
            <div class="mb-6 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800"><?php echo e(session('exito')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"><?php echo e(session('error')); ?></div>
        <?php endif; ?>

        <section class="admin-panel overflow-hidden rounded-xl">
            
            <form method="GET" action="<?php echo e(route('citas.index')); ?>" class="grid gap-3 border-b border-slate-200 p-5 md:grid-cols-[1fr_1fr_1.4fr_auto] md:items-end">
                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-600">Estado</span>
                    <select class="admin-field" name="estado">
                        <option value="">Todos</option>
                        <?php $__currentLoopData = \App\Models\Cita::ESTADOS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $estado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($estado); ?>" <?php if(request('estado') === $estado): echo 'selected'; endif; ?>><?php echo e($estado); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>
                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-600">Fecha</span>
                    <input class="admin-field" type="date" name="fecha" value="<?php echo e(request('fecha')); ?>">
                </label>
                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-600">Médico</span>
                    <select class="admin-field" name="medico_id">
                        <option value="">Todos</option>
                        <?php $__currentLoopData = $medicos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $medico): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($medico->id_medico); ?>" <?php if((string) request('medico_id') === (string) $medico->id_medico): echo 'selected'; endif; ?>><?php echo e($medico->usuario?->nombre_completo ?? 'Médico #' . $medico->id_medico); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Filtrar</button>
                    <?php if($hayFiltros): ?>
                        <a href="<?php echo e(route('citas.index')); ?>" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="admin-table w-full min-w-[860px] text-sm">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha y hora</th>
                            <th>Paciente</th>
                            <th>Médico</th>
                            <th>Estado</th>
                            <th>Expediente</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600">
                        <?php $__empty_1 = true; $__currentLoopData = $citas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cita): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="transition hover:bg-slate-50">
                                <td class="font-semibold text-slate-800">#<?php echo e(str_pad($cita->id_cita, 4, '0', STR_PAD_LEFT)); ?></td>
                                <td><?php echo e($cita->fecha?->format('d/m/Y')); ?> · <?php echo e($cita->hora_corta); ?></td>
                                <td><?php echo e($cita->paciente?->nombre_completo ?? 'N/D'); ?></td>
                                <td><?php echo e($cita->medico?->usuario?->nombre_completo ?? 'N/D'); ?></td>
                                <td><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?php echo e($colorEstado[$cita->estado] ?? 'bg-slate-100 text-slate-600'); ?>"><?php echo e($cita->estado); ?></span></td>
                                <td>
                                    <?php if($cita->expediente): ?>
                                        <a href="<?php echo e(route('expedientes.show', $cita->expediente->id_expediente)); ?>" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Ver expediente</a>
                                    <?php elseif($cita->estado !== 'Cancelada'): ?>
                                        <a href="<?php echo e(route('expedientes.create', ['cita' => $cita->id_cita])); ?>" class="text-xs font-semibold text-orange-600 hover:text-orange-800">+ Registrar</a>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="<?php echo e(route('citas.show', $cita->id_cita)); ?>" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-teal-400 hover:text-teal-700">Ver</a>
                                        <a href="<?php echo e(route('citas.edit', $cita->id_cita)); ?>" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-orange-400 hover:text-orange-700">Editar</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500">
                                    <?php echo e($hayFiltros ? 'No hay citas que coincidan con los filtros.' : 'No hay citas registradas aún.'); ?>

                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 p-4 text-sm text-slate-500"><?php echo e($citas->count()); ?> <?php echo e($citas->count() === 1 ? 'cita' : 'citas'); ?></div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH A:\Xampp\htdocs\Farmacia\resources\views/citas/index.blade.php ENDPATH**/ ?>
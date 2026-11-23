<?php $__env->startSection('content'); ?>
    <div class="mx-auto max-w-7xl">
        <div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <a href="<?php echo e(route('admin.dashboard')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">← Resumen</a>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Expedientes médicos</h1>
                <p class="mt-2 text-slate-500">Resultado clínico registrado en cada cita atendida.</p>
            </div>
            <a href="<?php echo e(route('expedientes.create')); ?>" class="inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800">+ Nuevo expediente</a>
        </div>

        <?php if(session('exito')): ?>
            <div class="mb-6 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800"><?php echo e(session('exito')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"><?php echo e(session('error')); ?></div>
        <?php endif; ?>

        <section class="admin-panel overflow-hidden rounded-xl">
            <form method="GET" action="<?php echo e(route('expedientes.index')); ?>" class="flex flex-col gap-3 border-b border-slate-200 p-5 md:flex-row md:items-center">
                <div class="relative w-full md:max-w-sm">
                    <span class="absolute left-3 top-2.5 text-slate-400">⌕</span>
                    <input class="admin-field pl-9" type="search" name="buscar" value="<?php echo e($buscar); ?>" placeholder="Buscar por paciente o diagnóstico..." aria-label="Buscar expediente">
                </div>
                <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Buscar</button>
                <?php if($buscar !== ''): ?>
                    <a href="<?php echo e(route('expedientes.index')); ?>" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-600">Limpiar</a>
                <?php endif; ?>
                <span class="text-sm text-slate-500 md:ml-auto"><?php echo e($expedientes->count()); ?> <?php echo e($expedientes->count() === 1 ? 'expediente' : 'expedientes'); ?></span>
            </form>

            <div class="overflow-x-auto">
                <table class="admin-table w-full min-w-[860px] text-sm">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Paciente</th>
                            <th>Médico</th>
                            <th>Cita</th>
                            <th>Diagnóstico</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600">
                        <?php $__empty_1 = true; $__currentLoopData = $expedientes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $expediente): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php $cita = $expediente->cita; ?>
                            <tr class="transition hover:bg-slate-50">
                                <td class="font-semibold text-slate-800">#<?php echo e(str_pad($expediente->id_expediente, 4, '0', STR_PAD_LEFT)); ?></td>
                                <td><?php echo e($expediente->fecha?->format('d/m/Y H:i')); ?></td>
                                <td><?php echo e($cita?->paciente?->nombre_completo ?? 'N/D'); ?></td>
                                <td><?php echo e($cita?->medico?->usuario?->nombre_completo ?? 'N/D'); ?></td>
                                <td>
                                    <?php if($cita): ?>
                                        <a href="<?php echo e(route('citas.show', $cita->id_cita)); ?>" class="font-semibold text-teal-700 hover:text-teal-900">#<?php echo e(str_pad($cita->id_cita, 4, '0', STR_PAD_LEFT)); ?></a>
                                    <?php endif; ?>
                                </td>
                                <td class="max-w-xs"><?php echo e(\Illuminate\Support\Str::limit($expediente->diagnostico, 70)); ?></td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="<?php echo e(route('expedientes.show', $expediente->id_expediente)); ?>" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-teal-400 hover:text-teal-700">Ver</a>
                                        <a href="<?php echo e(route('expedientes.edit', $expediente->id_expediente)); ?>" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-orange-400 hover:text-orange-700">Editar</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500">
                                    <?php echo e($buscar !== '' ? 'No hay expedientes que coincidan con la búsqueda.' : 'No hay expedientes registrados aún.'); ?>

                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH A:\Xampp\htdocs\Farmacia\resources\views/expedientes/index.blade.php ENDPATH**/ ?>
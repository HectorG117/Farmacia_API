<?php $__env->startSection('title', 'Mis citas'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-teal-700">Consultas</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Mis citas</h1>
        <p class="mt-2 text-slate-500">Todas tus citas médicas, de la más reciente a la más antigua.</p>
    </div>

    <section class="admin-panel overflow-hidden rounded-xl">
        <div class="overflow-x-auto">
            <table class="admin-table w-full min-w-[720px] text-sm">
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Médico</th>
                        <th>Consultorio</th>
                        <th>Estado</th>
                        <th>Expediente</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="text-slate-600">
                    <?php $__empty_1 = true; $__currentLoopData = $citas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cita): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="font-semibold text-slate-800"><?php echo e($cita->fecha?->format('d/m/Y')); ?> · <?php echo e($cita->hora_corta); ?></td>
                            <td>
                                <?php echo e($cita->medico?->nombre_completo ?? 'N/D'); ?>

                                <span class="block text-xs text-slate-500"><?php echo e($cita->medico?->especialidad?->nombre); ?></span>
                            </td>
                            <td><?php echo e($cita->medico?->consultorio ?? 'N/D'); ?></td>
                            <td><?php echo $__env->make('cliente._estado', ['estado' => $cita->estado], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?></td>
                            <td>
                                <?php if($cita->expediente): ?>
                                    <a href="<?php echo e(route('cliente.expedientes.show', $cita->expediente->id_expediente)); ?>" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Ver resultado</a>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td><a href="<?php echo e(route('cliente.citas.show', $cita->id_cita)); ?>" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-teal-400 hover:text-teal-700">Ver</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500">Aún no tienes citas registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('cliente.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\FARMAC1A\farmacia-cliente\resources\views/cliente/citas/index.blade.php ENDPATH**/ ?>
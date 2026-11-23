<?php $__env->startSection('title', 'Mi expediente'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-teal-700">Historial clínico</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Mi expediente médico</h1>
        <p class="mt-2 text-slate-500">Lo que tus médicos registraron en cada consulta: diagnóstico, tratamiento y observaciones.</p>
    </div>

    <div class="space-y-4">
        <?php $__empty_1 = true; $__currentLoopData = $expedientes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $expediente): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php $medico = $expediente->cita?->medico; ?>
            <a href="<?php echo e(route('cliente.expedientes.show', $expediente->id_expediente)); ?>" class="admin-panel block rounded-xl p-5 transition hover:border-teal-300">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-orange-600"><?php echo e($expediente->fecha?->format('d/m/Y')); ?></p>
                        <h2 class="mt-1 font-bold text-slate-900"><?php echo e(\Illuminate\Support\Str::limit($expediente->diagnostico, 120)); ?></h2>
                    </div>
                    <span class="text-sm text-slate-500"><?php echo e($medico?->nombre_completo ?? 'Médico'); ?> · <?php echo e($medico?->especialidad?->nombre); ?></span>
                </div>
                <p class="mt-2 text-sm text-slate-600"><span class="font-semibold">Tratamiento:</span> <?php echo e(\Illuminate\Support\Str::limit($expediente->tratamiento, 160)); ?></p>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="admin-panel rounded-xl p-10 text-center text-slate-500">Aún no hay registros en tu expediente. Aparecerán cuando tu médico registre el resultado de una consulta.</div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('cliente.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\FARMAC1A\farmacia-cliente\resources\views/cliente/expedientes/index.blade.php ENDPATH**/ ?>
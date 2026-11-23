<?php $__env->startSection('title', 'Inicio'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-teal-700">Hola, <?php echo e(auth('cliente')->user()->nombre); ?></p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Tu resumen de salud</h1>
        <p class="mt-2 text-slate-500">Consulta tus próximas citas, tus recetas vigentes y lo que tu médico registró en tu expediente.</p>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <?php $__currentLoopData = $totales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $etiqueta => $valor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="admin-panel rounded-xl p-5">
                <span class="text-sm text-slate-500"><?php echo e($etiqueta); ?></span>
                <p class="mt-2 text-3xl font-bold text-slate-900"><?php echo e($valor); ?></p>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        
        <section class="admin-panel overflow-hidden rounded-xl">
            <div class="flex items-center justify-between border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Próximas citas</h2>
                <a href="<?php echo e(route('cliente.citas.index')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">Ver todas</a>
            </div>
            <div class="divide-y divide-slate-200">
                <?php $__empty_1 = true; $__currentLoopData = $proximasCitas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cita): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('cliente.citas.show', $cita->id_cita)); ?>" class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-50">
                        <div>
                            <p class="font-semibold text-slate-800"><?php echo e($cita->fecha?->format('d/m/Y')); ?> · <?php echo e($cita->hora_corta); ?> hrs</p>
                            <p class="text-slate-500"><?php echo e($cita->medico?->nombre_completo ?? 'Médico'); ?> · <?php echo e($cita->medico?->especialidad?->nombre ?? ''); ?></p>
                        </div>
                        <?php echo $__env->make('cliente._estado', ['estado' => $cita->estado], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No tienes citas próximas.</p>
                <?php endif; ?>
            </div>
        </section>

        
        <section class="admin-panel overflow-hidden rounded-xl">
            <div class="flex items-center justify-between border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Recetas vigentes</h2>
                <a href="<?php echo e(route('cliente.recetas.index')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">Ver todas</a>
            </div>
            <div class="divide-y divide-slate-200">
                <?php $__empty_1 = true; $__currentLoopData = $recetasVigentes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800">Receta #<?php echo e(str_pad($receta->id_receta, 4, '0', STR_PAD_LEFT)); ?> · <?php echo e($receta->fecha_emision?->format('d/m/Y')); ?></p>
                            <p class="text-slate-500">
                                <?php echo e($receta->medico?->nombre_completo ?? 'Médico'); ?> ·
                                <?php echo e($receta->productos_seleccionados); ?> de <?php echo e($receta->detalles->count()); ?> productos elegidos
                                <?php if($receta->productos_seleccionados): ?> ($<?php echo e(number_format($receta->total_compra, 2)); ?>) <?php endif; ?>
                            </p>
                        </div>
                        <a href="<?php echo e(route('cliente.recetas.edit', $receta->id_receta)); ?>" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Elegir productos</a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No tienes recetas vigentes.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    
    <section class="admin-panel mt-6 overflow-hidden rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-200 p-5">
            <h2 class="text-lg font-bold text-slate-900">Últimas notas de tu expediente</h2>
            <a href="<?php echo e(route('cliente.expedientes.index')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">Ver expediente completo</a>
        </div>
        <div class="divide-y divide-slate-200">
            <?php $__empty_1 = true; $__currentLoopData = $ultimosExpedientes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $expediente): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e(route('cliente.expedientes.show', $expediente->id_expediente)); ?>" class="block px-5 py-3 text-sm transition hover:bg-slate-50">
                    <p class="font-semibold text-slate-800"><?php echo e($expediente->fecha?->format('d/m/Y')); ?> · <?php echo e($expediente->cita?->medico?->nombre_completo ?? 'Médico'); ?></p>
                    <p class="text-slate-500"><?php echo e(\Illuminate\Support\Str::limit($expediente->diagnostico, 140)); ?></p>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-500">Aún no hay registros en tu expediente.</p>
            <?php endif; ?>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('cliente.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\FARMAC1A\farmacia-cliente\resources\views/cliente/dashboard.blade.php ENDPATH**/ ?>
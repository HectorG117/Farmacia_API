<?php $__env->startSection('title', 'Mis recetas'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-teal-700">Prescripciones</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Mis recetas</h1>
        <p class="mt-2 text-slate-500">En las recetas vigentes puedes elegir qué productos comprar y en qué cantidad.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <?php $__empty_1 = true; $__currentLoopData = $recetas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <section class="admin-panel flex flex-col rounded-xl p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900">Receta #<?php echo e(str_pad($receta->id_receta, 4, '0', STR_PAD_LEFT)); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo e($receta->fecha_emision?->format('d/m/Y')); ?> · <?php echo e($receta->medico?->nombre_completo ?? 'Médico'); ?></p>
                    </div>
                    <?php echo $__env->make('cliente._estado', ['estado' => $receta->estado], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </div>

                <?php if($receta->diagnostico): ?>
                    <p class="mt-3 text-sm text-slate-600"><span class="font-semibold">Diagnóstico:</span> <?php echo e($receta->diagnostico); ?></p>
                <?php endif; ?>

                <ul class="mt-3 space-y-1 text-sm text-slate-600">
                    <?php $__currentLoopData = $receta->detalles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $detalle): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="flex justify-between gap-3">
                            <span><?php echo e($detalle->producto->nombre ?? 'Producto'); ?> <span class="text-slate-400">× <?php echo e($detalle->cantidad); ?></span></span>
                            <?php if($detalle->comprar): ?>
                                <span class="shrink-0 text-xs font-semibold text-teal-700">🛒 <?php echo e($detalle->cantidad_compra); ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                    <span class="text-sm text-slate-500">Tu compra: <strong class="text-teal-700">$<?php echo e(number_format($receta->total_compra, 2)); ?></strong></span>
                    <div class="flex gap-2">
                        <a href="<?php echo e(route('cliente.recetas.show', $receta->id_receta)); ?>" class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:border-teal-400 hover:text-teal-700">Ver receta</a>
                        <?php if($receta->esEditablePorPaciente()): ?>
                            <a href="<?php echo e(route('cliente.recetas.edit', $receta->id_receta)); ?>" class="rounded-md bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Elegir productos</a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="admin-panel col-span-full rounded-xl p-10 text-center text-slate-500">Aún no tienes recetas. Aparecerán aquí cuando tu médico te emita una.</div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('cliente.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\FARMAC1A\farmacia-cliente\resources\views/cliente/recetas/index.blade.php ENDPATH**/ ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal del paciente | Farmacia Vital</title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="admin-shell flex min-h-screen items-center justify-center p-5">
    <main class="admin-panel w-full max-w-md rounded-xl p-6 sm:p-8">
        <a href="<?php echo e(route('productos.index')); ?>" class="text-sm font-semibold text-teal-700 hover:text-teal-900">← Volver al catálogo</a>
        <p class="mt-8 text-xs font-bold uppercase tracking-[.18em] text-orange-600">Farmacia Vital</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Portal del paciente</h1>
        <p class="mt-2 text-sm text-slate-500">Consulta tus citas, tu expediente médico y tus recetas.</p>

        <?php $__sessionArgs = ['status'];
if (session()->has($__sessionArgs[0])) :
if (isset($value)) { $__sessionPrevious[] = $value; }
$value = session()->get($__sessionArgs[0]); ?>
            <div role="status" class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?php echo e($value); ?></div>
        <?php unset($value);
if (isset($__sessionPrevious) && !empty($__sessionPrevious)) { $value = array_pop($__sessionPrevious); }
if (isset($__sessionPrevious) && empty($__sessionPrevious)) { unset($__sessionPrevious); }
endif;
unset($__sessionArgs); ?>
        <?php $__sessionArgs = ['error'];
if (session()->has($__sessionArgs[0])) :
if (isset($value)) { $__sessionPrevious[] = $value; }
$value = session()->get($__sessionArgs[0]); ?>
            <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?php echo e($value); ?></div>
        <?php unset($value);
if (isset($__sessionPrevious) && !empty($__sessionPrevious)) { $value = array_pop($__sessionPrevious); }
if (isset($__sessionPrevious) && empty($__sessionPrevious)) { unset($__sessionPrevious); }
endif;
unset($__sessionArgs); ?>
        <?php if($errors->any()): ?>
            <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('cliente.login.store')); ?>" method="POST" class="mt-6 space-y-5">
            <?php echo csrf_field(); ?>
            <label class="block">
                <span class="mb-2 block text-sm font-semibold text-slate-700">Correo electrónico</span>
                <input class="admin-field" type="email" name="email" value="<?php echo e(old('email')); ?>" autocomplete="username" required autofocus>
            </label>
            <label class="block">
                <span class="mb-2 block text-sm font-semibold text-slate-700">Contraseña</span>
                <input class="admin-field" type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit" class="w-full rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">Iniciar sesión</button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            ¿Aún no tienes cuenta?
            <a href="<?php echo e(route('cliente.registro')); ?>" class="font-semibold text-teal-700 hover:text-teal-900">Regístrate</a>
        </p>
        <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
            ¿Eres médico? <a href="<?php echo e(route('doctor.login')); ?>" class="font-semibold text-teal-700 hover:text-teal-900">Portal médico</a>
            · <a href="<?php echo e(route('login')); ?>" class="font-semibold text-teal-700 hover:text-teal-900">Administración</a>
        </p>
    </main>
</body>
</html>
<?php /**PATH D:\FARMAC1A\farmacia-cliente\resources\views/auth/cliente-login.blade.php ENDPATH**/ ?>
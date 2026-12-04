@extends('cliente.layout')

@section('title', 'Pagos y Transacciones')

@section('content')
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-teal-700">Portal del Cliente · Pasarela de Pago</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Pagar pedidos y ver historial</h1>
            <p class="mt-2 text-slate-500">Selecciona un pedido pendiente y tu método de pago. El cobro y la validación se procesan de forma segura en la API REST.</p>
        </div>
        <a href="{{ route('cliente.dashboard') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Volver al resumen
        </a>
    </div>
    <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-slate-800">Generar pedido de prueba</p>
                <p class="text-xs text-slate-500">Crea un pedido pendiente para tu cuenta y pruébalo de inmediato sin abrir consola.</p>
            </div>

            <form action="{{ route('cliente.pagos.pedido-prueba') }}" method="POST" class="flex flex-wrap items-center gap-2">
                @csrf
                <input
                    type="text"
                    name="producto"
                    placeholder="Producto (opcional)"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800"
                >
                <input
                    type="number"
                    name="monto"
                    step="0.01"
                    min="1"
                    placeholder="Monto (ej. 45.00)"
                    class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800"
                >
                <button
                    type="submit"
                    class="rounded-lg bg-teal-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-teal-800"
                >
                    + Nuevo pedido pendiente
                </button>
            </form>
        </div>
    </div>

    @if ($errorApi)
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Aviso de conexión con la API:</p>
            <p class="mt-1">{{ $errorApi }}</p>
        </div>
    @endif

    @if (session('pago_message'))
        @php
            $esExito = session('pago_status') === 'success';
            $detalle = session('pago_detalle');
            $pagoResp = $detalle['pago'] ?? null;
            $pedidoResp = $detalle['pedido'] ?? null;
        @endphp
        <div class="mb-6 rounded-xl border p-5 text-sm {{ $esExito ? 'border-emerald-300 bg-emerald-50 text-emerald-950' : 'border-rose-300 bg-rose-50 text-rose-950' }}">
            <p class="text-base font-bold">{{ session('pago_message') }}</p>

            @if (!empty(session('pago_errores')))
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach (session('pago_errores') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($pagoResp)
                <div class="mt-3 grid gap-2 rounded-lg bg-white/80 p-3 text-xs text-slate-800 sm:grid-cols-3">
                    <div><span class="font-semibold">No. Serie:</span> {{ $pagoResp['numero_serie'] ?? '—' }}</div>
                    <div><span class="font-semibold">Estado pago:</span> {{ $pagoResp['estado'] ?? '—' }}</div>
                    <div><span class="font-semibold">Monto:</span> ${{ number_format((float) ($pagoResp['monto'] ?? 0), 2) }}</div>
                    <div><span class="font-semibold">Método:</span> {{ $pagoResp['metodo_pago'] ?? '—' }}</div>
                    <div><span class="font-semibold">Fecha / Hora:</span> {{ $pagoResp['fecha_pago'] ?? '' }} {{ $pagoResp['hora_pago'] ?? '' }}</div>
                    <div><span class="font-semibold">Referencia:</span> {{ $pagoResp['referencia_pasarela'] ?? '—' }}</div>
                </div>
            @endif

            @if ($pedidoResp)
                <p class="mt-2 text-xs">
                    <span class="font-semibold">Estado actualizado del pedido #{{ $pedidoResp['id'] ?? '' }}:</span>
                    {{ $pedidoResp['estado'] ?? '—' }} (Pago: {{ $pedidoResp['estado_pago'] ?? '—' }})
                </p>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        {{-- Formulario de pago --}}
        <section class="admin-panel rounded-xl p-6">
            <h2 class="text-lg font-bold text-slate-900">Procesar pago de pedido</h2>
            <p class="mt-1 text-xs text-slate-500">El monto se toma directamente del pedido registrado en el servidor.</p>

            @if (count($pedidosPendientes) > 0)
                <form method="POST" action="{{ route('cliente.pagos.procesar') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="pedido_id" class="block text-sm font-semibold text-slate-700">Pedido pendiente</label>
                        <select id="pedido_id" name="pedido_id" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            @foreach ($pedidosPendientes as $pedido)
                                <option value="{{ $pedido['id'] }}" @selected((int) old('pedido_id') === (int) $pedido['id'])>
                                    Pedido #{{ $pedido['id'] }} — {{ $pedido['producto'] ?? 'Pedido' }} (${{ number_format((float) ($pedido['monto'] ?? 0), 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="metodo_pago" class="block text-sm font-semibold text-slate-700">Método de pago</label>
                        <select id="metodo_pago" name="metodo_pago" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            @foreach ($metodosPago as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('metodo_pago', 'tarjeta') === $clave)>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="simular_resultado" class="block text-sm font-semibold text-slate-700">Escenario de pasarela (pruebas)</label>
                        <select id="simular_resultado" name="simular_resultado" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            @foreach ($escenariosPrueba as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('simular_resultado', '') === $clave)>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">
                        Pagar pedido ahora
                    </button>
                </form>
            @else
                <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    No tienes pedidos pendientes de pago en este momento.
                </div>
            @endif
        </section>

        {{-- Resumen de pedidos pendientes --}}
        <section class="admin-panel rounded-xl p-6">
            <h2 class="text-lg font-bold text-slate-900">Tus pedidos pendientes</h2>
            <p class="mt-1 text-xs text-slate-500">Pedidos listos para pagar o revisar su estado.</p>

            <div class="mt-4 divide-y divide-slate-200">
                @forelse ($pedidosPendientes as $pedido)
                    <div class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800">Pedido #{{ $pedido['id'] }} · {{ $pedido['producto'] ?? 'Pedido' }}</p>
                            <p class="text-xs text-slate-500">Estado: {{ $pedido['estado'] ?? 'pendiente' }} · Pago: {{ $pedido['estado_pago'] ?? 'pendiente' }}</p>
                        </div>
                        <span class="font-bold text-slate-900">${{ number_format((float) ($pedido['monto'] ?? 0), 2) }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Sin pedidos pendientes.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Historial de pagos --}}
    <section class="admin-panel overflow-hidden rounded-xl">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-lg font-bold text-slate-900">Historial de pagos</h2>
            <p class="mt-1 text-xs text-slate-500">Transacciones registradas para tu cuenta.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-bold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Serie</th>
                        <th class="px-4 py-3">Pedido</th>
                        <th class="px-4 py-3">Método</th>
                        <th class="px-4 py-3">Fecha y Hora</th>
                        <th class="px-4 py-3">Monto</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Referencia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($historialPagos as $pago)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $pago['numero_serie'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">#{{ $pago['pedido_id'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $pago['metodo_pago'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $pago['fecha_pago'] ?? '' }} {{ $pago['hora_pago'] ?? '' }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">${{ number_format((float) ($pago['monto'] ?? 0), 2) }}</td>
                            <td class="px-4 py-3">
                                @php $est = strtoupper((string) ($pago['estado'] ?? '')); @endphp
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $est === 'APROBADO' ? 'bg-emerald-100 text-emerald-800' : ($est === 'RECHAZADO' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $est ?: '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $pago['referencia_pasarela'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-500">Aún no tienes pagos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
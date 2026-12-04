<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ClientePagoController extends Controller
{
    private const METODOS_PAGO = [
        'tarjeta' => 'Tarjeta (Crédito / Débito)',
        'transferencia' => 'Transferencia bancaria',
        'efectivo' => 'Efectivo',
        'paypal' => 'PayPal',
        'mercadopago' => 'Mercado Pago',
        'stripe' => 'Stripe',
    ];

    private const ESCENARIOS_PRUEBA = [
        '' => 'Normal (Aprobado por defecto)',
        'aprobado' => 'Forzar: Pago aprobado',
        'rechazado' => 'Forzar: Pago rechazado',
        'fondos_insuficientes' => 'Forzar: Fondos insuficientes',
        'error_comunicacion' => 'Forzar: Error de comunicación',
    ];

    private function despacharApi(string $metodo, string $uri, $usuario, array $datos = []): array
    {
        $subRequest = Request::create($uri, $metodo, $datos);
        $subRequest->headers->set('Accept', 'application/json');
        $subRequest->headers->set('X-Requested-With', 'XMLHttpRequest');

        if ($usuario) {
            $subRequest->setUserResolver(static fn () => $usuario);
            $subRequest->auth = $subRequest->auth ?? null;
            auth()->shouldUse('sanctum');
            auth('sanctum')->setUser($usuario);
        }

        $response = Route::dispatch($subRequest);
        $status = $response->getStatusCode();
        $contenido = $response instanceof JsonResponse
            ? ($response->getData(true) ?? [])
            : (json_decode((string) $response->getContent(), true) ?? []);

        return [
            'status' => $status,
            'successful' => $status >= 200 && $status < 300,
            'json' => $contenido,
        ];
    }

    public function index(Request $request): View
    {
        $usuario = $request->user('cliente');

        $pedidos = [];
        $pagos = [];
        $errorApi = null;

        try {
            $respPedidos = $this->despacharApi('GET', '/api/v1/client/mis-registros', $usuario);

            if ($respPedidos['successful']) {
                $pedidos = collect($respPedidos['json']['data'] ?? [])
                    ->filter(function ($item) {
                        $estado = strtolower((string) ($item['estado'] ?? ''));
                        $estadoPago = strtolower((string) ($item['estado_pago'] ?? 'pendiente'));
                        return $estado === 'pendiente' && $estadoPago !== 'pagado';
                    })
                    ->values()
                    ->all();
            } else {
                $errorApi = $respPedidos['json']['message'] ?? 'No fue posible consultar los pedidos desde la API.';
            }

            $respPagos = $this->despacharApi('GET', '/api/v1/client/pagos', $usuario);

            if ($respPagos['successful']) {
                $pagos = $respPagos['json']['data'] ?? [];
            } elseif (! $errorApi) {
                $errorApi = $respPagos['json']['message'] ?? 'No fue posible consultar el historial de pagos desde la API.';
            }
        } catch (\Throwable $e) {
            $errorApi = 'Error interno al consultar los endpoints de la API REST: ' . $e->getMessage();
        }

        return view('cliente.pagos.index', [
            'usuario' => $usuario,
            'pedidosPendientes' => $pedidos,
            'historialPagos' => $pagos,
            'metodosPago' => self::METODOS_PAGO,
            'escenariosPrueba' => self::ESCENARIOS_PRUEBA,
            'errorApi' => $errorApi,
        ]);
    }

    public function procesar(Request $request): RedirectResponse
    {
        $usuario = $request->user('cliente');

        if (! $usuario) {
            return redirect()
                ->route('cliente.login')
                ->withErrors(['auth' => 'Debes iniciar sesión para realizar un pago.']);
        }

        $validados = $request->validate([
            'pedido_id' => ['required', 'integer', 'min:1'],
            'metodo_pago' => ['required', 'string', 'in:' . implode(',', array_keys(self::METODOS_PAGO))],
            'simular_resultado' => ['nullable', 'string', 'in:aprobado,rechazado,fondos_insuficientes,error_comunicacion'],
        ]);

        $payload = [
            'pedido_id' => (int) $validados['pedido_id'],
            'metodo_pago' => $validados['metodo_pago'],
        ];

        if (! empty($validados['simular_resultado'])) {
            $payload['simular_resultado'] = $validados['simular_resultado'];
        }

        try {
            $respuesta = $this->despacharApi('POST', '/api/v1/client/pagos', $usuario, $payload);
            $cuerpo = $respuesta['json'] ?? [];
            $mensaje = $cuerpo['message'] ?? ($respuesta['successful']
                ? 'Pago procesado correctamente.'
                : 'No se pudo completar el pago.');

            if ($respuesta['successful'] && ! empty($cuerpo['success'])) {
                return redirect()
                    ->route('cliente.pagos.index')
                    ->with('pago_status', 'success')
                    ->with('pago_message', $mensaje)
                    ->with('pago_detalle', $cuerpo['data'] ?? null);
            }

            $erroresTexto = [];
            if (! empty($cuerpo['errors']) && is_array($cuerpo['errors'])) {
                foreach ($cuerpo['errors'] as $mensajesCampo) {
                    foreach ((array) $mensajesCampo as $texto) {
                        $erroresTexto[] = $texto;
                    }
                }
            }

            return redirect()
                ->route('cliente.pagos.index')
                ->with('pago_status', 'error')
                ->with('pago_message', $mensaje)
                ->with('pago_errores', $erroresTexto)
                ->with('pago_detalle', $cuerpo['data'] ?? null);
        } catch (\Throwable $e) {
            return redirect()
                ->route('cliente.pagos.index')
                ->with('pago_status', 'error')
                ->with('pago_message', 'Error al procesar el pago a través de la API REST.')
                ->with('pago_errores', [$e->getMessage()]);
        }
    }
    public function crearPedidoPrueba(Request $request): RedirectResponse
    {
        $usuario = $request->user('cliente');

        if (! $usuario) {
            return redirect()
                ->route('cliente.login')
                ->withErrors(['auth' => 'Debes iniciar sesión para generar un pedido de prueba.']);
        }

        $datos = $request->validate([
            'producto' => ['nullable', 'string', 'max:150'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:999'],
            'monto' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
        ]);

        $usuarioId = $usuario->id_usuario ?? $usuario->id ?? null;

        if (! $usuarioId) {
            return redirect()
                ->route('cliente.pagos.index')
                ->with('pago_status', 'error')
                ->with('pago_message', 'No se pudo identificar el ID del usuario autenticado.');
        }

        try {
            $productoInput = trim((string) ($datos['producto'] ?? ''));
            $cantidad = isset($datos['cantidad']) && (int) $datos['cantidad'] > 0 ? (int) $datos['cantidad'] : 1;
            $montoInput = isset($datos['monto']) && is_numeric($datos['monto']) ? (float) $datos['monto'] : null;

            $productoDb = null;
            if ($productoInput !== '') {
                $productoDb = \Illuminate\Support\Facades\DB::table('productos')
                    ->where('nombre', 'like', '%' . $productoInput . '%')
                    ->first();
            } else {
                $productoDb = \Illuminate\Support\Facades\DB::table('productos')->first();
            }

            $productoId = $productoDb->id ?? null;
            $nombreProducto = $productoInput !== ''
                ? $productoInput
                : (string) ($productoDb->nombre ?? $productoDb->titulo ?? $productoDb->producto ?? 'Paracetamol 500mg');

            if ($cantidad > 1 && ! preg_match('/\bx\s*\d+\b/i', $nombreProducto)) {
                $etiquetaProducto = "{$nombreProducto} (x{$cantidad})";
            } else {
                $etiquetaProducto = $nombreProducto;
            }

            if ($montoInput !== null) {
                $montoTotal = round($montoInput, 2);
            } else {
                $precioUnitario = 45.00;
                if ($productoDb) {
                    $candidato = $productoDb->precio ?? $productoDb->precio_venta ?? $productoDb->monto ?? 45.00;
                    if (is_numeric($candidato)) {
                        $precioUnitario = (float) $candidato;
                    }
                }
                $montoTotal = round($precioUnitario * $cantidad, 2);
            }

            $pedidoId = \Illuminate\Support\Facades\DB::table('pedidos')->insertGetId([
                'user_id' => $usuarioId,
                'producto' => $etiquetaProducto,
                'monto' => $montoTotal,
                'detalles' => "Producto: {$nombreProducto} | Cantidad: {$cantidad}",
                'estado' => 'pendiente',
                'estado_pago' => 'pendiente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (\Illuminate\Support\Facades\Schema::hasTable('pedido_detalles')) {
                $colsDetalle = \Illuminate\Support\Facades\Schema::getColumnListing('pedido_detalles');
                $filaDetalle = [];

                if (in_array('pedido_id', $colsDetalle, true)) {
                    $filaDetalle['pedido_id'] = $pedidoId;
                }
                if (in_array('producto_id', $colsDetalle, true) && $productoId) {
                    $filaDetalle['producto_id'] = $productoId;
                }
                if (in_array('producto', $colsDetalle, true)) {
                    $filaDetalle['producto'] = $nombreProducto;
                } elseif (in_array('nombre_producto', $colsDetalle, true)) {
                    $filaDetalle['nombre_producto'] = $nombreProducto;
                }
                if (in_array('cantidad', $colsDetalle, true)) {
                    $filaDetalle['cantidad'] = $cantidad;
                }
                $precioUnit = round($montoTotal / max(1, $cantidad), 2);
                if (in_array('precio', $colsDetalle, true)) {
                    $filaDetalle['precio'] = $precioUnit;
                } elseif (in_array('precio_unitario', $colsDetalle, true)) {
                    $filaDetalle['precio_unitario'] = $precioUnit;
                }
                if (in_array('importe', $colsDetalle, true)) {
                    $filaDetalle['importe'] = $montoTotal;
                } elseif (in_array('subtotal', $colsDetalle, true)) {
                    $filaDetalle['subtotal'] = $montoTotal;
                }
                if (in_array('created_at', $colsDetalle, true)) {
                    $filaDetalle['created_at'] = now();
                }
                if (in_array('updated_at', $colsDetalle, true)) {
                    $filaDetalle['updated_at'] = now();
                }

                if (! empty($filaDetalle)) {
                    \Illuminate\Support\Facades\DB::table('pedido_detalles')->insert($filaDetalle);
                }
            }

            $montoFormateado = number_format($montoTotal, 2);

            return redirect()
                ->route('cliente.pagos.index')
                ->with('pago_status', 'success')
                ->with('pago_message', "Pedido #{$pedidoId} creado en estado pendiente: {$etiquetaProducto} (\${$montoFormateado}).");
        } catch (\Throwable $e) {
            return redirect()
                ->route('cliente.pagos.index')
                ->with('pago_status', 'error')
                ->with('pago_message', 'No se pudo crear el pedido de prueba.')
                ->with('pago_errores', [$e->getMessage()]);
        }
    }
}

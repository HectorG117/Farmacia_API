<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\PasarelaPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    private const METODOS_PERMITIDOS = [
        'tarjeta',
        'transferencia',
        'efectivo',
        'paypal',
        'mercadopago',
        'stripe',
    ];

    public function __construct(private readonly PasarelaPagoService $pasarela)
    {
    }

    /**
     * Procesa el pago de un pedido perteneciente al usuario autenticado.
     * POST /api/v1/client/pagos
     */
    public function store(Request $request): JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no autenticado o token inválido.',
                'data' => null,
                'errors' => ['auth' => ['Token inválido o ausente.']],
            ], 401);
        }

        $datos = $request->validate([
            'pedido_id' => ['required', 'integer', 'exists:pedidos,id'],
            'metodo_pago' => ['required', 'string', Rule::in(self::METODOS_PERMITIDOS)],
            'simular_resultado' => ['sometimes', 'nullable', 'string', Rule::in([
                'aprobado',
                'rechazado',
                'fondos_insuficientes',
                'error_comunicacion',
            ])],
        ]);

        try {
            $resultado = DB::transaction(function () use ($usuario, $datos) {
                $pedido = Pedido::query()
                    ->lockForUpdate()
                    ->find($datos['pedido_id']);

                if (! $pedido) {
                    return [
                        'status' => 404,
                        'success' => false,
                        'message' => 'El pedido solicitado no existe.',
                        'errors' => ['pedido_id' => ['Pedido no encontrado.']],
                        'data' => null,
                    ];
                }

                if ((int) $pedido->user_id !== (int) (($usuario->id_usuario) ?? ($usuario->id) ?? 0)) {
                    return [
                        'status' => 403,
                        'success' => false,
                        'message' => 'No tienes permiso para pagar un pedido de otro usuario.',
                        'errors' => ['pedido_id' => ['El pedido no pertenece al usuario autenticado.']],
                        'data' => null,
                    ];
                }

                $estadoPedido = strtolower((string) $pedido->estado);
                $estadoPagoPedido = strtolower((string) ($pedido->estado_pago ?? 'pendiente'));

                if ($estadoPedido === 'cancelado') {
                    return [
                        'status' => 422,
                        'success' => false,
                        'message' => 'No se puede pagar un pedido cancelado.',
                        'errors' => ['pedido_id' => ['El pedido está cancelado.']],
                        'data' => null,
                    ];
                }

                if ($estadoPagoPedido === 'pagado' || $estadoPedido === 'pagado') {
                    return [
                        'status' => 409,
                        'success' => false,
                        'message' => 'Este pedido ya fue pagado anteriormente.',
                        'errors' => ['pedido_id' => ['Pedido ya pagado; transacción duplicada bloqueada.']],
                        'data' => null,
                    ];
                }

                $pagoAprobadoExistente = Pago::query()
                    ->where('pedido_id', $pedido->id)
                    ->where('estado', Pago::ESTADO_APROBADO)
                    ->exists();

                if ($pagoAprobadoExistente) {
                    return [
                        'status' => 409,
                        'success' => false,
                        'message' => 'Ya existe una transacción aprobada para este pedido.',
                        'errors' => ['pedido_id' => ['Transacción duplicada detectada.']],
                        'data' => null,
                    ];
                }

                // El monto siempre proviene del pedido en base de datos, nunca del cliente.
                $montoServidor = round((float) $pedido->monto, 2);
                if ($montoServidor <= 0) {
                    return [
                        'status' => 422,
                        'success' => false,
                        'message' => 'El monto del pedido no es válido para procesar el pago.',
                        'errors' => ['monto' => ['Monto inválido.']],
                        'data' => null,
                    ];
                }

                $respuestaPasarela = $this->pasarela->procesarPago(
                    $pedido,
                    $datos['metodo_pago'],
                    $datos['simular_resultado'] ?? null
                );

                $ahora = now();
                $pago = Pago::create([
                    'user_id' => ($usuario->id_usuario ?? $usuario->id),
                    'pedido_id' => $pedido->id,
                    'numero_serie' => $respuestaPasarela['numero_serie'],
                    'metodo_pago' => $datos['metodo_pago'],
                    'fecha_pago' => $ahora->toDateString(),
                    'hora_pago' => $ahora->format('H:i:s'),
                    'monto' => $montoServidor,
                    'estado' => $respuestaPasarela['estado'],
                    'referencia_pasarela' => $respuestaPasarela['referencia_pasarela'],
                    'respuesta_pasarela' => $respuestaPasarela['respuesta_pasarela'],
                ]);

                if ($respuestaPasarela['ok']) {
                    $pedido->update([
                        'estado_pago' => 'pagado',
                        'estado' => 'pagado',
                    ]);
                }

                return [
                    'status' => $respuestaPasarela['ok'] ? 201 : $respuestaPasarela['http_status'],
                    'success' => $respuestaPasarela['ok'],
                    'message' => $respuestaPasarela['mensaje'],
                    'errors' => $respuestaPasarela['ok'] ? null : ['pago' => [$respuestaPasarela['mensaje']]],
                    'data' => [
                        'pago' => $pago,
                        'pedido' => $pedido->fresh(),
                    ],
                ];
            });

            return response()->json([
                'success' => $resultado['success'],
                'message' => $resultado['message'],
                'data' => $resultado['data'],
                'errors' => $resultado['errors'],
            ], $resultado['status']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error al procesar pago: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error interno al procesar el pago.',
                'data' => null,
                'errors' => ['server' => ['No se pudo completar la operación de pago.']],
            ], 500);
        }
    }

    /**
     * Historial de pagos del usuario autenticado.
     * GET /api/v1/client/pagos
     */
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();

        $pagos = Pago::query()
            ->with('pedido')
            ->where('user_id', ($usuario->id_usuario ?? $usuario->id))
            ->orderByDesc('fecha_pago')
            ->orderByDesc('hora_pago')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Historial de pagos consultado correctamente.',
            'data' => $pagos,
            'errors' => null,
        ], 200);
    }

    /**
     * Historial de pagos por ID de usuario, validando que coincida con el usuario autenticado.
     * GET /api/v1/client/pagos/usuario/{usuarioId}
     */
    public function porUsuario(Request $request, int $usuarioId): JsonResponse
    {
        $usuario = $request->user();

        if ((int) (($usuario->id_usuario) ?? ($usuario->id) ?? 0) !== $usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado para consultar el historial de pagos de otro usuario.',
                'data' => null,
                'errors' => ['usuario' => ['El ID solicitado no corresponde al usuario autenticado.']],
            ], 403);
        }

        return $this->index($request);
    }
}

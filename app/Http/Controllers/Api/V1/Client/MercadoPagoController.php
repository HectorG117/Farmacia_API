<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\MercadoPagoService;
use App\Support\RespuestaApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pasarela de pagos: Mercado Pago Checkout Pro (modo prueba / sandbox).
 *
 *  POST /api/v1/client/pagos/mercadopago/preferencia  (auth + reCAPTCHA) -> URL para pagar
 *  POST /api/v1/client/pagos/mercadopago/confirmar    (auth)             -> verifica el pago al regresar
 *  POST /api/v1/client/pagos/mercadopago/webhook      (público)          -> aviso de Mercado Pago
 */
class MercadoPagoController extends Controller
{
    private const ESTADOS = [
        'approved' => Pago::ESTADO_APROBADO,
        'authorized' => Pago::ESTADO_PROCESANDO,
        'in_process' => Pago::ESTADO_PROCESANDO,
        'in_mediation' => Pago::ESTADO_PROCESANDO,
        'pending' => Pago::ESTADO_PENDIENTE,
        'rejected' => Pago::ESTADO_RECHAZADO,
        'cancelled' => Pago::ESTADO_CANCELADO,
        'refunded' => Pago::ESTADO_REEMBOLSADO,
        'charged_back' => Pago::ESTADO_REEMBOLSADO,
    ];

    public function __construct(private readonly MercadoPagoService $mercadoPago)
    {
    }

    public function preferencia(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'pedido_id' => ['required', 'integer'],
        ]);

        $pedido = Pedido::with('detallesPedido')->find($datos['pedido_id']);

        if (! $pedido || (int) $pedido->user_id !== (int) $request->user()->id) {
            return RespuestaApi::error('Pedido no encontrado', 404, ['pedido_id' => ['El pedido no existe o no te pertenece.']]);
        }
        if ($pedido->estado === 'cancelado') {
            return RespuestaApi::error('Pedido cancelado', 422, ['pedido_id' => ['No se puede pagar un pedido cancelado.']]);
        }
        if ($pedido->estado_pago === 'pagado') {
            return RespuestaApi::error('Pedido ya pagado', 409, ['pedido_id' => ['Este pedido ya fue pagado.']]);
        }
        if ((float) $pedido->monto <= 0) {
            return RespuestaApi::error('Monto no válido', 422, ['monto' => ['El pedido no tiene un monto válido.']]);
        }

        try {
            $preferencia = $this->mercadoPago->crearPreferencia($pedido);
        } catch (RuntimeException $e) {
            return RespuestaApi::error('No se pudo iniciar el pago', 502, ['pasarela' => [$e->getMessage()]]);
        }

        $pedido->update([
            'metodo_pago' => 'mercadopago',
            'referencia_pago' => $preferencia['id'],
        ]);

        return RespuestaApi::exito('Preferencia de pago creada. Redirigiendo a Mercado Pago…', [
            'pedido_id' => $pedido->id,
            'monto' => round((float) $pedido->monto, 2),
            'preferencia_id' => $preferencia['id'],
            'url_pago' => $preferencia['url'],
            'init_point' => $preferencia['init_point'],
            'sandbox_init_point' => $preferencia['sandbox_init_point'],
            'public_key' => config('services.mercadopago.public_key'),
        ], 201);
    }

    /** El cliente regresa de Mercado Pago con ?payment_id=...; aquí se confirma contra la API. */
    public function confirmar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'payment_id' => ['required', 'regex:/^\d{1,20}$/'],
        ]);

        try {
            $pagoMp = $this->mercadoPago->consultarPago($datos['payment_id']);
        } catch (RuntimeException $e) {
            return RespuestaApi::error('No se pudo verificar el pago', 502, ['payment_id' => [$e->getMessage()]]);
        }

        $pedido = Pedido::find((int) $pagoMp['external_reference']);
        if (! $pedido || (int) $pedido->user_id !== (int) $request->user()->id) {
            return RespuestaApi::error('Pago no encontrado', 404, ['payment_id' => ['El pago no corresponde a ninguno de tus pedidos.']]);
        }

        $resultado = $this->registrar($pagoMp, $pedido);

        return RespuestaApi::exito($resultado['mensaje'], [
            'estado' => $resultado['pago']->estado,
            'estado_mercadopago' => $pagoMp['status'],
            'detalle' => $pagoMp['status_detail'],
            'pago' => $resultado['pago'],
            'pedido' => $resultado['pedido']->load('detallesPedido'),
        ]);
    }

    /** Notificación servidor-a-servidor de Mercado Pago. Siempre responde 200 para que no reintente sin fin. */
    public function webhook(Request $request): JsonResponse
    {
        $tipo = $request->input('type', $request->query('type', $request->query('topic')));
        $id = (string) ($request->input('data.id') ?? $request->query('data_id') ?? $request->query('data.id') ?? $request->query('id') ?? '');

        if ($tipo !== 'payment' || ! ctype_digit($id)) {
            return response()->json(['recibido' => true]);
        }

        if (! $this->mercadoPago->firmaWebhookValida($request->header('x-signature'), $request->header('x-request-id'), $id)) {
            Log::warning('Webhook de Mercado Pago con firma inválida', ['id' => $id]);

            return response()->json(['recibido' => false], 401);
        }

        try {
            $pagoMp = $this->mercadoPago->consultarPago($id);
            $pedido = Pedido::find((int) $pagoMp['external_reference']);
            if ($pedido) {
                $this->registrar($pagoMp, $pedido);
            }
        } catch (\Throwable $e) {
            Log::error('Error procesando webhook de Mercado Pago: ' . $e->getMessage());
        }

        return response()->json(['recibido' => true]);
    }

    /**
     * Guarda/actualiza el pago (idempotente por payment_id) y marca el pedido como pagado
     * solo si Mercado Pago lo aprobó y el monto coincide con el de la base de datos.
     *
     * @return array{pago: Pago, pedido: Pedido, mensaje: string}
     */
    private function registrar(array $pagoMp, Pedido $pedido): array
    {
        return DB::transaction(function () use ($pagoMp, $pedido) {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);
            $estado = self::ESTADOS[$pagoMp['status']] ?? Pago::ESTADO_PENDIENTE;

            $montoCorrecto = abs($pagoMp['monto'] - round((float) $pedido->monto, 2)) < 0.01
                && ($pagoMp['moneda'] === null || $pagoMp['moneda'] === 'MXN');

            if ($estado === Pago::ESTADO_APROBADO && ! $montoCorrecto) {
                Log::warning('Pago de Mercado Pago con monto distinto al del pedido', [
                    'pedido' => $pedido->id, 'monto_pedido' => $pedido->monto, 'monto_mp' => $pagoMp['monto'],
                ]);
                $estado = Pago::ESTADO_RECHAZADO;
            }

            $fecha = $pagoMp['fecha'] ? now()->parse($pagoMp['fecha'])->setTimezone(config('app.timezone')) : now();

            $pago = Pago::updateOrCreate(
                ['numero_serie' => 'MP-' . $pagoMp['id']],
                [
                    'user_id' => $pedido->user_id,
                    'pedido_id' => $pedido->id,
                    'metodo_pago' => 'mercadopago',
                    'fecha_pago' => $fecha->toDateString(),
                    'hora_pago' => $fecha->format('H:i:s'),
                    'monto' => round((float) $pedido->monto, 2),
                    'estado' => $estado,
                    'referencia_pasarela' => $pagoMp['id'],
                    'respuesta_pasarela' => json_encode($pagoMp['crudo'], JSON_UNESCAPED_UNICODE),
                ]
            );

            if ($estado === Pago::ESTADO_APROBADO && $pedido->estado_pago !== 'pagado') {
                $pedido->update([
                    'estado' => 'pagado',
                    'estado_pago' => 'pagado',
                    'metodo_pago' => 'mercadopago',
                    'fecha_pago' => $fecha,
                    'confirmacion_pago' => $pagoMp['id'],
                ]);
            }

            $mensaje = match ($estado) {
                Pago::ESTADO_APROBADO => '¡Pago aprobado! Tu pedido quedó pagado.',
                Pago::ESTADO_PENDIENTE, Pago::ESTADO_PROCESANDO => 'Tu pago está en proceso. Te avisaremos cuando se acredite.',
                default => $montoCorrecto ? 'El pago fue rechazado. Puedes intentar de nuevo.' : 'El monto pagado no coincide con el pedido.',
            };

            return ['pago' => $pago->fresh(), 'pedido' => $pedido->fresh(), 'mensaje' => $mensaje];
        });
    }
}

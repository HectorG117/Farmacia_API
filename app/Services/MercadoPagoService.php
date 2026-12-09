<?php

namespace App\Services;

use App\Models\Pedido;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Integración con Mercado Pago Checkout Pro (API REST, sin SDK).
 *
 * Flujo:
 *  1. crearPreferencia(): Laravel crea la "preferencia" con los productos del pedido
 *     (el monto SIEMPRE sale de la base de datos) y regresa la URL de pago.
 *  2. El cliente paga en Mercado Pago (modo prueba con credenciales TEST).
 *  3. Mercado Pago regresa al cliente a /pago/resultado?payment_id=... y además
 *     avisa al servidor por webhook.
 *  4. consultarPago(): Laravel consulta el pago directamente a Mercado Pago para
 *     confirmar estado y monto. Nunca se confía en lo que diga el navegador.
 */
class MercadoPagoService
{
    private const API = 'https://api.mercadopago.com';

    public function configurado(): bool
    {
        return $this->token() !== '';
    }

    /**
     * @return array{id: string, url: string, init_point: ?string, sandbox_init_point: ?string}
     */
    public function crearPreferencia(Pedido $pedido): array
    {
        $this->exigirConfiguracion();
        $pedido->loadMissing('detallesPedido');

        $items = $pedido->detallesPedido->map(fn ($detalle) => [
            'id' => (string) ($detalle->producto_id ?? $detalle->id),
            'title' => mb_substr((string) $detalle->producto, 0, 250),
            'quantity' => (int) $detalle->cantidad,
            'unit_price' => round((float) $detalle->precio, 2),
            'currency_id' => 'MXN',
        ])->values()->all();

        // Pedido sin renglones (registros antiguos): se cobra como un solo concepto
        if (! $items) {
            $items = [[
                'id' => (string) $pedido->id,
                'title' => 'Pedido #' . $pedido->id . ' - Farmacia Vital',
                'quantity' => 1,
                'unit_price' => round((float) $pedido->monto, 2),
                'currency_id' => 'MXN',
            ]];
        }

        $frontend = rtrim((string) config('services.frontend_url'), '/');
        $retorno = $frontend . '/pago/resultado';

        $cuerpo = [
            'items' => $items,
            'external_reference' => (string) $pedido->id,
            'statement_descriptor' => 'FARMACIAVITAL',
            'back_urls' => ['success' => $retorno, 'failure' => $retorno, 'pending' => $retorno],
            'metadata' => ['pedido_id' => $pedido->id, 'user_id' => $pedido->user_id],
            'expires' => true,
            'expiration_date_to' => now()->addDay()->toIso8601String(),
        ];

        // Mercado Pago solo acepta auto_return con una URL pública https (no localhost)
        if (str_starts_with($frontend, 'https://')) {
            $cuerpo['auto_return'] = 'approved';
        }

        // El webhook solo funciona si la API es accesible desde internet (Railway)
        $api = rtrim((string) config('app.url'), '/');
        if (str_starts_with($api, 'https://')) {
            $cuerpo['notification_url'] = $api . '/api/v1/client/pagos/mercadopago/webhook';
        }

        $respuesta = $this->cliente()
            ->withHeaders(['X-Idempotency-Key' => 'pedido-' . $pedido->id . '-' . now()->timestamp])
            ->post(self::API . '/checkout/preferences', $cuerpo);

        if (! $respuesta->successful()) {
            Log::error('Mercado Pago no creó la preferencia', ['respuesta' => $respuesta->json()]);
            throw new RuntimeException($respuesta->json('message') ?? 'Mercado Pago no pudo iniciar el pago.');
        }

        $initPoint = $respuesta->json('init_point');
        $sandbox = $respuesta->json('sandbox_init_point');
        $usarSandbox = (bool) config('services.mercadopago.sandbox_url');

        return [
            'id' => (string) $respuesta->json('id'),
            'url' => ($usarSandbox ? $sandbox : $initPoint) ?: ($initPoint ?: $sandbox),
            'init_point' => $initPoint,
            'sandbox_init_point' => $sandbox,
        ];
    }

    /**
     * Consulta un pago en Mercado Pago.
     *
     * @return array{id: string, status: string, status_detail: ?string, external_reference: ?string, monto: float, moneda: ?string, metodo: ?string, fecha: ?string, crudo: array}
     */
    public function consultarPago(string $paymentId): array
    {
        $this->exigirConfiguracion();

        if (! ctype_digit($paymentId)) {
            throw new RuntimeException('Identificador de pago no válido.');
        }

        $respuesta = $this->cliente()->get(self::API . '/v1/payments/' . $paymentId);

        if ($respuesta->status() === 404) {
            throw new RuntimeException('Mercado Pago no encontró ese pago.');
        }
        if (! $respuesta->successful()) {
            Log::error('Error al consultar pago en Mercado Pago', ['respuesta' => $respuesta->json()]);
            throw new RuntimeException('No se pudo consultar el pago en Mercado Pago.');
        }

        $datos = $respuesta->json();

        return [
            'id' => (string) $datos['id'],
            'status' => (string) ($datos['status'] ?? 'unknown'),
            'status_detail' => $datos['status_detail'] ?? null,
            'external_reference' => isset($datos['external_reference']) ? (string) $datos['external_reference'] : null,
            'monto' => (float) ($datos['transaction_amount'] ?? 0),
            'moneda' => $datos['currency_id'] ?? null,
            'metodo' => $datos['payment_method_id'] ?? null,
            'fecha' => $datos['date_approved'] ?? $datos['date_created'] ?? null,
            'crudo' => [
                'id' => $datos['id'] ?? null,
                'status' => $datos['status'] ?? null,
                'status_detail' => $datos['status_detail'] ?? null,
                'payment_method_id' => $datos['payment_method_id'] ?? null,
                'payment_type_id' => $datos['payment_type_id'] ?? null,
                'transaction_amount' => $datos['transaction_amount'] ?? null,
                'currency_id' => $datos['currency_id'] ?? null,
                'live_mode' => $datos['live_mode'] ?? null,
                'date_approved' => $datos['date_approved'] ?? null,
            ],
        ];
    }

    /**
     * Valida la firma x-signature del webhook cuando MERCADOPAGO_WEBHOOK_SECRET está configurada.
     * Plantilla oficial: "id:{data.id};request-id:{x-request-id};ts:{ts};"
     */
    public function firmaWebhookValida(?string $firma, ?string $requestId, string $dataId): bool
    {
        $secreto = (string) config('services.mercadopago.webhook_secret');
        if ($secreto === '') {
            return true; // Sin secreto configurado; de todos modos el pago se vuelve a consultar a la API
        }
        if (! $firma) {
            return false;
        }

        $partes = [];
        foreach (explode(',', $firma) as $parte) {
            [$clave, $valor] = array_pad(explode('=', trim($parte), 2), 2, null);
            $partes[$clave] = $valor;
        }

        if (empty($partes['ts']) || empty($partes['v1'])) {
            return false;
        }

        $manifiesto = 'id:' . strtolower($dataId) . ';';
        if ($requestId) {
            $manifiesto .= 'request-id:' . $requestId . ';';
        }
        $manifiesto .= 'ts:' . $partes['ts'] . ';';

        return hash_equals(hash_hmac('sha256', $manifiesto, $secreto), $partes['v1']);
    }

    private function cliente()
    {
        return Http::withToken($this->token())->acceptJson()->timeout(20);
    }

    private function token(): string
    {
        return (string) config('services.mercadopago.access_token');
    }

    private function exigirConfiguracion(): void
    {
        if (! $this->configurado()) {
            throw new RuntimeException('Mercado Pago no está configurado en el servidor (MERCADOPAGO_ACCESS_TOKEN).');
        }
    }
}

<?php

namespace App\Services;

use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Support\Str;

class PasarelaPagoService
{
    public function procesarPago(Pedido $pedido, string $metodoPago, ?string $escenario = null): array
    {
        $escenarioNormalizado = strtolower(trim((string) $escenario));
        $numeroSerie = 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
        $referencia = 'GW-' . strtoupper(Str::uuid()->toString());

        if ($escenarioNormalizado === 'error_comunicacion') {
            return [
                'ok' => false,
                'http_status' => 502,
                'estado' => Pago::ESTADO_RECHAZADO,
                'numero_serie' => $numeroSerie,
                'referencia_pasarela' => $referencia,
                'mensaje' => 'Error de comunicación con la pasarela de pago.',
                'respuesta_pasarela' => json_encode([
                    'pasarela' => 'FarmaciaGatewaySandbox',
                    'codigo' => 'GW_TIMEOUT_502',
                    'detalle' => 'No se obtuvo respuesta oportuna del servicio externo de pago.',
                ], JSON_UNESCAPED_UNICODE),
            ];
        }

        if ($escenarioNormalizado === 'fondos_insuficientes') {
            return [
                'ok' => false,
                'http_status' => 422,
                'estado' => Pago::ESTADO_RECHAZADO,
                'numero_serie' => $numeroSerie,
                'referencia_pasarela' => $referencia,
                'mensaje' => 'Pago rechazado: fondos insuficientes en el medio de pago.',
                'respuesta_pasarela' => json_encode([
                    'pasarela' => 'FarmaciaGatewaySandbox',
                    'codigo' => 'INSUFFICIENT_FUNDS',
                    'detalle' => 'La pasarela rechazó el cargo por saldo/fondos insuficientes.',
                ], JSON_UNESCAPED_UNICODE),
            ];
        }

        if ($escenarioNormalizado === 'rechazado' || str_ends_with($metodoPago, '_rechazo')) {
            return [
                'ok' => false,
                'http_status' => 422,
                'estado' => Pago::ESTADO_RECHAZADO,
                'numero_serie' => $numeroSerie,
                'referencia_pasarela' => $referencia,
                'mensaje' => 'Pago rechazado por la pasarela de pago.',
                'respuesta_pasarela' => json_encode([
                    'pasarela' => 'FarmaciaGatewaySandbox',
                    'codigo' => 'PAYMENT_DECLINED',
                    'detalle' => 'La operación fue declinada por la pasarela.',
                ], JSON_UNESCAPED_UNICODE),
            ];
        }

        return [
            'ok' => true,
            'http_status' => 201,
            'estado' => Pago::ESTADO_APROBADO,
            'numero_serie' => $numeroSerie,
            'referencia_pasarela' => $referencia,
            'mensaje' => 'Pago aprobado y registrado correctamente.',
            'respuesta_pasarela' => json_encode([
                'pasarela' => 'FarmaciaGatewaySandbox',
                'codigo' => 'APPROVED_00',
                'metodo_pago' => $metodoPago,
                'monto_confirmado' => number_format((float) $pedido->monto, 2, '.', ''),
                'moneda' => 'MXN',
                'detalle' => 'Transacción autorizada por la pasarela.',
            ], JSON_UNESCAPED_UNICODE),
        ];
    }
}
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifica el token de Google reCAPTCHA v2 ("No soy un robot") contra
 * https://www.google.com/recaptcha/api/siteverify usando la clave secreta del servidor.
 *
 * La clave secreta NUNCA viaja al navegador: el cliente solo conoce la "site key".
 */
class RecaptchaService
{
    private const URL_VERIFICACION = 'https://www.google.com/recaptcha/api/siteverify';

    /**
     * @return array{ok: bool, mensaje: string}
     */
    public function verificar(?string $token, ?string $ip = null): array
    {
        $secreto = (string) config('services.recaptcha.secret_key');

        // Sin clave configurada: solo se permite continuar en desarrollo local.
        if ($secreto === '') {
            if (app()->environment(['local', 'testing'])) {
                return ['ok' => true, 'mensaje' => 'reCAPTCHA omitido: RECAPTCHA_SECRET_KEY no está configurada (solo en local).'];
            }

            return ['ok' => false, 'mensaje' => 'reCAPTCHA no está configurado en el servidor.'];
        }

        if (! $token) {
            return ['ok' => false, 'mensaje' => 'Confirma que no eres un robot.'];
        }

        try {
            $respuesta = Http::asForm()
                ->timeout(8)
                ->post(self::URL_VERIFICACION, array_filter([
                    'secret' => $secreto,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA sin respuesta: ' . $e->getMessage());

            return ['ok' => false, 'mensaje' => 'No se pudo verificar el reCAPTCHA. Intenta de nuevo.'];
        }

        $datos = $respuesta->json() ?? [];

        if (! ($datos['success'] ?? false)) {
            Log::info('reCAPTCHA rechazado', ['errores' => $datos['error-codes'] ?? []]);

            return ['ok' => false, 'mensaje' => 'La verificación reCAPTCHA falló o expiró. Vuelve a marcar la casilla.'];
        }

        return ['ok' => true, 'mensaje' => 'reCAPTCHA verificado.'];
    }
}

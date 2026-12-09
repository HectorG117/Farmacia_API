<?php

namespace App\Http\Middleware;

use App\Services\RecaptchaService;
use App\Support\RespuestaApi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege formularios críticos (registro y confirmación de pago) contra bots.
 * Uso en rutas: ->middleware('recaptcha')
 *
 * El cliente envía el token en el campo "recaptcha_token" (o en el encabezado X-Recaptcha-Token).
 */
class VerificarRecaptcha
{
    public function __construct(private readonly RecaptchaService $recaptcha)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('recaptcha_token') ?: $request->header('X-Recaptcha-Token');
        $resultado = $this->recaptcha->verificar($token, $request->ip());

        if (! $resultado['ok']) {
            return RespuestaApi::error(
                'Verificación de seguridad fallida',
                422,
                ['recaptcha_token' => [$resultado['mensaje']]]
            );
        }

        return $next($request);
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Valida el "ID token" (JWT) que entrega Google Sign-In (Google Identity Services)
 * al navegador. La validación se hace del lado del servidor con el endpoint oficial
 * tokeninfo y se comprueba que el token fue emitido para NUESTRO Client ID.
 */
class GoogleTokenService
{
    private const URL_TOKENINFO = 'https://oauth2.googleapis.com/tokeninfo';
    private const EMISORES = ['accounts.google.com', 'https://accounts.google.com'];

    /**
     * @return array{google_id: string, email: string, nombre: string, foto: ?string}
     *
     * @throws RuntimeException si el token no es válido
     */
    public function verificar(string $idToken): array
    {
        $clientId = (string) config('services.google.client_id');

        if ($clientId === '') {
            throw new RuntimeException('El inicio de sesión con Google no está configurado en el servidor (GOOGLE_CLIENT_ID).');
        }

        try {
            $respuesta = Http::timeout(8)->get(self::URL_TOKENINFO, ['id_token' => $idToken]);
        } catch (\Throwable $e) {
            Log::warning('Google tokeninfo sin respuesta: ' . $e->getMessage());
            throw new RuntimeException('No se pudo contactar a Google. Intenta de nuevo.');
        }

        if (! $respuesta->ok()) {
            throw new RuntimeException('El token de Google no es válido o ya expiró.');
        }

        $datos = $respuesta->json();

        if (($datos['aud'] ?? null) !== $clientId) {
            throw new RuntimeException('El token de Google no fue emitido para esta aplicación.');
        }
        if (! in_array($datos['iss'] ?? '', self::EMISORES, true)) {
            throw new RuntimeException('Emisor del token no reconocido.');
        }
        if ((int) ($datos['exp'] ?? 0) < time()) {
            throw new RuntimeException('El token de Google ya expiró.');
        }
        if (! filter_var($datos['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Tu correo de Google no está verificado.');
        }

        return [
            'google_id' => (string) $datos['sub'],
            'email' => strtolower((string) $datos['email']),
            'nombre' => (string) ($datos['name'] ?? $datos['email']),
            'foto' => $datos['picture'] ?? null,
        ];
    }
}

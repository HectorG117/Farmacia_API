<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cliente mínimo de la Cloudinary Upload API (sin SDK, con el cliente HTTP de Laravel).
 *
 *  - subir():    sube una imagen firmada (api_key + firma SHA-1 con el api_secret).
 *                Al guardar se aplica una transformación de entrada (c_limit) para
 *                no almacenar imágenes gigantes.
 *  - eliminar(): borra la imagen anterior cuando el usuario la reemplaza.
 *  - url():      arma URLs con transformaciones dinámicas (recorte, calidad y formato automáticos).
 */
class CloudinaryService
{
    public function configurado(): bool
    {
        return $this->cloudName() !== '' && $this->apiKey() !== '' && $this->apiSecret() !== '';
    }

    /**
     * @return array{public_id: string, secure_url: string, width: int, height: int, bytes: int, format: string}
     */
    public function subir(UploadedFile $archivo, string $carpeta, string $publicId): array
    {
        $this->exigirConfiguracion();

        $parametros = [
            'folder' => trim(config('services.cloudinary.folder', 'farmacia-vital') . '/' . $carpeta, '/'),
            'overwrite' => 'true',
            'public_id' => $publicId,
            'timestamp' => (string) time(),
            'transformation' => 'c_limit,w_1200,h_1200',
        ];
        $parametros['signature'] = $this->firmar($parametros);
        $parametros['api_key'] = $this->apiKey();

        try {
            $respuesta = Http::timeout(30)
                ->attach('file', file_get_contents($archivo->getRealPath()), $archivo->getClientOriginalName())
                ->post($this->endpoint('upload'), $parametros);
        } catch (\Throwable $e) {
            Log::error('Cloudinary sin respuesta: ' . $e->getMessage());
            throw new RuntimeException('No se pudo conectar con el servicio de imágenes.');
        }

        if (! $respuesta->successful()) {
            Log::error('Cloudinary rechazó la imagen', ['respuesta' => $respuesta->json()]);
            throw new RuntimeException($respuesta->json('error.message') ?? 'El servicio de imágenes rechazó el archivo.');
        }

        return [
            'public_id' => (string) $respuesta->json('public_id'),
            'secure_url' => (string) $respuesta->json('secure_url'),
            'width' => (int) $respuesta->json('width'),
            'height' => (int) $respuesta->json('height'),
            'bytes' => (int) $respuesta->json('bytes'),
            'format' => (string) $respuesta->json('format'),
        ];
    }

    public function eliminar(?string $publicId): void
    {
        if (! $publicId || ! $this->configurado()) {
            return;
        }

        $parametros = ['public_id' => $publicId, 'timestamp' => (string) time()];
        $parametros['signature'] = $this->firmar($parametros);
        $parametros['api_key'] = $this->apiKey();

        try {
            Http::asForm()->timeout(15)->post($this->endpoint('destroy'), $parametros);
        } catch (\Throwable $e) {
            // Si falla el borrado no se interrumpe la operación del usuario
            Log::warning('No se pudo borrar la imagen anterior de Cloudinary: ' . $e->getMessage());
        }
    }

    /** URL de entrega con transformaciones, p. ej. "c_fill,g_face,w_300,h_300,q_auto,f_auto". */
    public function url(string $publicId, string $transformacion): string
    {
        return sprintf('https://res.cloudinary.com/%s/image/upload/%s/%s', $this->cloudName(), $transformacion, $publicId);
    }

    /** Firma oficial: parámetros ordenados alfabéticamente "a=1&b=2" + api_secret, en SHA-1. */
    private function firmar(array $parametros): string
    {
        ksort($parametros);
        $cadena = collect($parametros)
            ->filter(fn ($valor) => $valor !== null && $valor !== '')
            ->map(fn ($valor, $clave) => "{$clave}={$valor}")
            ->implode('&');

        return sha1($cadena . $this->apiSecret());
    }

    private function endpoint(string $accion): string
    {
        return sprintf('https://api.cloudinary.com/v1_1/%s/image/%s', $this->cloudName(), $accion);
    }

    private function exigirConfiguracion(): void
    {
        if (! $this->configurado()) {
            throw new RuntimeException('Cloudinary no está configurado en el servidor (CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET).');
        }
    }

    private function cloudName(): string
    {
        return (string) config('services.cloudinary.cloud_name');
    }

    private function apiKey(): string
    {
        return (string) config('services.cloudinary.api_key');
    }

    private function apiSecret(): string
    {
        return (string) config('services.cloudinary.api_secret');
    }
}

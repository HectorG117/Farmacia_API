<?php

namespace App\Http\Resources\Client;

use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Datos públicos del cliente. Si el avatar está en Cloudinary se agregan
     * variantes optimizadas (recorte centrado en el rostro, calidad y formato automáticos).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variantes = null;
        if ($this->avatar_public_id) {
            $cloudinary = app(CloudinaryService::class);
            $variantes = [
                'mini' => $cloudinary->url($this->avatar_public_id, 'c_thumb,g_face,w_96,h_96,r_max,q_auto,f_auto'),
                'perfil' => $cloudinary->url($this->avatar_public_id, 'c_fill,g_face,w_320,h_320,q_auto,f_auto'),
                'gris' => $cloudinary->url($this->avatar_public_id, 'c_fill,g_face,w_320,h_320,e_grayscale,q_auto,f_auto'),
            ];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role ?? 'cliente',
            'avatar_url' => $this->avatar_url,
            'avatar_en_cloudinary' => (bool) $this->avatar_public_id,
            'avatar_variantes' => $variantes,
            'vinculado_google' => (bool) $this->google_id,
            'created_at' => $this->created_at,
        ];
    }
}

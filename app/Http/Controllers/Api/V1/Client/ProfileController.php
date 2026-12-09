<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\UpdateProfileRequest;
use App\Http\Resources\Client\UserResource;
use App\Services\CloudinaryService;
use App\Support\RespuestaApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Consulta la información del perfil del cliente autenticado.
     * Endpoint: GET /api/v1/client/perfil
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ], 200);
    }

    /**
     * Actualiza la información del perfil del propio cliente.
     * Endpoint: PUT/PATCH /api/v1/client/perfil
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'data'    => new UserResource($user),
        ], 200);
    }

    /**
     * Sube (o reemplaza) la foto de perfil en Cloudinary.
     * Endpoint: POST /api/v1/client/perfil/avatar  (multipart/form-data, campo "avatar")
     */
    public function subirAvatar(Request $request, CloudinaryService $cloudinary): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'avatar.max' => 'La imagen no debe pesar más de 4 MB.',
            'avatar.mimes' => 'Solo se aceptan imágenes JPG, PNG o WEBP.',
        ]);

        $user = $request->user();
        $anterior = $user->avatar_public_id;

        try {
            // public_id con sufijo de tiempo para que el navegador no muestre la versión en caché
            $imagen = $cloudinary->subir($request->file('avatar'), 'avatares', 'usuario_' . $user->id . '_' . time());
        } catch (RuntimeException $e) {
            return RespuestaApi::error('No se pudo subir la imagen', 502, ['avatar' => [$e->getMessage()]]);
        }

        $user->forceFill([
            'avatar_url' => $imagen['secure_url'],
            'avatar_public_id' => $imagen['public_id'],
        ])->save();

        if ($anterior && $anterior !== $imagen['public_id']) {
            $cloudinary->eliminar($anterior);
        }

        return response()->json([
            'message' => 'Foto de perfil actualizada.',
            'data' => new UserResource($user),
            'imagen' => $imagen,
        ], 200);
    }

    /**
     * Elimina la foto de perfil (de Cloudinary y de la base de datos).
     * Endpoint: DELETE /api/v1/client/perfil/avatar
     */
    public function eliminarAvatar(Request $request, CloudinaryService $cloudinary): JsonResponse
    {
        $user = $request->user();
        $cloudinary->eliminar($user->avatar_public_id);

        $user->forceFill(['avatar_url' => null, 'avatar_public_id' => null])->save();

        return response()->json([
            'message' => 'Foto de perfil eliminada.',
            'data' => new UserResource($user),
        ], 200);
    }
}

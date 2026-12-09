<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\UserResource;
use App\Models\User;
use App\Services\GoogleTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AuthController extends Controller
{
    /**
     * Registra un nuevo cliente y emite su token Sanctum.
     * Endpoint: POST /api/v1/client/register
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('client-token')->plainTextToken;

        return response()->json([
            'message' => 'Cliente registrado exitosamente.',
            'user'    => new UserResource($user),
            'token'   => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales ingresadas son incorrectas.'],
            ]);
        }

        $token = $user->createToken('client-token')->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'user'    => new UserResource($user),
            'token'   => $token,
        ], 200);
    }

    /**
     * Inicio de sesión / registro con Google (OAuth 2.0 + OpenID Connect).
     * Endpoint: POST /api/v1/client/auth/google  { credential: "<ID token de Google>" }
     *
     * 1. Google Sign-In entrega al navegador un ID token firmado.
     * 2. Laravel lo valida con Google y comprueba que sea para nuestro Client ID.
     * 3. Se busca al usuario por google_id o correo; si no existe se crea.
     * 4. Se emite un token de Sanctum, igual que en el login normal.
     */
    public function google(Request $request, GoogleTokenService $google): JsonResponse
    {
        $request->validate([
            'credential' => ['required', 'string', 'max:4096'],
        ]);

        try {
            $perfil = $google->verificar($request->credential);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['credential' => [$e->getMessage()]]);
        }

        $user = User::where('google_id', $perfil['google_id'])->first()
            ?? User::where('email', $perfil['email'])->first();

        $nuevo = false;
        if (! $user) {
            $nuevo = true;
            $user = User::create([
                'name' => $perfil['nombre'],
                'email' => $perfil['email'],
                // Cuenta creada con Google: contraseña aleatoria que el usuario no necesita conocer
                'password' => Hash::make(Str::random(40)),
            ]);
        }

        if (($user->role ?? 'cliente') !== 'cliente') {
            throw ValidationException::withMessages(['credential' => ['Esta cuenta no tiene acceso al área de clientes.']]);
        }

        // Se vincula la cuenta de Google y, si no tiene avatar propio, se usa la foto de Google
        $user->forceFill([
            'google_id' => $perfil['google_id'],
            'avatar_url' => $user->avatar_url ?: $perfil['foto'],
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $token = $user->createToken('client-google-token')->plainTextToken;

        return response()->json([
            'message' => $nuevo ? 'Cuenta creada con Google.' : 'Inicio de sesión con Google exitoso.',
            'user'    => new UserResource($user),
            'token'   => $token,
        ], $nuevo ? 201 : 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente y token revocado.',
        ], 200);
    }
}
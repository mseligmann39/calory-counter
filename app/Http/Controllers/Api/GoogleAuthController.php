<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Verifica si un email está en la lista de correos permitidos.
     */
    protected function isEmailAllowed(string $email): bool
    {
        $allowed = config('auth.allowed_emails', []);
        if (empty($allowed)) {
            return true;
        }

        return in_array(strtolower(trim($email)), array_map('strtolower', $allowed), true);
    }

    /**
     * Devuelve la URL de redirección a Google para clientes API.
     */
    public function redirectToGoogle(): JsonResponse
    {
        /** @var \Laravel\Socialite\Two\GoogleProvider $driver */
        $driver = Socialite::driver('google');
        $url = $driver->stateless()->redirect()->getTargetUrl();

        return response()->json([
            'url' => $url,
        ]);
    }

    /**
     * Recibe el callback de Google, autentica/crea el usuario y genera el token de Sanctum.
     */
    public function handleGoogleCallback(): JsonResponse
    {
        try {
            /** @var \Laravel\Socialite\Two\GoogleProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->stateless()->user();

            $email = strtolower($googleUser->getEmail());

            if (!$this->isEmailAllowed($email)) {
                return response()->json([
                    'message' => 'Acceso restringido. El correo ' . $email . ' no está autorizado para acceder a esta aplicación.',
                ], 403);
            }

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $email)
                ->first();

            if ($user) {
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Google User',
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => null,
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Autenticación con Google exitosa.',
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Error al autenticar con Google.',
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}

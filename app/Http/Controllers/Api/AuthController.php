<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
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
     * Registro de nuevo usuario mediante Email y Contraseña.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $email = strtolower($validated['email']);

        if (!$this->isEmailAllowed($email)) {
            return response()->json([
                'message' => 'Acceso restringido. Tu dirección de correo no está autorizada para esta aplicación.',
            ], 403);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $email,
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Usuario registrado exitosamente.',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    /**
     * Inicio de sesión de usuario mediante Email y Contraseña.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower($validated['email']);

        if (!$this->isEmailAllowed($email)) {
            return response()->json([
                'message' => 'Acceso restringido. Tu dirección de correo no está autorizada.',
            ], 403);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Las credenciales proporcionadas son incorrectas.',
                'errors' => [
                    'email' => ['Credenciales no válidas.'],
                ],
            ], 422);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Cierra la sesión del usuario actual revocando el token de Sanctum.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesión cerrada exitosamente.',
        ]);
    }

    /**
     * Devuelve el perfil del usuario autenticado actual.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    /**
     * Envía enlace / código para recuperar contraseña.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);

        if (!$this->isEmailAllowed($email)) {
            return response()->json([
                'message' => 'El correo electrónico no está autorizado.',
            ], 403);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Si el correo existe en nuestro sistema, se enviarán las instrucciones para restablecer la contraseña.',
            ], 200);
        }

        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Solicitud de recuperación de contraseña generada correctamente.',
            'reset_token' => $token,
            'note' => 'Configura las variables MAIL_* en el archivo .env para enviar este correo automáticamente vía SMTP.',
        ], 200);
    }

    /**
     * Restablece la contraseña utilizando el token enviado.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $email = strtolower($validated['email']);

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return response()->json([
                'message' => 'El token de recuperación de contraseña es inválido o ha expirado.',
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado.',
            ], 404);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json([
            'message' => 'Tu contraseña ha sido restablecida exitosamente. Ya puedes iniciar sesión.',
        ], 200);
    }

    /**
     * Marca el email del usuario autenticado como verificado.
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'El correo electrónico ya está verificado.',
            ]);
        }

        $user->markEmailAsVerified();

        return response()->json([
            'message' => 'Correo electrónico verificado exitosamente.',
            'user' => $user,
        ]);
    }
}

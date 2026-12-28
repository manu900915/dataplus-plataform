<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\Support\IncidenciaAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthApiController extends Controller
{
    /**
     * Inicia sesión reutilizando el provider "hybrid" (LDAP/LLDAP + fallback local)
     * y emite un token Bearer opaco sin crear cookies de sesión.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'string', 'max:255', 'required_without:username'],
            'username' => ['nullable', 'string', 'max:255', 'required_without:email'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $identifier = trim((string) ($validated['email'] ?? $validated['username'] ?? ''));
        $password = (string) $validated['password'];
        $deviceName = trim((string) ($validated['device_name'] ?? 'android-apk'));

        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $identifier]);

        // Soporte adicional si el usuario escribe únicamente su ldap_uid sin dominio
        if (!$user && !str_contains($identifier, '@')) {
            $user = User::where('ldap_uid', $identifier)->first();
        }

        if (!$user || !$provider->validateCredentials($user, ['password' => $password])) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        if ($user->activo === false) {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta al administrador.',
            ], 403);
        }

        Auth::setUser($user);

        $issued = ApiToken::issueFor($user, $deviceName !== '' ? $deviceName : 'android-apk');

        return response()->json([
            'token' => $issued['plain_token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['model']->expires_at?->toIso8601String(),
            'user' => $this->serializeUser($user),
        ]);
    }

    /**
     * Devuelve el perfil, roles y permisos actuales del usuario autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->serializeUser($user),
        ]);
    }

    /**
     * Revoca el token Bearer utilizado en la solicitud actual.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var ApiToken|null $apiToken */
        $apiToken = $request->attributes->get('api_token');
        if ($apiToken) {
            $apiToken->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    /**
     * Revoca todos los tokens Bearer activos del usuario autenticado.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        ApiToken::where('user_id', $user->id)->delete();

        return response()->json([
            'message' => 'Todas las sesiones fueron cerradas.',
        ]);
    }

    private function serializeUser(User $user): array
    {
        $roles = method_exists($user, 'getRoleNames')
            ? $user->getRoleNames()->values()->all()
            : [];

        $permissions = method_exists($user, 'getAllPermissions')
            ? $user->getAllPermissions()->pluck('name')->unique()->values()->all()
            : [];

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'ldap_uid' => $user->ldap_uid,
            'activo' => (bool) $user->activo,
            'phone' => $user->phone,
            'country_code' => $user->country_code,
            'photo_path' => $user->photo_path,
            'roles' => $roles,
            'permissions' => $permissions,
            'role_key' => IncidenciaAccess::roleKey($user),
            'can_crear_incidencias' => IncidenciaAccess::canCrear($user),
            'can_cambiar_estado' => IncidenciaAccess::isSupervisorOrAdmin($user),
            'can_gestionar_flujo' => IncidenciaAccess::isSupervisorOrAdmin($user),
        ];
    }
}

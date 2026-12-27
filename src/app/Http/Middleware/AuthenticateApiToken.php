<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (empty($bearer)) {
            return response()->json([
                'message' => 'Token de autenticación requerido.',
            ], 401);
        }

        $apiToken = ApiToken::findValidToken($bearer);

        if (!$apiToken) {
            return response()->json([
                'message' => 'Token inválido o expirado.',
            ], 401);
        }

        $user = $apiToken->user;

        if (!$user || $user->activo === false) {
            $apiToken->delete();
            return response()->json([
                'message' => 'La cuenta de usuario está desactivada.',
            ], 403);
        }

        // Actualizar marca de uso como máximo cada 5 minutos para evitar escrituras innecesarias
        if (!$apiToken->last_used_at || $apiToken->last_used_at->lt(now()->subMinutes(5))) {
            $apiToken->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}

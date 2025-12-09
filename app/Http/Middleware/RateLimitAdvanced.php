<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RateLimitAdvanced
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->resolveRequestKey($request);
        $maxAttempts = $this->getMaxAttempts($request);
        $decayMinutes = $this->getDecayMinutes($request);

        $limiter = app(\Illuminate\Cache\RateLimiter::class);

        if ($limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $limiter->availableIn($key);

            return response()->json([
                'success' => false,
                'message' => 'Trop de tentatives. Veuillez réessayer plus tard.',
                'retry_after' => $retryAfter
            ], 429, [
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $maxAttempts,
                'X-RateLimit-Remaining' => 0,
                'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp
            ]);
        }

        $limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        // Ajouter les headers de rate limiting à la réponse
        $remaining = $maxAttempts - $limiter->attempts($key) - 1;
        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', max(0, $remaining));
        $response->headers->set('X-RateLimit-Reset', now()->addSeconds($limiter->availableIn($key))->timestamp);

        return $response;
    }

    /**
     * Résout la clé de limitation basée sur la requête
     */
    private function resolveRequestKey(Request $request): string
    {
        // Utilise l'IP + route pour la clé
        $route = $request->route() ? $request->route()->getName() : $request->path();
        return sha1($request->ip() . '|' . $route);
    }

    /**
     * Obtient le nombre maximum de tentatives selon le type de requête
     */
    private function getMaxAttempts(Request $request): int
    {
        $path = $request->path();

        // Authentification - plus restrictif
        if (str_contains($path, 'auth/login') || str_contains($path, 'auth/verify-otp')) {
            return 5; // 5 tentatives par fenêtre
        }

        // API générale
        if (str_contains($path, 'api/')) {
            return 100; // 100 requêtes par fenêtre
        }

        return 60; // Défaut
    }

    /**
     * Obtient la durée de la fenêtre de limitation en minutes
     */
    private function getDecayMinutes(Request $request): int
    {
        $path = $request->path();

        // Authentification - fenêtre plus longue pour éviter le brute force
        if (str_contains($path, 'auth/login') || str_contains($path, 'auth/verify-otp')) {
            return 15; // 15 minutes
        }

        return 1; // 1 minute pour les autres routes
    }
}

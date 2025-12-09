<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Carbon\Carbon;

/**
 * @OA\Tag(
 *     name="Authentification",
 *     description="Endpoints d'authentification avec 2FA"
 * )
 */
class AuthController extends Controller
{
    private OtpService $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Étape 1: Login initial avec vérification des credentials
     *
     * @OA\Post(
     *     path="/auth/login",
     *     summary="Connexion initiale avec génération OTP",
     *     description="Vérifie les identifiants et envoie un code OTP par email pour l'authentification à deux facteurs",
     *     operationId="login2FA",
     *     tags={"Authentification"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="admin@sogipas.com"),
     *             @OA\Property(property="password", type="string", format="password", example="admin123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Code OTP envoyé avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Code OTP envoyé à votre email."),
     *             @OA\Property(property="requires_2fa", type="boolean", example=true),
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="expires_in", type="integer", example=600)
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Identifiants incorrects",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Identifiants incorrects.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=429,
     *         description="Trop de tentatives - Rate limiting",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Veuillez attendre avant de demander un nouveau code."),
     *             @OA\Property(property="retry_after", type="integer", example=60)
     *         )
     *     )
     * )
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:8',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                Log::warning('Failed login attempt', [
                    'email' => $request->email,
                    'ip' => $request->ip()
                ]);

                throw ValidationException::withMessages([
                    'email' => ['Identifiants incorrects.']
                ]);
            }

            // Vérifie si l'utilisateur peut recevoir un OTP
            if (!$this->otpService->canRequestNewOtp($user, 'login')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Veuillez attendre avant de demander un nouveau code.',
                    'retry_after' => 60 // secondes
                ], 429);
            }

            // Génère et envoie le code OTP
            $result = $this->otpService->generateAndSendOtp($user, 'login');

            Log::info('Login OTP sent', [
                'user_id' => $user->id,
                'email' => $user->email,
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Code OTP envoyé à votre email.',
                'requires_2fa' => true,
                'user_id' => $user->id,
                'expires_in' => $result['expires_in']
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Identifiants incorrects.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('Login error', [
                'error' => $e->getMessage(),
                'email' => $request->email ?? 'unknown'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la connexion. Veuillez réessayer.'
            ], 500);
        }
    }

    /**
     * Étape 2: Validation du code OTP et génération des tokens
     *
     * @OA\Post(
     *     path="/auth/verify-otp",
     *     summary="Vérification du code OTP et génération des tokens JWT",
     *     description="Valide le code OTP et retourne les tokens d'accès et de rafraîchissement pour l'authentification complète",
     *     operationId="verifyOtp",
     *     tags={"Authentification"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","otp_code"},
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="otp_code", type="string", minLength=6, maxLength=6, example="123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Authentification réussie avec tokens JWT",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Connexion réussie."),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="nom", type="string", example="Admin Principal"),
     *                 @OA\Property(property="email", type="string", example="admin@sogipas.com"),
     *                 @OA\Property(property="role", type="string", enum={"admin","gestionnaire","caissiere"}, example="admin")
     *             ),
     *             @OA\Property(property="tokens", type="object",
     *                 @OA\Property(property="access_token", type="string", example="1|abc123..."),
     *                 @OA\Property(property="refresh_token", type="string", example="2|def456..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=7200),
     *                 @OA\Property(property="refresh_expires_in", type="integer", example=2592000)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Code OTP invalide ou expiré",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Code OTP invalide ou expiré.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Données de validation invalides",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Code OTP invalide."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'user_id' => 'required|integer|exists:users,id',
                'otp_code' => 'required|string|size:6|regex:/^[0-9]+$/',
            ]);

            $user = User::findOrFail($request->user_id);

            // Valide le code OTP
            $result = $this->otpService->validateOtp($user, $request->otp_code, 'login');

            // Génère les tokens d'accès et de rafraîchissement
            $tokens = $this->generateTokens($user);

            Log::info('User authenticated successfully', [
                'user_id' => $user->id,
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie.',
                'user' => [
                    'id' => $user->id,
                    'nom' => $user->nom,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'tokens' => $tokens
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Code OTP invalide.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('OTP verification error', [
                'error' => $e->getMessage(),
                'user_id' => $request->user_id ?? 'unknown'
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Rafraîchit le token d'accès
     *
     * @OA\Post(
     *     path="/auth/refresh",
     *     summary="Rafraîchissement du token d'accès JWT",
     *     description="Utilise le refresh token pour générer de nouveaux tokens d'accès et de rafraîchissement",
     *     operationId="refreshToken",
     *     tags={"Authentification"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"refresh_token"},
     *             @OA\Property(property="refresh_token", type="string", example="2|def456...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tokens rafraîchis avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Token rafraîchi avec succès."),
     *             @OA\Property(property="tokens", type="object",
     *                 @OA\Property(property="access_token", type="string", example="3|ghi789..."),
     *                 @OA\Property(property="refresh_token", type="string", example="4|jkl012..."),
     *                 @OA\Property(property="token_type", type="string", example="Bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=7200),
     *                 @OA\Property(property="refresh_expires_in", type="integer", example=2592000)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Refresh token invalide",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Token de rafraîchissement invalide.")
     *         )
     *     )
     * )
     */
    public function refreshToken(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'refresh_token' => 'required|string',
            ]);

            // Trouve le token de rafraîchissement
            $refreshToken = PersonalAccessToken::findToken($request->refresh_token);

            if (!$refreshToken || !$refreshToken->can('refresh')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token de rafraîchissement invalide.'
                ], 401);
            }

            $user = $refreshToken->tokenable;

            // Révoque l'ancien token de rafraîchissement
            $refreshToken->delete();

            // Génère de nouveaux tokens
            $tokens = $this->generateTokens($user);

            Log::info('Token refreshed', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Token rafraîchi avec succès.',
                'tokens' => $tokens
            ]);

        } catch (\Exception $e) {
            Log::error('Token refresh error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du rafraîchissement du token.'
            ], 500);
        }
    }

    /**
     * Déconnexion et révocation des tokens
     *
     * @OA\Post(
     *     path="/auth/logout",
     *     summary="Déconnexion de l'utilisateur",
     *     description="Révoque tous les tokens d'accès de l'utilisateur connecté",
     *     operationId="logout",
     *     tags={"Authentification"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Déconnexion réussie",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Déconnexion réussie.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token d'authentification manquant ou invalide"
     *     )
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            // Révoque tous les tokens de l'utilisateur authentifié
            $request->user()->tokens()->delete();

            Log::info('User logged out', ['user_id' => $request->user()->id]);

            return response()->json([
                'success' => true,
                'message' => 'Déconnexion réussie.'
            ]);

        } catch (\Exception $e) {
            Log::error('Logout error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la déconnexion.'
            ], 500);
        }
    }

    /**
     * Obtient les informations de l'utilisateur connecté
     *
     * @OA\Get(
     *     path="/auth/user",
     *     summary="Informations de l'utilisateur connecté",
     *     description="Retourne les informations de l'utilisateur actuellement authentifié",
     *     operationId="getUser",
     *     tags={"Authentification"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Informations utilisateur récupérées",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="nom", type="string", example="Admin Principal"),
     *                 @OA\Property(property="email", type="string", example="admin@sogipas.com"),
     *                 @OA\Property(property="role", type="string", enum={"admin","gestionnaire","caissiere"}, example="admin")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token d'authentification manquant ou invalide"
     *     )
     * )
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => [
                'id' => $request->user()->id,
                'nom' => $request->user()->nom,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ]
        ]);
    }

    /**
     * Génère les tokens d'accès et de rafraîchissement
     */
    private function generateTokens(User $user): array
    {
        // Supprime les anciens tokens
        $user->tokens()->delete();

        // Token d'accès (court terme - 2 heures)
        $accessToken = $user->createToken('access_token', ['*'], Carbon::now()->addHours(2));

        // Token de rafraîchissement (long terme - 30 jours)
        $refreshToken = $user->createToken('refresh_token', ['refresh'], Carbon::now()->addDays(30));

        return [
            'access_token' => $accessToken->plainTextToken,
            'refresh_token' => $refreshToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => 7200, // 2 heures en secondes
            'refresh_expires_in' => 2592000 // 30 jours en secondes
        ];
    }

    /**
     * Révoque un token spécifique
     */
    public function revokeToken(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'token_id' => 'required|string',
            ]);

            $token = PersonalAccessToken::findToken($request->token_id);

            if ($token && $token->tokenable_id === $request->user()->id) {
                $token->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Token révoqué avec succès.'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Token introuvable.'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la révocation du token.'
            ], 500);
        }
    }

    /**
     * Liste les sessions actives de l'utilisateur
     *
     * @OA\Get(
     *     path="/auth/sessions",
     *     summary="Sessions actives de l'utilisateur",
     *     description="Retourne la liste des sessions actives avec tokens d'accès pour l'utilisateur connecté",
     *     operationId="getSessions",
     *     tags={"Authentification"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Liste des sessions récupérée",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="sessions", type="array",
     *                 @OA\Items(type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ip_address", type="string", example="192.168.1.100"),
     *                     @OA\Property(property="user_agent", type="string", example="Mozilla/5.0..."),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="last_used_at", type="string", format="date-time", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token d'authentification manquant ou invalide"
     *     )
     * )
     */
    public function sessions(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()
            ->where('name', 'access_token')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($token) {
                return [
                    'id' => $token->id,
                    'ip_address' => $token->metadata['ip_address'] ?? null,
                    'user_agent' => $token->metadata['user_agent'] ?? null,
                    'created_at' => $token->created_at,
                    'last_used_at' => $token->last_used_at,
                ];
            });

        return response()->json([
            'success' => true,
            'sessions' => $tokens
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Info(
 *     title="SOGIPAS API",
 *     version="1.0.0",
 *     description="API RESTful pour le système de gestion logistique SOGIPAS"
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Serveur de développement"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="apiKey",
 *     name="Authorization",
 *     in="header",
 *     description="Token Bearer (Bearer <token>)"
 * )
 *
 * @OA\Schema(
 *     schema="Client",
 *     type="object",
 *     title="Client",
 *     description="Modèle représentant un client",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="nom", type="string", example="Mamadou Diallo"),
 *     @OA\Property(property="telephone", type="string", example="+221 77 123 45 67"),
 *     @OA\Property(property="email", type="string", format="email", example="mamadou@email.com"),
 *     @OA\Property(property="adresse", type="string", example="Dakar, Médina"),
 *     @OA\Property(property="statut", type="string", enum={"actif", "attention", "bloque"}, example="actif"),
 *     @OA\Property(property="limite_dette", type="number", format="float", example=2000000),
 *     @OA\Property(property="dette_actuelle", type="number", format="float", example=0),
 *     @OA\Property(property="nb_transactions", type="integer", example=45),
 *     @OA\Property(property="total_achats", type="number", format="float", example=12500000),
 *     @OA\Property(property="actif", type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     summary="Connexion utilisateur",
     *     description="Authentifie un utilisateur et retourne un token d'accès",
     *     operationId="login",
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
     *         description="Connexion réussie",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="email", type="string"),
     *                 @OA\Property(property="role", type="string")
     *             ),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="permissions", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Identifiants invalides"),
     *     @OA\Response(response=422, description="Erreur de validation")
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants fournis sont incorrects.'],
            ]);
        }

        if (!$user->actif) {
            throw ValidationException::withMessages([
                'email' => ['Votre compte est désactivé.'],
            ]);
        }

        // Delete existing tokens
        $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'actif' => $user->actif,
            ],
            'token' => $token,
            'permissions' => $this->getUserPermissions($user),
        ]);
    }

    /**
     * Logout user and revoke token
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }

    /**
     * Get authenticated user info
     */
    public function user(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'actif' => $user->actif,
            ],
            'permissions' => $this->getUserPermissions($user),
        ]);
    }

    /**
     * Get user permissions based on role
     */
    private function getUserPermissions(User $user): array
    {
        $permissions = [
            'dashboard:read' => true,
        ];

        switch ($user->role) {
            case User::ROLE_ADMIN:
                $permissions = array_merge($permissions, [
                    'dashboard:export' => true,
                    'clients:read' => true,
                    'clients:create' => true,
                    'clients:update' => true,
                    'clients:delete' => true,
                    'marchandises:read' => true,
                    'marchandises:create' => true,
                    'marchandises:update' => true,
                    'marchandises:delete' => true,
                    'camions:read' => true,
                    'camions:create' => true,
                    'camions:update' => true,
                    'camions:delete' => true,
                    'factures:read' => true,
                    'factures:create' => true,
                    'factures:update' => true,
                    'factures:delete' => true,
                    'paiements:read' => true,
                    'paiements:create' => true,
                    'paiements:update' => true,
                    'paiements:delete' => true,
                    'dettes:read' => true,
                    'dettes:manage' => true,
                    'parametres:read' => true,
                    'parametres:update' => true,
                    'utilisateurs:read' => true,
                    'utilisateurs:manage' => true,
                    'rapports:read' => true,
                    'rapports:export' => true,
                ]);
                break;

            case User::ROLE_GESTIONNAIRE:
                $permissions = array_merge($permissions, [
                    'dashboard:export' => true,
                    'clients:read' => true,
                    'clients:create' => true,
                    'clients:update' => true,
                    'marchandises:read' => true,
                    'marchandises:create' => true,
                    'marchandises:update' => true,
                    'marchandises:delete' => true,
                    'camions:read' => true,
                    'camions:create' => true,
                    'camions:update' => true,
                    'camions:delete' => true,
                    'factures:read' => true,
                    'factures:create' => true,
                    'factures:update' => true,
                    'paiements:read' => true,
                    'paiements:create' => true,
                    'paiements:update' => true,
                    'dettes:read' => true,
                    'dettes:manage' => true,
                    'rapports:read' => true,
                    'rapports:export' => true,
                ]);
                break;

            case User::ROLE_CAISSIERE:
                $permissions = array_merge($permissions, [
                    'clients:read' => true,
                    'marchandises:read' => true,
                    'factures:read' => true,
                    'factures:create' => true,
                    'factures:update' => true,
                    'paiements:read' => true,
                    'paiements:create' => true,
                    'paiements:update' => true,
                    'paiements:delete' => true,
                    'rapports:basic' => true,
                ]);
                break;
        }

        return $permissions;
    }
}

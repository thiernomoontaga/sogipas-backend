<?php

namespace App\Http\Controllers\Api;

use App\Application\Services\DashboardService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Dashboard",
 *     description="Tableau de bord et statistiques"
 * )
 */

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/dashboard",
     *     summary="Données du tableau de bord",
     *     description="Récupère les statistiques et KPIs du tableau de bord adaptés au rôle de l'utilisateur",
     *     operationId="getDashboard",
     *     tags={"Dashboard"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Données du dashboard récupérées avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="ventes_totales", type="number", format="float"),
     *             @OA\Property(property="ventes_mensuelles", type="number", format="float"),
     *             @OA\Property(property="total_clients", type="integer"),
     *             @OA\Property(property="total_marchandises", type="integer"),
     *             @OA\Property(property="total_dettes", type="number", format="float"),
     *             @OA\Property(property="stock_faible", type="integer"),
     *             @OA\Property(property="ventes_chart", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="top_clients", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="alertes", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Non authentifié")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $this->dashboardService->getDashboardData($user);

        return response()->json($data);
    }
}

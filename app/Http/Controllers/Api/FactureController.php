<?php

namespace App\Http\Controllers\Api;

use App\Domain\Factures\FactureService;
use App\Domain\Stocks\StockService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Facture;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Factures",
 *     description="Gestion des factures et ventes"
 * )
 */

class FactureController extends Controller
{
    public function __construct(
        private FactureService $factureService,
        private StockService $stockService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/factures",
     *     summary="Liste des factures",
     *     description="Récupère la liste paginée des factures avec filtres",
     *     operationId="getFactures",
     *     tags={"Factures"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="client_id",
     *         in="query",
     *         description="Filtre par client",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="statut",
     *         in="query",
     *         description="Filtre par statut",
     *         required=false,
     *         @OA\Schema(type="string", enum={"impayee", "partiellement_payee", "payee"})
     *     ),
     *     @OA\Parameter(
     *         name="date_debut",
     *         in="query",
     *         description="Date de début",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="date_fin",
     *         in="query",
     *         description="Date de fin",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des factures récupérée",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Facture::with('client', 'user', 'marchandises', 'paiements');

        // Apply filters
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('date_debut')) {
            $query->where('date_facture', '>=', $request->date_debut);
        }

        if ($request->has('date_fin')) {
            $query->where('date_facture', '<=', $request->date_fin);
        }

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $factures = $query->latest('date_facture')->paginate($perPage);

        return response()->json($factures);
    }

    /**
     * @OA\Post(
     *     path="/api/factures",
     *     summary="Créer une facture",
     *     description="Crée une nouvelle facture pour un client",
     *     operationId="createFacture",
     *     tags={"Factures"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"client_id","marchandises"},
     *             @OA\Property(property="client_id", type="integer", example=1),
     *             @OA\Property(property="marchandises", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="marchandise_id", type="integer", example=1),
     *                     @OA\Property(property="quantite", type="integer", example=10)
     *                 )
     *             ),
     *             @OA\Property(property="notes", type="string", example="Facture urgente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Facture créée avec succès"
     *     )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'marchandises' => 'required|array|min:1',
            'marchandises.*.marchandise_id' => 'required|exists:marchandises,id',
            'marchandises.*.quantite' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $client = Client::findOrFail($validated['client_id']);

        DB::beginTransaction();
        try {
            $facture = $this->factureService->createFacture(
                $client,
                $request->user(),
                $validated['marchandises'],
                $validated['notes'] ?? null
            );

            DB::commit();

            return response()->json([
                'message' => 'Facture créée avec succès',
                'facture' => $facture->load('client', 'user', 'marchandises', 'paiements'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la création de la facture',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/factures/{facture}",
     *     summary="Détail d'une facture",
     *     operationId="getFacture",
     *     tags={"Factures"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="facture",
     *         in="path",
     *         description="ID de la facture",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Détail récupéré")
     * )
     */
    public function show(Facture $facture): JsonResponse
    {
        return response()->json([
            'facture' => $facture->load('client', 'user', 'marchandises', 'paiements'),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/factures/{facture}",
     *     summary="Mettre à jour une facture",
     *     operationId="updateFacture",
     *     tags={"Factures"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="facture",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="date_facture", type="string", format="date"),
     *             @OA\Property(property="notes", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Facture mise à jour")
     * )
     */
    public function update(Request $request, Facture $facture): JsonResponse
    {
        // Only allow updates for non-paid factures
        if ($facture->statut === Facture::STATUT_PAYEE) {
            return response()->json([
                'message' => 'Impossible de modifier une facture payée',
            ], 422);
        }

        $validated = $request->validate([
            'date_facture' => 'sometimes|date',
            'notes' => 'sometimes|string',
        ]);

        $facture->update($validated);

        return response()->json([
            'message' => 'Facture mise à jour avec succès',
            'facture' => $facture->load('client', 'user', 'marchandises', 'paiements'),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/factures/{facture}",
     *     summary="Supprimer une facture",
     *     operationId="deleteFacture",
     *     tags={"Factures"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="facture",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Facture supprimée")
     * )
     */
    public function destroy(Facture $facture): JsonResponse
    {
        // Only allow deletion for unpaid factures
        if ($facture->statut !== Facture::STATUT_IMPAYEE) {
            return response()->json([
                'message' => 'Impossible de supprimer une facture avec paiements',
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Restore stock quantities
            foreach ($facture->marchandises as $marchandise) {
                $marchandise->increment('quantite_stock', $marchandise->pivot->quantite);
                $this->stockService->updateStockStatus($marchandise);
            }

            $facture->delete();
            DB::commit();

            return response()->json([
                'message' => 'Facture supprimée avec succès',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la suppression de la facture',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

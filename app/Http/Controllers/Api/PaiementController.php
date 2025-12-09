<?php

namespace App\Http\Controllers\Api;

use App\Domain\Factures\FactureService;
use App\Http\Controllers\Controller;
use App\Models\Facture;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Paiements",
 *     description="Gestion des paiements et encaissements"
 * )
 */

class PaiementController extends Controller
{
    public function __construct(
        private FactureService $factureService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/paiements",
     *     summary="Liste des paiements",
     *     description="Récupère la liste des paiements avec filtres",
     *     operationId="getPaiements",
     *     tags={"Paiements"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Liste des paiements récupérée"
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Paiement::with('facture.client', 'user');

        // Apply filters
        if ($request->has('facture_id')) {
            $query->where('facture_id', $request->facture_id);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('methode_paiement')) {
            $query->where('methode_paiement', $request->methode_paiement);
        }

        if ($request->has('date_debut')) {
            $query->where('date_paiement', '>=', $request->date_debut);
        }

        if ($request->has('date_fin')) {
            $query->where('date_paiement', '<=', $request->date_fin);
        }

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $paiements = $query->latest('date_paiement')->paginate($perPage);

        return response()->json($paiements);
    }

    /**
     * @OA\Post(
     *     path="/api/factures/{factureId}/paiements",
     *     summary="Enregistrer un paiement",
     *     operationId="createPaiement",
     *     tags={"Paiements"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="factureId",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"montant"},
     *             @OA\Property(property="montant", type="number", format="float", example=50000)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Paiement enregistré")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'facture_id' => 'required|exists:factures,id',
            'montant' => 'required|numeric|min:0.01',
            'methode_paiement' => 'required|string|in:especes,virement,cheque,carte_bancaire,mobile_money',
            'reference_paiement' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $facture = Facture::findOrFail($validated['facture_id']);

        DB::beginTransaction();
        try {
            $this->factureService->addPayment(
                $facture,
                $request->user(),
                $validated['montant'],
                $validated['methode_paiement'],
                $validated['reference_paiement'] ?? null,
                $validated['notes'] ?? null
            );

            DB::commit();

            return response()->json([
                'message' => 'Paiement enregistré avec succès',
                'paiement' => $facture->paiements()->latest()->first()->load('facture.client', 'user'),
                'facture' => $facture->load('client', 'user', 'marchandises', 'paiements'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de l\'enregistrement du paiement',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified paiement
     */
    public function show(Paiement $paiement): JsonResponse
    {
        return response()->json([
            'paiement' => $paiement->load('facture.client', 'user'),
        ]);
    }

    /**
     * Update the specified paiement
     */
    public function update(Request $request, Paiement $paiement): JsonResponse
    {
        // Only allow updates for recent payments (within 24 hours)
        if ($paiement->created_at->diffInHours(now()) > 24) {
            return response()->json([
                'message' => 'Impossible de modifier un paiement de plus de 24 heures',
            ], 422);
        }

        $validated = $request->validate([
            'methode_paiement' => 'sometimes|required|string|in:especes,virement,cheque,carte_bancaire,mobile_money',
            'reference_paiement' => 'nullable|string|max:255',
            'notes' => 'sometimes|nullable|string',
        ]);

        $paiement->update($validated);

        return response()->json([
            'message' => 'Paiement mis à jour avec succès',
            'paiement' => $paiement->load('facture.client', 'user'),
        ]);
    }

    /**
     * Remove the specified paiement
     */
    public function destroy(Paiement $paiement): JsonResponse
    {
        // Only allow deletion for recent payments (within 24 hours)
        if ($paiement->created_at->diffInHours(now()) > 24) {
            return response()->json([
                'message' => 'Impossible de supprimer un paiement de plus de 24 heures',
            ], 422);
        }

        $facture = $paiement->facture;

        DB::beginTransaction();
        try {
            $paiement->delete();

            // Refresh facture status
            $facture->refreshStatus();

            DB::commit();

            return response()->json([
                'message' => 'Paiement supprimé avec succès',
                'facture' => $facture->load('client', 'user', 'marchandises', 'paiements'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la suppression du paiement',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

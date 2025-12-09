<?php

namespace App\Http\Controllers\Api;

use App\Domain\Stocks\StockService;
use App\Http\Controllers\Controller;
use App\Models\Marchandise;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Marchandises",
 *     description="Gestion de l'inventaire et des produits"
 * )
 */

class MarchandiseController extends Controller
{
    public function __construct(
        private StockService $stockService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/marchandises",
     *     summary="Liste des marchandises",
     *     description="Récupère la liste paginée des produits en stock",
     *     operationId="getMarchandises",
     *     tags={"Marchandises"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Recherche par nom",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="categorie_id",
     *         in="query",
     *         description="Filtre par catégorie",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="stock_status",
     *         in="query",
     *         description="Filtre par statut de stock",
     *         required=false,
     *         @OA\Schema(type="string", enum={"normal", "low", "critical"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des marchandises récupérée",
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
        $query = Marchandise::with('categorie', 'camion');

        // Apply filters
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('nom', 'like', "%{$search}%");
        }

        if ($request->has('categorie_id')) {
            $query->where('categorie_id', $request->categorie_id);
        }

        if ($request->has('stock_status')) {
            $query->where('stock_status', $request->stock_status);
        }

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $marchandises = $query->paginate($perPage);

        return response()->json($marchandises);
    }

    /**
     * @OA\Post(
     *     path="/api/marchandises",
     *     summary="Créer une marchandise",
     *     description="Ajoute un nouveau produit à l'inventaire",
     *     operationId="createMarchandise",
     *     tags={"Marchandises"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nom","categorie_id","prix_achat","prix_vente","quantite_stock"},
     *             @OA\Property(property="nom", type="string", example="Mangues Kent"),
     *             @OA\Property(property="categorie_id", type="integer", example=1),
     *             @OA\Property(property="prix_achat", type="number", format="float", example=800),
     *             @OA\Property(property="prix_vente", type="number", format="float", example=1200),
     *             @OA\Property(property="quantite_stock", type="integer", example=500)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Marchandise créée avec succès"
     *     )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'categorie_id' => 'required|exists:categories,id',
            'quantite_stock' => 'required|integer|min:0',
            'prix_achat' => 'required|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0',
            'camion_id' => 'nullable|exists:camions,id',
            'date_arrivee' => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            $marchandise = Marchandise::create($validated);

            // Update stock status
            $this->stockService->updateStockStatus($marchandise);

            DB::commit();

            return response()->json([
                'message' => 'Marchandise créée avec succès',
                'marchandise' => $marchandise->load('categorie', 'camion'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la création de la marchandise',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/marchandises/{marchandise}",
     *     summary="Détail d'une marchandise",
     *     operationId="getMarchandise",
     *     tags={"Marchandises"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="marchandise",
     *         in="path",
     *         description="ID de la marchandise",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Détail récupéré")
     * )
     */
    public function show(Marchandise $marchandise): JsonResponse
    {
        return response()->json([
            'marchandise' => $marchandise->load('categorie', 'camion'),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/marchandises/{marchandise}",
     *     summary="Mettre à jour une marchandise",
     *     operationId="updateMarchandise",
     *     tags={"Marchandises"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="marchandise",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="nom", type="string"),
     *             @OA\Property(property="prix_vente", type="number"),
     *             @OA\Property(property="quantite_stock", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Marchandise mise à jour")
     * )
     */
    public function update(Request $request, Marchandise $marchandise): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'categorie_id' => 'sometimes|required|exists:categories,id',
            'quantite_stock' => 'sometimes|required|integer|min:0',
            'prix_achat' => 'sometimes|required|numeric|min:0',
            'prix_vente' => 'sometimes|required|numeric|min:0',
            'camion_id' => 'nullable|exists:camions,id',
            'date_arrivee' => 'nullable|date',
            'actif' => 'sometimes|boolean',
        ]);

        DB::beginTransaction();
        try {
            $marchandise->update($validated);

            // Update stock status if quantity changed
            if (isset($validated['quantite_stock'])) {
                $this->stockService->updateStockStatus($marchandise);
            }

            DB::commit();

            return response()->json([
                'message' => 'Marchandise mise à jour avec succès',
                'marchandise' => $marchandise->load('categorie', 'camion'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la mise à jour de la marchandise',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/marchandises/{marchandise}",
     *     summary="Supprimer une marchandise",
     *     operationId="deleteMarchandise",
     *     tags={"Marchandises"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="marchandise",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Marchandise supprimée")
     * )
     */
    public function destroy(Marchandise $marchandise): JsonResponse
    {
        // Check if marchandise is used in any invoice
        if ($marchandise->factures()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer une marchandise utilisée dans des factures',
            ], 422);
        }

        $marchandise->delete();

        return response()->json([
            'message' => 'Marchandise supprimée avec succès',
        ]);
    }
}

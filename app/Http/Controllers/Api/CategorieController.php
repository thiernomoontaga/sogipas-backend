<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Categories",
 *     description="Gestion des catégories de produits"
 * )
 */

class CategorieController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/categories",
     *     summary="Liste des catégories",
     *     operationId="getCategories",
     *     tags={"Categories"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Liste récupérée")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Categorie::query();

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        $categories = $query->orderBy('nom')->get();

        return response()->json($categories);
    }

    /**
     * Store a newly created categorie
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
        ]);

        $categorie = Categorie::create($validated);

        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'categorie' => $categorie,
        ], 201);
    }

    /**
     * Display the specified categorie
     */
    public function show(Categorie $categorie): JsonResponse
    {
        return response()->json(['categorie' => $categorie]);
    }

    /**
     * Update the specified categorie
     */
    public function update(Request $request, Categorie $categorie): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'sometimes|required|string|max:255|unique:categories,nom,' . $categorie->id,
            'description' => 'nullable|string',
            'actif' => 'sometimes|boolean',
        ]);

        $categorie->update($validated);

        return response()->json([
            'message' => 'Catégorie mise à jour avec succès',
            'categorie' => $categorie,
        ]);
    }

    /**
     * Remove the specified categorie
     */
    public function destroy(Categorie $categorie): JsonResponse
    {
        // Check if categorie is used
        if ($categorie->marchandises()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer une catégorie utilisée par des marchandises',
            ], 422);
        }

        $categorie->delete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès',
        ]);
    }
}

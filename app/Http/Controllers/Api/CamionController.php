<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Camions",
 *     description="Gestion de la flotte de camions"
 * )
 */

class CamionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/camions",
     *     summary="Liste des camions",
     *     operationId="getCamions",
     *     tags={"Camions"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Liste récupérée")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Camion::with('marchandises');

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        $camions = $query->orderBy('immatriculation')->paginate(15);

        return response()->json($camions);
    }

    /**
     * Store a newly created camion
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'immatriculation' => 'required|string|max:20|unique:camions',
            'chauffeur' => 'required|string|max:255',
            'capacite' => 'nullable|numeric|min:0',
            'statut' => 'nullable|string|in:disponible,en_route,maintenance',
        ]);

        $camion = Camion::create($validated);

        return response()->json([
            'message' => 'Camion créé avec succès',
            'camion' => $camion,
        ], 201);
    }

    /**
     * Display the specified camion
     */
    public function show(Camion $camion): JsonResponse
    {
        return response()->json([
            'camion' => $camion->load('marchandises'),
        ]);
    }

    /**
     * Update the specified camion
     */
    public function update(Request $request, Camion $camion): JsonResponse
    {
        $validated = $request->validate([
            'immatriculation' => 'sometimes|required|string|max:20|unique:camions,immatriculation,' . $camion->id,
            'chauffeur' => 'sometimes|required|string|max:255',
            'capacite' => 'nullable|numeric|min:0',
            'statut' => 'sometimes|required|string|in:disponible,en_route,maintenance',
        ]);

        $camion->update($validated);

        return response()->json([
            'message' => 'Camion mis à jour avec succès',
            'camion' => $camion,
        ]);
    }

    /**
     * Remove the specified camion
     */
    public function destroy(Camion $camion): JsonResponse
    {
        // Check if camion has marchandises
        if ($camion->marchandises()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un camion avec des marchandises',
            ], 422);
        }

        $camion->delete();

        return response()->json([
            'message' => 'Camion supprimé avec succès',
        ]);
    }
}

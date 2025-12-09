<?php

namespace App\Http\Controllers\Api;

use App\Application\DTOs\ClientDTO;
use App\Domain\Clients\ClientStatusService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Clients",
 *     description="Gestion du portefeuille clients"
 * )
 */

class ClientController extends Controller
{
    public function __construct(
        private ClientStatusService $clientStatusService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/clients",
     *     summary="Liste des clients",
     *     description="Récupère la liste paginée des clients avec filtres",
     *     operationId="getClients",
     *     tags={"Clients"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Recherche par nom, email ou téléphone",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="statut",
     *         in="query",
     *         description="Filtre par statut (actif, attention, bloque)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"actif", "attention", "bloque"})
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Nombre d'éléments par page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des clients récupérée avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Client")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Non authentifié")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Client::query();

        // Apply filters
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $clients = $query->paginate($perPage);

        // Transform to DTOs
        $clients->getCollection()->transform(function ($client) {
            return ClientDTO::fromModel($client)->toArray();
        });

        return response()->json($clients);
    }

    /**
     * @OA\Post(
     *     path="/api/clients",
     *     summary="Créer un client",
     *     description="Crée un nouveau client dans le système",
     *     operationId="createClient",
     *     tags={"Clients"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nom","telephone","email","adresse","limite_dette"},
     *             @OA\Property(property="nom", type="string", example="Mamadou Diallo"),
     *             @OA\Property(property="telephone", type="string", example="+221 77 123 45 67"),
     *             @OA\Property(property="email", type="string", format="email", example="mamadou@email.com"),
     *             @OA\Property(property="adresse", type="string", example="Dakar, Médina"),
     *             @OA\Property(property="limite_dette", type="number", format="float", example=2000000)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Client créé avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="client", ref="#/components/schemas/Client")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Erreur de validation")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'telephone' => 'required|string|max:20|unique:clients',
            'email' => 'required|email|unique:clients',
            'adresse' => 'required|string',
            'limite_dette' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $client = Client::create($validated);

            // Calculate initial status
            $this->clientStatusService->updateClientStatus($client);

            DB::commit();

            return response()->json([
                'message' => 'Client créé avec succès',
                'client' => ClientDTO::fromModel($client)->toArray(),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la création du client',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/clients/{client}",
     *     summary="Détail d'un client",
     *     description="Récupère les détails d'un client spécifique",
     *     operationId="getClient",
     *     tags={"Clients"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="client",
     *         in="path",
     *         description="ID du client",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Détail du client récupéré",
     *         @OA\JsonContent(
     *             @OA\Property(property="client", ref="#/components/schemas/Client"),
     *             @OA\Property(property="dernieres_factures", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=404, description="Client non trouvé")
     * )
     */
    public function show(Client $client): JsonResponse
    {
        $client->load(['factures' => function ($query) {
            $query->latest()->take(10);
        }, 'factures.paiements']);

        return response()->json([
            'client' => ClientDTO::fromModel($client)->toArray(),
            'dernieres_factures' => $client->factures->map(function ($facture) {
                return [
                    'id' => $facture->id,
                    'numero_facture' => $facture->numero_facture,
                    'montant_total' => $facture->montant_total,
                    'montant_paye' => $facture->montant_paye,
                    'statut' => $facture->statut,
                    'date_facture' => $facture->date_facture,
                ];
            }),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/clients/{client}",
     *     summary="Mettre à jour un client",
     *     description="Modifie les informations d'un client existant",
     *     operationId="updateClient",
     *     tags={"Clients"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="client",
     *         in="path",
     *         description="ID du client",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="nom", type="string"),
     *             @OA\Property(property="telephone", type="string"),
     *             @OA\Property(property="email", type="string"),
     *             @OA\Property(property="adresse", type="string"),
     *             @OA\Property(property="limite_dette", type="number"),
     *             @OA\Property(property="actif", type="boolean")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Client mis à jour avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="client", ref="#/components/schemas/Client")
     *         )
     *     )
     * )
     */
    public function update(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'telephone' => 'sometimes|required|string|max:20|unique:clients,telephone,' . $client->id,
            'email' => 'sometimes|required|email|unique:clients,email,' . $client->id,
            'adresse' => 'sometimes|required|string',
            'limite_dette' => 'sometimes|required|numeric|min:0',
            'actif' => 'sometimes|boolean',
        ]);

        DB::beginTransaction();
        try {
            $client->update($validated);

            // Recalculate status if debt limit changed
            if (isset($validated['limite_dette'])) {
                $this->clientStatusService->updateClientStatus($client);
            }

            DB::commit();

            return response()->json([
                'message' => 'Client mis à jour avec succès',
                'client' => ClientDTO::fromModel($client)->toArray(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la mise à jour du client',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/clients/{client}",
     *     summary="Supprimer un client",
     *     description="Supprime un client du système",
     *     operationId="deleteClient",
     *     tags={"Clients"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="client",
     *         in="path",
     *         description="ID du client",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Client supprimé avec succès",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Client non trouvé")
     * )
     */
    public function destroy(Client $client): JsonResponse
    {
        // Check if client has unpaid invoices
        if ($client->factures()->where('statut', '!=', 'payee')->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un client avec des factures impayées',
            ], 422);
        }

        $client->delete();

        return response()->json([
            'message' => 'Client supprimé avec succès',
        ]);
    }

    /**
     * Get client statistics
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total_clients' => Client::count(),
            'clients_actifs' => Client::where('statut', Client::STATUT_ACTIF)->count(),
            'clients_attention' => Client::where('statut', Client::STATUT_ATTENTION)->count(),
            'clients_bloques' => Client::where('statut', Client::STATUT_BLOQUE)->count(),
            'total_dettes' => Client::sum('dette_actuelle'),
            'moyenne_dette' => Client::avg('dette_actuelle'),
        ];

        return response()->json($stats);
    }
}

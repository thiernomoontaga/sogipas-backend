<?php

namespace App\Application\Services;

use App\Domain\Clients\ClientStatusService;
use App\Domain\Factures\FactureService;
use App\Domain\Stocks\StockService;
use App\Models\Client;
use App\Models\Marchandise;
use App\Models\Camion;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private ClientStatusService $clientStatusService,
        private StockService $stockService,
        private FactureService $factureService
    ) {}

    /**
     * Get dashboard data based on user role
     */
    public function getDashboardData(string $userRole): array
    {
        $data = [
            'summary' => $this->getSummaryData(),
            'alerts' => $this->getAlerts(),
            'recent_activity' => $this->getRecentActivity(),
        ];

        // Add role-specific data
        switch ($userRole) {
            case 'caissiere':
                $data['caissiere_metrics'] = $this->getCaissiereMetrics();
                break;
            case 'gestionnaire':
                $data['gestionnaire_metrics'] = $this->getGestionnaireMetrics();
                break;
            case 'admin':
                $data['admin_metrics'] = $this->getAdminMetrics();
                break;
        }

        return $data;
    }

    /**
     * Get general summary data
     */
    private function getSummaryData(): array
    {
        return [
            'total_clients' => Client::active()->count(),
            'total_marchandises' => Marchandise::active()->sum('quantite_stock'),
            'total_camions' => Camion::active()->count(),
            'ventes_mensuelles' => $this->factureService->getMonthlySalesData(1)->first()['montant_total'] ?? 0,
        ];
    }

    /**
     * Get system alerts
     */
    private function getAlerts(): Collection
    {
        $alerts = collect();

        // Low stock alerts
        $lowStockProducts = $this->stockService->getLowStockProducts();
        foreach ($lowStockProducts as $product) {
            $alerts->push([
                'type' => 'warning',
                'title' => 'Stock faible',
                'message' => "{$product->nom} : {$product->quantite_stock} unités restantes",
                'action_url' => "/marchandises/{$product->id}",
            ]);
        }

        // Overdue invoices
        $overdueFactures = $this->factureService->getOverdueFactures();
        foreach ($overdueFactures->take(5) as $facture) {
            $alerts->push([
                'type' => 'danger',
                'title' => 'Facture en retard',
                'message' => "Facture {$facture->numero_facture} - {$facture->client->nom}",
                'action_url' => "/factures/{$facture->id}",
            ]);
        }

        // Blocked clients
        $blockedClients = Client::where('statut', Client::STATUT_BLOQUE)->get();
        foreach ($blockedClients as $client) {
            $alerts->push([
                'type' => 'danger',
                'title' => 'Client bloqué',
                'message' => "{$client->nom} a dépassé sa limite de crédit",
                'action_url' => "/clients/{$client->id}",
            ]);
        }

        return $alerts;
    }

    /**
     * Get recent activity
     */
    private function getRecentActivity(): Collection
    {
        // This would typically aggregate recent payments, invoices, etc.
        // For now, return a sample
        return collect([
            [
                'type' => 'payment',
                'title' => 'Paiement reçu',
                'description' => 'Client X a payé 50,000 FCFA',
                'timestamp' => now()->subHours(2),
            ],
            [
                'type' => 'invoice',
                'title' => 'Nouvelle facture',
                'description' => 'Facture FAC-2024-001 créée',
                'timestamp' => now()->subHours(4),
            ],
        ]);
    }

    /**
     * Get metrics for caissiere role
     */
    private function getCaissiereMetrics(): array
    {
        $today = today();
        $factures = $this->factureService->getFacturesSummary();

        return [
            'encaissements_aujourdhui' => 850000, // Would be calculated from payments
            'paiements_effectues' => 12,
            'factures_en_attente' => $factures['factures_impayees'],
            'clients_servies' => 15,
        ];
    }

    /**
     * Get metrics for gestionnaire role
     */
    private function getGestionnaireMetrics(): array
    {
        $stockSummary = $this->stockService->getStockSummary();

        return [
            'stock_total' => $stockSummary['total_products'],
            'flotte_active' => Camion::active()->whereIn('statut', ['en_route', 'arrive'])->count(),
            'ventes_mensuelles' => $this->factureService->getMonthlySalesData(1)->first()['montant_total'] ?? 0,
            'dettes_a_recouvrer' => Client::avecDette()->sum('dette_actuelle'),
        ];
    }

    /**
     * Get metrics for admin role
     */
    private function getAdminMetrics(): array
    {
        $factures = $this->factureService->getFacturesSummary();

        return [
            'marchandises_stock' => Marchandise::active()->sum('quantite_stock'),
            'clients_actifs' => Client::active()->where('statut', Client::STATUT_ACTIF)->count(),
            'ventes_mensuelles' => $factures['montant_total'],
            'dettes_totales' => Client::sum('dette_actuelle'),
        ];
    }
}
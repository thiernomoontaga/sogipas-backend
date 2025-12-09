<?php

namespace App\Domain\Factures;

use App\Models\Client;
use App\Models\Facture;
use App\Models\Marchandise;
use App\Models\User;
use Illuminate\Support\Collection;

class FactureService
{
    /**
     * Create a new facture for a client
     */
    public function createFacture(Client $client, User $user, array $items, ?string $notes = null): Facture
    {
        $facture = Facture::create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'date_facture' => now(),
            'date_echeance' => now()->addDays(30), // 30 days payment term
            'notes' => $notes,
        ]);

        foreach ($items as $item) {
            $marchandise = Marchandise::findOrFail($item['marchandise_id']);
            $quantity = $item['quantite'];

            if (!$facture->ajouterMarchandise($marchandise, $quantity)) {
                throw new \Exception("Stock insuffisant pour {$marchandise->nom}");
            }
        }

        return $facture->fresh();
    }

    /**
     * Add payment to a facture
     */
    public function addPayment(Facture $facture, User $user, float $amount, string $methode, ?string $reference = null, ?string $notes = null): void
    {
        if ($amount <= 0) {
            throw new \Exception("Le montant du paiement doit être positif");
        }

        if ($amount > $facture->montant_restant) {
            throw new \Exception("Le paiement ne peut pas dépasser le montant restant");
        }

        $facture->paiements()->create([
            'user_id' => $user->id,
            'montant' => $amount,
            'methode_paiement' => $methode,
            'reference_paiement' => $reference,
            'date_paiement' => now(),
            'notes' => $notes,
        ]);
    }

    /**
     * Get overdue factures
     */
    public function getOverdueFactures(): Collection
    {
        return Facture::with(['client', 'user'])
                     ->enRetard()
                     ->orderBy('date_echeance')
                     ->get();
    }

    /**
     * Get factures summary for dashboard
     */
    public function getFacturesSummary(): array
    {
        $total = Facture::count();
        $payees = Facture::byStatut(Facture::STATUT_PAYEE)->count();
        $impayees = Facture::byStatut(Facture::STATUT_IMPAYEE)->count();
        $partielles = Facture::byStatut(Facture::STATUT_PARTIELLEMENT_PAYEE)->count();
        $enRetard = $this->getOverdueFactures()->count();

        $totalAmount = Facture::sum('montant_total');
        $paidAmount = Facture::sum('montant_paye');
        $remainingAmount = Facture::sum('montant_restant');

        return [
            'total_factures' => $total,
            'factures_payees' => $payees,
            'factures_impayees' => $impayees,
            'factures_partielles' => $partielles,
            'factures_en_retard' => $enRetard,
            'montant_total' => $totalAmount,
            'montant_paye' => $paidAmount,
            'montant_restant' => $remainingAmount,
            'taux_recouvrement' => $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 1) : 0,
        ];
    }

    /**
     * Get monthly sales data
     */
    public function getMonthlySalesData(int $months = 12): Collection
    {
        $data = collect();

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $startOfMonth = $date->startOfMonth();
            $endOfMonth = $date->endOfMonth();

            $monthlyData = Facture::pourPeriode($startOfMonth, $endOfMonth)
                                 ->selectRaw('
                                     COUNT(*) as nombre_factures,
                                     SUM(montant_total) as montant_total,
                                     SUM(montant_paye) as montant_paye
                                 ')
                                 ->first();

            $data->push([
                'month' => $date->format('M Y'),
                'nombre_factures' => $monthlyData->nombre_factures ?? 0,
                'montant_total' => $monthlyData->montant_total ?? 0,
                'montant_paye' => $monthlyData->montant_paye ?? 0,
            ]);
        }

        return $data;
    }
}
<?php

namespace App\Domain\Clients;

use App\Models\Client;

class ClientStatusService
{
    /**
     * Calculate client status based on debt ratio
     */
    public function calculateStatus(Client $client): string
    {
        if ($client->limite_dette <= 0) {
            return Client::STATUT_ACTIF;
        }

        $ratio = ($client->dette_actuelle / $client->limite_dette) * 100;

        if ($ratio >= 100) {
            return Client::STATUT_BLOQUE;
        } elseif ($ratio >= 80) {
            return Client::STATUT_ATTENTION;
        } else {
            return Client::STATUT_ACTIF;
        }
    }

    /**
     * Check if client can make purchases
     */
    public function canMakePurchase(Client $client): bool
    {
        return $client->actif &&
               $client->statut !== Client::STATUT_BLOQUE &&
               $this->calculateStatus($client) !== Client::STATUT_BLOQUE;
    }

    /**
     * Update client status and save
     */
    public function updateClientStatus(Client $client): void
    {
        $newStatus = $this->calculateStatus($client);

        if ($client->statut !== $newStatus) {
            $client->statut = $newStatus;
            $client->save();
        }
    }

    /**
     * Get status color for UI
     */
    public function getStatusColor(string $status): string
    {
        return match($status) {
            Client::STATUT_ACTIF => 'green',
            Client::STATUT_ATTENTION => 'orange',
            Client::STATUT_BLOQUE => 'red',
            default => 'gray'
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabel(string $status): string
    {
        return match($status) {
            Client::STATUT_ACTIF => 'Actif',
            Client::STATUT_ATTENTION => 'Attention',
            Client::STATUT_BLOQUE => 'Bloqué',
            default => 'Inconnu'
        };
    }
}
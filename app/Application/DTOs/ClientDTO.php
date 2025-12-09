<?php

namespace App\Application\DTOs;

use App\Models\Client;

class ClientDTO
{
    public function __construct(
        public int $id,
        public string $nom,
        public string $telephone,
        public string $email,
        public string $adresse,
        public string $statut,
        public float $limite_dette,
        public float $dette_actuelle,
        public int $nb_transactions,
        public float $total_achats,
        public bool $actif,
        public ?string $created_at,
        public ?string $updated_at
    ) {}

    public static function fromModel(Client $client): self
    {
        return new self(
            id: $client->id,
            nom: $client->nom,
            telephone: $client->telephone,
            email: $client->email,
            adresse: $client->adresse,
            statut: $client->statut,
            limite_dette: $client->limite_dette,
            dette_actuelle: $client->dette_actuelle,
            nb_transactions: $client->nb_transactions,
            total_achats: $client->total_achats,
            actif: $client->actif,
            created_at: $client->created_at?->toISOString(),
            updated_at: $client->updated_at?->toISOString()
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'adresse' => $this->adresse,
            'statut' => $this->statut,
            'limite_dette' => $this->limite_dette,
            'dette_actuelle' => $this->dette_actuelle,
            'ratio_dette' => $this->limite_dette > 0 ? round(($this->dette_actuelle / $this->limite_dette) * 100, 1) : 0,
            'nb_transactions' => $this->nb_transactions,
            'total_achats' => $this->total_achats,
            'actif' => $this->actif,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
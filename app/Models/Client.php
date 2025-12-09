<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    const STATUT_ACTIF = 'actif';
    const STATUT_ATTENTION = 'attention';
    const STATUT_BLOQUE = 'bloque';

    protected $fillable = [
        'nom',
        'telephone',
        'email',
        'adresse',
        'statut',
        'limite_dette',
        'dette_actuelle',
        'nb_transactions',
        'total_achats',
        'actif',
    ];

    protected $casts = [
        'limite_dette' => 'decimal:2',
        'dette_actuelle' => 'decimal:2',
        'total_achats' => 'decimal:2',
        'actif' => 'boolean',
    ];

    /**
     * Get the factures for this client
     */
    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    /**
     * Calculate and update client status based on debt
     */
    public function updateStatut(): void
    {
        $pourcentageDette = $this->limite_dette > 0
            ? ($this->dette_actuelle / $this->limite_dette) * 100
            : 0;

        if ($pourcentageDette >= 100) {
            $this->statut = self::STATUT_BLOQUE;
        } elseif ($pourcentageDette >= 80) {
            $this->statut = self::STATUT_ATTENTION;
        } else {
            $this->statut = self::STATUT_ACTIF;
        }

        $this->save();
    }

    /**
     * Check if client can make purchases
     */
    public function peutAcheter(): bool
    {
        return $this->actif && $this->statut !== self::STATUT_BLOQUE;
    }

    /**
     * Add debt to client
     */
    public function ajouterDette(float $montant): void
    {
        $this->dette_actuelle += $montant;
        $this->updateStatut();
    }

    /**
     * Reduce debt from client
     */
    public function reduireDette(float $montant): void
    {
        $this->dette_actuelle = max(0, $this->dette_actuelle - $montant);
        $this->updateStatut();
    }

    /**
     * Scope to get only active clients
     */
    public function scopeActive($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope to get clients by status
     */
    public function scopeByStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope to get clients with debt
     */
    public function scopeAvecDette($query)
    {
        return $query->where('dette_actuelle', '>', 0);
    }
}

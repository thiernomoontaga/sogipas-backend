<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Camion extends Model
{
    const STATUT_EN_ROUTE = 'en_route';
    const STATUT_ARRIVE = 'arrive';
    const STATUT_DECHARGE = 'decharge';
    const STATUT_RETOUR = 'retour';

    protected $fillable = [
        'immatriculation',
        'chauffeur_nom',
        'chauffeur_telephone',
        'statut',
        'date_depart',
        'date_arrivee',
        'provenance',
        'destination',
        'capacite_tonnage',
        'actif',
    ];

    protected $casts = [
        'date_depart' => 'datetime',
        'date_arrivee' => 'datetime',
        'capacite_tonnage' => 'decimal:2',
        'actif' => 'boolean',
    ];

    /**
     * Get the marchandises delivered by this camion
     */
    public function marchandises(): HasMany
    {
        return $this->hasMany(Marchandise::class);
    }

    /**
     * Check if camion is currently active/delivering
     */
    public function estActif(): bool
    {
        return in_array($this->statut, [self::STATUT_EN_ROUTE, self::STATUT_ARRIVE, self::STATUT_DECHARGE]);
    }

    /**
     * Mark camion as arrived
     */
    public function marquerArrive(): void
    {
        $this->statut = self::STATUT_ARRIVE;
        $this->date_arrivee = now();
        $this->save();
    }

    /**
     * Mark camion as unloaded
     */
    public function marquerDecharge(): void
    {
        $this->statut = self::STATUT_DECHARGE;
        $this->save();
    }

    /**
     * Mark camion as returned
     */
    public function marquerRetour(): void
    {
        $this->statut = self::STATUT_RETOUR;
        $this->save();
    }

    /**
     * Scope to get only active camions
     */
    public function scopeActive($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope to get camions by status
     */
    public function scopeByStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope to get camions currently delivering
     */
    public function scopeEnLivraison($query)
    {
        return $query->whereIn('statut', [self::STATUT_EN_ROUTE, self::STATUT_ARRIVE]);
    }
}

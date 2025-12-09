<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Facture extends Model
{
    const STATUT_PAYEE = 'payee';
    const STATUT_IMPAYEE = 'impayee';
    const STATUT_PARTIELLEMENT_PAYEE = 'partiellement_payee';

    protected $fillable = [
        'numero_facture',
        'client_id',
        'user_id',
        'statut',
        'montant_total',
        'montant_restant',
        'montant_paye',
        'date_facture',
        'date_echeance',
        'notes',
    ];

    protected $casts = [
        'montant_total' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'montant_paye' => 'decimal:2',
        'date_facture' => 'date',
        'date_echeance' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($facture) {
            if (empty($facture->numero_facture)) {
                $facture->numero_facture = 'FAC-' . date('Y') . '-' . str_pad(
                    static::whereYear('created_at', date('Y'))->count() + 1, 4, '0', STR_PAD_LEFT
                );
            }
        });
    }

    /**
     * Get the client that owns this facture
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the user who created this facture
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the marchandises for this facture
     */
    public function marchandises(): BelongsToMany
    {
        return $this->belongsToMany(Marchandise::class, 'facture_marchandise')
                    ->withPivot('quantite', 'prix_unitaire', 'prix_total')
                    ->withTimestamps();
    }

    /**
     * Get the paiements for this facture
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /**
     * Calculate total amount from marchandises
     */
    public function calculerTotal(): void
    {
        $total = $this->marchandises->sum(function ($marchandise) {
            return $marchandise->pivot->prix_total;
        });

        $this->montant_total = $total;
        $this->montant_restant = $total - $this->montant_paye;
        $this->updateStatut();
        $this->save();
    }

    /**
     * Update facture status based on payments
     */
    public function updateStatut(): void
    {
        if ($this->montant_paye >= $this->montant_total) {
            $this->statut = self::STATUT_PAYEE;
            $this->montant_restant = 0;
        } elseif ($this->montant_paye > 0) {
            $this->statut = self::STATUT_PARTIELLEMENT_PAYEE;
        } else {
            $this->statut = self::STATUT_IMPAYEE;
        }

        $this->save();
    }

    /**
     * Add payment to facture
     */
    public function ajouterPaiement(float $montant): void
    {
        $this->montant_paye += $montant;
        $this->montant_restant = max(0, $this->montant_total - $this->montant_paye);
        $this->updateStatut();

        // Update client debt
        if ($this->client) {
            $this->client->reduireDette($montant);
        }
    }

    /**
     * Check if facture is fully paid
     */
    public function estPayee(): bool
    {
        return $this->statut === self::STATUT_PAYEE;
    }

    /**
     * Check if facture is overdue
     */
    public function estEnRetard(): bool
    {
        return $this->date_echeance && $this->date_echeance->isPast() && !$this->estPayee();
    }

    /**
     * Add marchandise to facture
     */
    public function ajouterMarchandise(Marchandise $marchandise, int $quantite): bool
    {
        if (!$marchandise->reduireStock($quantite)) {
            return false;
        }

        $prixTotal = $marchandise->prix_vente * $quantite;

        $this->marchandises()->attach($marchandise->id, [
            'quantite' => $quantite,
            'prix_unitaire' => $marchandise->prix_vente,
            'prix_total' => $prixTotal,
        ]);

        $this->calculerTotal();

        // Update client statistics
        if ($this->client) {
            $this->client->nb_transactions++;
            $this->client->total_achats += $prixTotal;
            $this->client->save();
        }

        return true;
    }

    /**
     * Scope to get factures by status
     */
    public function scopeByStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope to get overdue factures
     */
    public function scopeEnRetard($query)
    {
        return $query->where('date_echeance', '<', now())
                    ->where('statut', '!=', self::STATUT_PAYEE);
    }

    /**
     * Scope to get factures for a specific period
     */
    public function scopePourPeriode($query, $debut, $fin)
    {
        return $query->whereBetween('date_facture', [$debut, $fin]);
    }
}

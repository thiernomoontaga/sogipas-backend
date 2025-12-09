<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    const METHODE_ESPECES = 'especes';
    const METHODE_VIREMENT = 'virement';
    const METHODE_CHEQUE = 'cheque';
    const METHODE_MOBILE_MONEY = 'mobile_money';

    protected $fillable = [
        'facture_id',
        'user_id',
        'montant',
        'methode_paiement',
        'reference_paiement',
        'date_paiement',
        'notes',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_paiement' => 'date',
    ];

    /**
     * Get the facture that owns this paiement
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    /**
     * Get the user who recorded this paiement
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Process the payment and update related records
     */
    protected static function boot()
    {
        parent::boot();

        static::created(function ($paiement) {
            if ($paiement->facture) {
                $paiement->facture->ajouterPaiement($paiement->montant);
            }
        });
    }

    /**
     * Scope to get paiements by method
     */
    public function scopeByMethode($query, string $methode)
    {
        return $query->where('methode_paiement', $methode);
    }

    /**
     * Scope to get paiements for a specific period
     */
    public function scopePourPeriode($query, $debut, $fin)
    {
        return $query->whereBetween('date_paiement', [$debut, $fin]);
    }

    /**
     * Get formatted payment method
     */
    public function getMethodeFormattedAttribute(): string
    {
        return match($this->methode_paiement) {
            self::METHODE_ESPECES => 'Espèces',
            self::METHODE_VIREMENT => 'Virement',
            self::METHODE_CHEQUE => 'Chèque',
            self::METHODE_MOBILE_MONEY => 'Mobile Money',
            default => ucfirst($this->methode_paiement)
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Marchandise extends Model
{
    const STOCK_NORMAL = 'normal';
    const STOCK_LOW = 'low';
    const STOCK_CRITICAL = 'critical';

    protected $fillable = [
        'nom',
        'categorie_id',
        'quantite_stock',
        'prix_achat',
        'prix_vente',
        'stock_status',
        'camion_id',
        'date_arrivee',
        'actif',
    ];

    protected $casts = [
        'quantite_stock' => 'integer',
        'prix_achat' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'date_arrivee' => 'date',
        'actif' => 'boolean',
    ];

    /**
     * Get the categorie that owns this marchandise
     */
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    /**
     * Get the camion that delivered this marchandise
     */
    public function camion(): BelongsTo
    {
        return $this->belongsTo(Camion::class);
    }

    /**
     * Get the factures that contain this marchandise
     */
    public function factures(): BelongsToMany
    {
        return $this->belongsToMany(Facture::class, 'facture_marchandise')
                    ->withPivot('quantite', 'prix_unitaire', 'prix_total')
                    ->withTimestamps();
    }

    /**
     * Update stock status based on quantity
     */
    public function updateStockStatus(): void
    {
        if ($this->quantite_stock <= 0) {
            $this->stock_status = self::STOCK_CRITICAL;
        } elseif ($this->quantite_stock <= 5) {
            $this->stock_status = self::STOCK_LOW;
        } else {
            $this->stock_status = self::STOCK_NORMAL;
        }

        $this->save();
    }

    /**
     * Reduce stock quantity
     */
    public function reduireStock(int $quantite): bool
    {
        if ($this->quantite_stock >= $quantite) {
            $this->quantite_stock -= $quantite;
            $this->updateStockStatus();
            return true;
        }
        return false;
    }

    /**
     * Add stock quantity
     */
    public function ajouterStock(int $quantite): void
    {
        $this->quantite_stock += $quantite;
        $this->updateStockStatus();
    }

    /**
     * Check if product is in stock
     */
    public function enStock(): bool
    {
        return $this->quantite_stock > 0 && $this->actif;
    }

    /**
     * Scope to get only active marchandises
     */
    public function scopeActive($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope to get marchandises by stock status
     */
    public function scopeByStockStatus($query, string $status)
    {
        return $query->where('stock_status', $status);
    }

    /**
     * Scope to get low stock items
     */
    public function scopeStockFaible($query)
    {
        return $query->whereIn('stock_status', [self::STOCK_LOW, self::STOCK_CRITICAL]);
    }
}

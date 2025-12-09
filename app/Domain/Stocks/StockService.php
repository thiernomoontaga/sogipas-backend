<?php

namespace App\Domain\Stocks;

use App\Models\Marchandise;
use App\Infrastructure\Events\StockAlertEvent;

class StockService
{
    /**
     * Update stock status for a product
     */
    public function updateStockStatus(Marchandise $marchandise): void
    {
        $oldStatus = $marchandise->stock_status;

        if ($marchandise->quantite_stock <= 0) {
            $marchandise->stock_status = Marchandise::STOCK_CRITICAL;
        } elseif ($marchandise->quantite_stock <= 5) {
            $marchandise->stock_status = Marchandise::STOCK_LOW;
        } else {
            $marchandise->stock_status = Marchandise::STOCK_NORMAL;
        }

        if ($oldStatus !== $marchandise->stock_status) {
            $marchandise->save();

            // Trigger alert for low stock
            if (in_array($marchandise->stock_status, [Marchandise::STOCK_LOW, Marchandise::STOCK_CRITICAL])) {
                event(new StockAlertEvent($marchandise));
            }
        }
    }

    /**
     * Reduce stock for a product
     */
    public function reduceStock(Marchandise $marchandise, int $quantity): bool
    {
        if ($marchandise->quantite_stock >= $quantity) {
            $marchandise->quantite_stock -= $quantity;
            $this->updateStockStatus($marchandise);
            return true;
        }

        return false;
    }

    /**
     * Add stock to a product
     */
    public function addStock(Marchandise $marchandise, int $quantity): void
    {
        $marchandise->quantite_stock += $quantity;
        $this->updateStockStatus($marchandise);
    }

    /**
     * Check if product is available for sale
     */
    public function isAvailableForSale(Marchandise $marchandise, int $requestedQuantity = 1): bool
    {
        return $marchandise->actif &&
               $marchandise->quantite_stock >= $requestedQuantity &&
               $marchandise->stock_status !== Marchandise::STOCK_CRITICAL;
    }

    /**
     * Get stock status color for UI
     */
    public function getStockStatusColor(string $status): string
    {
        return match($status) {
            Marchandise::STOCK_NORMAL => 'green',
            Marchandise::STOCK_LOW => 'orange',
            Marchandise::STOCK_CRITICAL => 'red',
            default => 'gray'
        };
    }

    /**
     * Get stock status label
     */
    public function getStockStatusLabel(string $status): string
    {
        return match($status) {
            Marchandise::STOCK_NORMAL => 'Stock normal',
            Marchandise::STOCK_LOW => 'Stock faible',
            Marchandise::STOCK_CRITICAL => 'Stock critique',
            default => 'Inconnu'
        };
    }

    /**
     * Get products with low stock
     */
    public function getLowStockProducts()
    {
        return Marchandise::active()
                         ->whereIn('stock_status', [Marchandise::STOCK_LOW, Marchandise::STOCK_CRITICAL])
                         ->orderBy('quantite_stock')
                         ->get();
    }

    /**
     * Get stock summary
     */
    public function getStockSummary(): array
    {
        $totalProducts = Marchandise::active()->count();
        $normalStock = Marchandise::active()->where('stock_status', Marchandise::STOCK_NORMAL)->count();
        $lowStock = Marchandise::active()->where('stock_status', Marchandise::STOCK_LOW)->count();
        $criticalStock = Marchandise::active()->where('stock_status', Marchandise::STOCK_CRITICAL)->count();

        return [
            'total_products' => $totalProducts,
            'normal_stock' => $normalStock,
            'low_stock' => $lowStock,
            'critical_stock' => $criticalStock,
            'normal_percentage' => $totalProducts > 0 ? round(($normalStock / $totalProducts) * 100, 1) : 0,
            'low_percentage' => $totalProducts > 0 ? round(($lowStock / $totalProducts) * 100, 1) : 0,
            'critical_percentage' => $totalProducts > 0 ? round(($criticalStock / $totalProducts) * 100, 1) : 0,
        ];
    }
}
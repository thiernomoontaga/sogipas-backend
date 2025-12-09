<?php

namespace App\Infrastructure\Events;

use App\Models\Marchandise;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockAlertEvent
{
    use Dispatchable, SerializesModels;

    public Marchandise $marchandise;

    /**
     * Create a new event instance.
     */
    public function __construct(Marchandise $marchandise)
    {
        $this->marchandise = $marchandise;
    }
}
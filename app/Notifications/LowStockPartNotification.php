<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LowStockPartNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $partId,
        private readonly string $partName,
        private readonly string $sku,
        private readonly string $unit,
        private readonly int $quantityOnHand,
        private readonly int $reorderLevel,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Low Stock Alert',
            'message' => $this->partName.' ('.$this->sku.') is low: '
                .$this->quantityOnHand.' '.$this->unit.' left (reorder level '.$this->reorderLevel.').',
            'part_id' => $this->partId,
            'sku' => $this->sku,
            'quantity_on_hand' => $this->quantityOnHand,
            'reorder_level' => $this->reorderLevel,
            'url' => route('inventory.index', ['low_stock' => 1], false),
        ];
    }
}

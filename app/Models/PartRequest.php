<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_request_id',
        'part_id',
        'requested_by',
        'handled_by',
        'received_by',
        'quantity_requested',
        'quantity_issued',
        'unit_cost_snapshot',
        'status',
        'note',
        'decision_note',
        'receipt_note',
        'requested_at',
        'handled_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_requested' => 'integer',
            'quantity_issued' => 'integer',
            'unit_cost_snapshot' => 'decimal:2',
            'requested_at' => 'datetime',
            'handled_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}

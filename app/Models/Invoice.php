<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_request_id',
        'parts_subtotal',
        'labor_amount',
        'other_charges',
        'total_amount',
        'status',
        'issued_by',
        'issued_at',
        'paid_by',
        'paid_at',
        'payment_method',
        'payment_reference',
        'customer_payment_method',
        'customer_payment_reference',
        'customer_payment_proof_path',
        'customer_payment_submitted_at',
        'customer_payment_status',
        'customer_payment_reviewed_by',
        'customer_payment_reviewed_at',
        'customer_payment_rejection_reason',
        'chapa_tx_ref',
        'chapa_reference',
        'chapa_paid_verified_at',
        'receipt_number',
        'receipt_issued_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'parts_subtotal' => 'decimal:2',
            'labor_amount' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'customer_payment_submitted_at' => 'datetime',
            'customer_payment_reviewed_at' => 'datetime',
            'chapa_paid_verified_at' => 'datetime',
            'receipt_issued_at' => 'datetime',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function paymentReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}

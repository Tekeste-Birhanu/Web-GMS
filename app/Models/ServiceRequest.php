<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'created_by',
        'vehicle_id',
        'assigned_mechanic_id',
        'source',
        'status',
        'vehicle_plate',
        'vehicle_model',
        'issue_description',
        'diagnosis_notes',
        'completion_notes',
        'assigned_at',
        'dropped_off_at',
        'started_at',
        'completed_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'dropped_off_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mechanic_id');
    }


    public function assignedMechanics(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'service_request_mechanics')
            ->withPivot(['assigned_by', 'is_lead', 'assigned_at'])
            ->withTimestamps();
    }
    public function histories(): HasMany
    {
        return $this->hasMany(ServiceRequestHistory::class);
    }

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class)
            ->withPivot(['quantity_used', 'unit_cost_snapshot', 'used_at'])
            ->withTimestamps();
    }

    public function partRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class)->latest();
    }
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(ServiceRequestFeedback::class);
    }

    public function getPartsSubtotalAttribute(): float
    {
        return (float) $this->parts->sum(function (Part $part) {
            $unitCost = (float) ($part->pivot->unit_cost_snapshot ?? $part->unit_cost ?? 0);

            return $unitCost * (int) $part->pivot->quantity_used;
        });
    }
}


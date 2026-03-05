<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'sku',
        'unit',
        'quantity_on_hand',
        'reorder_level',
        'unit_cost',
        'is_active',
    ];

    protected $casts = [
        'quantity_on_hand' => 'integer',
        'reorder_level' => 'integer',
        'unit_cost' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function serviceRequests(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequest::class)
            ->withPivot(['quantity_used', 'unit_cost_snapshot', 'used_at'])
            ->withTimestamps();
    }

    public function partRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(PartStockMovement::class)->latest();
    }
}

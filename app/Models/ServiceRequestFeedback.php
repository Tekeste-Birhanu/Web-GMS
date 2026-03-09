<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ServiceRequestFeedback extends Model
{
    use HasFactory;

    protected $table = 'service_request_feedback';

    protected $fillable = [
        'service_request_id',
        'customer_id',
        'rating',
        'comment',
        'submitted_at',
        'is_homepage_approved',
        'homepage_approved_at',
        'homepage_approved_by',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'is_homepage_approved' => 'boolean',
            'homepage_approved_at' => 'datetime',
        ];
    }

    public function scopeApprovedForHomepage(Builder $query): Builder
    {
        return $query
            ->where('is_homepage_approved', true)
            ->whereNotNull('comment');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function homepageApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homepage_approved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LoginDevice extends Model
{
    protected $fillable = [
        'user_id',
        'fingerprint',
        'user_agent',
        'last_ip',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function fingerprintFromRequest(Request $request): string
    {
        $ua = trim((string) $request->userAgent());
        $normalized = $ua === '' ? 'unknown' : Str::lower(preg_replace('/\s+/', ' ', $ua) ?? $ua);

        return hash('sha256', $normalized);
    }
}

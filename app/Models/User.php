<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'address',
        'profile_photo_path',
        'auth_provider',
        'google_id',
        'google_avatar',
        'role',
        'is_active',
        'locale',
        'email_locale',
        'email',
        'password',
        'password_set_at',
        'profile_completed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'profile_completed_at' => 'datetime',
        ];
    }

    public function loginDevices(): HasMany
    {
        return $this->hasMany(LoginDevice::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function requestedPartRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class, 'requested_by');
    }

    public function handledPartRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class, 'handled_by');
    }

    public function assignedServiceRequests(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequest::class, 'service_request_mechanics')
            ->withPivot(['assigned_by', 'is_lead', 'assigned_at'])
            ->withTimestamps();
    }

    public function serviceRequestFeedback(): HasMany
    {
        return $this->hasMany(ServiceRequestFeedback::class, 'customer_id');
    }

    public function preferredEmailLocale(): string
    {
        $supported = config('app.supported_locales', ['en', 'am']);
        $locale = $this->email_locale ?? $this->locale;

        if (is_string($locale) && in_array($locale, $supported, true)) {
            return $locale;
        }

        return config('app.locale', 'en');
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasCompletedProfile(): bool
    {
        return filled($this->phone) && filled($this->address);
    }

    public function usesGoogleSignIn(): bool
    {
        return $this->auth_provider === 'google' && filled($this->google_id);
    }

    public function mustConfirmEmailChangeWithGoogle(): bool
    {
        return $this->usesGoogleSignIn() && $this->password_set_at === null;
    }
}

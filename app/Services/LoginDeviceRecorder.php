<?php

namespace App\Services;

use App\Models\LoginDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class LoginDeviceRecorder
{
    /**
     * Record this login and return whether the browser fingerprint was not seen before for this user.
     */
    public function record(User $user, Request $request): bool
    {
        $fingerprint = LoginDevice::fingerprintFromRequest($request);
        $userAgent = Str::limit(trim((string) $request->userAgent()), 2000);

        $device = LoginDevice::query()->firstOrNew([
            'user_id' => $user->id,
            'fingerprint' => $fingerprint,
        ]);

        $isNew = ! $device->exists;

        $device->user_agent = $userAgent !== '' ? $userAgent : null;
        $device->last_ip = $request->ip();
        $device->last_seen_at = now();
        $device->save();

        return $isNew;
    }
}

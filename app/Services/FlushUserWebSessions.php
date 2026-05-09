<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FlushUserWebSessions
{
    /**
     * Remove stored web sessions for this user. When $exceptSessionId is set, keep that session (e.g. current browser after password change).
     */
    public static function forUser(int $userId, ?string $exceptSessionId = null): void
    {
        if (! Schema::hasTable('sessions')) {
            return;
        }

        $query = DB::table('sessions')->where('user_id', $userId);

        if ($exceptSessionId !== null && $exceptSessionId !== '') {
            $query->where('id', '!=', $exceptSessionId);
        }

        $query->delete();
    }
}

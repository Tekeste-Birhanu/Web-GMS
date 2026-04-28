<?php
// Script to delete past admin feedback notifications
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;

$adminIds = User::where('role', 'admin')->pluck('id')->all();
if (empty($adminIds)) {
    echo "No admin users found.\n";
    exit(0);
}

$deleted = DB::table('notifications')
    ->where('notifiable_type', User::class)
    ->whereIn('notifiable_id', $adminIds)
    ->where(function ($q) {
        $q->where('data->key', 'service_request.feedback_received')
          ->orWhere('data->key', 'service_request.feedback_updated');
    })->delete();

echo "Deleted {$deleted} admin feedback notifications.\n";

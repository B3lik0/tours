<?php

namespace App\Http\Controllers;

use App\Models\OperationalAlert;
use App\Models\Refund;
use App\Services\Alerts\SchedulerHeartbeat;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Token-protected health probe for the VPS monitor. It never exposes personal
 * data, only aggregate counts and how old the scheduler heartbeat is.
 */
final class HealthController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $configured = trim((string) config('app.health_token'));

        // Without a configured secret the route does not exist.
        if ($configured === '' || ! hash_equals($configured, $token)) {
            abort(404);
        }

        $database = true;

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $database = false;
        }

        $age = SchedulerHeartbeat::ageSeconds();
        $schedulerOk = $age !== null && $age <= SchedulerHeartbeat::STALE_AFTER_SECONDS;

        if (! $schedulerOk) {
            SchedulerHeartbeat::alertIfStale();
        }

        $unresolvedAlerts = null;
        $pendingRefunds = null;

        if ($database) {
            try {
                $unresolvedAlerts = OperationalAlert::query()->whereNull('resolved_at')->count();
                $pendingRefunds = Refund::query()->where('estado_codigo', 'pendiente')->count();
            } catch (Throwable) {
                $database = false;
                $unresolvedAlerts = null;
                $pendingRefunds = null;
            }
        }

        $healthy = $database && $schedulerOk;

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'database' => $database,
            'scheduler_age_seconds' => $age,
            'unresolved_alerts' => $unresolvedAlerts,
            'pending_refunds' => $pendingRefunds,
        ], $healthy ? 200 : 503);
    }
}

<?php

namespace App\Console\Commands;

use App\Models\AnalyticsEvent;
use Illuminate\Console\Command;

class PruneAnalytics extends Command
{
    protected $signature = 'analytics:prune {--days=400 : Retention window in days}';

    protected $description = 'Delete analytics events older than the retention window in chunks';

    public function handle(): int
    {
        $cutoff = now()->subDays(max(1, (int) $this->option('days')));
        $deleted = 0;

        do {
            $batch = AnalyticsEvent::query()
                ->where('occurred_at', '<', $cutoff)
                ->orderBy('id')
                ->limit(500)
                ->delete();

            $deleted += $batch;
        } while ($batch > 0);

        $this->info("Deleted {$deleted} analytics events older than {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}

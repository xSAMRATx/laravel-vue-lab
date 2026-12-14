<?php

/*
 * DealsReportCommand (level 85) - your first custom Artisan command.
 * Try it:  php artisan lab:deals-report
 *          php artisan lab:deals-report --min-price=5000 --active-only
 * Laravel finds this class by itself (app/Console/Commands is auto-discovered).
 * routes/console.php schedules it daily; Level85.vue shows the last run,
 * which handle() stores in the cache. The command only READS deals, so it is
 * safe and idempotent: run it twice, get the same report, nothing changes.
 */

namespace App\Console\Commands;

use App\Models\Deal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DealsReportCommand extends Command
{
    // The signature IS the interface: name, options with defaults, help texts.
    // {--active-only} is a flag (no value); {--min-price=0} takes a value.
    protected $signature = 'lab:deals-report
                            {--min-price=0 : Only count deals at or above this price (BDT)}
                            {--active-only : Only count active deals}';

    protected $description = 'Print a small report of the lab deals (level 85)';

    // Where the last run is remembered for Level85.vue (no new table needed).
    public const LAST_RUN_KEY = 'lab.deals-report.last';

    public function handle(): int
    {
        $minPrice = max(0, (int) $this->option('min-price'));

        $deals = Deal::query()->whereNull('user_id')->where('price', '>=', $minPrice);
        if ($this->option('active-only')) {
            $deals->where('active', true);
        }

        $report = [
            'total' => (clone $deals)->count(),
            'active' => (clone $deals)->where('active', true)->count(),
            'average_price' => (int) round((clone $deals)->avg('price') ?? 0),
            'min_price' => $minPrice,
            'active_only' => (bool) $this->option('active-only'),
            'ran_at' => now()->toIso8601String(),
        ];

        $this->info('Lab deals report');
        $this->table(['', 'Value'], [
            ['Deals counted', $report['total']],
            ['Of which active', $report['active']],
            ['Average price (BDT)', number_format($report['average_price'])],
            ['Filter', "price >= {$minPrice}".($report['active_only'] ? ', active only' : '')],
        ]);

        // Remember + log the run: the web page reads the cache, storage/logs keeps history.
        Cache::forever(self::LAST_RUN_KEY, $report);
        Log::info('lab:deals-report ran', $report);

        return self::SUCCESS; // exit code 0 - schedulers and cron check this
    }
}

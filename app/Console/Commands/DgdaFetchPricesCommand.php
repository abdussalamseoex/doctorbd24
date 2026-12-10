<?php

namespace App\Console\Commands;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineScrapeRun;
use App\Services\DgdaScraperService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DgdaFetchPricesCommand extends Command
{
    protected $signature = 'medicines:dgda-fetch-prices
        {--limit= : Optional max pending medicines to fetch in this run (omit for all pending)}
        {--delay=150 : Polite delay in ms between DGDA Price Detail requests}';

    protected $description = 'Fetch DGDA MRP prices for all pending Allopathic medicines in batches (resumable)';

    public function handle(DgdaScraperService $scraper): int
    {
        $category = MedicineCategory::where('slug', 'allopathic')->first();
        if (!$category) {
            $this->error('Allopathic category not found.');
            return self::FAILURE;
        }

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $delayMs = (int) $this->option('delay');

        $query = Medicine::where('category_id', $category->id)
            ->whereIn('price_status', ['pending', 'failed'])
            ->whereNotNull('dgda_url')
            ->where('dgda_url', 'like', '%Medicine_Price_Detail%')
            ->orderBy('id');

        $pendingCount = (clone $query)->count();
        if ($pendingCount === 0) {
            $this->info('No pending Allopathic medicines left.');
            return self::SUCCESS;
        }

        $targetTotal = $limit !== null ? min($limit, $pendingCount) : $pendingCount;
        $this->info("Fetching DGDA MRP prices for {$targetTotal} pending Allopathic medicines (delay {$delayMs}ms)...");

        $run = MedicineScrapeRun::create([
            'category_id' => $category->id,
            'mode' => 'rerun',
            'source_url' => $category->dgda_main_url,
            'status' => 'running',
            'limit_rows' => $limit,
            'with_prices' => true,
            'total_found' => $targetTotal,
            'started_at' => now(),
        ]);

        $processed = 0;
        $consecutiveFailures = 0;

        $query->chunkById(100, function ($medicines) use ($scraper, $run, $limit, $delayMs, &$processed, &$consecutiveFailures) {
            foreach ($medicines as $medicine) {
                if ($limit !== null && $processed >= $limit) {
                    return false;
                }

                $processed++;
                try {
                    $parsed = $scraper->fetchPriceDetail($medicine->dgda_url);
                    $medicine->update([
                        'unit_price' => $parsed['unit_price'],
                        'pack_size' => $parsed['pack_size'] ?: $medicine->pack_size,
                        'pack_prices' => $parsed['pack_prices'],
                        'price_status' => $parsed['price_status'],
                        'price_error' => null,
                        'dgda_last_checked_at' => now(),
                        'price_updated_at' => $parsed['unit_price'] !== null ? now() : $medicine->price_updated_at,
                    ]);

                    $consecutiveFailures = 0;
                    $run->increment('total_checked');
                    $run->increment('saved_count');
                    if ($parsed['price_status'] === 'ok') {
                        $run->increment('price_changed_count');
                    } else {
                        $run->increment('no_price_count');
                    }
                } catch (\Throwable $e) {
                    $consecutiveFailures++;
                    $run->increment('total_checked');
                    $run->increment('failed_count');
                    $run->update([
                        'consecutive_failures' => $consecutiveFailures,
                        'last_error' => Str::limit($e->getMessage(), 500),
                    ]);

                    $medicine->update([
                        'price_status' => 'failed',
                        'price_error' => Str::limit($e->getMessage(), 450),
                        'dgda_last_checked_at' => now(),
                    ]);

                    if ($consecutiveFailures >= 5) {
                        $run->update([
                            'status' => 'stopped',
                            'last_error' => 'Stopped after 5 consecutive DGDA errors: ' . Str::limit($e->getMessage(), 350),
                            'finished_at' => now(),
                        ]);
                        $this->warn("Stopped safely after 5 consecutive errors at {$processed}.");
                        return false;
                    }
                }

                if ($processed % 100 === 0) {
                    $this->line("Progress: {$processed} checked | OK: {$run->fresh()->price_changed_count} | NoPrice: {$run->fresh()->no_price_count} | Failed: {$run->fresh()->failed_count}");
                }

                if ($delayMs > 0) {
                    usleep($delayMs * 1000);
                }
            }
        });

        if ($run->fresh()->status !== 'stopped') {
            $run->update([
                'status' => 'completed',
                'finished_at' => now(),
            ]);
        }

        $category->update(['last_rerun_at' => now()]);
        $r = $run->fresh();
        $this->info("Done Run #{$r->id} [{$r->status}] — Checked: {$r->total_checked}, OK: {$r->price_changed_count}, NoPrice: {$r->no_price_count}, Failed: {$r->failed_count}");

        return self::SUCCESS;
    }
}

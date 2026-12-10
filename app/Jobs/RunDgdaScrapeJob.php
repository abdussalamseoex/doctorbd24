<?php

namespace App\Jobs;

use App\Models\MedicineCategory;
use App\Models\MedicineScrapeRun;
use App\Services\DgdaScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunDgdaScrapeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 0; // Allow long-running full category queue runs
    public int $tries = 1;

    public function __construct(
        public int $scrapeRunId,
        public int $delayMs = 300
    ) {}

    public function handle(DgdaScraperService $scraper): void
    {
        $run = MedicineScrapeRun::find($this->scrapeRunId);
        if (!$run || !$run->category_id) {
            return;
        }

        $category = MedicineCategory::find($run->category_id);
        if (!$category) {
            $run->update(['status' => 'failed', 'last_error' => 'Category not found', 'finished_at' => now()]);
            return;
        }

        if ($run->mode === 'rerun' || $run->mode === 'cron') {
            $scraper->executeCategoryRerun(
                category: $category,
                run: $run,
                limitRows: $run->limit_rows,
                delayMs: $this->delayMs,
                triggeredBy: $run->triggered_by,
                mode: $run->mode
            );
        } else {
            $scraper->executeCategoryScrape(
                category: $category,
                run: $run,
                limitRows: $run->limit_rows,
                withPrices: $run->with_prices,
                delayMs: $this->delayMs,
                triggeredBy: $run->triggered_by,
                mode: $run->mode,
                overrideUrl: $run->source_url
            );
        }
    }
}

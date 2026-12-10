<?php

namespace App\Console\Commands;

use App\Models\MedicineCategory;
use App\Services\DgdaScraperService;
use Illuminate\Console\Command;

class DgdaRerunCommand extends Command
{
    protected $signature = 'medicines:dgda-rerun
        {--category=all : Category slug or all}
        {--limit= : Optional max number of medicines to re-check}
        {--delay=300 : Delay in ms between DGDA calls}';

    protected $description = 'Weekly/manual Rerun: re-check DGDA medicine prices & detect removed/suspended items';

    public function handle(DgdaScraperService $scraper): int
    {
        MedicineCategory::ensureDefaultCategories();

        $slug = $this->option('category');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $delay = (int) $this->option('delay');

        $categories = $slug === 'all'
            ? MedicineCategory::where('is_active', true)->get()
            : MedicineCategory::where('slug', $slug)->get();

        foreach ($categories as $category) {
            $this->info("Rerunning [{$category->name}] ...");
            $run = $scraper->executeCategoryRerun(
                category: $category,
                limitRows: $limit,
                delayMs: $delay,
                mode: 'cron'
            );

            $this->line("Run #{$run->id} [{$run->status}] — Checked: {$run->total_checked}, Changed: {$run->price_changed_count}, Unchanged: {$run->unchanged_count}, NoPrice: {$run->no_price_count}, Failed: {$run->failed_count}");
        }

        return self::SUCCESS;
    }
}

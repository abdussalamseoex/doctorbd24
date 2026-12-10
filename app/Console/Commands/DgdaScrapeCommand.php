<?php

namespace App\Console\Commands;

use App\Models\MedicineCategory;
use App\Services\DgdaScraperService;
use Illuminate\Console\Command;

class DgdaScrapeCommand extends Command
{
    protected $signature = 'medicines:dgda-scrape
        {category=allopathic : Category slug (allopathic|homoeopathic|herbal|ayurvedic|unani|all)}
        {--limit= : Optional max number of rows to scrape (omit for full category)}
        {--no-prices : Scrape list + DGDA price links only without fetching prices}
        {--delay=250 : Polite delay in ms between DGDA Price Detail requests}
        {--url= : Optional override DGDA main link}';

    protected $description = 'Scrape medicines & auto-assign DGDA links/prices directly from DGDA';

    public function handle(DgdaScraperService $scraper): int
    {
        MedicineCategory::ensureDefaultCategories();

        $slug = $this->argument('category');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $withPrices = !$this->option('no-prices');
        $delay = (int) $this->option('delay');
        $overrideUrl = $this->option('url') ?: null;

        $categories = $slug === 'all'
            ? MedicineCategory::where('is_active', true)->get()
            : MedicineCategory::where('slug', $slug)->get();

        if ($categories->isEmpty()) {
            $this->error("Category '{$slug}' not found.");
            return self::FAILURE;
        }

        foreach ($categories as $category) {
            $this->info("Scraping [{$category->name}] from {$category->dgda_main_url} ...");
            $run = $scraper->executeCategoryScrape(
                category: $category,
                limitRows: $limit,
                withPrices: $withPrices,
                delayMs: $delay,
                mode: 'bulk',
                overrideUrl: $overrideUrl
            );

            $this->table(
                ['Run ID', 'Status', 'Found', 'Checked', 'Saved', 'Created', 'Changed', 'No Price', 'Failed', 'Removed Flag'],
                [[
                    $run->id,
                    $run->status,
                    $run->total_found,
                    $run->total_checked,
                    $run->saved_count,
                    $run->created_count,
                    $run->price_changed_count,
                    $run->no_price_count,
                    $run->failed_count,
                    $run->removed_candidates_count,
                ]]
            );
        }

        return self::SUCCESS;
    }
}

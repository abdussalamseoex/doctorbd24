<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use App\Models\MedicinePriceHistory;
use App\Models\MedicineScrapeLog;
use App\Models\MedicineScrapeRun;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DgdaScraperService
{
    public const ALLOWED_HOST = '180.211.137.202';
    public const ALLOWED_PORT = 9310;
    public const ALLOPATHIC_BASE = 'http://180.211.137.202:9310/Allopathic/';
    public const OTHERTMS_BASE = 'http://180.211.137.202:9310/OtherTMS/';

    /**
     * Validate that a URL points strictly to the official DGDA server.
     * Returns normalized URL and detected type: price_detail | allopathic_list | traditional_list
     */
    public function validateAndClassifyUrl(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);

        if (!$parts || ($parts['host'] ?? '') !== self::ALLOWED_HOST || (int) ($parts['port'] ?? 0) !== self::ALLOWED_PORT) {
            throw new RuntimeException('Only official DGDA links (http://180.211.137.202:9310/...) are accepted. Third-party website links are not allowed.');
        }

        $path = $parts['path'] ?? '';
        $query = $parts['query'] ?? '';
        $combined = $path . ($query !== '' ? '?' . $query : '');

        if (str_contains($combined, 'Medicine_Price_Detail')) {
            return [
                'type' => 'price_detail',
                'normalized_url' => $url,
                'category_slug' => 'allopathic',
            ];
        }

        if (str_contains($path, '/Allopathic') && (str_contains($combined, 'Medicine_Information') || str_contains($path, 'Medicine_Information_Ajax.php'))) {
            return [
                'type' => 'allopathic_list',
                'normalized_url' => self::ALLOPATHIC_BASE . '?Medicine_Information',
                'category_slug' => 'allopathic',
            ];
        }

        if (str_contains($path, '/OtherTMS') && (str_contains($combined, 'Medicine_Information') || str_contains($combined, 'CommonPage'))) {
            // Normalize CommonPage to Medicine_Information so both work
            $normalizedQuery = preg_replace('/^CommonPage\//i', 'Medicine_Information/', $query);
            $normalizedQuery = str_replace(' ', '%20', $normalizedQuery);
            $normalizedUrl = self::OTHERTMS_BASE . '?' . $normalizedQuery;

            $lower = strtolower(urldecode($normalizedQuery));
            $slug = 'homoeopathic';
            if (str_contains($lower, 'herbal')) {
                $slug = 'herbal';
            } elseif (str_contains($lower, 'ayurvedic')) {
                $slug = 'ayurvedic';
            } elseif (str_contains($lower, 'unani')) {
                $slug = 'unani';
            }

            return [
                'type' => 'traditional_list',
                'normalized_url' => $normalizedUrl,
                'category_slug' => $slug,
            ];
        }

        throw new RuntimeException('URL is not a valid DGDA Medicine_Information or Medicine_Price_Detail link.');
    }

    /**
     * Inspect a single DGDA URL (Price Detail OR Category List) and return preview payload.
     */
    public function inspectUrl(string $url): array
    {
        MedicineCategory::ensureDefaultCategories();
        $info = $this->validateAndClassifyUrl($url);

        if ($info['type'] === 'price_detail') {
            $parsed = $this->fetchPriceDetail($info['normalized_url']);
            $meta = $this->extractMetaFromPriceUrl($info['normalized_url']);
            $matched = $this->findMedicineByUrlOrMeta($info['normalized_url'], $meta);

            return [
                'type' => 'price_detail',
                'dgda_url' => $info['normalized_url'],
                'category_slug' => 'allopathic',
                'company' => $matched?->company_name_raw ?? $meta['company'],
                'brand_name' => $matched?->brand_name ?? $meta['brand_name'],
                'generic_name' => $matched?->generic_name_raw ?? $meta['generic_name'],
                'strength' => $matched?->strength,
                'dosage_form' => $matched?->dosage_form,
                'dar_no' => $matched?->dar_no,
                'dgda_id' => $meta['dgda_id'],
                'pack_size' => $parsed['pack_size'],
                'unit_price' => $parsed['unit_price'],
                'pack_prices' => $parsed['pack_prices'],
                'price_status' => $parsed['price_status'],
                'http_status' => $parsed['http_status'],
                'matched_medicine_id' => $matched?->id,
                'old_price' => $matched?->unit_price !== null ? (float) $matched->unit_price : null,
            ];
        }

        if ($info['type'] === 'allopathic_list') {
            $ajax = $this->fetchAllopathicAjaxPage(0, 10);
            $rows = [];
            foreach ($ajax['rows'] as $row) {
                $rows[] = $row;
            }

            return [
                'type' => 'allopathic_list',
                'dgda_url' => $info['normalized_url'],
                'category_slug' => 'allopathic',
                'records_total' => $ajax['records_total'],
                'has_price' => true,
                'sample_rows' => $rows,
            ];
        }

        // Traditional list
        $parsedList = $this->fetchTraditionalList($info['normalized_url'], 10);

        return [
            'type' => 'traditional_list',
            'dgda_url' => $info['normalized_url'],
            'category_slug' => $info['category_slug'],
            'records_total' => $parsedList['records_total'],
            'has_price' => false,
            'sample_rows' => $parsedList['rows'],
        ];
    }

    /**
     * Save a single inspected Price Detail preview into DB and record audit log + price history.
     */
    public function saveSinglePrice(string $url, ?int $userId = null): array
    {
        MedicineCategory::ensureDefaultCategories();
        $preview = $this->inspectUrl($url);

        if ($preview['type'] !== 'price_detail') {
            throw new RuntimeException('Please provide a Medicine_Price_Detail URL for single price save. Use Bulk Scrape for list links.');
        }

        $category = MedicineCategory::where('slug', 'allopathic')->firstOrFail();

        $run = MedicineScrapeRun::create([
            'category_id' => $category->id,
            'triggered_by' => $userId,
            'mode' => 'single',
            'source_url' => $preview['dgda_url'],
            'status' => 'running',
            'limit_rows' => 1,
            'with_prices' => true,
            'total_found' => 1,
            'total_checked' => 1,
            'started_at' => now(),
        ]);

        $medicine = $preview['matched_medicine_id']
            ? Medicine::find($preview['matched_medicine_id'])
            : null;

        $isNew = false;
        if (!$medicine) {
            $isNew = true;
            $company = $this->resolveCompany($preview['company'] ?: 'Unknown Company');
            [$baseGeneric, $strength] = $this->splitGenericAndStrength($preview['generic_name'] ?? '');
            $generic = $this->resolveGeneric($baseGeneric);

            $medicine = Medicine::create([
                'category_id' => $category->id,
                'company_id' => $company?->id,
                'generic_id' => $generic?->id,
                'dar_no' => $preview['dar_no'] ?: null,
                'slug' => $this->generateUniqueMedicineSlug($preview['brand_name'] ?: 'medicine', $strength, null),
                'brand_name' => $preview['brand_name'] ?: 'Unknown',
                'generic_name_raw' => $preview['generic_name'],
                'generic_base_name' => $baseGeneric,
                'strength' => $strength,
                'dosage_form' => $preview['dosage_form'],
                'company_name_raw' => $preview['company'],
                'dgda_url' => $preview['dgda_url'],
                'dgda_id' => $preview['dgda_id'],
                'last_seen_in_dgda_at' => now(),
                'dgda_status' => 'active',
            ]);
        }

        $result = $this->applyPriceResultToMedicine($medicine, $preview, $run);

        $run->update([
            'status' => $result['action'] === 'failed' ? 'failed' : 'completed',
            'saved_count' => $result['action'] === 'failed' ? 0 : 1,
            'created_count' => $isNew ? 1 : 0,
            'price_changed_count' => $result['action'] === 'price_changed' ? 1 : 0,
            'unchanged_count' => $result['action'] === 'unchanged' ? 1 : 0,
            'no_price_count' => $result['action'] === 'no_price' ? 1 : 0,
            'failed_count' => $result['action'] === 'failed' ? 1 : 0,
            'finished_at' => now(),
        ]);

        return [
            'medicine' => $medicine->fresh(['company', 'generic', 'category']),
            'run' => $run->fresh(),
            'action' => $result['action'],
            'old_price' => $result['old_price'],
            'new_price' => $result['new_price'],
        ];
    }

    /**
     * Execute a full or sampled category scrape (Allopathic AJAX + Price Details, or Traditional OtherTMS).
     */
    public function executeCategoryScrape(
        MedicineCategory $category,
        ?MedicineScrapeRun $run = null,
        ?int $limitRows = null,
        bool $withPrices = true,
        int $delayMs = 250,
        ?int $triggeredBy = null,
        string $mode = 'bulk',
        ?string $overrideUrl = null
    ): MedicineScrapeRun {
        $sourceUrl = $overrideUrl ?: $category->dgda_main_url;
        $startedAt = now();

        if (!$run) {
            $run = MedicineScrapeRun::create([
                'category_id' => $category->id,
                'triggered_by' => $triggeredBy,
                'mode' => $mode,
                'source_url' => $sourceUrl,
                'status' => 'running',
                'limit_rows' => $limitRows,
                'with_prices' => $category->has_price ? $withPrices : false,
                'started_at' => $startedAt,
            ]);
        } else {
            $run->update([
                'status' => 'running',
                'started_at' => $run->started_at ?? $startedAt,
                'last_error' => null,
            ]);
        }

        try {
            if ($category->type === 'allopathic') {
                $this->runAllopathicScrape($category, $run, $limitRows, $withPrices, $delayMs, $startedAt);
            } else {
                $this->runTraditionalScrape($category, $run, $sourceUrl, $limitRows, $startedAt);
            }

            // Only flag missing/removed candidates on a FULL (un-limited) successful list sync
            if ($limitRows === null && $run->status !== 'stopped') {
                $this->detectMissingCandidates($category, $run, $startedAt);
            }

            $finalStatus = $run->status === 'stopped' ? 'stopped' : 'completed';
            $run->update([
                'status' => $finalStatus,
                'finished_at' => now(),
            ]);

            $category->update([
                'last_scraped_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'last_error' => Str::limit($e->getMessage(), 1000),
                'finished_at' => now(),
            ]);
            throw $e;
        }

        return $run->fresh();
    }

    /**
     * Rerun price checks for an existing category (manual Rerun button or weekly cron).
     */
    public function executeCategoryRerun(
        MedicineCategory $category,
        ?MedicineScrapeRun $run = null,
        ?int $limitRows = null,
        int $delayMs = 300,
        ?int $triggeredBy = null,
        string $mode = 'rerun'
    ): MedicineScrapeRun {
        // For traditional categories (no price detail pages), rerun = re-sync list & detect removed candidates
        if (!$category->has_price) {
            return $this->executeCategoryScrape(
                category: $category,
                run: $run,
                limitRows: $limitRows,
                withPrices: false,
                delayMs: $delayMs,
                triggeredBy: $triggeredBy,
                mode: $mode
            );
        }

        $startedAt = now();
        if (!$run) {
            $run = MedicineScrapeRun::create([
                'category_id' => $category->id,
                'triggered_by' => $triggeredBy,
                'mode' => $mode,
                'source_url' => $category->dgda_main_url,
                'status' => 'running',
                'limit_rows' => $limitRows,
                'with_prices' => true,
                'started_at' => $startedAt,
            ]);
        } else {
            $run->update([
                'status' => 'running',
                'started_at' => $run->started_at ?? $startedAt,
                'last_error' => null,
            ]);
        }

        try {
            $query = Medicine::where('category_id', $category->id)
                ->whereNotNull('dgda_url')
                ->where('dgda_url', 'like', '%Medicine_Price_Detail%')
                ->orderByRaw('dgda_last_checked_at IS NOT NULL, dgda_last_checked_at ASC');

            $total = $limitRows ? min($limitRows, (clone $query)->count()) : (clone $query)->count();
            $run->update(['total_found' => $total]);

            $processed = 0;
            $consecutiveFailures = 0;

            $query->chunk(100, function ($medicines) use ($run, $limitRows, $delayMs, &$processed, &$consecutiveFailures) {
                foreach ($medicines as $medicine) {
                    if ($limitRows !== null && $processed >= $limitRows) {
                        return false;
                    }

                    $processed++;
                    try {
                        $parsed = $this->fetchPriceDetail($medicine->dgda_url);
                        $res = $this->applyPriceResultToMedicine($medicine, $parsed, $run);
                        $consecutiveFailures = 0;

                        $run->increment('total_checked');
                        if ($res['action'] === 'price_changed') {
                            $run->increment('saved_count');
                            $run->increment('price_changed_count');
                        } elseif ($res['action'] === 'unchanged') {
                            $run->increment('saved_count');
                            $run->increment('unchanged_count');
                        } elseif ($res['action'] === 'no_price') {
                            $run->increment('saved_count');
                            $run->increment('no_price_count');
                        } else {
                            $run->increment('failed_count');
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

                        $this->recordLog($run, $medicine, 'failed', $medicine->unit_price, null, null, null, $e->getMessage());

                        if ($consecutiveFailures >= 3) {
                            $run->update([
                                'status' => 'stopped',
                                'last_error' => 'Stopped safely after 3 consecutive DGDA errors: ' . Str::limit($e->getMessage(), 350),
                            ]);
                            return false;
                        }
                    }

                    if ($delayMs > 0) {
                        usleep($delayMs * 1000);
                    }
                }
            });

            $run->update([
                'status' => $run->fresh()->status === 'stopped' ? 'stopped' : 'completed',
                'finished_at' => now(),
            ]);

            $category->update([
                'last_rerun_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'last_error' => Str::limit($e->getMessage(), 1000),
                'finished_at' => now(),
            ]);
            throw $e;
        }

        return $run->fresh();
    }

    /**
     * Refresh a single medicine's price immediately from its assigned dgda_url.
     */
    public function rerunSingleMedicine(Medicine $medicine, ?int $userId = null): array
    {
        if (!$medicine->dgda_url || !str_contains($medicine->dgda_url, 'Medicine_Price_Detail')) {
            throw new RuntimeException('No DGDA Price Detail URL is assigned to this medicine.');
        }

        $run = MedicineScrapeRun::create([
            'category_id' => $medicine->category_id,
            'triggered_by' => $userId,
            'mode' => 'single',
            'source_url' => $medicine->dgda_url,
            'status' => 'running',
            'limit_rows' => 1,
            'with_prices' => true,
            'total_found' => 1,
            'total_checked' => 1,
            'started_at' => now(),
        ]);

        try {
            $parsed = $this->fetchPriceDetail($medicine->dgda_url);
            $result = $this->applyPriceResultToMedicine($medicine, $parsed, $run);

            $run->update([
                'status' => 'completed',
                'saved_count' => 1,
                'price_changed_count' => $result['action'] === 'price_changed' ? 1 : 0,
                'unchanged_count' => $result['action'] === 'unchanged' ? 1 : 0,
                'no_price_count' => $result['action'] === 'no_price' ? 1 : 0,
                'finished_at' => now(),
            ]);

            return $result;
        } catch (\Throwable $e) {
            $medicine->update([
                'price_status' => 'failed',
                'price_error' => Str::limit($e->getMessage(), 450),
                'dgda_last_checked_at' => now(),
            ]);

            $this->recordLog($run, $medicine, 'failed', $medicine->unit_price, null, null, null, $e->getMessage());

            $run->update([
                'status' => 'failed',
                'failed_count' => 1,
                'last_error' => Str::limit($e->getMessage(), 500),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    protected function runAllopathicScrape(
        MedicineCategory $category,
        MedicineScrapeRun $run,
        ?int $limitRows,
        bool $withPrices,
        int $delayMs,
        $startedAt
    ): void {
        $batchSize = $withPrices ? 100 : 500;
        $start = 0;
        $processed = 0;
        $consecutiveFailures = 0;
        $recordsTotal = null;

        $companyCache = [];
        foreach (MedicineCompany::all() as $c) {
            $companyCache[$this->companyMatchKey($c->name)] = $c;
        }
        $genericCache = [];
        foreach (MedicineGeneric::all() as $g) {
            $genericCache[mb_strtolower($g->name)] = $g;
        }

        $totalChecked = 0;
        $createdCount = 0;
        $savedCount = 0;
        $priceChangedCount = 0;
        $unchangedCount = 0;
        $noPriceCount = 0;
        $failedCount = 0;

        while (true) {
            $fetchLength = $limitRows !== null
                ? min($batchSize, $limitRows - $processed)
                : $batchSize;

            if ($fetchLength <= 0) {
                break;
            }

            $page = $this->fetchAllopathicAjaxPage($start, $fetchLength);

            if ($recordsTotal === null) {
                $recordsTotal = $page['records_total'];
                $category->update(['expected_total' => $recordsTotal]);
                $run->update([
                    'total_found' => $limitRows !== null ? min($limitRows, $recordsTotal) : $recordsTotal,
                ]);
            }

            if (empty($page['rows'])) {
                break;
            }

            // Fast batch transaction when scraping list + DGDA links (no per-row price HTTP inside transaction)
            if (!$withPrices) {
                \Illuminate\Support\Facades\DB::transaction(function () use (
                    $category, $page, $limitRows, $startedAt, &$processed, &$companyCache, &$genericCache,
                    &$totalChecked, &$createdCount, &$savedCount
                ) {
                    foreach ($page['rows'] as $row) {
                        if ($limitRows !== null && $processed >= $limitRows) {
                            break;
                        }
                        $processed++;
                        [, $isNew] = $this->upsertMedicineRow($category, $row, $startedAt, $companyCache, $genericCache);
                        $totalChecked++;
                        $savedCount++;
                        if ($isNew) {
                            $createdCount++;
                        }
                    }
                });

                $run->update([
                    'total_checked' => $totalChecked,
                    'created_count' => $createdCount,
                    'saved_count' => $savedCount,
                ]);
            } else {
                foreach ($page['rows'] as $row) {
                    if ($limitRows !== null && $processed >= $limitRows) {
                        break 2;
                    }

                    $processed++;
                    [$medicine, $isNew] = $this->upsertMedicineRow($category, $row, $startedAt, $companyCache, $genericCache);

                    $totalChecked++;
                    if ($isNew) {
                        $createdCount++;
                    }

                    if ($medicine->dgda_url && str_contains($medicine->dgda_url, 'Medicine_Price_Detail')) {
                        try {
                            $parsed = $this->fetchPriceDetail($medicine->dgda_url);
                            $res = $this->applyPriceResultToMedicine($medicine, $parsed, $run, $isNew);
                            $consecutiveFailures = 0;

                            $savedCount++;
                            if ($res['action'] === 'price_changed') {
                                $priceChangedCount++;
                            } elseif ($res['action'] === 'unchanged') {
                                $unchangedCount++;
                            } elseif ($res['action'] === 'no_price') {
                                $noPriceCount++;
                            }
                        } catch (\Throwable $e) {
                            $consecutiveFailures++;
                            $failedCount++;
                            $run->update([
                                'consecutive_failures' => $consecutiveFailures,
                                'last_error' => Str::limit($e->getMessage(), 500),
                            ]);

                            $medicine->update([
                                'price_status' => 'failed',
                                'price_error' => Str::limit($e->getMessage(), 450),
                                'dgda_last_checked_at' => now(),
                            ]);

                            $this->recordLog($run, $medicine, 'failed', $medicine->unit_price, null, null, null, $e->getMessage());

                            if ($consecutiveFailures >= 3) {
                                $run->update([
                                    'status' => 'stopped',
                                    'last_error' => 'Stopped safely after 3 consecutive DGDA errors: ' . Str::limit($e->getMessage(), 350),
                                ]);
                                break 2;
                            }
                        }

                        if ($delayMs > 0) {
                            usleep($delayMs * 1000);
                        }
                    } else {
                        $savedCount++;
                    }
                }

                $run->update([
                    'total_checked' => $totalChecked,
                    'created_count' => $createdCount,
                    'saved_count' => $savedCount,
                    'price_changed_count' => $priceChangedCount,
                    'unchanged_count' => $unchangedCount,
                    'no_price_count' => $noPriceCount,
                    'failed_count' => $failedCount,
                ]);
            }

            $start += count($page['rows']);
            if ($start >= $recordsTotal || ($limitRows !== null && $processed >= $limitRows)) {
                break;
            }
        }
    }

    protected function runTraditionalScrape(
        MedicineCategory $category,
        MedicineScrapeRun $run,
        string $sourceUrl,
        ?int $limitRows,
        $startedAt
    ): void {
        $info = $this->validateAndClassifyUrl($sourceUrl);
        $parsedList = $this->fetchTraditionalList($info['normalized_url'], $limitRows);

        $category->update(['expected_total' => $parsedList['records_total']]);
        $run->update([
            'total_found' => $limitRows !== null ? min($limitRows, $parsedList['records_total']) : $parsedList['records_total'],
        ]);

        $companyCache = [];
        foreach (MedicineCompany::all() as $c) {
            $companyCache[$this->companyMatchKey($c->name)] = $c;
        }
        $genericCache = [];
        foreach (MedicineGeneric::all() as $g) {
            $genericCache[mb_strtolower($g->name)] = $g;
        }

        $totalChecked = 0;
        $createdCount = 0;
        $logged = 0;

        foreach (array_chunk($parsedList['rows'], 500) as $chunk) {
            \Illuminate\Support\Facades\DB::transaction(function () use (
                $category, $run, $chunk, $startedAt, &$companyCache, &$genericCache, &$totalChecked, &$createdCount, &$logged
            ) {
                foreach ($chunk as $row) {
                    [$medicine, $isNew] = $this->upsertMedicineRow($category, $row, $startedAt, $companyCache, $genericCache);

                    if ($medicine->price_status !== 'no_price' || !$medicine->dgda_last_checked_at) {
                        $medicine->update([
                            'price_status' => 'no_price',
                            'dgda_last_checked_at' => $startedAt,
                        ]);
                    }

                    $totalChecked++;
                    if ($isNew) {
                        $createdCount++;
                    }

                    if ($logged < 25) {
                        $logged++;
                        $this->recordLog(
                            $run,
                            $medicine,
                            $isNew ? 'created' : 'updated',
                            null,
                            null,
                            null,
                            200,
                            'Saved from DGDA Traditional list (no MRP listed)'
                        );
                    }
                }
            });

            $run->update([
                'total_checked' => $totalChecked,
                'saved_count' => $totalChecked,
                'no_price_count' => $totalChecked,
                'created_count' => $createdCount,
            ]);
        }
    }

    /**
     * Fetch one page from DGDA Allopathic AJAX JSON endpoint.
     */
    public function fetchAllopathicAjaxPage(int $start = 0, int $length = 100): array
    {
        $url = self::ALLOPATHIC_BASE . 'Medicine_Information_Ajax.php';

        $response = Http::timeout(30)
            ->retry(2, 1000)
            ->withHeaders([
                'User-Agent' => 'DoctorBD24-DGDA-Sync/1.0',
                'Accept' => 'application/json, text/javascript, */*; q=0.01',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->get($url, [
                'action' => 'list',
                'draw' => 1,
                'start' => $start,
                'length' => $length,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException("DGDA List AJAX HTTP {$response->status()} error");
        }

        $json = $response->json();
        if (!is_array($json) || !isset($json['data'])) {
            throw new RuntimeException('DGDA List AJAX থেকে সঠিক JSON পাওয়া যায়নি।');
        }

        $rows = [];
        foreach ($json['data'] as $item) {
            $company = trim(html_entity_decode(strip_tags((string) ($item[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $brand = trim(html_entity_decode(strip_tags((string) ($item[2] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $genericRaw = trim(html_entity_decode(strip_tags((string) ($item[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $dosageForm = trim(html_entity_decode(strip_tags((string) ($item[4] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $darNo = trim(html_entity_decode(strip_tags((string) ($item[5] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $linkHtml = (string) ($item[6] ?? '');

            $dgdaUrl = null;
            $dgdaId = null;
            if (preg_match('/href\s*=\s*["\']([^"\']+)["\']/i', $linkHtml, $m)) {
                $href = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $dgdaUrl = str_starts_with($href, 'http')
                    ? $href
                    : self::ALLOPATHIC_BASE . ltrim($href, '/');
                $meta = $this->extractMetaFromPriceUrl($dgdaUrl);
                $dgdaId = $meta['dgda_id'];
            }

            $rows[] = [
                'sl' => (int) ($item[0] ?? 0),
                'company' => $company,
                'brand_name' => $brand,
                'generic_name_raw' => $genericRaw,
                'dosage_form' => $dosageForm,
                'dar_no' => $darNo !== '' ? $darNo : null,
                'dgda_url' => $dgdaUrl,
                'dgda_id' => $dgdaId,
            ];
        }

        return [
            'records_total' => (int) ($json['recordsTotal'] ?? count($rows)),
            'rows' => $rows,
        ];
    }

    /**
     * Fetch & parse a DGDA Traditional (OtherTMS) server-rendered HTML table.
     */
    public function fetchTraditionalList(string $url, ?int $limitRows = null): array
    {
        $response = Http::timeout(45)
            ->retry(2, 1500)
            ->withHeaders(['User-Agent' => 'DoctorBD24-DGDA-Sync/1.0'])
            ->get($url);

        if (!$response->successful()) {
            throw new RuntimeException("DGDA Traditional List HTTP {$response->status()} error");
        }

        $html = $response->body();

        // Use strpos instead of regex over multi-MB HTML (avoids PCRE backtrack limit on Ayurvedic/Unani)
        $tbodyStart = stripos($html, '<tbody');
        if ($tbodyStart === false) {
            throw new RuntimeException('DGDA Traditional পেজে টেবিল ডাটা পাওয়া যায়নি।');
        }
        $tbodyContentStart = strpos($html, '>', $tbodyStart);
        $tbodyEnd = stripos($html, '</tbody>', $tbodyContentStart ?: $tbodyStart);
        if ($tbodyContentStart === false || $tbodyEnd === false) {
            throw new RuntimeException('DGDA Traditional পেজে টেবিল ডাটা পাওয়া যায়নি।');
        }

        $tbodyHtml = substr($html, $tbodyContentStart + 1, $tbodyEnd - $tbodyContentStart - 1);
        $trChunks = preg_split('/<\/tr>/i', $tbodyHtml);
        $rows = [];
        $totalRows = 0;
        $clean = fn ($v) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        foreach ($trChunks as $chunk) {
            if (stripos($chunk, '<td') === false) {
                continue;
            }

            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $chunk, $tdMatches);
            $cells = $tdMatches[1] ?? [];
            if (count($cells) < 5) {
                continue;
            }

            $totalRows++;
            if ($limitRows !== null && count($rows) >= $limitRows) {
                continue;
            }

            $darNo = $clean($cells[5] ?? '');
            $rows[] = [
                'sl' => (int) $clean($cells[0] ?? 0),
                'company' => $clean($cells[1] ?? ''),
                'brand_name' => $clean($cells[2] ?? ''),
                'generic_name_raw' => $clean($cells[3] ?? ''),
                'dosage_form' => $clean($cells[4] ?? ''),
                'dar_no' => $darNo !== '' ? $darNo : null,
                'dgda_url' => $url,
                'dgda_id' => null,
            ];
        }

        return [
            'records_total' => $totalRows,
            'rows' => $rows,
        ];
    }

    /**
     * Fetch & parse a DGDA Allopathic Price Detail HTML page (#medicinePriceDetailTable).
     */
    public function fetchPriceDetail(string $url): array
    {
        $response = Http::timeout(30)
            ->retry(2, 1000)
            ->withHeaders(['User-Agent' => 'DoctorBD24-DGDA-Sync/1.0'])
            ->get($url);

        $status = $response->status();
        if (!$response->successful()) {
            throw new RuntimeException("DGDA Price Detail HTTP {$status}");
        }

        $html = $response->body();
        $packPrices = [];

        if (preg_match('/<table[^>]*id=["\']medicinePriceDetailTable["\'][^>]*>(.*?)<\/table>/is', $html, $tableMatch)) {
            if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/is', $tableMatch[1], $tbodyMatch)) {
                preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tbodyMatch[1], $trMatches);

                foreach ($trMatches[1] as $trHtml) {
                    preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $trHtml, $tdMatches);
                    $cells = $tdMatches[1] ?? [];
                    if (count($cells) < 3) {
                        continue;
                    }

                    $sl = trim(strip_tags($cells[0]));
                    $packSize = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cells[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $priceRaw = trim(html_entity_decode(strip_tags($cells[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                    $priceFloat = $this->parsePriceNumber($priceRaw);
                    if ($packSize !== '' || $priceFloat !== null) {
                        $packPrices[] = [
                            'sl' => $sl,
                            'pack_size' => $packSize,
                            'unit_price' => $priceFloat,
                            'raw_price' => $priceRaw,
                        ];
                    }
                }
            }
        }

        // Pick first valid price row as primary unit_price & pack_size
        $primaryPack = null;
        $primaryPrice = null;
        foreach ($packPrices as $pp) {
            if ($pp['unit_price'] !== null) {
                $primaryPack = $pp['pack_size'];
                $primaryPrice = $pp['unit_price'];
                break;
            }
        }

        if ($primaryPrice === null && !empty($packPrices)) {
            $primaryPack = $packPrices[0]['pack_size'];
        }

        return [
            'pack_size' => $primaryPack,
            'unit_price' => $primaryPrice,
            'pack_prices' => $packPrices,
            'price_status' => $primaryPrice !== null ? 'ok' : 'no_price',
            'http_status' => $status,
        ];
    }

    protected function applyPriceResultToMedicine(
        Medicine $medicine,
        array $parsed,
        MedicineScrapeRun $run,
        bool $isNewlyCreated = false
    ): array {
        $oldPrice = $medicine->unit_price !== null ? (float) $medicine->unit_price : null;
        $newPrice = $parsed['unit_price'] !== null ? (float) $parsed['unit_price'] : null;
        $newPackSize = $parsed['pack_size'] ?: $medicine->pack_size;

        // Spec §9.2: If price table empty -> price_status = no_price, KEEP old price with flag, do NOT delete!
        if ($parsed['price_status'] === 'no_price' || $newPrice === null) {
            $medicine->update([
                'price_status' => 'no_price',
                'price_error' => null,
                'pack_size' => $parsed['pack_size'] ?: $medicine->pack_size,
                'pack_prices' => !empty($parsed['pack_prices']) ? $parsed['pack_prices'] : $medicine->pack_prices,
                'dgda_last_checked_at' => now(),
            ]);

            $this->recordLog(
                $run,
                $medicine,
                'no_price',
                $oldPrice,
                null,
                $newPackSize,
                $parsed['http_status'] ?? 200,
                $oldPrice !== null
                    ? 'Price table currently empty on DGDA; previous price preserved'
                    : 'DGDA price table empty (no_price)'
            );

            return ['action' => 'no_price', 'old_price' => $oldPrice, 'new_price' => $oldPrice];
        }

        $priceChanged = $oldPrice === null || abs($oldPrice - $newPrice) > 0.001;

        if ($priceChanged) {
            // Log price history whenever an existing price changed (or first price recorded on rerun)
            if ($oldPrice !== null) {
                MedicinePriceHistory::create([
                    'medicine_id' => $medicine->id,
                    'scrape_run_id' => $run->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'old_pack_size' => $medicine->pack_size,
                    'new_pack_size' => $newPackSize,
                    'changed_at' => now(),
                ]);
            }

            $medicine->update([
                'unit_price' => $newPrice,
                'pack_size' => $newPackSize,
                'pack_prices' => $parsed['pack_prices'],
                'price_status' => 'ok',
                'price_error' => null,
                'dgda_last_checked_at' => now(),
                'price_updated_at' => now(),
            ]);

            $action = ($oldPrice !== null) ? 'price_changed' : ($isNewlyCreated ? 'created' : 'price_changed');

            $this->recordLog(
                $run,
                $medicine,
                $action,
                $oldPrice,
                $newPrice,
                $newPackSize,
                $parsed['http_status'] ?? 200,
                $oldPrice !== null ? "Price changed: ৳{$oldPrice} -> ৳{$newPrice}" : "New price saved: ৳{$newPrice}"
            );

            return ['action' => 'price_changed', 'old_price' => $oldPrice, 'new_price' => $newPrice];
        }

        // Unchanged -> only update dgda_last_checked_at (and pack_prices if missing)
        $medicine->update([
            'pack_size' => $newPackSize,
            'pack_prices' => $parsed['pack_prices'],
            'price_status' => 'ok',
            'price_error' => null,
            'dgda_last_checked_at' => now(),
        ]);

        $this->recordLog(
            $run,
            $medicine,
            'unchanged',
            $oldPrice,
            $newPrice,
            $newPackSize,
            $parsed['http_status'] ?? 200,
            "Price unchanged (৳{$newPrice})"
        );

        return ['action' => 'unchanged', 'old_price' => $oldPrice, 'new_price' => $newPrice];
    }

    protected function upsertMedicineRow(
        MedicineCategory $category,
        array $row,
        $seenAt,
        array &$companyCache,
        array &$genericCache
    ): array {
        $companyRawNormalized = $this->normalizeCompanyName($row['company'] ?: 'Unknown Company');
        $companyCacheKey = $this->companyMatchKey($companyRawNormalized);
        $company = $companyCache[$companyCacheKey] ??= $this->resolveCompany($companyRawNormalized, $seenAt);

        [$baseGeneric, $strength] = $this->splitGenericAndStrength($row['generic_name_raw'] ?? '');
        $generic = null;
        if ($baseGeneric !== '') {
            $genericCacheKey = mb_strtolower($baseGeneric);
            $generic = $genericCache[$genericCacheKey] ??= $this->resolveGeneric($baseGeneric);
        }

        $companyName = $company->name;

        $brandName = trim((string) ($row['brand_name'] ?? ''));
        $isBlankPlaceholder = false;
        if ($brandName === '') {
            if ($baseGeneric !== '') {
                $brandName = $baseGeneric;
            } else {
                $brandName = 'Unlisted (' . ($row['dar_no'] ?: 'DGDA') . ')';
                $isBlankPlaceholder = true;
            }
        }

        // Match primary by DAR No, fallback by Company + Trade Name + Generic + Strength
        $medicine = null;
        if (!empty($row['dar_no'])) {
            $medicine = Medicine::where('dar_no', $row['dar_no'])->first();
        }
        if (!$medicine) {
            $medicine = Medicine::where('category_id', $category->id)
                ->where('company_id', $company?->id)
                ->where('brand_name', $brandName)
                ->where('generic_name_raw', $row['generic_name_raw'])
                ->first();
        }

        $classifier = app(DgdaMedicineClassifierService::class);
        $isVet = $classifier->isVeterinary($brandName, $row['dosage_form'] ?? null, $row['generic_name_raw'] ?? $baseGeneric, $companyName, null);
        $rxRequired = $classifier->classifyRxRequired($category->slug, $baseGeneric ?: ($row['generic_name_raw'] ?? null), $row['dosage_form'] ?? null);

        $isNew = false;
        if ($medicine) {
            $updateData = [
                'category_id' => $category->id,
                'company_id' => $company?->id,
                'generic_id' => $generic?->id,
                'brand_name' => $brandName,
                'generic_name_raw' => $row['generic_name_raw'],
                'generic_base_name' => $baseGeneric ?: null,
                'strength' => $strength ?: null,
                'dosage_form' => $row['dosage_form'] ?: null,
                'company_name_raw' => $companyName,
                'dgda_url' => $row['dgda_url'] ?: $medicine->dgda_url,
                'dgda_id' => $row['dgda_id'] ?: $medicine->dgda_id,
                'is_veterinary' => $isVet,
                'last_seen_in_dgda_at' => $seenAt,
            ];

            if (!empty($row['dar_no']) && empty($medicine->dar_no)) {
                $updateData['dar_no'] = $row['dar_no'];
            }

            // If it was a candidate for removal and reappeared in DGDA, restore to active
            if ($medicine->dgda_status === 'removed_from_dgda') {
                $updateData['dgda_status'] = 'active';
            }

            $medicine->update($updateData);
        } else {
            $isNew = true;
            $medicine = Medicine::create([
                'category_id' => $category->id,
                'company_id' => $company?->id,
                'generic_id' => $generic?->id,
                'dar_no' => $row['dar_no'] ?: null,
                'slug' => $this->generateUniqueMedicineSlug($brandName, $strength, $row['dar_no']),
                'brand_name' => $brandName,
                'generic_name_raw' => $row['generic_name_raw'],
                'generic_base_name' => $baseGeneric ?: null,
                'strength' => $strength ?: null,
                'dosage_form' => $row['dosage_form'] ?: null,
                'company_name_raw' => $companyName,
                'dgda_url' => $row['dgda_url'],
                'dgda_id' => $row['dgda_id'],
                'price_status' => $category->has_price ? 'pending' : 'no_price',
                'rx_required' => $rxRequired,
                'is_published' => !$isBlankPlaceholder,
                'is_veterinary' => $isVet,
                'last_seen_in_dgda_at' => $seenAt,
                'dgda_status' => 'active',
            ]);
        }

        if ($company && (!$company->last_seen_in_dgda_at || $company->last_seen_in_dgda_at->lt($seenAt))) {
            $currentStatus = $company->company_status ?: 'active';
            $company->update([
                'last_seen_in_dgda_at' => $seenAt,
                'company_status' => $currentStatus === 'suspended_or_expired_candidate' ? 'active' : $currentStatus,
            ]);
        }

        return [$medicine, $isNew];
    }

    /**
     * Spec §9.3: Flag medicines & companies missing from a full DGDA sync (NEVER auto-delete!).
     */
    protected function detectMissingCandidates(MedicineCategory $category, MedicineScrapeRun $run, $runStartedAt): void
    {
        $missingMedicines = Medicine::where('category_id', $category->id)
            ->where('dgda_status', 'active')
            ->where(function ($q) use ($runStartedAt) {
                $q->whereNull('last_seen_in_dgda_at')
                    ->orWhere('last_seen_in_dgda_at', '<', $runStartedAt);
            })
            ->get();

        foreach ($missingMedicines as $med) {
            $med->update(['dgda_status' => 'removed_from_dgda']);
            $this->recordLog(
                $run,
                $med,
                'removed_candidate',
                $med->unit_price,
                null,
                $med->pack_size,
                null,
                'Missing from latest DGDA list — requires admin verification (not auto-deleted)'
            );
        }

        // Companies belonging to this category that had ZERO medicines seen in this full run
        $missingCompanies = MedicineCompany::where('company_status', 'active')
            ->whereHas('medicines', fn ($q) => $q->where('category_id', $category->id))
            ->where(function ($q) use ($runStartedAt) {
                $q->whereNull('last_seen_in_dgda_at')
                    ->orWhere('last_seen_in_dgda_at', '<', $runStartedAt);
            })
            ->get();

        foreach ($missingCompanies as $company) {
            $company->update(['company_status' => 'suspended_or_expired_candidate']);
        }

        $run->update([
            'removed_candidates_count' => $missingMedicines->count(),
            'company_candidates_count' => $missingCompanies->count(),
        ]);
    }

    protected function resolveCompany(string $name, $seenAt = null): MedicineCompany
    {
        $clean = $this->normalizeCompanyName($name);
        $matchKey = $this->companyMatchKey($clean);

        // Case-insensitive & punctuation-tolerant lookup so parent & Herbal/Unani divisions merge into ONE company
        $existing = MedicineCompany::whereRaw('LOWER(name) = ?', [mb_strtolower($clean)])->first();
        if (!$existing) {
            foreach (MedicineCompany::select('id', 'name', 'last_seen_in_dgda_at', 'company_status')->cursor() as $cand) {
                if ($this->companyMatchKey($cand->name) === $matchKey) {
                    $existing = $cand;
                    break;
                }
            }
        }

        if ($existing) {
            if ($seenAt && (!$existing->last_seen_in_dgda_at || $existing->last_seen_in_dgda_at->lt($seenAt))) {
                $existing->update(['last_seen_in_dgda_at' => $seenAt]);
            }
            return $existing;
        }

        $baseSlug = Str::slug($clean) ?: 'company-' . Str::lower(Str::random(6));
        $slug = $baseSlug;
        $i = 1;
        while (MedicineCompany::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$i);
        }

        return MedicineCompany::create([
            'name' => $clean,
            'short_name' => $clean, // Keep full company name for clear display per spec
            'slug' => $slug,
            'company_status' => 'active',
            'last_seen_in_dgda_at' => $seenAt ?? now(),
        ]);
    }

    /**
     * Clean stray characters/typos from DGDA company names while preserving distinct licensed plant sites.
     */
    public function normalizeCompanyName(string $raw): string
    {
        $s = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = str_replace(['?', "\u{00A0}"], ['', ' '], $s);
        $s = preg_replace('/\bLd\./i', 'Ltd.', $s);
        $s = preg_replace('/\s+/', ' ', (string) $s);
        $s = trim((string) $s, " \t\n\r\0\x0B,-/");

        return $s !== '' ? $s : 'Unknown Company';
    }

    protected function companyMatchKey(string $name): string
    {
        $k = mb_strtolower($name);
        $k = preg_replace('/\b(limited|ltd\.?|plc\.?|pvt\.?|private)\b/i', '', $k);
        $k = preg_replace('/[^a-z0-9]+/', '', (string) $k);
        return $k ?: mb_strtolower($name);
    }

    protected function resolveGeneric(string $name): ?MedicineGeneric
    {
        $clean = $this->cleanGenericBaseName($name);
        if ($clean === '') {
            return null;
        }

        // Case-insensitive deduplication so the same generic always maps to ONE record
        $existing = MedicineGeneric::whereRaw('LOWER(name) = ?', [mb_strtolower($clean)])->first();
        if ($existing) {
            return $existing;
        }

        $baseSlug = Str::slug($clean) ?: 'generic-' . Str::lower(Str::random(6));
        $slug = $baseSlug;
        $i = 1;
        while (MedicineGeneric::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$i);
        }

        return MedicineGeneric::create([
            'name' => $clean,
            'slug' => $slug,
        ]);
    }

    /**
     * Clean a DGDA "Generic Name With Strength" string into pure [generic_base_name, strength].
     * Removes strength numbers/units, stray "?", and stray "/" characters from generic names.
     */
    public function splitGenericAndStrength(string $raw): array
    {
        $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $raw = str_replace(["\u{00A0}", '?'], [' ', ''], $raw);
        $raw = trim(preg_replace('/\s+/', ' ', $raw));
        if ($raw === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s*\+\s*/', $raw);
        $names = [];
        $strengths = [];

        $unitPattern = '(?:mg|mcg|µg|ug|gm|g|kg|ml|l|iu|kiu|miu|meq|mmol|%|w\/v|w\/w|v\/v|million|billion|unit|units|cfu|usp|bp|inn|drop|drops|puff|actuation|dose|vial|ampoule|sachet|cap|tab|gm\/ml|mg\/ml|mcg\/ml|iu\/ml|mg\/5\s*ml|mcg\/5\s*ml|gm\/5\s*ml|mg\/gm|mg\/g|mg\/puff|mcg\/puff|mg\/actuation|mcg\/actuation|mg\/drop|mg\/cap|mg\/tab|mg\/vial|mg\/ampoule|gm\/vial)';

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            // Capture strength at end or inside parentheses
            if (preg_match('/^(.*?)\s+(\(?\d+(?:[.,]\d+)?(?:\s*[-–]\s*\d+(?:[.,]\d+)?)?\s*' . $unitPattern . '(?:\s*\/\s*\d*(?:[.,]\d+)?\s*' . $unitPattern . ')?\)?.*)$/i', $part, $m)) {
                $gName = $this->cleanGenericBaseName($m[1]);
                $gStr = trim(str_replace('?', '', $m[2]), " \t\n\r\0\x0B/");
                if ($gName !== '') {
                    $names[] = $gName;
                }
                if ($gStr !== '') {
                    $strengths[] = $gStr;
                }
            } else {
                // Fallback: strip any embedded numeric dosage fragments like "500mg" or "10%" from generic name
                $extractedStr = [];
                $cleaned = preg_replace_callback('/\b\d+(?:[.,]\d+)?\s*' . $unitPattern . '(?:\s*\/\s*\d*(?:[.,]\d+)?\s*' . $unitPattern . ')?\b/i', function ($mm) use (&$extractedStr) {
                    $extractedStr[] = trim($mm[0]);
                    return '';
                }, $part);

                $gName = $this->cleanGenericBaseName((string) $cleaned);
                if ($gName !== '') {
                    $names[] = $gName;
                }
                if (!empty($extractedStr)) {
                    $strengths[] = implode(' ', $extractedStr);
                }
            }
        }

        // Deduplicate identical ingredients in same string and join cleanly
        $names = array_values(array_unique(array_filter($names)));
        $genericBase = implode(' + ', $names);
        $strength = implode(' + ', array_filter($strengths));

        return [$genericBase ?: $this->cleanGenericBaseName($raw), $strength];
    }

    /**
     * Strip stray "?", "/", trailing punctuation, pharmacopoeia tags, and excess whitespace from a generic name.
     */
    public function cleanGenericBaseName(string $name): string
    {
        $s = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = str_replace(['?', "\u{00A0}"], ['', ' '], $s);
        // Remove empty parentheses left after stripping strengths
        $s = preg_replace('/\(\s*[\d.,\s\/%+-]*\s*\)/', '', $s);
        // Remove trailing unit remnants like "/ml", "/5ml", "/vial", "/gm", "/"
        $s = preg_replace('/\/\s*\d*\s*(?:ml|gm|g|l|vial|ampoule|tab|cap|puff|dose|sachet|drop|mg|mcg|iu)?\b/i', '', $s);
        // Replace any remaining stray "/" with " + " if between words, otherwise strip
        $s = preg_replace('/(?<=[a-zA-Z])\s*\/\s*(?=[a-zA-Z])/', ' + ', $s);
        $s = str_replace('/', '', $s);
        // Remove standalone numbers left behind at end
        $s = preg_replace('/\b\d+(?:\.\d+)?\s*$/', '', $s);
        // Collapse spaces & trim punctuation
        $s = preg_replace('/\s*\+\s*/', ' + ', $s);
        $s = preg_replace('/\s+/', ' ', (string) $s);
        $s = trim((string) $s, " \t\n\r\0\x0B,.;:-+/()");

        return $s;
    }

    public function parsePriceNumber(string $raw): ?float
    {
        $cleaned = str_replace([',', 'TK', 'Tk', 'tk', '৳', 'BDT'], '', $raw);
        if (preg_match('/(\d+(?:\.\d+)?)/', $cleaned, $m)) {
            return round((float) $m[1], 2);
        }

        return null;
    }

    public function extractMetaFromPriceUrl(string $url): array
    {
        $query = parse_url($url, PHP_URL_QUERY) ?? '';
        $segments = explode('/', $query);

        // Expected: Medicine_Price_Detail / Company / Brand / Generic / ID
        return [
            'company' => isset($segments[1]) ? urldecode($segments[1]) : null,
            'brand_name' => isset($segments[2]) ? urldecode($segments[2]) : null,
            'generic_name' => isset($segments[3]) ? urldecode($segments[3]) : null,
            'dgda_id' => isset($segments[4]) ? trim($segments[4]) : null,
        ];
    }

    protected function findMedicineByUrlOrMeta(string $url, array $meta): ?Medicine
    {
        $med = Medicine::where('dgda_url', $url)->first();
        if ($med) {
            return $med;
        }

        if (!empty($meta['dgda_id'])) {
            $med = Medicine::where('dgda_id', $meta['dgda_id'])->first();
            if ($med) {
                return $med;
            }
        }

        if (!empty($meta['brand_name']) && !empty($meta['company'])) {
            return Medicine::where('brand_name', $meta['brand_name'])
                ->where('company_name_raw', $meta['company'])
                ->first();
        }

        return null;
    }

    protected function generateUniqueMedicineSlug(string $brand, ?string $strength, ?string $darNo): string
    {
        $base = Str::slug(trim($brand . ' ' . ($strength ?: '')));
        if ($base === '') {
            $base = 'medicine';
        }

        $slug = $base;
        if (!Medicine::where('slug', $slug)->exists()) {
            return $slug;
        }

        if ($darNo) {
            $withDar = $base . '-' . Str::slug($darNo);
            if (!Medicine::where('slug', $withDar)->exists()) {
                return $withDar;
            }
        }

        $i = 2;
        while (Medicine::where('slug', $base . '-' . $i)->exists()) {
            $i++;
        }

        return $base . '-' . $i;
    }

    protected function recordLog(
        MedicineScrapeRun $run,
        ?Medicine $medicine,
        string $action,
        ?float $oldPrice,
        ?float $newPrice,
        ?string $packSize,
        ?int $httpStatus,
        ?string $message
    ): void {
        MedicineScrapeLog::create([
            'scrape_run_id' => $run->id,
            'medicine_id' => $medicine?->id,
            'dar_no' => $medicine?->dar_no,
            'brand_name' => $medicine?->brand_name,
            'company_name' => $medicine?->company_name_raw,
            'dgda_url' => $medicine?->dgda_url,
            'action' => $action,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'pack_size' => $packSize,
            'http_status' => $httpStatus,
            'message' => $message ? Str::limit($message, 500) : null,
        ]);
    }
}

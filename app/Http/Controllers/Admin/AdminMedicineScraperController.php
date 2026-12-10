<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RunDgdaScrapeJob;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use App\Models\MedicineScrapeRun;
use App\Services\DgdaScraperService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminMedicineScraperController extends Controller
{
    public function __construct(
        protected DgdaScraperService $scraper
    ) {}

    public function scraper()
    {
        MedicineCategory::ensureDefaultCategories();

        $categories = MedicineCategory::withCount([
            'medicines',
            'medicines as priced_count' => fn ($q) => $q->where('price_status', 'ok'),
            'medicines as no_price_count' => fn ($q) => $q->where('price_status', 'no_price'),
            'medicines as pending_price_count' => fn ($q) => $q->where('price_status', 'pending'),
        ])->get();

        $stats = [
            'total_medicines' => Medicine::count(),
            'priced_ok' => Medicine::where('price_status', 'ok')->count(),
            'no_price' => Medicine::where('price_status', 'no_price')->count(),
            'with_dgda_link' => Medicine::whereNotNull('dgda_url')->where('dgda_url', 'like', '%Medicine_Price_Detail%')->count(),
            'companies' => MedicineCompany::count(),
            'generics' => MedicineGeneric::count(),
            'pending_verification' => Medicine::where('dgda_status', 'removed_from_dgda')->count()
                + MedicineCompany::where('company_status', 'suspended_or_expired_candidate')->count(),
        ];

        $recentRuns = MedicineScrapeRun::with('category')
            ->latest()
            ->take(15)
            ->get();

        return view('admin.medicines.scraper', compact('categories', 'stats', 'recentRuns'));
    }

    public function inspectUrl(Request $request)
    {
        $request->validate([
            'dgda_url' => 'required|url|max:1000',
        ]);

        try {
            $preview = $this->scraper->inspectUrl($request->input('dgda_url'));
            return response()->json(['ok' => true, 'preview' => $preview]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function saveSinglePrice(Request $request)
    {
        $request->validate([
            'dgda_url' => 'required|url|max:1000',
        ]);

        try {
            $res = $this->scraper->saveSinglePrice($request->input('dgda_url'), auth()->id());
            return response()->json([
                'ok' => true,
                'message' => "Saved successfully: {$res['medicine']->brand_name} (MRP: " . ($res['new_price'] !== null ? '৳' . number_format((float) $res['new_price'], 2) : 'No Price') . ")",
                'action' => $res['action'],
                'medicine_id' => $res['medicine']->id,
                'run_id' => $res['run']->id,
                'old_price' => $res['old_price'],
                'new_price' => $res['new_price'],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function startBulk(Request $request)
    {
        MedicineCategory::ensureDefaultCategories();

        $validated = $request->validate([
            'category_id' => 'nullable|exists:medicine_categories,id',
            'dgda_url' => 'nullable|url|max:1000',
            'mode' => 'required|in:bulk,rerun',
            'limit_rows' => 'nullable|integer|min:1|max:50000',
            'with_prices' => 'nullable|boolean',
            'execution' => 'nullable|in:sync,queue',
        ]);

        $overrideUrl = null;
        if (!empty($validated['dgda_url'])) {
            try {
                $info = $this->scraper->validateAndClassifyUrl($validated['dgda_url']);
                $overrideUrl = $info['normalized_url'];
                $category = MedicineCategory::where('slug', $info['category_slug'])->firstOrFail();
            } catch (\Throwable $e) {
                return back()->with('error', $e->getMessage());
            }
        } else {
            $category = MedicineCategory::findOrFail($validated['category_id']);
        }

        $limitRows = !empty($validated['limit_rows']) ? (int) $validated['limit_rows'] : null;
        $withPrices = $category->has_price ? (bool) ($validated['with_prices'] ?? true) : false;
        $execution = $validated['execution'] ?? (($limitRows !== null && $limitRows <= 50) || !$category->has_price ? 'sync' : 'queue');

        // Safety rule §7: Never run full 41,723 allopathic scrape synchronously inside a web request
        if ($category->has_price && $withPrices && ($limitRows === null || $limitRows > 50)) {
            $execution = 'queue';
        }

        $run = MedicineScrapeRun::create([
            'category_id' => $category->id,
            'triggered_by' => auth()->id(),
            'mode' => $validated['mode'],
            'source_url' => $overrideUrl ?: $category->dgda_main_url,
            'status' => 'queued',
            'limit_rows' => $limitRows,
            'with_prices' => $withPrices,
        ]);

        if ($execution === 'sync') {
            @set_time_limit(180);
            try {
                if ($validated['mode'] === 'rerun') {
                    $run = $this->scraper->executeCategoryRerun($category, $run, $limitRows, 200, auth()->id(), 'rerun');
                } else {
                    $run = $this->scraper->executeCategoryScrape($category, $run, $limitRows, $withPrices, 200, auth()->id(), 'bulk', $overrideUrl);
                }

                return redirect()
                    ->route('admin.medicines.scraper.run', $run)
                    ->with('success', "Scrape completed ({$category->name}): Checked {$run->total_checked}, Saved {$run->saved_count}, Price Changed {$run->price_changed_count}, No Price {$run->no_price_count}, Failed {$run->failed_count}.");
            } catch (\Throwable $e) {
                return redirect()
                    ->route('admin.medicines.scraper.run', $run)
                    ->with('error', 'Scrape error: ' . $e->getMessage());
            }
        }

        RunDgdaScrapeJob::dispatch($run->id, 300);

        return redirect()
            ->route('admin.medicines.scraper.run', $run)
            ->with('success', "Background queue job dispatched (Run #{$run->id}). Progress will auto-update while queue worker is running.");
    }

    public function showRun(MedicineScrapeRun $run)
    {
        $run->load('category');
        $changedLogs = $run->logs()->whereIn('action', ['price_changed', 'created', 'updated'])->latest()->take(50)->get();
        $failedLogs = $run->logs()->where('action', 'failed')->latest()->take(50)->get();
        $removedLogs = $run->logs()->where('action', 'removed_candidate')->latest()->take(50)->get();
        $sampleLogs = $run->logs()->latest()->take(25)->get();

        return view('admin.medicines.run-report', compact('run', 'changedLogs', 'failedLogs', 'removedLogs', 'sampleLogs'));
    }

    public function runStatus(MedicineScrapeRun $run)
    {
        return response()->json([
            'id' => $run->id,
            'status' => $run->status,
            'total_found' => $run->total_found,
            'total_checked' => $run->total_checked,
            'saved_count' => $run->saved_count,
            'created_count' => $run->created_count,
            'price_changed_count' => $run->price_changed_count,
            'unchanged_count' => $run->unchanged_count,
            'no_price_count' => $run->no_price_count,
            'failed_count' => $run->failed_count,
            'removed_candidates_count' => $run->removed_candidates_count,
            'last_error' => $run->last_error,
            'finished_at' => $run->finished_at?->toDateTimeString(),
        ]);
    }

    public function downloadRunCsv(MedicineScrapeRun $run): StreamedResponse
    {
        $filename = "dgda-scrape-run-{$run->id}-" . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($run) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel Bangla support
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Action', 'DAR No', 'Brand Name', 'Company', 'Pack Size', 'Old Price (TK)', 'New Price (TK)', 'HTTP Status', 'DGDA URL', 'Message', 'Checked At']);

            $run->logs()->orderBy('id')->chunk(500, function ($logs) use ($out) {
                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->id,
                        $log->action,
                        $log->dar_no,
                        $log->brand_name,
                        $log->company_name,
                        $log->pack_size,
                        $log->old_price,
                        $log->new_price,
                        $log->http_status,
                        $log->dgda_url,
                        $log->message,
                        $log->created_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function index(Request $request)
    {
        MedicineCategory::ensureDefaultCategories();

        $query = Medicine::with(['category', 'company', 'generic', 'priceHistories' => fn ($q) => $q->take(5)]);

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('brand_name', 'like', "%{$q}%")
                    ->orWhere('generic_name_raw', 'like', "%{$q}%")
                    ->orWhere('company_name_raw', 'like', "%{$q}%")
                    ->orWhere('dar_no', 'like', "%{$q}%");
            });
        }

        if ($cat = $request->input('category_id')) {
            $query->where('category_id', $cat);
        }
        if ($ps = $request->input('price_status')) {
            $query->where('price_status', $ps);
        }
        if ($ds = $request->input('dgda_status')) {
            $query->where('dgda_status', $ds);
        }
        if ($form = $request->input('dosage_form')) {
            $query->where('dosage_form', $form);
        }

        $medicines = $query->latest('id')->paginate(25)->withQueryString();
        $categories = MedicineCategory::orderBy('id')->get();
        $dosageForms = Medicine::whereNotNull('dosage_form')->distinct()->orderBy('dosage_form')->pluck('dosage_form');

        return view('admin.medicines.index', compact('medicines', 'categories', 'dosageForms'));
    }

    public function rerunSingle(Medicine $medicine)
    {
        try {
            $res = $this->scraper->rerunSingleMedicine($medicine, auth()->id());
            $msg = match ($res['action']) {
                'price_changed' => "{$medicine->brand_name}: Price updated (৳" . number_format((float) $res['old_price'], 2) . " → ৳" . number_format((float) $res['new_price'], 2) . ").",
                'unchanged' => "{$medicine->brand_name}: Price unchanged (৳" . number_format((float) $res['new_price'], 2) . ").",
                'no_price' => "{$medicine->brand_name}: No price currently listed on DGDA (previous price preserved).",
                default => "{$medicine->brand_name}: Rerun completed.",
            };

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', "{$medicine->brand_name} rerun error: " . $e->getMessage());
        }
    }

    public function verification()
    {
        $medicineCandidates = Medicine::with(['category', 'company'])
            ->whereIn('dgda_status', ['removed_from_dgda', 'confirmed_removed'])
            ->orderByRaw("CASE WHEN dgda_status = 'removed_from_dgda' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(25, ['*'], 'med_page');

        $companyCandidates = MedicineCompany::withCount('medicines')
            ->whereIn('company_status', ['suspended_or_expired_candidate', 'confirmed_suspended'])
            ->orderByRaw("CASE WHEN company_status = 'suspended_or_expired_candidate' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(20, ['*'], 'comp_page');

        return view('admin.medicines.verification', compact('medicineCandidates', 'companyCandidates'));
    }

    public function confirmMedicineStatus(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'action' => 'required|in:confirm_removed,restore_active',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validated['action'] === 'confirm_removed') {
            $medicine->update([
                'dgda_status' => 'confirmed_removed',
                'dgda_status_confirmed_at' => now(),
                'dgda_status_confirmed_by' => auth()->id(),
                'dgda_status_note' => $validated['note'] ?? null,
            ]);
            return back()->with('success', "{$medicine->brand_name} confirmed — public removed badge is now active.");
        }

        $medicine->update([
            'dgda_status' => 'active',
            'dgda_status_confirmed_at' => null,
            'dgda_status_confirmed_by' => null,
            'dgda_status_note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', "{$medicine->brand_name} restored to Active.");
    }

    public function confirmCompanyStatus(Request $request, MedicineCompany $company)
    {
        $validated = $request->validate([
            'action' => 'required|in:confirm_suspended,restore_active',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validated['action'] === 'confirm_suspended') {
            $company->update([
                'company_status' => 'confirmed_suspended',
                'status_confirmed_at' => now(),
                'status_confirmed_by' => auth()->id(),
                'status_note' => $validated['note'] ?? null,
            ]);
            return back()->with('success', "{$company->name} confirmed — public warning badge is now active.");
        }

        $company->update([
            'company_status' => 'active',
            'status_confirmed_at' => null,
            'status_confirmed_by' => null,
            'status_note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', "{$company->name} restored to Active.");
    }
}

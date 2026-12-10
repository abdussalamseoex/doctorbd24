<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineBnDictionary;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use App\Services\MedicineBanglaDictionaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminMedicineCmsController extends Controller
{
    /* ==================== MEDICINES CRUD ==================== */

    public function create()
    {
        MedicineCategory::ensureDefaultCategories();
        $medicine = new Medicine(['is_published' => true, 'price_status' => 'ok']);
        $categories = MedicineCategory::orderBy('id')->get();
        $companies = MedicineCompany::orderBy('name')->get(['id', 'name']);
        $generics = MedicineGeneric::orderBy('name')->take(300)->get(['id', 'name']);

        return view('admin.medicines.form', compact('medicine', 'categories', 'companies', 'generics'));
    }

    public function store(Request $request)
    {
        $data = $this->validateMedicine($request);
        $data['slug'] = !empty($data['slug'])
            ? $this->uniqueSlug(Medicine::class, $data['slug'], null)
            : $this->uniqueSlug(Medicine::class, trim($data['brand_name'] . ' ' . ($data['strength'] ?? '')), null);
        $data = $this->handleMedicineRelationsAndAssets($request, $data);
        $data = $this->handleOgImage($request, $data, 'medicines/og', null);

        $medicine = Medicine::create($data);
        $this->syncGenericClinicalFromMedicineRequest($request, $medicine);
        $this->syncMedicineBengaliToDictionary($medicine);
        $this->clearPublicResponseCache();

        return redirect()->route('admin.medicines.edit', $medicine)
            ->with('success', "Medicine created: {$medicine->brand_name}");
    }

    public function edit(Medicine $medicine)
    {
        $medicine->load(['category', 'company', 'generic']);
        $categories = MedicineCategory::orderBy('id')->get();
        $companies = MedicineCompany::orderBy('name')->get(['id', 'name']);
        $generics = MedicineGeneric::orderBy('name')->take(300)->get(['id', 'name']);
        if ($medicine->generic && !$generics->contains('id', $medicine->generic_id)) {
            $generics->prepend($medicine->generic);
        }

        return view('admin.medicines.form', compact('medicine', 'categories', 'companies', 'generics'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $data = $this->validateMedicine($request, $medicine->id);
        if (!empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(Medicine::class, $data['slug'], $medicine->id);
        } else {
            unset($data['slug']);
        }
        $data = $this->handleMedicineRelationsAndAssets($request, $data, $medicine);
        $data = $this->handleOgImage($request, $data, 'medicines/og', $medicine->og_image);

        $medicine->update($data);
        $fresh = $medicine->fresh('generic');
        $this->syncGenericClinicalFromMedicineRequest($request, $fresh);
        $this->syncMedicineBengaliToDictionary($fresh);
        $this->clearPublicResponseCache();

        return redirect()->route('admin.medicines.edit', $medicine)
            ->with('success', "{$medicine->brand_name}, clinical sections, and SEO updated successfully.");
    }

    protected function syncGenericClinicalFromMedicineRequest(Request $request, Medicine $medicine): void
    {
        if (!$medicine->generic_id || !$request->has('clinical_sections_present')) {
            return;
        }

        $generic = MedicineGeneric::find($medicine->generic_id);
        if (!$generic) {
            return;
        }

        $linesToArray = function (?string $text): ?array {
            if ($text === null || trim($text) === '') {
                return null;
            }
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
            return !empty($lines) ? $lines : null;
        };

        $generic->update([
            'therapeutic_class' => $request->input('therapeutic_class') ?: $generic->therapeutic_class,
            'medicine_class_bn' => $request->input('medicine_class_bn'),
            'indication' => $request->input('indication'),
            'uses_bn' => $request->input('uses_bn'),
            'pharmacology' => $request->input('pharmacology'),
            'how_it_works_bn' => $request->input('how_it_works_bn'),
            'dosage_adult' => $request->input('dosage_adult'),
            'dosage_guide_bn' => $request->input('dosage_guide_bn'),
            'drug_interaction' => $linesToArray($request->input('interactions_en_text')),
            'interactions_bn' => $request->input('interactions_bn'),
            'contraindication' => $linesToArray($request->input('who_should_avoid_en_text')),
            'who_should_avoid_bn' => $request->input('who_should_avoid_bn'),
            'side_effects' => $linesToArray($request->input('side_effects_en_text')),
            'side_effects_bn' => $request->input('side_effects_bn'),
            'pregnancy' => $request->input('pregnancy'),
            'pregnancy_lactation_bn' => $request->input('pregnancy_lactation_bn'),
            'precautions' => $linesToArray($request->input('precautions_en_text')),
            'precautions_bn' => $request->input('precautions_bn'),
            'special_cases_en' => $request->input('special_cases_en'),
            'special_cases_bn' => $request->input('special_cases_bn'),
            'overdose' => $request->input('overdose'),
            'overdose_bn' => $request->input('overdose_bn'),
            'storage' => $request->input('storage'),
            'storage_bn' => $request->input('storage_bn'),
            'composition_en' => $request->input('composition_en'),
            'composition_bn' => $request->input('composition_bn'),
            'quick_tips_en' => $request->input('quick_tips_en'),
            'quick_tips_bn' => $request->input('quick_tips_bn'),
            'reviewed_by' => $request->input('reviewed_by'),
        ]);
    }

    public function destroy(Medicine $medicine)
    {
        $name = $medicine->brand_name;
        $medicine->delete();

        return redirect()->route('admin.medicines.index')
            ->with('success', "{$name} deleted successfully.");
    }

    protected function validateMedicine(Request $request, ?int $ignoreId = null): array
    {
        $darRule = 'nullable|string|max:100|unique:medicines,dar_no' . ($ignoreId ? ',' . $ignoreId : '');
        $slugRule = 'nullable|string|max:255|unique:medicines,slug' . ($ignoreId ? ',' . $ignoreId : '');

        return $request->validate([
            'category_id' => 'required|exists:medicine_categories,id',
            'company_id' => 'nullable|exists:medicine_companies,id',
            'generic_id' => 'nullable|exists:medicine_generics,id',
            'brand_name' => 'required|string|max:255',
            'brand_name_bn' => 'nullable|string|max:255',
            'slug' => $slugRule,
            'generic_name_raw' => 'nullable|string|max:500',
            'strength' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:120',
            'dosage_form_bn' => 'nullable|string|max:120',
            'dar_no' => $darRule,
            'pack_size' => 'nullable|string|max:255',
            'unit_price' => 'nullable|numeric|min:0|max:9999999',
            'price_status' => 'required|in:ok,no_price,pending,failed',
            'therapeutic_class' => 'nullable|string|max:255',
            'dgda_url' => 'nullable|string|max:1000',
            'overview_en' => 'nullable|string',
            'overview_bn' => 'nullable|string',
            'rx_required' => 'nullable|boolean',
            'is_popular' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
            'is_veterinary' => 'nullable|boolean',
            'image_pack' => 'nullable|image|max:3072',
            'image_strip' => 'nullable|image|max:3072',
            'image_unit' => 'nullable|image|max:3072',
            'seo_title' => 'nullable|string|max:255',
            'seo_title_bn' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:1000',
            'seo_description_bn' => 'nullable|string|max:1000',
            'seo_keywords' => 'nullable|string|max:1000',
            'seo_keywords_bn' => 'nullable|string|max:1000',
            'og_image' => 'nullable|string|max:500',
            'og_image_file' => 'nullable|image|max:3072',
            'canonical_url' => 'nullable|url|max:500',
        ]);
    }

    protected function handleMedicineRelationsAndAssets(Request $request, array $data, ?Medicine $existing = null): array
    {
        $data['rx_required'] = $request->boolean('rx_required');
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_published'] = $request->boolean('is_published', true);
        $data['is_veterinary'] = $request->boolean('is_veterinary');
        $data['dar_no'] = !empty($data['dar_no']) ? trim($data['dar_no']) : null;

        if (!empty($data['company_id'])) {
            $comp = MedicineCompany::find($data['company_id']);
            if ($comp) {
                $data['company_name_raw'] = $comp->name;
            }
        }
        if (!empty($data['generic_id'])) {
            $gen = MedicineGeneric::find($data['generic_id']);
            if ($gen) {
                $data['generic_base_name'] = $gen->name;
                if (empty($data['generic_name_raw'])) {
                    $data['generic_name_raw'] = trim($gen->name . ' ' . ($data['strength'] ?? ''));
                }
            }
        }

        // Pack prices array
        $packSizes = $request->input('pack_price_sizes', []);
        $packAmounts = $request->input('pack_price_amounts', []);
        $packPrices = [];
        foreach ($packSizes as $idx => $ps) {
            $ps = trim((string) $ps);
            $amt = $packAmounts[$idx] ?? null;
            if ($ps !== '' || ($amt !== null && $amt !== '')) {
                $packPrices[] = [
                    'sl' => (string) (count($packPrices) + 1),
                    'pack_size' => $ps,
                    'unit_price' => ($amt !== null && $amt !== '') ? round((float) $amt, 2) : null,
                ];
            }
        }
        if (!empty($packPrices)) {
            $data['pack_prices'] = $packPrices;
        }

        // Custom FAQs
        $data['faqs'] = $this->parseFaqsFromRequest($request);

        // Images (pack, strip, unit)
        $images = is_array($existing?->images) ? $existing->images : [];
        foreach (['pack', 'strip', 'unit'] as $slot) {
            if ($request->boolean("remove_image_{$slot}")) {
                unset($images[$slot]);
            }
            if ($request->hasFile("image_{$slot}")) {
                $path = $request->file("image_{$slot}")->store('medicines', 'public');
                $images[$slot] = Storage::url($path);
            }
        }
        $data['images'] = !empty($images) ? $images : null;

        unset($data['image_pack'], $data['image_strip'], $data['image_unit']);

        if (isset($data['unit_price']) && $data['unit_price'] !== null) {
            $data['price_updated_at'] = now();
        }

        return $data;
    }

    /* ==================== GENERICS 15-SECTION CMS ==================== */

    public function genericsIndex(Request $request)
    {
        $query = MedicineGeneric::withCount('medicines');
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', "%{$q}%")
                ->orWhere('therapeutic_class', 'like', "%{$q}%");
        }
        if ($request->input('content') === 'filled') {
            $query->where(function ($sub) {
                $sub->whereNotNull('indication')->orWhereNotNull('uses_bn');
            });
        }

        $generics = $query->orderByDesc('medicines_count')->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.medicines.generics-index', compact('generics'));
    }

    public function genericsCreate()
    {
        $generic = new MedicineGeneric();
        return view('admin.medicines.generic-form', compact('generic'));
    }

    public function genericsStore(Request $request)
    {
        $data = $this->validateGeneric($request);
        $data['slug'] = !empty($data['slug'])
            ? $this->uniqueSlug(MedicineGeneric::class, $data['slug'], null)
            : $this->uniqueSlug(MedicineGeneric::class, $data['name'], null);
        $data = $this->normalizeGenericPayload($request, $data);
        $data = $this->handleOgImage($request, $data, 'medicines/og', null);

        $generic = MedicineGeneric::create($data);
        if (!empty($generic->name_bn)) {
            app(MedicineBanglaDictionaryService::class)->upsertFromAdminEdit('generic', $generic->name, $generic->name_bn);
        }

        return redirect()->route('admin.medicines.generics.edit', $generic)
            ->with('success', "Generic created: {$generic->name}");
    }

    public function genericsEdit(MedicineGeneric $generic)
    {
        $generic->loadCount('medicines');
        return view('admin.medicines.generic-form', compact('generic'));
    }

    public function genericsUpdate(Request $request, MedicineGeneric $generic)
    {
        $data = $this->validateGeneric($request, $generic->id);
        if (!empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(MedicineGeneric::class, $data['slug'], $generic->id);
        } else {
            unset($data['slug']);
        }
        $data = $this->normalizeGenericPayload($request, $data);
        $data = $this->handleOgImage($request, $data, 'medicines/og', $generic->og_image);

        $generic->update($data);
        if (!empty($generic->name_bn)) {
            app(MedicineBanglaDictionaryService::class)->upsertFromAdminEdit('generic', $generic->name, $generic->name_bn);
        }
        $this->clearPublicResponseCache();

        return redirect()->route('admin.medicines.generics.edit', $generic)
            ->with('success', "All clinical sections & SEO saved for {$generic->name}.");
    }

    public function genericsDestroy(MedicineGeneric $generic)
    {
        $name = $generic->name;
        $generic->delete();

        return redirect()->route('admin.medicines.generics.index')
            ->with('success', "{$name} deleted successfully.");
    }

    protected function validateGeneric(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = 'nullable|string|max:255|unique:medicine_generics,slug' . ($ignoreId ? ',' . $ignoreId : '');

        return $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'slug' => $slugRule,
            'therapeutic_class' => 'nullable|string|max:255',
            'medicine_class_bn' => 'nullable|string|max:255',
            'overview' => 'nullable|string',
            'bn_summary' => 'nullable|string',
            'indication' => 'nullable|string',
            'uses_bn' => 'nullable|string',
            'pharmacology' => 'nullable|string',
            'how_it_works_bn' => 'nullable|string',
            'dosage_adult' => 'nullable|string',
            'dosage_guide_bn' => 'nullable|string',
            'dosage_child' => 'nullable|string',
            'how_to_take' => 'nullable|string',
            'missed_dose' => 'nullable|string',
            'interactions_en_text' => 'nullable|string',
            'interactions_bn' => 'nullable|string',
            'who_should_avoid_en_text' => 'nullable|string',
            'who_should_avoid_bn' => 'nullable|string',
            'side_effects_en_text' => 'nullable|string',
            'side_effects_bn' => 'nullable|string',
            'pregnancy' => 'nullable|string',
            'lactation' => 'nullable|string',
            'pregnancy_lactation_bn' => 'nullable|string',
            'precautions_en_text' => 'nullable|string',
            'precautions_bn' => 'nullable|string',
            'special_cases_en' => 'nullable|string',
            'special_cases_bn' => 'nullable|string',
            'overdose' => 'nullable|string',
            'overdose_bn' => 'nullable|string',
            'storage' => 'nullable|string',
            'storage_bn' => 'nullable|string',
            'composition_en' => 'nullable|string',
            'composition_bn' => 'nullable|string',
            'quick_tips_en' => 'nullable|string',
            'quick_tips_bn' => 'nullable|string',
            'reviewed_by' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_title_bn' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:1000',
            'seo_description_bn' => 'nullable|string|max:1000',
            'seo_keywords' => 'nullable|string|max:1000',
            'seo_keywords_bn' => 'nullable|string|max:1000',
            'og_image' => 'nullable|string|max:500',
            'og_image_file' => 'nullable|image|max:3072',
            'canonical_url' => 'nullable|url|max:500',
        ]);
    }

    protected function normalizeGenericPayload(Request $request, array $data): array
    {
        $linesToArray = function (?string $text): ?array {
            if ($text === null || trim($text) === '') {
                return null;
            }
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
            return !empty($lines) ? $lines : null;
        };

        $data['drug_interaction'] = $linesToArray($data['interactions_en_text'] ?? null);
        $data['contraindication'] = $linesToArray($data['who_should_avoid_en_text'] ?? null);
        $data['side_effects'] = $linesToArray($data['side_effects_en_text'] ?? null);
        $data['precautions'] = $linesToArray($data['precautions_en_text'] ?? null);
        $data['faqs'] = $this->parseFaqsFromRequest($request);

        unset(
            $data['interactions_en_text'],
            $data['who_should_avoid_en_text'],
            $data['side_effects_en_text'],
            $data['precautions_en_text']
        );

        return $data;
    }

    /* ==================== COMPANIES CMS ==================== */

    public function companiesIndex(Request $request)
    {
        $query = MedicineCompany::withCount('medicines');
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }
        $companies = $query->orderByDesc('medicines_count')->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.medicines.companies-index', compact('companies'));
    }

    public function companiesCreate()
    {
        $company = new MedicineCompany(['country' => 'Bangladesh', 'company_status' => 'active']);
        return view('admin.medicines.company-form', compact('company'));
    }

    public function companiesStore(Request $request)
    {
        $data = $this->validateCompany($request);
        $data['slug'] = !empty($data['slug'])
            ? $this->uniqueSlug(MedicineCompany::class, $data['slug'], null)
            : $this->uniqueSlug(MedicineCompany::class, $data['name'], null);
        $data['short_name'] = ($data['short_name'] ?? null) ?: $data['name'];
        if ($request->hasFile('logo_file')) {
            $data['logo'] = $request->file('logo_file')->store('medicine-companies', 'public');
        }
        unset($data['logo_file']);
        $data = $this->handleOgImage($request, $data, 'medicine-companies/og', null);

        $company = MedicineCompany::create($data);
        if (!empty($company->name_bn)) {
            app(MedicineBanglaDictionaryService::class)->upsertFromAdminEdit('company', $company->name, $company->name_bn);
        }

        return redirect()->route('admin.medicines.companies.edit', $company)
            ->with('success', "Company created: {$company->name}");
    }

    public function companiesEdit(MedicineCompany $company)
    {
        $company->loadCount('medicines');
        return view('admin.medicines.company-form', compact('company'));
    }

    public function companiesUpdate(Request $request, MedicineCompany $company)
    {
        $data = $this->validateCompany($request, $company->id);
        if (!empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(MedicineCompany::class, $data['slug'], $company->id);
        } else {
            unset($data['slug']);
        }
        $data['short_name'] = ($data['short_name'] ?? null) ?: $data['name'];
        if ($request->boolean('remove_logo')) {
            $data['logo'] = null;
        }
        if ($request->hasFile('logo_file')) {
            $data['logo'] = $request->file('logo_file')->store('medicine-companies', 'public');
        }
        unset($data['logo_file']);
        $data = $this->handleOgImage($request, $data, 'medicine-companies/og', $company->og_image);

        $oldName = $company->name;
        $company->update($data);

        if (!empty($company->name_bn)) {
            app(MedicineBanglaDictionaryService::class)->upsertFromAdminEdit('company', $company->name, $company->name_bn);
        }

        // Keep medicines.company_name_raw synced when admin edits company full name
        if ($oldName !== $company->name) {
            Medicine::where('company_id', $company->id)->update(['company_name_raw' => $company->name]);
        }
        $this->clearPublicResponseCache();

        return redirect()->route('admin.medicines.companies.edit', $company)
            ->with('success', "{$company->name}, license details, and SEO updated successfully.");
    }

    public function companiesDestroy(MedicineCompany $company)
    {
        $name = $company->name;
        $company->delete();

        return redirect()->route('admin.medicines.companies.index')
            ->with('success', "{$name} deleted successfully.");
    }

    protected function validateCompany(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = 'nullable|string|max:255|unique:medicine_companies,slug' . ($ignoreId ? ',' . $ignoreId : '');

        return $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'slug' => $slugRule,
            'country' => 'nullable|string|max:100',
            'established_year' => 'nullable|string|max:20',
            'dgda_license_no' => 'nullable|string|max:120',
            'dgda_license_bio' => 'nullable|string|max:60',
            'dgda_license_non_bio' => 'nullable|string|max:60',
            'license_expiry_date' => 'nullable|date',
            'address' => 'nullable|string|max:500',
            'website' => 'nullable|string|max:255',
            'company_status' => 'required|in:active,suspended_or_expired_candidate,confirmed_suspended',
            'status_note' => 'nullable|string|max:500',
            'logo_file' => 'nullable|image|max:2048',
            'seo_title' => 'nullable|string|max:255',
            'seo_title_bn' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:1000',
            'seo_description_bn' => 'nullable|string|max:1000',
            'seo_keywords' => 'nullable|string|max:1000',
            'seo_keywords_bn' => 'nullable|string|max:1000',
            'og_image' => 'nullable|string|max:500',
            'og_image_file' => 'nullable|image|max:3072',
            'canonical_url' => 'nullable|url|max:500',
        ]);
    }

    /* ==================== BENGALI MASTER DICTIONARY CMS ==================== */

    public function bnDictionaryIndex(Request $request)
    {
        $query = MedicineBnDictionary::query();
        $type = $request->input('type', 'all');
        if ($type && $type !== 'all' && array_key_exists($type, MedicineBnDictionary::TYPES)) {
            $query->where('type', $type);
        }
        if ($request->filled('verified')) {
            $query->where('is_verified', $request->boolean('verified'));
        }
        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('en_name', 'like', "%{$q}%")
                    ->orWhere('bn_name', 'like', "%{$q}%");
            });
        }

        $entries = $query->orderByDesc('is_verified')->orderBy('type')->orderBy('en_name')->paginate(40)->withQueryString();
        $counts = [
            'total' => MedicineBnDictionary::count(),
            'brand' => MedicineBnDictionary::where('type', 'brand')->count(),
            'generic' => MedicineBnDictionary::where('type', 'generic')->count(),
            'company' => MedicineBnDictionary::where('type', 'company')->count(),
            'dosage_form' => MedicineBnDictionary::where('type', 'dosage_form')->count(),
        ];

        return view('admin.medicines.bn-dictionary', compact('entries', 'counts'));
    }

    public function bnDictionaryStore(Request $request, MedicineBanglaDictionaryService $dictSvc)
    {
        $data = $request->validate([
            'type' => 'required|in:brand,generic,company,dosage_form',
            'en_name' => 'required|string|max:255',
            'bn_name' => 'required|string|max:255',
        ]);

        $entry = MedicineBnDictionary::updateOrCreate(
            ['type' => $data['type'], 'en_key' => MedicineBnDictionary::normalizeKey($data['en_name'])],
            ['en_name' => trim($data['en_name']), 'bn_name' => trim($data['bn_name']), 'is_verified' => true]
        );

        $synced = $dictSvc->propagateEntry($entry);

        return back()->with('success', "Saved Bengali mapping: {$entry->en_name} → {$entry->bn_name} ({$synced} record(s) synced).");
    }

    public function bnDictionaryUpdate(Request $request, MedicineBnDictionary $entry, MedicineBanglaDictionaryService $dictSvc)
    {
        $data = $request->validate([
            'bn_name' => 'required|string|max:255',
        ]);

        $entry->update([
            'bn_name' => trim($data['bn_name']),
            'is_verified' => true,
        ]);

        $synced = $dictSvc->propagateEntry($entry);
        $this->clearPublicResponseCache();

        return back()->with('success', "Updated {$entry->en_name} → {$entry->bn_name} ({$synced} record(s) synced).");
    }

    public function bnDictionaryDestroy(MedicineBnDictionary $entry, MedicineBanglaDictionaryService $dictSvc)
    {
        $label = $entry->en_name;
        $entry->delete();
        $dictSvc->flushCache();

        return back()->with('success', "Deleted dictionary entry: {$label}.");
    }

    public function bnDictionaryAutoFill(MedicineBanglaDictionaryService $dictSvc)
    {
        $stats = $dictSvc->autoFillAll(true);

        return back()->with('success', sprintf(
            'Auto-fill completed — Companies: %d, Generics: %d, Dosage Forms: %d, Brands: %d.',
            $stats['companies_filled'],
            $stats['generics_filled'],
            $stats['medicines_dosage_filled'],
            $stats['medicines_brand_filled']
        ));
    }

    protected function handleOgImage(Request $request, array $data, string $dir, ?string $existing): array
    {
        if ($request->boolean('remove_og_image')) {
            $data['og_image'] = null;
        }
        if ($request->hasFile('og_image_file')) {
            $path = $request->file('og_image_file')->store($dir, 'public');
            $data['og_image'] = Storage::url($path);
        } elseif (!array_key_exists('og_image', $data) && $existing) {
            $data['og_image'] = $existing;
        }
        unset($data['og_image_file']);

        return $data;
    }

    protected function syncMedicineBengaliToDictionary(Medicine $medicine): void
    {
        $svc = app(MedicineBanglaDictionaryService::class);
        if (!empty($medicine->brand_name_bn)) {
            $svc->upsertFromAdminEdit('brand', $medicine->brand_name, $medicine->brand_name_bn);
        }
        if (!empty($medicine->dosage_form_bn) && !empty($medicine->dosage_form)) {
            $svc->upsertFromAdminEdit('dosage_form', $medicine->dosage_form, $medicine->dosage_form_bn);
        }
    }

    protected function parseFaqsFromRequest(Request $request): ?array
    {
        $qEn = $request->input('faq_q_en', []);
        $aEn = $request->input('faq_a_en', []);
        $qBn = $request->input('faq_q_bn', []);
        $aBn = $request->input('faq_a_bn', []);
        $faqs = [];
        $max = max(count($qEn), count($qBn));

        for ($i = 0; $i < $max; $i++) {
            $item = [
                'q_en' => trim((string) ($qEn[$i] ?? '')),
                'a_en' => trim((string) ($aEn[$i] ?? '')),
                'q_bn' => trim((string) ($qBn[$i] ?? '')),
                'a_bn' => trim((string) ($aBn[$i] ?? '')),
            ];
            if ($item['q_en'] !== '' || $item['q_bn'] !== '') {
                $faqs[] = $item;
            }
        }

        return !empty($faqs) ? $faqs : null;
    }

    protected function clearPublicResponseCache(): void
    {
        if (class_exists(\Spatie\ResponseCache\Facades\ResponseCache::class)) {
            \Spatie\ResponseCache\Facades\ResponseCache::clear();
        }
    }

    protected function uniqueSlug(string $modelClass, string $baseText, ?int $ignoreId): string
    {
        $base = Str::slug($baseText) ?: 'item';
        $slug = $base;
        $i = 1;
        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }
}

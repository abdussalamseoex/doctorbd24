<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MedicineController extends Controller
{
    /**
     * 01 · Medicine Landing Page (/medicines)
     */
    public function index()
    {
        $isBn = app()->getLocale() === 'bn';

        SEOTools::setTitle($isBn
            ? 'ওষুধের তথ্য ও দাম (MRP) — বাংলাদেশ মেডিসিন ডিরেক্টরি | DoctorBD24'
            : 'Medicine Directory & MRP Price in Bangladesh | DoctorBD24');
        SEOTools::setDescription($isBn
            ? 'বাংলাদেশের যেকোনো ওষুধের ব্র্যান্ড, জেনেরিক, কোম্পানি, ধরন ও DGDA-ভিত্তিক MRP দাম খুঁজুন এবং একই জেনেরিকের দাম তুলনা করুন।'
            : 'Search any medicine in Bangladesh by brand, generic or company — with strength, dosage form and DGDA-based MRP price in one place.');
        SEOTools::opengraph()->setUrl(url()->current());
        SEOTools::opengraph()->addProperty('type', 'website');

        $payload = Cache::remember('medicines_index_payload_v1', 3600, function () {
            $categories = MedicineCategory::withCount(['medicines' => fn ($q) => $q->where('is_published', true)->where('is_veterinary', false)])
                ->where('is_active', true)
                ->get();

            $formCountsRaw = Medicine::where('is_published', true)
                ->where('is_veterinary', false)
                ->whereNotNull('dosage_form')
                ->select('dosage_form', DB::raw('COUNT(*) as total'))
                ->groupBy('dosage_form')
                ->pluck('total', 'dosage_form');

            $dosageForms = [
                ['name' => 'Tablet', 'bn' => 'ট্যাবলেট', 'match' => 'Tablet', 'count' => $this->sumMatchingForms($formCountsRaw, ['tablet'])],
                ['name' => 'Capsule', 'bn' => 'ক্যাপসুল', 'match' => 'Capsule', 'count' => $this->sumMatchingForms($formCountsRaw, ['capsule'])],
                ['name' => 'Syrup', 'bn' => 'সিরাপ', 'match' => 'Syrup', 'count' => $this->sumMatchingForms($formCountsRaw, ['syrup', 'suspension'])],
                ['name' => 'Injection', 'bn' => 'ইনজেকশন', 'match' => 'Injection', 'count' => $this->sumMatchingForms($formCountsRaw, ['injection', 'infusion'])],
                ['name' => 'Cream', 'bn' => 'ক্রিম / মলম', 'match' => 'Cream', 'count' => $this->sumMatchingForms($formCountsRaw, ['cream', 'ointment', 'gel'])],
                ['name' => 'Drop', 'bn' => 'ড্রপ', 'match' => 'Drop', 'count' => $this->sumMatchingForms($formCountsRaw, ['drop'])],
            ];

            $popularMedicines = Medicine::with(['company', 'generic', 'category'])
                ->where('is_published', true)
                ->where('is_veterinary', false)
                ->orderByDesc('is_popular')
                ->orderByRaw("CASE WHEN price_status = 'ok' AND unit_price IS NOT NULL THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->take(6)
                ->get();

            $pricedCountsByGeneric = $this->pricedCountsForSameVariant($popularMedicines);

            // Fast indexed aggregation instead of correlated withCount across 3,682 generics
            $topGenCounts = DB::table('medicines')
                ->select('generic_id', DB::raw('COUNT(*) as cnt'))
                ->where('is_published', true)
                ->where('is_veterinary', false)
                ->whereNotNull('generic_id')
                ->groupBy('generic_id')
                ->orderByDesc('cnt')
                ->limit(6)
                ->pluck('cnt', 'generic_id');

            $popularGenerics = MedicineGeneric::whereIn('id', $topGenCounts->keys())
                ->get()
                ->each(fn ($g) => $g->medicines_count = (int) ($topGenCounts[$g->id] ?? 0))
                ->sortByDesc('medicines_count')
                ->values();

            // Fast indexed aggregation instead of correlated withCount across 843 companies
            $topCompCounts = DB::table('medicines')
                ->select('company_id', DB::raw('COUNT(*) as cnt'))
                ->where('is_published', true)
                ->where('is_veterinary', false)
                ->whereNotNull('company_id')
                ->groupBy('company_id')
                ->orderByDesc('cnt')
                ->limit(8)
                ->pluck('cnt', 'company_id');

            $topCompanies = MedicineCompany::whereIn('id', $topCompCounts->keys())
                ->get()
                ->each(fn ($c) => $c->medicines_count = (int) ($topCompCounts[$c->id] ?? 0))
                ->sortByDesc('medicines_count')
                ->values();

            $heroForms = Medicine::where('is_published', true)
                ->where('is_veterinary', false)
                ->whereNotNull('dosage_form')
                ->select('dosage_form')
                ->distinct()
                ->orderBy('dosage_form')
                ->take(20)
                ->pluck('dosage_form');

            $heroCompanies = MedicineCompany::orderBy('name')->take(50)->get(['id', 'name', 'name_bn', 'short_name', 'slug']);
            $popularTags = $popularMedicines->pluck('brand_name')->unique()->take(5)->values();

            $stats = [
                'total_medicines' => Medicine::where('is_published', true)->where('is_veterinary', false)->count(),
                'expected_allopathic' => MedicineCategory::where('slug', 'allopathic')->value('expected_total') ?? 41723,
                'total_companies' => MedicineCompany::count(),
                'total_generics' => MedicineGeneric::count(),
                'priced_count' => Medicine::where('is_published', true)->where('is_veterinary', false)->where('price_status', 'ok')->count(),
                'vet_count' => Medicine::where('is_published', true)->where('is_veterinary', true)->count(),
            ];

            return compact(
                'categories',
                'dosageForms',
                'popularMedicines',
                'popularGenerics',
                'topCompanies',
                'heroForms',
                'heroCompanies',
                'popularTags',
                'stats',
                'pricedCountsByGeneric'
            );
        });

        return view('medicines.index', $payload);
    }

    /**
     * 02 · All Medicines / Search & Filter (/medicines/all)
     */
    public function all(Request $request)
    {
        $isBn = app()->getLocale() === 'bn';
        $q = trim((string) $request->query('q', ''));
        $searchType = $request->query('type', 'all'); // all | brand | generic | company
        $letter = strtoupper(substr(trim((string) $request->query('letter', '')), 0, 1));
        $form = trim((string) $request->query('form', ''));
        $companySlug = trim((string) $request->query('company', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $rx = trim((string) $request->query('rx', ''));
        $audience = $request->query('audience', 'human') === 'vet' ? 'vet' : 'human';
        $sort = $request->query('sort', 'name');
        $viewMode = $request->query('view', 'table');

        $title = $q !== ''
            ? ($isBn ? "{$q} — ওষুধের তালিকা ও দাম | DoctorBD24" : "{$q} — Medicines & Price in Bangladesh | DoctorBD24")
            : ($audience === 'vet'
                ? ($isBn ? 'পশুচিকিৎসা (Vet) ওষুধের তালিকা | DoctorBD24' : 'Veterinary (Vet) Medicines in Bangladesh | DoctorBD24')
                : ($isBn ? 'সব ওষুধের তালিকা ও MRP দাম | DoctorBD24' : 'All Medicines & MRP Price in Bangladesh | DoctorBD24'));

        SEOTools::setTitle($title);
        SEOTools::setDescription($isBn
            ? 'ব্র্যান্ড, জেনেরিক, কোম্পানি ও ধরন অনুযায়ী বাংলাদেশের সব নিবন্ধিত ওষুধের তালিকা এবং DGDA-ভিত্তিক MRP দাম দেখুন।'
            : 'Browse and filter all registered medicines in Bangladesh by brand, generic, company, dosage form and MRP price.');
        SEOTools::opengraph()->setUrl(url()->current());

        $query = Medicine::with(['company', 'generic', 'category'])
            ->where('is_published', true)
            ->where('is_veterinary', $audience === 'vet');

        if ($q !== '') {
            $query->where(function ($sub) use ($q, $searchType) {
                if ($searchType === 'brand') {
                    $sub->where('brand_name', 'like', "%{$q}%");
                } elseif ($searchType === 'generic') {
                    $sub->where('generic_name_raw', 'like', "%{$q}%")
                        ->orWhere('generic_base_name', 'like', "%{$q}%");
                } elseif ($searchType === 'company') {
                    $sub->where('company_name_raw', 'like', "%{$q}%");
                } else {
                    $sub->where('brand_name', 'like', "%{$q}%")
                        ->orWhere('generic_name_raw', 'like', "%{$q}%")
                        ->orWhere('generic_base_name', 'like', "%{$q}%")
                        ->orWhere('company_name_raw', 'like', "%{$q}%")
                        ->orWhere('dar_no', 'like', "%{$q}%");
                }
            });
        }

        if ($letter !== '' && ctype_alpha($letter)) {
            $query->where('brand_name', 'like', $letter . '%');
        }

        if ($form !== '') {
            $query->where('dosage_form', 'like', "%{$form}%");
        }

        if ($companySlug !== '') {
            $query->whereHas('company', function ($c) use ($companySlug) {
                $c->where('slug', $companySlug)
                  ->orWhere('short_name', 'like', "%{$companySlug}%")
                  ->orWhere('name', 'like', "%{$companySlug}%");
            });
        }

        if ($categorySlug !== '') {
            $query->whereHas('category', fn ($cat) => $cat->where('slug', $categorySlug));
        }

        if ($rx === 'OTC') {
            $query->where('rx_required', false);
        } elseif ($rx === 'Rx') {
            $query->where('rx_required', true);
        }

        match ($sort) {
            'priceAsc' => $query->orderByRaw('unit_price IS NULL ASC, unit_price ASC')->orderBy('brand_name'),
            'priceDesc' => $query->orderByRaw('unit_price IS NULL ASC, unit_price DESC')->orderBy('brand_name'),
            default => $query->orderBy('brand_name', 'asc'),
        };

        $medicines = $query->paginate(24)->withQueryString();
        $pricedCountsByGeneric = $this->pricedCountsForSameVariant($medicines->getCollection());

        $filterForms = ['Tablet', 'Capsule', 'Syrup', 'Injection', 'Cream', 'Drop'];
        $sidebar = Cache::remember("medicines_all_sidebar_v1_{$audience}", 3600, function () use ($audience) {
            $isVet = $audience === 'vet';
            $compCounts = DB::table('medicines')
                ->select('company_id', DB::raw('COUNT(*) as cnt'))
                ->where('is_published', true)
                ->where('is_veterinary', $isVet)
                ->whereNotNull('company_id')
                ->groupBy('company_id')
                ->orderByDesc('cnt')
                ->limit(10)
                ->pluck('cnt', 'company_id');

            $filterCompanies = MedicineCompany::whereIn('id', $compCounts->keys())
                ->get()
                ->each(fn ($c) => $c->medicines_count = (int) ($compCounts[$c->id] ?? 0))
                ->sortByDesc('medicines_count')
                ->values();

            $filterCategories = MedicineCategory::where('is_active', true)->orderBy('id')->get();
            $vetCount = Medicine::where('is_published', true)->where('is_veterinary', true)->count();

            return compact('filterCompanies', 'filterCategories', 'vetCount');
        });
        $filterCompanies = $sidebar['filterCompanies'];
        $filterCategories = $sidebar['filterCategories'];
        $vetCount = $sidebar['vetCount'];

        return view('medicines.all', compact(
            'medicines',
            'filterForms',
            'filterCompanies',
            'filterCategories',
            'q',
            'searchType',
            'letter',
            'form',
            'companySlug',
            'categorySlug',
            'rx',
            'audience',
            'vetCount',
            'sort',
            'viewMode',
            'pricedCountsByGeneric'
        ));
    }

    /**
     * 03 · Medicine Details Page (/medicine/{slug})
     */
    public function show(string $slug)
    {
        $medicine = Medicine::with(['company', 'generic', 'category', 'priceHistories' => fn ($q) => $q->take(5)])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $isBn = app()->getLocale() === 'bn';
        $dict = app(\App\Services\MedicineBanglaDictionaryService::class);
        $priceText = $medicine->unit_price !== null ? '৳' . number_format((float) $medicine->unit_price, 2) : null;

        $dispBrand = $isBn ? $dict->brand($medicine) : $medicine->brand_name;
        $dispDosage = $isBn ? $dict->dosageForm($medicine) : ($medicine->dosage_form ?: '');
        $dispGeneric = $isBn ? $dict->generic($medicine->generic, $medicine->generic_base_name ?: $medicine->generic_name_raw) : ($medicine->generic?->name ?: $medicine->generic_name_raw);
        $dispCompany = $isBn ? $dict->company($medicine->company, $medicine->company_name_raw) : ($medicine->company?->name ?: $medicine->company_name_raw);

        $defaultTitle = trim($dispBrand . ' ' . ($medicine->strength ?: '') . ' ' . $dispDosage)
            . ($isBn ? ' — দাম, জেনেরিক ও বিস্তারিত | DoctorBD24' : ' Price in Bangladesh | DoctorBD24');
        $defaultDesc = $isBn
            ? "{$dispBrand} ({$dispGeneric}) — প্রস্তুতকারক {$dispCompany}।" . ($priceText ? " সর্বোচ্চ খুচরা মূল্য (MRP): {$priceText}।" : '') . ' ডিজিডিএ নিবন্ধিত ওষুধের তথ্য।'
            : trim("{$medicine->brand_name} ({$medicine->generic_name_raw}) by {$dispCompany}." . ($priceText ? " MRP: {$priceText}." : '') . ' DGDA register based medicine information on DoctorBD24.');

        $this->applyModelSeo($medicine, $isBn, $defaultTitle, $defaultDesc, 'article');

        // Other strengths / forms of same brand family (same first word + same company + same human/vet)
        $brandRoot = explode(' ', trim($medicine->brand_name))[0];
        $otherStrengths = Medicine::where('is_published', true)
            ->where('is_veterinary', (bool) $medicine->is_veterinary)
            ->where('company_id', $medicine->company_id)
            ->where(function ($q) use ($brandRoot) {
                $q->where('brand_name', $brandRoot)
                  ->orWhere('brand_name', 'like', $brandRoot . ' %');
            })
            ->orderBy('brand_name')
            ->orderBy('strength')
            ->take(12)
            ->get();

        // Same generic + STRICTLY SAME strength + STRICTLY SAME dosage form (Price Compare shows ONLY when > 2 priced items exist)
        $alternatives = collect();
        if ($medicine->generic_id) {
            $normStrength = mb_strtolower(trim((string) $medicine->strength));
            $normForm = mb_strtolower(trim((string) $medicine->dosage_form));

            $altQuery = Medicine::with(['company', 'generic'])
                ->where('is_published', true)
                ->where('is_veterinary', (bool) $medicine->is_veterinary)
                ->where('generic_id', $medicine->generic_id);

            if ($normStrength !== '') {
                $altQuery->whereRaw('LOWER(TRIM(strength)) = ?', [$normStrength]);
            } else {
                $altQuery->where(fn ($q) => $q->whereNull('strength')->orWhereRaw("TRIM(strength) = ''"));
            }

            if ($normForm !== '') {
                $altQuery->whereRaw('LOWER(TRIM(dosage_form)) = ?', [$normForm]);
            } else {
                $altQuery->where(fn ($q) => $q->whereNull('dosage_form')->orWhereRaw("TRIM(dosage_form) = ''"));
            }

            $alternatives = $altQuery
                ->orderByRaw('unit_price IS NULL ASC, unit_price ASC')
                ->orderBy('brand_name')
                ->take(25)
                ->get();
        }
        $pricedAlternativesCount = $alternatives->filter(fn ($m) => $m->unit_price !== null)->count();
        $showPriceCompare = $pricedAlternativesCount > 2;

        // Related medicines: indexed generic_id lookup first (avoids 56k-row correlated orWhereHas full-table scan)
        $className = $medicine->therapeutic_class ?: $medicine->generic?->therapeutic_class;
        $related = collect();
        if ($medicine->generic_id) {
            $related = Medicine::with(['company', 'generic'])
                ->where('is_published', true)
                ->where('is_veterinary', (bool) $medicine->is_veterinary)
                ->where('generic_id', $medicine->generic_id)
                ->where('id', '!=', $medicine->id)
                ->orderByRaw("CASE WHEN price_status = 'ok' AND unit_price IS NOT NULL THEN 0 ELSE 1 END")
                ->orderBy('brand_name')
                ->take(3)
                ->get();
        }

        if ($related->count() < 3 && !empty($className)) {
            $needed = 3 - $related->count();
            $excludeIds = $related->pluck('id')->push($medicine->id)->all();
            $sameClassGenericIds = Cache::remember('gen_ids_class_' . md5($className), 3600, function () use ($className) {
                return MedicineGeneric::where('therapeutic_class', $className)->limit(20)->pluck('id')->all();
            });

            if (!empty($sameClassGenericIds)) {
                $more = Medicine::with(['company', 'generic'])
                    ->where('is_published', true)
                    ->where('is_veterinary', (bool) $medicine->is_veterinary)
                    ->whereIn('generic_id', $sameClassGenericIds)
                    ->whereNotIn('id', $excludeIds)
                    ->orderByRaw("CASE WHEN price_status = 'ok' AND unit_price IS NOT NULL THEN 0 ELSE 1 END")
                    ->orderBy('brand_name')
                    ->take($needed)
                    ->get();
                $related = $related->concat($more);
            }
        }

        $pricedCountsByGeneric = $this->pricedCountsForSameVariant($related->push($medicine));

        $companyProductCount = $medicine->company
            ? Medicine::where('company_id', $medicine->company_id)->where('is_published', true)->where('is_veterinary', (bool) $medicine->is_veterinary)->count()
            : null;

        return view('medicines.show', compact(
            'medicine',
            'otherStrengths',
            'alternatives',
            'showPriceCompare',
            'related',
            'companyProductCount',
            'pricedCountsByGeneric'
        ));
    }

    /**
     * Generics Index (/generics)
     */
    public function genericsIndex(Request $request)
    {
        $isBn = app()->getLocale() === 'bn';
        $q = trim((string) $request->query('q', ''));
        $letter = strtoupper(substr(trim((string) $request->query('letter', '')), 0, 1));

        SEOTools::setTitle($isBn ? 'সব জেনেরিক তালিকা (A–Z) | DoctorBD24' : 'All Medicine Generics (A–Z) in Bangladesh | DoctorBD24');
        SEOTools::setDescription($isBn
            ? 'বাংলাদেশের সব ওষুধের জেনেরিক নাম ও প্রতি জেনেরিকের ব্র্যান্ড তালিকা ও দাম তুলনা।'
            : 'Browse all medicine generics A–Z in Bangladesh with brand counts and MRP price comparison.');

        $query = MedicineGeneric::withCount('medicines');

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }
        if ($letter !== '' && ctype_alpha($letter)) {
            $query->where('name', 'like', $letter . '%');
        }

        $generics = $query->orderBy('name')->paginate(36)->withQueryString();

        return view('medicines.generics-index', compact('generics', 'q', 'letter'));
    }

    /**
     * 04 · Generic Page (/generic/{slug})
     */
    public function genericShow(string $slug)
    {
        $generic = MedicineGeneric::where('slug', $slug)->firstOrFail();
        $isBn = app()->getLocale() === 'bn';
        $dict = app(\App\Services\MedicineBanglaDictionaryService::class);
        $dispGen = $isBn ? $dict->generic($generic) : $generic->name;

        $defaultTitle = $isBn
            ? "{$dispGen} — সব ব্র্যান্ড ও দাম (বাংলাদেশ) | DoctorBD24"
            : "{$generic->name} — All Brands & Price in Bangladesh | DoctorBD24";
        $defaultDesc = $isBn
            ? "বাংলাদেশে {$dispGen} জেনেরিকের সব ডিজিডিএ নিবন্ধিত ব্র্যান্ড ও সর্বোচ্চ খুচরা মূল্য (MRP) তুলনা।"
            : "Compare all brands and MRP prices of {$generic->name} in Bangladesh based on the DGDA register.";

        $this->applyModelSeo($generic, $isBn, $defaultTitle, $defaultDesc);

        $brands = Medicine::with(['company', 'generic'])
            ->where('generic_id', $generic->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->orderByRaw('unit_price IS NULL ASC, unit_price ASC')
            ->orderBy('brand_name')
            ->paginate(24);

        $allBrandPrices = Medicine::where('generic_id', $generic->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->whereNotNull('unit_price')
            ->selectRaw('MIN(unit_price) as min_price, MAX(unit_price) as max_price, COUNT(DISTINCT company_id) as company_count')
            ->first();

        $totalCompanies = Medicine::where('generic_id', $generic->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->distinct('company_id')
            ->count('company_id');

        $otherGenerics = MedicineGeneric::withCount('medicines')
            ->where('id', '!=', $generic->id)
            ->orderByDesc('medicines_count')
            ->take(10)
            ->get();

        return view('medicines.generic', compact(
            'generic',
            'brands',
            'allBrandPrices',
            'totalCompanies',
            'otherGenerics'
        ));
    }

    /**
     * Companies Index (/companies)
     */
    public function companiesIndex(Request $request)
    {
        $isBn = app()->getLocale() === 'bn';
        $q = trim((string) $request->query('q', ''));
        $letter = strtoupper(substr(trim((string) $request->query('letter', '')), 0, 1));

        SEOTools::setTitle($isBn ? 'ওষুধ কোম্পানি তালিকা (A–Z) | DoctorBD24' : 'Pharmaceutical Companies in Bangladesh | DoctorBD24');
        SEOTools::setDescription($isBn
            ? 'বাংলাদেশের DGDA নিবন্ধিত সব ওষুধ প্রস্তুতকারক কোম্পানির তালিকা ও ওষুধের দাম।'
            : 'Browse DGDA-licensed pharmaceutical manufacturers in Bangladesh with registered medicine lists.');

        $query = MedicineCompany::withCount('medicines');

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%")
                ->orWhere('short_name', 'like', "%{$q}%");
        }
        if ($letter !== '' && ctype_alpha($letter)) {
            $query->where('name', 'like', $letter . '%');
        }

        $companies = $query->orderByDesc('medicines_count')->orderBy('name')->paginate(36)->withQueryString();

        return view('medicines.companies-index', compact('companies', 'q', 'letter'));
    }

    /**
     * 05 · Company Page (/company/{slug})
     */
    public function companyShow(string $slug)
    {
        $company = MedicineCompany::withCount('medicines')->where('slug', $slug)->firstOrFail();
        $isBn = app()->getLocale() === 'bn';
        $dict = app(\App\Services\MedicineBanglaDictionaryService::class);
        $dispComp = $isBn ? $dict->company($company) : $company->name;

        $defaultTitle = $isBn
            ? "{$dispComp} — সব ওষুধ ও MRP দাম | DoctorBD24"
            : "{$company->name} — All Medicines & MRP Price in Bangladesh | DoctorBD24";
        $defaultDesc = $isBn
            ? "{$dispComp}-এর সব ডিজিডিএ নিবন্ধিত ওষুধ, জেনেরিক ও সর্বোচ্চ খুচরা মূল্য (MRP) তালিকা।"
            : "Browse all registered medicines, generics, dosage forms and MRP prices by {$company->name} in Bangladesh.";

        $this->applyModelSeo($company, $isBn, $defaultTitle, $defaultDesc);

        $popularMeds = Medicine::with(['generic', 'company'])
            ->where('company_id', $company->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->orderByDesc('is_popular')
            ->orderByRaw("CASE WHEN price_status = 'ok' AND unit_price IS NOT NULL THEN 0 ELSE 1 END")
            ->orderBy('brand_name')
            ->take(6)
            ->get();

        $allProducts = Medicine::with(['generic', 'company'])
            ->where('company_id', $company->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->orderBy('brand_name')
            ->paginate(24);

        $dosageFormCounts = Medicine::where('company_id', $company->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->whereNotNull('dosage_form')
            ->select('dosage_form', DB::raw('COUNT(*) as total'))
            ->groupBy('dosage_form')
            ->orderByDesc('total')
            ->take(10)
            ->get();

        $topGenRows = DB::table('medicines')
            ->where('company_id', $company->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->whereNotNull('generic_id')
            ->select('generic_id', DB::raw('COUNT(*) as total'))
            ->groupBy('generic_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
        $topGenModels = MedicineGeneric::whereIn('id', $topGenRows->pluck('generic_id'))->get()->keyBy('id');
        $topGenerics = $topGenRows->map(function ($r) use ($topGenModels) {
            $g = $topGenModels->get($r->generic_id);
            if ($g) {
                $g->medicines_count = (int) $r->total;
            }
            return $g;
        })->filter()->values();

        $priceStats = Medicine::where('company_id', $company->id)
            ->where('is_published', true)
            ->where('is_veterinary', false)
            ->whereNotNull('unit_price')
            ->selectRaw('MIN(unit_price) as min_price, MAX(unit_price) as max_price')
            ->first();

        $genericCount = Medicine::where('company_id', $company->id)
            ->where('is_veterinary', false)
            ->whereNotNull('generic_id')
            ->distinct('generic_id')
            ->count('generic_id');

        $otherCompanies = MedicineCompany::withCount('medicines')
            ->where('id', '!=', $company->id)
            ->orderByDesc('medicines_count')
            ->take(8)
            ->get();

        $pricedCountsByGeneric = $this->pricedCountsForSameVariant($popularMeds);

        return view('medicines.company', compact(
            'company',
            'popularMeds',
            'allProducts',
            'dosageFormCounts',
            'topGenerics',
            'priceStats',
            'genericCount',
            'otherCompanies',
            'pricedCountsByGeneric'
        ));
    }

    /**
     * Autocomplete API for Hero Search (/api/medicines/autocomplete)
     */
    public function autocomplete(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = $request->query('type', 'brand');

        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $isBn = $request->query('locale') === 'bn';
        $routeName = $isBn ? 'bn.medicines.show' : 'medicines.show';

        $query = Medicine::with(['company:id,name,name_bn,short_name', 'generic:id,name,name_bn'])
            ->where('is_published', true)
            ->where('is_veterinary', false);

        if ($type === 'generic') {
            $query->where(function ($sub) use ($q) {
                $sub->where('generic_name_raw', 'like', "%{$q}%")
                    ->orWhere('generic_base_name', 'like', "%{$q}%");
            });
        } elseif ($type === 'company') {
            $query->where('company_name_raw', 'like', "%{$q}%");
        } else {
            $query->where(function ($sub) use ($q) {
                $sub->where('brand_name', 'like', "%{$q}%")
                    ->orWhere('generic_name_raw', 'like', "%{$q}%")
                    ->orWhere('company_name_raw', 'like', "%{$q}%");
            });
        }

        $items = $query->orderByRaw("CASE WHEN brand_name LIKE ? THEN 0 ELSE 1 END", [$q . '%'])
            ->orderByRaw('unit_price IS NULL ASC')
            ->take(6)
            ->get()
            ->map(fn (Medicine $m) => [
                'brand_name' => $m->brand_name,
                'generic' => $m->generic_base_name ?: $m->generic_name_raw,
                'strength' => $m->strength,
                'dosage_form' => $m->dosage_form,
                'company' => $m->company?->short_name ?: $m->company_name_raw,
                'unit_price' => $m->unit_price !== null ? (float) $m->unit_price : null,
                'url' => route($routeName, $m->slug),
            ]);

        return response()->json(['items' => $items]);
    }

    /**
     * Future-ready Read-Only DGDA-Direct API v1 (/api/v1/medicines)
     */
    public function apiV1Index(Request $request)
    {
        $query = Medicine::with(['category:id,name,slug', 'company:id,name,short_name,slug', 'generic:id,name,slug'])
            ->where('is_published', true)
            ->where('is_veterinary', $request->boolean('veterinary', false));

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('brand_name', 'like', "%{$search}%")
                    ->orWhere('generic_name_raw', 'like', "%{$search}%")
                    ->orWhere('company_name_raw', 'like', "%{$search}%")
                    ->orWhere('dar_no', 'like', "%{$search}%");
            });
        }
        if ($generic = trim((string) $request->query('generic', ''))) {
            $query->where('generic_name_raw', 'like', "%{$generic}%");
        }
        if ($company = trim((string) $request->query('company', ''))) {
            $query->where('company_name_raw', 'like', "%{$company}%");
        }
        if ($category = trim((string) $request->query('category', ''))) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $category));
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 25)));
        $paginator = $query->orderBy('brand_name')->paginate($perPage);

        return response()->json([
            'source' => 'DGDA Official Register (via DoctorBD24)',
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
            'data' => $paginator->getCollection()->map(fn (Medicine $m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'category' => $m->category?->slug,
                'brand_name' => $m->brand_name,
                'generic' => $m->generic_base_name ?: $m->generic_name_raw,
                'generic_with_strength' => $m->generic_name_raw,
                'strength' => $m->strength,
                'dosage_form' => $m->dosage_form,
                'company' => $m->company_name_raw,
                'dar_no' => $m->dar_no,
                'pack_size' => $m->pack_size,
                'unit_price_bdt' => $m->unit_price !== null ? (float) $m->unit_price : null,
                'price_status' => $m->price_status,
                'dgda_status' => $m->showsPublicRemovedBadge() ? 'removed_from_dgda' : 'active',
                'dgda_url' => $m->dgda_url,
                'last_checked_at' => $m->dgda_last_checked_at?->toIso8601String(),
            ]),
        ]);
    }

    protected function applyModelSeo($model, bool $isBn, string $defaultTitle, string $defaultDesc, string $ogType = 'website'): void
    {
        $title = ($isBn ? ($model->seo_title_bn ?: null) : ($model->seo_title ?: null)) ?: $defaultTitle;
        $desc = ($isBn ? ($model->seo_description_bn ?: null) : ($model->seo_description ?: null)) ?: $defaultDesc;
        $keywords = $isBn ? ($model->seo_keywords_bn ?: $model->seo_keywords) : $model->seo_keywords;
        $canonical = !empty($model->canonical_url) ? $model->canonical_url : url()->current();

        SEOTools::setTitle($title);
        SEOTools::setDescription($desc);
        SEOTools::setCanonical($canonical);
        SEOTools::opengraph()->setUrl($canonical);
        SEOTools::opengraph()->addProperty('type', $ogType);

        if (!empty($keywords)) {
            $kwArray = array_values(array_filter(array_map('trim', explode(',', (string) $keywords))));
            if (!empty($kwArray)) {
                SEOTools::metatags()->setKeywords($kwArray);
            }
        }

        if (!empty($model->og_image)) {
            $ogUrl = str_starts_with($model->og_image, 'http')
                ? $model->og_image
                : url(str_starts_with($model->og_image, '/') ? $model->og_image : asset('storage/' . $model->og_image));
            SEOTools::opengraph()->addImage($ogUrl);
            SEOTools::twitter()->setImage($ogUrl);
        }
    }

    /**
     * Count priced medicines sharing exact same generic_id + normalized strength + normalized dosage_form + human/vet.
     * Keyed by medicine ID for O(1) lookup on cards.
     */
    protected function pricedCountsForSameVariant($medicines): array
    {
        $collection = collect($medicines)->filter(fn ($m) => $m && $m->generic_id);
        if ($collection->isEmpty()) {
            return [];
        }

        $genericIds = $collection->pluck('generic_id')->unique()->all();
        $rows = Medicine::where('is_published', true)
            ->whereIn('generic_id', $genericIds)
            ->whereNotNull('unit_price')
            ->select('generic_id', 'is_veterinary', DB::raw('LOWER(TRIM(COALESCE(strength, \'\'))) as s'), DB::raw('LOWER(TRIM(COALESCE(dosage_form, \'\'))) as f'), DB::raw('COUNT(*) as total'))
            ->groupBy('generic_id', 'is_veterinary', 's', 'f')
            ->get();

        $bucket = [];
        foreach ($rows as $r) {
            $k = $r->generic_id . '|' . ($r->is_veterinary ? '1' : '0') . '|' . $r->s . '|' . $r->f;
            $bucket[$k] = (int) $r->total;
        }

        $result = [];
        foreach ($collection as $m) {
            $k = $m->generic_id . '|' . ($m->is_veterinary ? '1' : '0') . '|' . mb_strtolower(trim((string) $m->strength)) . '|' . mb_strtolower(trim((string) $m->dosage_form));
            $result[$m->id] = $bucket[$k] ?? 0;
        }

        return $result;
    }

    protected function pricedCountsForGenerics(array $genericIds): array
    {
        if (empty($genericIds)) {
            return [];
        }

        return Medicine::where('is_published', true)
            ->whereIn('generic_id', $genericIds)
            ->whereNotNull('unit_price')
            ->select('generic_id', DB::raw('COUNT(*) as total'))
            ->groupBy('generic_id')
            ->pluck('total', 'generic_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    protected function sumMatchingForms($counts, array $keywords): int
    {
        $sum = 0;
        foreach ($counts as $formName => $total) {
            $lower = strtolower((string) $formName);
            foreach ($keywords as $kw) {
                if (str_contains($lower, $kw)) {
                    $sum += (int) $total;
                    break;
                }
            }
        }
        return $sum;
    }
}

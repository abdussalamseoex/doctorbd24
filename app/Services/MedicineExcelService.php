<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineBnDictionary;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\ResponseCache\Facades\ResponseCache;

class MedicineExcelService
{
    public const MODULES = [
        'generics' => 'Generics',
        'medicines' => 'Medicines',
        'companies' => 'Companies',
        'bn-dictionary' => 'Bangla Dictionary',
    ];

    /**
     * Normalized header aliases => DB field name per module.
     */
    private const GENERIC_HEADER_MAP = [
        'slug' => 'slug',
        'generic slug' => 'slug',
        'generic name en' => 'name',
        'generic name' => 'name',
        'name' => 'name',
        'generic name bn' => 'name_bn',
        'name bn' => 'name_bn',
        'medicine class en' => 'therapeutic_class',
        'therapeutic class' => 'therapeutic_class',
        'medicine class bn' => 'medicine_class_bn',
        'overview en' => 'overview',
        'overview' => 'overview',
        'overview bn' => 'bn_summary',
        'bn summary' => 'bn_summary',
        // 13 Clinical Sections (EN + BN)
        'uses en' => 'indication',
        'indication' => 'indication',
        'uses bn' => 'uses_bn',
        'how it works en' => 'pharmacology',
        'pharmacology' => 'pharmacology',
        'how it works bn' => 'how_it_works_bn',
        'dosage guide en' => 'dosage_adult',
        'dosage adult' => 'dosage_adult',
        'dosage guide bn' => 'dosage_guide_bn',
        'drug interactions en' => 'drug_interaction',
        'drug interaction' => 'drug_interaction',
        'drug interactions bn' => 'interactions_bn',
        'interactions bn' => 'interactions_bn',
        'who should avoid en' => 'contraindication',
        'contraindication' => 'contraindication',
        'who should avoid bn' => 'who_should_avoid_bn',
        'side effects en' => 'side_effects',
        'side effects' => 'side_effects',
        'side effects bn' => 'side_effects_bn',
        'pregnancy & breastfeeding en' => 'pregnancy',
        'pregnancy and breastfeeding en' => 'pregnancy',
        'pregnancy' => 'pregnancy',
        'pregnancy & breastfeeding bn' => 'pregnancy_lactation_bn',
        'pregnancy and breastfeeding bn' => 'pregnancy_lactation_bn',
        'pregnancy lactation bn' => 'pregnancy_lactation_bn',
        'precautions en' => 'precautions',
        'precautions' => 'precautions',
        'precautions bn' => 'precautions_bn',
        'special cases en' => 'special_cases_en',
        'special cases bn' => 'special_cases_bn',
        'overdose en' => 'overdose',
        'overdose' => 'overdose',
        'overdose bn' => 'overdose_bn',
        'storage en' => 'storage',
        'storage' => 'storage',
        'storage bn' => 'storage_bn',
        'composition & structure en' => 'composition_en',
        'composition and structure en' => 'composition_en',
        'composition en' => 'composition_en',
        'composition & structure bn' => 'composition_bn',
        'composition and structure bn' => 'composition_bn',
        'composition bn' => 'composition_bn',
        'quick tips en' => 'quick_tips_en',
        'quick tips bn' => 'quick_tips_bn',
        // Image & Alt
        'image file name' => 'image',
        'image filename' => 'image',
        'image' => 'image',
        'image alt en' => 'image_alt_en',
        'alt text en' => 'image_alt_en',
        'image alt bn' => 'image_alt_bn',
        'alt text bn' => 'image_alt_bn',
        // SEO
        'seo title' => 'seo_title',
        'seo title en' => 'seo_title',
        'seo title bn' => 'seo_title_bn',
        'seo description' => 'seo_description',
        'seo description en' => 'seo_description',
        'seo description bn' => 'seo_description_bn',
        'seo keywords' => 'seo_keywords',
        'seo keywords en' => 'seo_keywords',
        'seo keywords bn' => 'seo_keywords_bn',
        'og image' => 'og_image',
        'canonical url' => 'canonical_url',
        'canonical' => 'canonical_url',
        // Status
        'status' => 'content_status',
        'content status' => 'content_status',
    ];

    private const GENERIC_ARRAY_FIELDS = [
        'drug_interaction',
        'contraindication',
        'side_effects',
        'precautions',
    ];

    private const MEDICINE_HEADER_MAP = [
        'slug' => 'slug',
        'brand name' => 'brand_name',
        'brand name en' => 'brand_name',
        'brand name bn' => 'brand_name_bn',
        'strength' => 'strength',
        'dosage form' => 'dosage_form',
        'dosage form bn' => 'dosage_form_bn',
        'pack size' => 'pack_size',
        'mrp' => 'unit_price',
        'unit price' => 'unit_price',
        'price status' => 'price_status',
        'overview en' => 'overview_en',
        'overview bn' => 'overview_bn',
        'image file name' => 'image_file_name',
        'image filename' => 'image_file_name',
        'image' => 'image_file_name',
        'image alt en' => 'image_alt_en',
        'alt text en' => 'image_alt_en',
        'image alt bn' => 'image_alt_bn',
        'alt text bn' => 'image_alt_bn',
        'seo title' => 'seo_title',
        'seo title en' => 'seo_title',
        'seo title bn' => 'seo_title_bn',
        'seo description' => 'seo_description',
        'seo description en' => 'seo_description',
        'seo description bn' => 'seo_description_bn',
        'seo keywords' => 'seo_keywords',
        'seo keywords en' => 'seo_keywords',
        'seo keywords bn' => 'seo_keywords_bn',
        'og image' => 'og_image',
        'canonical url' => 'canonical_url',
        'canonical' => 'canonical_url',
        'status' => 'content_status',
        'content status' => 'content_status',
    ];

    private const COMPANY_HEADER_MAP = [
        'slug' => 'slug',
        'company name en' => 'name',
        'company name' => 'name',
        'name' => 'name',
        'company name bn' => 'name_bn',
        'name bn' => 'name_bn',
        'site/licence no' => 'dgda_license_no',
        'site/license no' => 'dgda_license_no',
        'dgda license no' => 'dgda_license_no',
        'licence no' => 'dgda_license_no',
        'license no' => 'dgda_license_no',
        'dgda license bio' => 'dgda_license_bio',
        'dgda license non bio' => 'dgda_license_non_bio',
        'license expiry date' => 'license_expiry_date',
        'address' => 'address',
        'website' => 'website',
        'seo title' => 'seo_title',
        'seo title en' => 'seo_title',
        'seo title bn' => 'seo_title_bn',
        'seo description' => 'seo_description',
        'seo description en' => 'seo_description',
        'seo description bn' => 'seo_description_bn',
        'seo keywords' => 'seo_keywords',
        'seo keywords en' => 'seo_keywords',
        'seo keywords bn' => 'seo_keywords_bn',
        'og image' => 'og_image',
        'canonical url' => 'canonical_url',
        'canonical' => 'canonical_url',
    ];

    private const DICT_HEADER_MAP = [
        'term en' => 'en_name',
        'english name' => 'en_name',
        'en name' => 'en_name',
        'term bn' => 'bn_name',
        'bengali name' => 'bn_name',
        'bn name' => 'bn_name',
        'type' => 'type',
        'notes' => 'notes',
    ];

    // ─────────────────────────────────────────────────────────────
    // 1. XLSX EXPORTS
    // ─────────────────────────────────────────────────────────────

    public function exportGenerics(array $filters = []): string
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $headers = [
            'SL',
            'Generic Name EN',
            'Generic Name BN',
            'Slug',
            'Category',
            'Brands Count',
            'EN Clinical Status',
            'BN Clinical Status',
            'Image Status',
            'SEO Status',
        ];

        // Aggregate brand counts & categories per generic in 1 fast query
        $metaRows = DB::table('medicines as m')
            ->leftJoin('medicine_categories as c', 'c.id', '=', 'm.category_id')
            ->where('m.is_published', true)
            ->whereNotNull('m.generic_id')
            ->groupBy('m.generic_id')
            ->select(
                'm.generic_id',
                DB::raw('COUNT(m.id) as brands_count'),
                DB::raw('GROUP_CONCAT(DISTINCT c.name) as category_names')
            )
            ->get()
            ->keyBy('generic_id');

        $query = MedicineGeneric::query()->orderBy('id');
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%"));
        }
        if (($filters['content'] ?? '') === 'filled') {
            $query->whereNotNull('indication')->where('indication', '!=', '');
        } elseif (($filters['content'] ?? '') === 'remaining') {
            $query->where(fn ($sub) => $sub->whereNull('indication')->orWhere('indication', '=', '')->orWhereNull('uses_bn')->orWhere('uses_bn', '=', ''));
        }

        $rows = [];
        $sl = 1;
        foreach ($query->cursor() as $g) {
            $meta = $metaRows[$g->id] ?? null;
            $enStatus = $this->computeClinicalStatus([$g->indication, $g->pharmacology, $g->dosage_adult, $g->side_effects, $g->storage]);
            $bnStatus = $this->computeClinicalStatus([$g->uses_bn, $g->how_it_works_bn, $g->dosage_guide_bn, $g->side_effects_bn, $g->storage_bn]);
            $imgStatus = (!empty($g->image) || !empty($g->og_image)) ? 'Added' : 'Missing';
            $seoStatus = (!empty($g->seo_title) && !empty($g->seo_description))
                ? 'Done'
                : ((!empty($g->seo_title) || !empty($g->seo_description) || !empty($g->seo_keywords)) ? 'Partial' : 'Remaining');

            $rows[] = [
                $sl++,
                $g->name,
                $g->name_bn ?? '',
                $g->slug,
                $meta?->category_names ?: 'Unassigned',
                (int) ($meta?->brands_count ?? 0),
                $enStatus,
                $bnStatus,
                $imgStatus,
                $seoStatus,
            ];
        }

        return $this->writeSpreadsheet('Generics', $headers, $rows, 'generics-export');
    }

    public function exportMedicines(array $filters = []): string
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(240);

        $headers = [
            'SL',
            'Brand Name',
            'Generic',
            'Strength',
            'Dosage Form',
            'Company',
            'DAR No',
            'MRP',
            'Price Status',
            'Slug',
            'Generic Slug',
        ];

        $query = DB::table('medicines as m')
            ->leftJoin('medicine_generics as g', 'g.id', '=', 'm.generic_id')
            ->leftJoin('medicine_companies as co', 'co.id', '=', 'm.company_id')
            ->select(
                'm.brand_name',
                'm.generic_base_name',
                'm.generic_name_raw',
                'g.name as generic_name',
                'g.slug as generic_slug',
                'm.strength',
                'm.dosage_form',
                'co.name as company_name',
                'm.company_name_raw',
                'm.dar_no',
                'm.unit_price',
                'm.price_status',
                'm.slug'
            )
            ->orderBy('m.id');

        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(function ($sub) use ($q) {
                $sub->where('m.brand_name', 'like', "%{$q}%")
                    ->orWhere('m.generic_name_raw', 'like', "%{$q}%")
                    ->orWhere('m.company_name_raw', 'like', "%{$q}%")
                    ->orWhere('m.dar_no', 'like', "%{$q}%");
            });
        }
        if (!empty($filters['category_id'])) {
            $query->where('m.category_id', (int) $filters['category_id']);
        }
        if (!empty($filters['price_status'])) {
            $query->where('m.price_status', $filters['price_status']);
        }
        if (!empty($filters['dgda_status'])) {
            $query->where('m.dgda_status', $filters['dgda_status']);
        }

        $rows = [];
        $sl = 1;
        foreach ($query->cursor() as $m) {
            $rows[] = [
                $sl++,
                $m->brand_name ?? '',
                $m->generic_name ?: ($m->generic_base_name ?: ($m->generic_name_raw ?? '')),
                $m->strength ?? '',
                $m->dosage_form ?? '',
                $m->company_name ?: ($m->company_name_raw ?? ''),
                $m->dar_no ?? '',
                $m->unit_price !== null ? (float) $m->unit_price : '',
                $m->price_status ?? '',
                $m->slug ?? '',
                $m->generic_slug ?? '',
            ];
        }

        return $this->writeSpreadsheet('Medicines', $headers, $rows, 'medicines-export');
    }

    public function exportCompanies(array $filters = []): string
    {
        @ini_set('memory_limit', '512M');

        $headers = [
            'SL',
            'Company Name EN',
            'Company Name BN',
            'Slug',
            'Site/Licence No',
            'Total Brands',
        ];

        $counts = DB::table('medicines')
            ->whereNotNull('company_id')
            ->groupBy('company_id')
            ->select('company_id', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'company_id');

        $query = MedicineCompany::query()->orderBy('id');
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where('name', 'like', "%{$q}%");
        }

        $rows = [];
        $sl = 1;
        foreach ($query->cursor() as $c) {
            $siteLic = $c->dgda_license_no ?: trim(implode(' / ', array_filter([$c->dgda_license_bio, $c->dgda_license_non_bio])));
            $rows[] = [
                $sl++,
                $c->name,
                $c->name_bn ?? '',
                $c->slug,
                $siteLic,
                (int) ($counts[$c->id] ?? 0),
            ];
        }

        return $this->writeSpreadsheet('Companies', $headers, $rows, 'companies-export');
    }

    public function exportBnDictionary(array $filters = []): string
    {
        @ini_set('memory_limit', '512M');

        $headers = ['Term EN', 'Term BN', 'Type'];

        $query = MedicineBnDictionary::query()->orderBy('type')->orderBy('en_name');
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $query->where('type', $filters['type']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(fn ($sub) => $sub->where('en_name', 'like', "%{$q}%")->orWhere('bn_name', 'like', "%{$q}%"));
        }

        $typeLabels = [
            'brand' => 'Brand',
            'generic' => 'Generic',
            'company' => 'Company',
            'dosage_form' => 'Dosage Form',
        ];

        $rows = [];
        foreach ($query->cursor() as $d) {
            $rows[] = [
                $d->en_name,
                $d->bn_name,
                $typeLabels[$d->type] ?? ucfirst((string) $d->type),
            ];
        }

        return $this->writeSpreadsheet('Bangla Dictionary', $headers, $rows, 'bn-dictionary-export');
    }

    public function exportImportTemplate(string $module): string
    {
        if ($module === 'generics') {
            $headers = [
                'Slug', 'Generic Name EN', 'Generic Name BN', 'Medicine Class EN', 'Medicine Class BN',
                'Overview EN', 'Overview BN',
                'Uses EN', 'Uses BN',
                'How It Works EN', 'How It Works BN',
                'Dosage Guide EN', 'Dosage Guide BN',
                'Drug Interactions EN', 'Drug Interactions BN',
                'Who Should Avoid EN', 'Who Should Avoid BN',
                'Side Effects EN', 'Side Effects BN',
                'Pregnancy & Breastfeeding EN', 'Pregnancy & Breastfeeding BN',
                'Precautions EN', 'Precautions BN',
                'Special Cases EN', 'Special Cases BN',
                'Overdose EN', 'Overdose BN',
                'Storage EN', 'Storage BN',
                'Composition & Structure EN', 'Composition & Structure BN',
                'Quick Tips EN', 'Quick Tips BN',
                'Image File Name', 'Image Alt EN', 'Image Alt BN',
                'SEO Title', 'SEO Title BN', 'SEO Description', 'SEO Description BN',
                'SEO Keywords', 'SEO Keywords BN', 'OG Image', 'Canonical URL', 'Status',
            ];
            $sample = MedicineGeneric::where(fn ($q) => $q->whereNull('indication')->orWhere('indication', '=', ''))
                ->orderBy('id')->limit(5)->get();
            if ($sample->isEmpty()) {
                $sample = MedicineGeneric::orderBy('id')->limit(3)->get();
            }
            $rows = [];
            foreach ($sample as $g) {
                $rows[] = [
                    $g->slug, $g->name, $g->name_bn ?? '', $g->therapeutic_class ?? '', $g->medicine_class_bn ?? '',
                    '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '',
                    '', '', '', '', '', '', '', '', '', '', '', 'Remaining',
                ];
            }
            return $this->writeSpreadsheet('Generics Import Template', $headers, $rows, 'generics-import-template');
        }

        if ($module === 'medicines') {
            $headers = [
                'Slug', 'Brand Name', 'Brand Name BN', 'Strength', 'Dosage Form', 'Dosage Form BN',
                'MRP', 'Price Status', 'Overview EN', 'Overview BN',
                'Image File Name', 'Image Alt EN', 'Image Alt BN',
                'SEO Title', 'SEO Title BN', 'SEO Description', 'SEO Description BN',
                'SEO Keywords', 'SEO Keywords BN', 'OG Image', 'Canonical URL', 'Status',
            ];
            $sample = Medicine::where('is_published', true)->orderBy('id')->limit(3)->get();
            $rows = [];
            foreach ($sample as $m) {
                $rows[] = [
                    $m->slug, $m->brand_name, $m->brand_name_bn ?? '', $m->strength ?? '', $m->dosage_form ?? '', $m->dosage_form_bn ?? '',
                    $m->unit_price ?? '', $m->price_status ?? '', '', '',
                    '', '', '', '', '', '', '', '', '', '', '', 'Remaining',
                ];
            }
            return $this->writeSpreadsheet('Medicines Import Template', $headers, $rows, 'medicines-import-template');
        }

        if ($module === 'companies') {
            $headers = [
                'Slug', 'Company Name EN', 'Company Name BN', 'Site/Licence No', 'License Expiry Date',
                'Address', 'Website', 'SEO Title', 'SEO Title BN', 'SEO Description', 'SEO Description BN',
                'SEO Keywords', 'SEO Keywords BN', 'OG Image', 'Canonical URL',
            ];
            $sample = MedicineCompany::orderBy('id')->limit(3)->get();
            $rows = [];
            foreach ($sample as $c) {
                $rows[] = [
                    $c->slug, $c->name, $c->name_bn ?? '', $c->dgda_license_no ?? '',
                    $c->license_expiry_date ? $c->license_expiry_date->format('Y-m-d') : '',
                    $c->address ?? '', $c->website ?? '', '', '', '', '', '', '', '', '',
                ];
            }
            return $this->writeSpreadsheet('Companies Import Template', $headers, $rows, 'companies-import-template');
        }

        $headers = ['Term EN', 'Term BN', 'Type'];
        $rows = [
            ['Paracetamol', 'প্যারাসিটামল', 'Generic'],
            ['Tablet', 'ট্যাবলেট', 'Dosage Form'],
        ];
        return $this->writeSpreadsheet('Dictionary Import Template', $headers, $rows, 'bn-dictionary-import-template');
    }

    // ─────────────────────────────────────────────────────────────
    // 2. XLSX IMPORT — PREVIEW & STRICT VALIDATION
    // ─────────────────────────────────────────────────────────────

    public function stageAndValidate(string $module, string $uploadedPath, string $originalName): array
    {
        if (!isset(self::MODULES[$module])) {
            throw new \InvalidArgumentException("Unsupported import module: {$module}");
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $spreadsheet = IOFactory::load($uploadedPath);
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) < 2) {
            throw new \RuntimeException('The uploaded XLSX file has no data rows (needs a header row plus at least 1 data row).');
        }

        $headerRow = array_shift($rawRows);
        $headerMap = match ($module) {
            'generics' => self::GENERIC_HEADER_MAP,
            'medicines' => self::MEDICINE_HEADER_MAP,
            'companies' => self::COMPANY_HEADER_MAP,
            'bn-dictionary' => self::DICT_HEADER_MAP,
        };

        $colIndexToField = [];
        foreach ($headerRow as $idx => $rawHeader) {
            $norm = $this->normalizeHeader((string) $rawHeader);
            if ($norm !== '' && isset($headerMap[$norm])) {
                $colIndexToField[$idx] = $headerMap[$norm];
            }
        }

        if (empty($colIndexToField)) {
            throw new \RuntimeException('No recognized column headers found. Please download and use the official Import Template.');
        }

        // Pre-index existing DB slugs for fast O(1) lookup
        $existingMap = [];
        if ($module === 'generics') {
            $existingMap = MedicineGeneric::query()->get()->keyBy('slug');
        } elseif ($module === 'medicines') {
            // Collect slugs from uploaded rows first so we never load all 56,590 models into RAM!
            $slugCol = array_search('slug', $colIndexToField, true);
            $uploadedSlugs = [];
            if ($slugCol !== false) {
                foreach ($rawRows as $r) {
                    $s = trim((string) ($r[$slugCol] ?? ''));
                    if ($s !== '') {
                        $uploadedSlugs[] = $s;
                    }
                }
            }
            $existingMap = !empty($uploadedSlugs)
                ? Medicine::whereIn('slug', array_unique($uploadedSlugs))->get()->keyBy('slug')
                : collect();
        } elseif ($module === 'companies') {
            $existingMap = MedicineCompany::query()->get()->keyBy('slug');
        } elseif ($module === 'bn-dictionary') {
            $existingMap = MedicineBnDictionary::query()->get()->keyBy(fn ($d) => $d->type . '|' . $d->en_key);
        }

        $seenKeys = [];
        $parsedRows = [];
        $validCount = 0;
        $updateCount = 0;
        $skipCount = 0;
        $errorCount = 0;

        foreach ($rawRows as $i => $raw) {
            $excelRowNum = $i + 2; // 1-based + header row

            // Skip completely blank lines
            $nonEmpty = array_filter($raw, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $data = [];
            foreach ($colIndexToField as $colIdx => $field) {
                $val = isset($raw[$colIdx]) ? trim((string) $raw[$colIdx]) : '';
                $data[$field] = $val;
            }

            $errors = [];
            $action = 'update'; // update | create | skip | error
            $targetId = null;
            $displayKey = '';
            $displayName = '';
            $fieldsToUpdate = [];

            if ($module === 'bn-dictionary') {
                $enName = $data['en_name'] ?? '';
                $bnName = $data['bn_name'] ?? '';
                $rawType = $data['type'] ?? '';
                $normType = $this->normalizeDictType($rawType);

                $displayKey = $enName ?: '(empty)';
                $displayName = $bnName ?: '(empty)';

                if ($enName === '') {
                    $errors[] = 'Term EN cannot be empty.';
                }
                if ($bnName === '') {
                    $errors[] = 'Term BN cannot be empty.';
                }
                if ($normType === null) {
                    $errors[] = "Invalid Type '{$rawType}'. Allowed: Brand, Generic, Company, Dosage Form.";
                }

                $dupKey = ($normType ?? '') . '|' . mb_strtolower($enName);
                if ($enName !== '' && $normType !== null) {
                    if (isset($seenKeys[$dupKey])) {
                        $errors[] = "Duplicate row (already seen at row #{$seenKeys[$dupKey]}).";
                    } else {
                        $seenKeys[$dupKey] = $excelRowNum;
                    }
                }

                if (empty($errors)) {
                    $existing = $existingMap[$dupKey] ?? null;
                    if ($existing) {
                        $targetId = $existing->id;
                        if (trim((string) $existing->bn_name) === $bnName && trim((string) $existing->en_name) === $enName) {
                            $action = 'skip';
                        } else {
                            $action = 'update';
                            $fieldsToUpdate = ['en_name' => $enName, 'bn_name' => $bnName, 'type' => $normType];
                        }
                    } else {
                        $action = 'create';
                        $fieldsToUpdate = ['en_name' => $enName, 'bn_name' => $bnName, 'type' => $normType];
                    }
                }
            } else {
                $slug = $data['slug'] ?? '';
                $nameField = $module === 'medicines' ? 'brand_name' : 'name';
                $nameVal = $data[$nameField] ?? null;
                $displayKey = $slug ?: '(empty slug)';
                $displayName = $nameVal !== null && $nameVal !== '' ? $nameVal : '';

                if ($slug === '') {
                    $errors[] = 'Slug is required and cannot be empty.';
                } else {
                    if (isset($seenKeys[$slug])) {
                        $errors[] = "Duplicate slug '{$slug}' (already seen at row #{$seenKeys[$slug]}).";
                    } else {
                        $seenKeys[$slug] = $excelRowNum;
                    }
                }

                // If the Name column exists in the sheet, it must not be blank
                if (array_key_exists($nameField, $data) && $data[$nameField] === '') {
                    $errors[] = 'Name cannot be empty.';
                }

                // Validate Status if provided
                if (isset($data['content_status']) && $data['content_status'] !== '') {
                    $stNorm = strtolower($data['content_status']);
                    if (!in_array($stNorm, ['done', 'remaining'], true)) {
                        $errors[] = "Invalid Status '{$data['content_status']}'. Allowed: Done or Remaining.";
                    } else {
                        $data['content_status'] = ucfirst($stNorm);
                    }
                }

                // Block external image URLs (no copying images from other websites!)
                $imgField = $module === 'medicines' ? 'image_file_name' : 'image';
                if (!empty($data[$imgField]) && preg_match('#^https?://#i', $data[$imgField])) {
                    $errors[] = 'External image URLs are not allowed. Use a local filename only (upload via Image ZIP).';
                }
                if (!empty($data['og_image']) && preg_match('#^https?://#i', $data['og_image']) && !str_contains($data['og_image'], 'doctorbd24.com')) {
                    $errors[] = 'External OG image URLs from other websites are not allowed.';
                }

                // Validate MRP numeric for medicines
                if ($module === 'medicines' && isset($data['unit_price']) && $data['unit_price'] !== '') {
                    if (!is_numeric($data['unit_price']) || (float) $data['unit_price'] < 0) {
                        $errors[] = "Invalid MRP '{$data['unit_price']}' (must be a non-negative number).";
                    }
                }

                // Must match an existing DB row by slug
                $existing = $slug !== '' ? ($existingMap[$slug] ?? null) : null;
                if ($slug !== '' && !$existing) {
                    $errors[] = "Invalid slug '{$slug}': record not found in database.";
                }

                if ($existing && $displayName === '') {
                    $displayName = (string) ($existing->{$nameField} ?? '');
                }

                if (empty($errors) && $existing) {
                    $targetId = $existing->id;
                    foreach ($data as $field => $val) {
                        if ($field === 'slug' || $val === '') {
                            continue;
                        }
                        if ($module === 'generics' && in_array($field, self::GENERIC_ARRAY_FIELDS, true)) {
                            $parsedArr = $this->parseListValue($val);
                            if (!empty($parsedArr)) {
                                $fieldsToUpdate[$field] = $parsedArr;
                            }
                        } elseif ($module === 'medicines' && $field === 'image_file_name') {
                            $cleanName = basename($val);
                            $fieldsToUpdate['image_file_name'] = $cleanName;
                        } elseif ($module === 'medicines' && $field === 'unit_price') {
                            $fieldsToUpdate['unit_price'] = round((float) $val, 2);
                        } else {
                            $fieldsToUpdate[$field] = $val;
                        }
                    }

                    if (empty($fieldsToUpdate)) {
                        $action = 'skip';
                    }
                }
            }

            if (!empty($errors)) {
                $action = 'error';
                $errorCount++;
            } else {
                $validCount++;
                if ($action === 'skip') {
                    $skipCount++;
                } else {
                    $updateCount++;
                }
            }

            $parsedRows[] = [
                'row_num' => $excelRowNum,
                'action' => $action,
                'target_id' => $targetId,
                'key' => $displayKey,
                'name' => $displayName,
                'fields_count' => count($fieldsToUpdate),
                'fields_preview' => array_keys($fieldsToUpdate),
                'payload' => $fieldsToUpdate,
                'errors' => $errors,
            ];
        }

        $token = Str::uuid()->toString();
        $stagedDir = storage_path('app/medicine_imports/staged');
        if (!is_dir($stagedDir)) {
            mkdir($stagedDir, 0755, true);
        }

        $summary = [
            'token' => $token,
            'module' => $module,
            'original_name' => $originalName,
            'created_at' => now()->toDateTimeString(),
            'total_rows' => count($parsedRows),
            'valid_count' => $validCount,
            'update_count' => $updateCount,
            'skip_count' => $skipCount,
            'error_count' => $errorCount,
            'can_import' => $errorCount === 0 && $updateCount > 0,
            'rows' => $parsedRows,
        ];

        file_put_contents($stagedDir . "/{$token}.json", json_encode($summary, JSON_UNESCAPED_UNICODE));

        return $summary;
    }

    public function loadStagedPreview(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9\-]{36}$/i', $token)) {
            return null;
        }
        $path = storage_path("app/medicine_imports/staged/{$token}.json");
        if (!is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : null;
    }

    // ─────────────────────────────────────────────────────────────
    // 3. COMMIT IMPORT WITH AUTO-BACKUP & ROLLBACK
    // ─────────────────────────────────────────────────────────────

    public function commitStagedImport(string $token, ?int $userId = null): array
    {
        $staged = $this->loadStagedPreview($token);
        if (!$staged) {
            throw new \RuntimeException('Staged import session expired or not found. Please upload the XLSX file again.');
        }

        if (($staged['error_count'] ?? 0) > 0 || empty($staged['can_import'])) {
            throw new \RuntimeException('Import blocked: fix all highlighted validation errors before importing.');
        }

        $module = $staged['module'];
        $rows = $staged['rows'] ?? [];
        $targetIds = array_values(array_unique(array_filter(array_column($rows, 'target_id'))));

        // 1. AUTO-BACKUP existing affected rows before modifying anything
        $backupId = $this->createBackup($module, $targetIds, $staged['original_name'] ?? 'import.xlsx', $userId);

        $updated = 0;
        $skipped = 0;
        $errors = 0;
        $createdDictIds = [];

        DB::transaction(function () use ($module, $rows, &$updated, &$skipped, &$createdDictIds) {
            foreach ($rows as $r) {
                if ($r['action'] === 'skip') {
                    $skipped++;
                    continue;
                }
                $payload = $r['payload'] ?? [];
                if (empty($payload)) {
                    $skipped++;
                    continue;
                }

                if ($module === 'generics') {
                    $g = MedicineGeneric::find($r['target_id']);
                    if (!$g) {
                        $skipped++;
                        continue;
                    }
                    $g->fill($payload);
                    $g->save();
                    $updated++;
                } elseif ($module === 'medicines') {
                    $m = Medicine::find($r['target_id']);
                    if (!$m) {
                        $skipped++;
                        continue;
                    }
                    if (isset($payload['image_file_name'])) {
                        $imgPath = 'medicines/brands/' . basename($payload['image_file_name']);
                        $existingImgs = is_array($m->images) ? $m->images : [];
                        if (!in_array($imgPath, $existingImgs, true)) {
                            array_unshift($existingImgs, $imgPath);
                        }
                        $payload['images'] = $existingImgs;
                        unset($payload['image_file_name']);
                    }
                    $m->fill($payload);
                    $m->save();
                    $updated++;
                } elseif ($module === 'companies') {
                    $c = MedicineCompany::find($r['target_id']);
                    if (!$c) {
                        $skipped++;
                        continue;
                    }
                    $c->fill($payload);
                    $c->save();
                    $updated++;
                } elseif ($module === 'bn-dictionary') {
                    $enKey = mb_strtolower(trim((string) $payload['en_name']));
                    $existing = MedicineBnDictionary::where('type', $payload['type'])
                        ->where('en_key', $enKey)
                        ->first();
                    if ($existing) {
                        $existing->update([
                            'en_name' => $payload['en_name'],
                            'bn_name' => $payload['bn_name'],
                            'is_verified' => true,
                        ]);
                    } else {
                        $created = MedicineBnDictionary::create([
                            'type' => $payload['type'],
                            'en_key' => $enKey,
                            'en_name' => $payload['en_name'],
                            'bn_name' => $payload['bn_name'],
                            'is_verified' => true,
                        ]);
                        $createdDictIds[] = $created->id;
                    }
                    $updated++;
                }
            }
        });

        // Attach created dictionary IDs to backup so rollback can remove them too
        if (!empty($createdDictIds)) {
            $this->appendCreatedIdsToBackup($backupId, $createdDictIds);
        }

        // Remove staged file
        @unlink(storage_path("app/medicine_imports/staged/{$token}.json"));

        $this->flushMedicineCaches();

        return [
            'backup_id' => $backupId,
            'module' => $module,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
            'total' => count($rows),
        ];
    }

    public function createBackup(string $module, array $ids, string $sourceLabel, ?int $userId = null): string
    {
        $dir = storage_path('app/medicine_backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $table = $this->tableForModule($module);
        $snapshotRows = !empty($ids)
            ? DB::table($table)->whereIn('id', $ids)->get()->map(fn ($r) => (array) $r)->all()
            : [];

        $backupId = $module . '_' . now()->format('Ymd_His') . '_' . Str::lower(Str::random(6));
        $payload = [
            'backup_id' => $backupId,
            'module' => $module,
            'table' => $table,
            'source' => $sourceLabel,
            'user_id' => $userId,
            'created_at' => now()->toDateTimeString(),
            'row_count' => count($snapshotRows),
            'created_ids' => [],
            'rows' => $snapshotRows,
        ];

        file_put_contents($dir . "/{$backupId}.json", json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $backupId;
    }

    private function appendCreatedIdsToBackup(string $backupId, array $createdIds): void
    {
        $path = storage_path("app/medicine_backups/{$backupId}.json");
        if (!is_file($path)) {
            return;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (is_array($data)) {
            $data['created_ids'] = $createdIds;
            file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE));
        }
    }

    public function listBackups(int $limit = 15): array
    {
        $dir = storage_path('app/medicine_backups');
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . '/*.json') ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $list = [];
        foreach (array_slice($files, 0, $limit) as $f) {
            $data = json_decode((string) file_get_contents($f), true);
            if (!is_array($data)) {
                continue;
            }
            $list[] = [
                'backup_id' => $data['backup_id'] ?? basename($f, '.json'),
                'module' => $data['module'] ?? 'unknown',
                'source' => $data['source'] ?? '',
                'created_at' => $data['created_at'] ?? date('Y-m-d H:i:s', filemtime($f)),
                'row_count' => (int) ($data['row_count'] ?? 0),
                'created_count' => count($data['created_ids'] ?? []),
            ];
        }

        return $list;
    }

    public function restoreBackup(string $backupId): array
    {
        if (!preg_match('/^[a-z0-9_\-]+$/i', $backupId)) {
            throw new \InvalidArgumentException('Invalid backup ID.');
        }

        $path = storage_path("app/medicine_backups/{$backupId}.json");
        if (!is_file($path)) {
            throw new \RuntimeException("Backup '{$backupId}' not found.");
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data) || empty($data['table'])) {
            throw new \RuntimeException('Backup file is corrupted.');
        }

        $table = $data['table'];
        $rows = $data['rows'] ?? [];
        $createdIds = $data['created_ids'] ?? [];
        $restored = 0;
        $removed = 0;

        DB::transaction(function () use ($table, $rows, $createdIds, &$restored, &$removed) {
            foreach ($rows as $row) {
                if (!isset($row['id'])) {
                    continue;
                }
                $id = $row['id'];
                $update = $row;
                unset($update['id']);
                DB::table($table)->where('id', $id)->update($update);
                $restored++;
            }

            if (!empty($createdIds)) {
                $removed = DB::table($table)->whereIn('id', $createdIds)->delete();
            }
        });

        $this->flushMedicineCaches();

        return [
            'backup_id' => $backupId,
            'module' => $data['module'] ?? '',
            'restored' => $restored,
            'removed' => $removed,
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────

    private function writeSpreadsheet(string $sheetTitle, array $headers, array $rows, string $filePrefix): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($sheetTitle, 0, 31));

        $sheet->fromArray($headers, null, 'A1');
        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0A2A44']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastCol}1");

        // Set practical column widths (avoid expensive autoSize across 56k rows)
        for ($c = 1; $c <= count($headers); $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $headerLen = strlen((string) $headers[$c - 1]);
            $sheet->getColumnDimension($colLetter)->setWidth(max(14, min(36, $headerLen + 8)));
        }

        $exportDir = storage_path('app/medicine_exports');
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }

        $filePath = $exportDir . '/' . $filePrefix . '-' . now()->format('Y-m-d_His') . '-' . Str::random(4) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }

    private function computeClinicalStatus(array $fields): string
    {
        $filled = 0;
        foreach ($fields as $f) {
            if (is_array($f) ? count($f) > 0 : trim((string) $f) !== '') {
                $filled++;
            }
        }
        if ($filled === count($fields)) {
            return 'Done';
        }
        return $filled > 0 ? 'Partial' : 'Remaining';
    }

    private function normalizeHeader(string $raw): string
    {
        $s = strtolower(trim($raw));
        $s = preg_replace('/[_\-]+/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim((string) $s);
    }

    private function normalizeDictType(string $raw): ?string
    {
        $s = strtolower(trim($raw));
        return match ($s) {
            'brand', 'brands' => 'brand',
            'generic', 'generics' => 'generic',
            'company', 'companies' => 'company',
            'dosage form', 'dosage_form', 'dosage forms', 'form' => 'dosage_form',
            default => null,
        };
    }

    private function parseListValue(string $val): array
    {
        $trimmed = trim($val);
        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
        }
        $lines = preg_split('/\r\n|\r|\n/', $trimmed) ?: [];
        $out = [];
        foreach ($lines as $ln) {
            $ln = trim(ltrim(trim($ln), "•-* \t"));
            if ($ln !== '') {
                $out[] = $ln;
            }
        }
        return $out;
    }

    private function tableForModule(string $module): string
    {
        return match ($module) {
            'generics' => 'medicine_generics',
            'medicines' => 'medicines',
            'companies' => 'medicine_companies',
            'bn-dictionary' => 'medicine_bn_dictionaries',
            default => throw new \InvalidArgumentException("Unknown module: {$module}"),
        };
    }

    public function flushMedicineCaches(): void
    {
        Cache::forget('medicines_index_payload_v1');
        Cache::forget('medicines_all_sidebar_v1_human');
        Cache::forget('medicines_all_sidebar_v1_vet');
        Cache::forget('medicine_bn_dict_cache_v1');
        if (class_exists(ResponseCache::class)) {
            try {
                ResponseCache::clear();
            } catch (\Throwable $e) {
                // Ignore if response cache store unavailable
            }
        }
    }
}

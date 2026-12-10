<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineBnDictionary;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MedicineBanglaDictionaryService
{
    protected const CACHE_KEY = 'medicine_bn_dictionary_map_v1';

    /** @var array<string, array<string, string>>|null */
    protected static ?array $memoryMap = null;

    /**
     * Resolve Bengali name with priority:
     * 1. Explicit model *_bn value (if provided)
     * 2. Master Dictionary exact lookup
     * 3. For generics with "+", resolve each component via dictionary/transliterator
     * 4. Smart Bangla pharma transliterator fallback
     */
    public function resolve(string $type, ?string $enName, ?string $explicitBn = null): string
    {
        $explicitBn = trim((string) $explicitBn);
        if ($explicitBn !== '') {
            return $explicitBn;
        }

        $enName = trim((string) $enName);
        if ($enName === '') {
            return '';
        }

        $map = $this->getMap();
        $key = MedicineBnDictionary::normalizeKey($enName);

        if (isset($map[$type][$key]) && $map[$type][$key] !== '') {
            return $map[$type][$key];
        }

        // For combination generics (e.g. "Paracetamol + Caffeine"), resolve each part cleanly
        if ($type === 'generic' && str_contains($enName, '+')) {
            $parts = array_filter(array_map('trim', explode('+', $enName)));
            $bnParts = array_map(function ($p) use ($map) {
                $pk = MedicineBnDictionary::normalizeKey($p);
                return $map['generic'][$pk] ?? $this->transliterateToBangla($p, 'generic');
            }, $parts);
            return implode(' + ', $bnParts);
        }

        return $this->transliterateToBangla($enName, $type);
    }

    /**
     * Shortcut helpers for Blade views & models.
     */
    public function brand(Medicine $medicine): string
    {
        return $this->resolve('brand', $medicine->brand_name, $medicine->brand_name_bn);
    }

    public function dosageForm(Medicine $medicine): string
    {
        return $this->resolve('dosage_form', $medicine->dosage_form, $medicine->dosage_form_bn);
    }

    public function generic(?MedicineGeneric $generic, ?string $fallbackRaw = null): string
    {
        if ($generic) {
            return $this->resolve('generic', $generic->name, $generic->name_bn);
        }
        return $this->resolve('generic', $fallbackRaw);
    }

    public function company(?MedicineCompany $company, ?string $fallbackRaw = null): string
    {
        if ($company) {
            return $this->resolve('company', $company->name, $company->name_bn);
        }
        return $this->resolve('company', $fallbackRaw);
    }

    public function flushCache(): void
    {
        self::$memoryMap = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Load dictionary map grouped by [type => [en_key => bn_name]].
     */
    public function getMap(): array
    {
        if (self::$memoryMap !== null) {
            return self::$memoryMap;
        }

        self::$memoryMap = Cache::remember(self::CACHE_KEY, 3600, function () {
            $grouped = [
                'brand' => [],
                'generic' => [],
                'company' => [],
                'dosage_form' => [],
            ];

            if (!\Illuminate\Support\Facades\Schema::hasTable('medicine_bn_dictionaries')) {
                return $grouped;
            }

            foreach (MedicineBnDictionary::select('type', 'en_key', 'bn_name')->cursor() as $row) {
                $grouped[$row->type][$row->en_key] = $row->bn_name;
            }

            return $grouped;
        });

        return self::$memoryMap;
    }

    /**
     * Seed curated, verified Bangladeshi pharma Bengali dictionary terms (never overwrites admin-verified rows).
     */
    public function seedCuratedDictionary(): array
    {
        $seeds = [
            'dosage_form' => self::curatedDosageForms(),
            'company' => self::curatedCompanies(),
            'generic' => self::curatedGenerics(),
            'brand' => self::curatedBrands(),
        ];

        $inserted = 0;
        $updated = 0;

        foreach ($seeds as $type => $items) {
            foreach ($items as $en => $bn) {
                $key = MedicineBnDictionary::normalizeKey($en);
                $existing = MedicineBnDictionary::where('type', $type)->where('en_key', $key)->first();
                if (!$existing) {
                    MedicineBnDictionary::create([
                        'type' => $type,
                        'en_key' => $key,
                        'en_name' => $en,
                        'bn_name' => $bn,
                        'is_verified' => true,
                        'notes' => 'Curated Master Seed',
                    ]);
                    $inserted++;
                } elseif (!$existing->is_verified) {
                    $existing->update([
                        'bn_name' => $bn,
                        'is_verified' => true,
                    ]);
                    $updated++;
                }
            }
        }

        $this->flushCache();
        return ['inserted' => $inserted, 'updated' => $updated];
    }

    /**
     * Auto-populate missing dictionary entries & missing *_bn columns on Companies, Generics, Dosage Forms, and Brands.
     */
    public function autoFillAll(bool $syncToModels = true): array
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA busy_timeout = 15000;');
        }

        $this->seedCuratedDictionary();
        $map = $this->getMap();
        $now = now();
        $stats = [
            'dosage_forms_added' => 0,
            'companies_filled' => 0,
            'generics_filled' => 0,
            'medicines_dosage_filled' => 0,
            'medicines_brand_filled' => 0,
        ];

        $toInsert = [];

        // 1. Distinct dosage forms from medicines -> dictionary
        $dosageForms = Medicine::whereNotNull('dosage_form')
            ->where('dosage_form', '!=', '')
            ->distinct()
            ->pluck('dosage_form');

        foreach ($dosageForms as $df) {
            $df = trim($df);
            $key = MedicineBnDictionary::normalizeKey($df);
            if (!isset($map['dosage_form'][$key])) {
                $bn = $this->transliterateToBangla($df, 'dosage_form');
                $toInsert[] = ['type' => 'dosage_form', 'en_key' => $key, 'en_name' => $df, 'bn_name' => $bn, 'is_verified' => false, 'created_at' => $now, 'updated_at' => $now];
                $map['dosage_form'][$key] = $bn;
                $stats['dosage_forms_added']++;
            }
        }

        // 2. Companies -> dictionary + name_bn
        $companies = MedicineCompany::select('id', 'name', 'name_bn')->get();
        foreach ($companies as $comp) {
            $key = MedicineBnDictionary::normalizeKey($comp->name);
            $bn = $map['company'][$key] ?? $this->transliterateToBangla($comp->name, 'company');
            if (!isset($map['company'][$key])) {
                $toInsert[] = ['type' => 'company', 'en_key' => $key, 'en_name' => $comp->name, 'bn_name' => $bn, 'is_verified' => false, 'created_at' => $now, 'updated_at' => $now];
                $map['company'][$key] = $bn;
            }
            if ($syncToModels && empty($comp->name_bn)) {
                MedicineCompany::where('id', $comp->id)->update(['name_bn' => $bn]);
                $stats['companies_filled']++;
            }
        }

        // 3. Generics -> dictionary + name_bn
        $generics = MedicineGeneric::select('id', 'name', 'name_bn')->get();
        foreach ($generics as $gen) {
            $key = MedicineBnDictionary::normalizeKey($gen->name);
            $bn = $map['generic'][$key] ?? $this->resolve('generic', $gen->name);
            if (!isset($map['generic'][$key])) {
                $toInsert[] = ['type' => 'generic', 'en_key' => $key, 'en_name' => $gen->name, 'bn_name' => $bn, 'is_verified' => false, 'created_at' => $now, 'updated_at' => $now];
                $map['generic'][$key] = $bn;
            }
            if ($syncToModels && empty($gen->name_bn)) {
                MedicineGeneric::where('id', $gen->id)->update(['name_bn' => $bn]);
                $stats['generics_filled']++;
            }
        }

        // Batch insert new dictionary rows safely
        foreach (array_chunk($toInsert, 200) as $chunk) {
            DB::table('medicine_bn_dictionaries')->insertOrIgnore($chunk);
        }

        // 4. Bulk-fill medicines.dosage_form_bn & curated brand_name_bn via fast SQL
        if ($syncToModels) {
            foreach ($map['dosage_form'] as $key => $bnVal) {
                $affected = Medicine::whereNull('dosage_form_bn')
                    ->whereRaw('LOWER(TRIM(dosage_form)) = ?', [$key])
                    ->update(['dosage_form_bn' => $bnVal]);
                $stats['medicines_dosage_filled'] += $affected;
            }

            foreach ($map['brand'] as $key => $bnVal) {
                $affected = Medicine::whereNull('brand_name_bn')
                    ->whereRaw('LOWER(TRIM(brand_name)) = ?', [$key])
                    ->update(['brand_name_bn' => $bnVal]);
                $stats['medicines_brand_filled'] += $affected;
            }
        }

        $this->flushCache();
        return $stats;
    }

    /**
     * Propagate an updated dictionary entry to matching DB records.
     */
    public function propagateEntry(MedicineBnDictionary $entry): int
    {
        $this->flushCache();
        $key = $entry->en_key;
        $bn = $entry->bn_name;

        return match ($entry->type) {
            'brand' => Medicine::whereRaw('LOWER(TRIM(brand_name)) = ?', [$key])->update(['brand_name_bn' => $bn]),
            'dosage_form' => Medicine::whereRaw('LOWER(TRIM(dosage_form)) = ?', [$key])->update(['dosage_form_bn' => $bn]),
            'generic' => MedicineGeneric::whereRaw('LOWER(TRIM(name)) = ?', [$key])->update(['name_bn' => $bn]),
            'company' => MedicineCompany::whereRaw('LOWER(TRIM(name)) = ?', [$key])->update(['name_bn' => $bn]),
            default => 0,
        };
    }

    /**
     * Upsert a dictionary entry when Admin edits a Bengali name directly on a Medicine/Generic/Company form.
     */
    public function upsertFromAdminEdit(string $type, ?string $enName, ?string $bnName): void
    {
        $enName = trim((string) $enName);
        $bnName = trim((string) $bnName);
        if ($enName === '' || $bnName === '') {
            return;
        }

        MedicineBnDictionary::updateOrCreate(
            ['type' => $type, 'en_key' => MedicineBnDictionary::normalizeKey($enName)],
            ['en_name' => $enName, 'bn_name' => $bnName, 'is_verified' => true]
        );
        $this->flushCache();
    }

    /**
     * Format a medicine strength cleanly for Bengali UI (e.g. "250 mg" -> "২৫০ মি.গ্রা.", NEVER "২৫০ মগ").
     */
    public function formatStrengthBangla(?string $strength): string
    {
        $s = trim((string) $strength);
        if ($s === '') {
            return '';
        }

        // Convert compound & simple units safely with word boundaries
        $unitReplacements = [
            '/\bmg\b/i' => 'মি.গ্রা.',
            '/\bmcg\b/i' => 'মাইক্রোগ্রাম',
            '/\bµg\b/iu' => 'মাইক্রোগ্রাম',
            '/\bug\b/i' => 'মাইক্রোগ্রাম',
            '/\bml\b/i' => 'মি.লি.',
            '/\bgm\b/i' => 'গ্রাম',
            '/\bkg\b/i' => 'কেজি',
            '/\bltr\b/i' => 'লিটার',
            '/\blitres?\b/i' => 'লিটার',
            '/\biu\b/i' => 'আইইউ',
            '/\bmeq\b/i' => 'মি.ইকু.',
            '/\bmmol\b/i' => 'মিলিমোল',
            '/\bmillion\b/i' => 'মিলিয়ন',
            '/\bbillion\b/i' => 'বিলিয়ন',
            '/\bunits?\b/i' => 'ইউনিট',
            '/\b(g)\b/i' => 'গ্রাম',
            '/\b(l)\b/i' => 'লিটার',
            '/\bw\/v\b/i' => 'ডব্লিউ/ভি',
            '/\bw\/w\b/i' => 'ডব্লিউ/ডব্লিউ',
        ];
        // Insert space between attached digit+unit like "250mg" -> "250 mg"
        $s = preg_replace('/(\d)(mg|mcg|µg|ug|ml|gm|kg|iu|meq|mmol)\b/iu', '$1 $2', $s);
        foreach ($unitReplacements as $pat => $rep) {
            $s = preg_replace($pat, $rep, $s);
        }

        return $this->toBanglaDigits($s);
    }

    /**
     * Rebuild all auto-generated (non-verified) Bengali dictionary entries using the improved transliterator
     * and refresh auto-generated model *_bn fields cleanly.
     */
    public function rebuildAutoGeneratedEntries(): array
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA busy_timeout = 15000;');
        }

        // Fix curated dosage form edge cases (e.g. "Kg" -> "কেজি")
        MedicineBnDictionary::where('is_verified', false)->delete();
        $this->flushCache();

        // Clear non-verified company/generic/dosage_form *_bn so autoFillAll writes clean new values
        $verifiedCompanies = MedicineBnDictionary::where('type', 'company')->where('is_verified', true)->pluck('en_key')->flip();
        $verifiedGenerics = MedicineBnDictionary::where('type', 'generic')->where('is_verified', true)->pluck('en_key')->flip();

        foreach (MedicineCompany::select('id', 'name')->get() as $c) {
            if (!$verifiedCompanies->has(MedicineBnDictionary::normalizeKey($c->name))) {
                MedicineCompany::where('id', $c->id)->update(['name_bn' => null]);
            }
        }
        foreach (MedicineGeneric::select('id', 'name')->get() as $g) {
            if (!$verifiedGenerics->has(MedicineBnDictionary::normalizeKey($g->name))) {
                MedicineGeneric::where('id', $g->id)->update(['name_bn' => null]);
            }
        }
        Medicine::whereRaw("LOWER(TRIM(dosage_form)) = 'kg'")->update(['dosage_form_bn' => 'কেজি']);

        return $this->autoFillAll(true);
    }

    /**
     * Smart phonetic English-to-Bangla transliterator tuned for Bangladeshi pharmaceutical names.
     */
    public function transliterateToBangla(string $text, string $type = 'brand'): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        // Already contains Bengali characters? Return as-is
        if (preg_match('/[\x{0980}-\x{09FF}]/u', $text)) {
            return $text;
        }

        // Separate attached digits + pharma units first (e.g. "250mg" -> "250 mg", "5ml" -> "5 ml")
        $text = preg_replace('/(\d)(mg|mcg|µg|ug|ml|gm|kg|iu|meq|mmol)\b/iu', '$1 $2', $text);

        // Word-level common pharma, measurement units, single-letter prefixes & BD location replacements
        $wordMap = [
            // Measurement units (NEVER produce "মগ", "মল", "কগ")
            'mg' => 'মি.গ্রা.',
            'mcg' => 'মাইক্রোগ্রাম',
            'µg' => 'মাইক্রোগ্রাম',
            'ug' => 'মাইক্রোগ্রাম',
            'ml' => 'মি.লি.',
            'gm' => 'গ্রাম',
            'kg' => 'কেজি',
            'ltr' => 'লিটার',
            'litre' => 'লিটার',
            'litres' => 'লিটার',
            'iu' => 'আইইউ',
            'meq' => 'মি.ইকু.',
            'mmol' => 'মিলিমোল',
            // Standalone single-letter prefixes (e.g. "D Floxin" -> "ডি ফ্লক্সিন", NEVER "ড ফলোক্সিন")
            'a' => 'এ', 'b' => 'বি', 'c' => 'সি', 'd' => 'ডি', 'e' => 'ই',
            'f' => 'এফ', 'g' => 'জি', 'h' => 'এইচ', 'i' => 'আই', 'j' => 'জে',
            'k' => 'কে', 'l' => 'এল', 'm' => 'এম', 'n' => 'এন', 'o' => 'ও',
            'p' => 'পি', 'q' => 'কিউ', 'r' => 'আর', 's' => 'এস', 't' => 'টি',
            'u' => 'ইউ', 'v' => 'ভি', 'w' => 'ডব্লিউ', 'x' => 'এক্স', 'y' => 'ওয়াই', 'z' => 'জেড',
            'pharmaceuticals' => 'ফার্মাসিউটিক্যালস',
            'pharmaceutical' => 'ফার্মাসিউটিক্যাল',
            'pharma' => 'ফার্মা',
            'laboratories' => 'ল্যাবরেটরিজ',
            'laboratory' => 'ল্যাবরেটরি',
            'healthcare' => 'হেলথকেয়ার',
            'lifesciences' => 'লাইফসায়েন্সেস',
            'limited' => 'লিমিটেড',
            'ltd.' => 'লিমিটেড',
            'ltd' => 'লিমিটেড',
            'plc.' => 'পিএলসি',
            'plc' => 'পিএলসি',
            'pvt.' => 'প্রা.',
            'pvt' => 'প্রা.',
            'private' => 'প্রাইভেট',
            'bangladesh' => 'বাংলাদেশ',
            'industries' => 'ইন্ডাস্ট্রিজ',
            'chemical' => 'কেমিক্যাল',
            'chemicals' => 'কেমিক্যালস',
            'division' => 'ডিভিশন',
            'unit' => 'ইউনিট',
            'plant' => 'প্ল্যান্ট',
            'herbal' => 'হার্বাল',
            'unani' => 'ইউনানি',
            'ayurvedic' => 'আয়ুর্বেদিক',
            'homoeo' => 'হোমিও',
            'homoeopathic' => 'হোমিওপ্যাথিক',
            'biochemic' => 'বায়োকেমিক',
            'biotech' => 'বায়োটেক',
            'cephalosporins' => 'সেফালোস্পোরিনস',
            'cephalosporin' => 'সেফালোস্পোরিন',
            'formulations' => 'ফর্মুলেশনস',
            'vaccine' => 'ভ্যাকসিন',
            'drug' => 'ড্রাগ',
            'drugs' => 'ড্রাগস',
            'international' => 'ইন্টারন্যাশনাল',
            'company' => 'কোম্পানি',
            'co.' => 'কোং',
            'pabna' => 'পাবনা',
            'gazipur' => 'গাজীপুর',
            'tongi' => 'টঙ্গী',
            'mirpur' => 'মিরপুর',
            'dhaka' => 'ঢাকা',
            'narayanganj' => 'নারায়ণগঞ্জ',
            'gopalpur' => 'গোপালপুর',
            'squib' => 'স্কুইব',
            'road' => 'রোড',
            'chandana' => 'চান্দনা',
            'patikabari' => 'পাটিকাবাড়ী',
            'dhamrai' => 'ধামরাই',
            'savar' => 'সাভার',
            'chattogram' => 'চট্টগ্রাম',
            'chittagong' => 'চট্টগ্রাম',
            'sylhet' => 'সিলেট',
            'khulna' => 'খুলনা',
            'rajshahi' => 'রাজশাহী',
            'barisal' => 'বরিশাল',
            'cumilla' => 'কুমিল্লা',
            'comilla' => 'কুমিল্লা',
            'tablet' => 'ট্যাবলেট',
            'tablets' => 'ট্যাবলেট',
            'capsule' => 'ক্যাপসুল',
            'capsules' => 'ক্যাপসুল',
            'syrup' => 'সিরাপ',
            'suspension' => 'সাসপেনশন',
            'injection' => 'ইনজেকশন',
            'infusion' => 'ইনফিউশন',
            'cream' => 'ক্রিম',
            'ointment' => 'অয়েন্টমেন্ট',
            'gel' => 'জেল',
            'drops' => 'ড্রপস',
            'drop' => 'ড্রপ',
            'eye' => 'আই',
            'ear' => 'ইয়ার',
            'nasal' => 'নাজাল',
            'oral' => 'ওরাল',
            'solution' => 'সলিউশন',
            'powder' => 'পাউডার',
            'inhaler' => 'ইনহেলার',
            'spray' => 'স্প্রে',
            'lotion' => 'লোশন',
            'shampoo' => 'শ্যাম্পু',
            'suppository' => 'সাপোজিটরি',
            'liquid' => 'লিকুইড',
            'sachet' => 'স্যাশেট',
            'emulsion' => 'ইমালশন',
            'lozenge' => 'লজেন্স',
            'mouthwash' => 'মাউথওয়াশ',
            'soft' => 'সফট',
            'chewable' => 'চুয়েবল',
            'extended' => 'এক্সটেন্ডেড',
            'sustained' => 'সাসটেইনড',
            'release' => 'রিলিজ',
            'coated' => 'কোটেড',
            'film' => 'ফিল্ম',
            'enteric' => 'এন্টারিক',
            'for' => 'ফর',
            'with' => 'উইথ',
            'and' => 'অ্যান্ড',
            'plus' => 'প্লাস',
            'extra' => 'এক্সট্রা',
            'forte' => 'ফোর্ট',
            'max' => 'ম্যাক্স',
            'junior' => 'জুনিয়র',
            'kids' => 'কিডস',
            'pediatric' => 'পেডিয়াট্রিক',
            'vitamin' => 'ভিটামিন',
            'calcium' => 'ক্যালসিয়াম',
            'carbonate' => 'কার্বোনেট',
            'sodium' => 'সোডিয়াম',
            'potassium' => 'পটাশিয়াম',
            'hydrochloride' => 'হাইড্রোক্লোরাইড',
            'sulphate' => 'সালফেট',
            'sulfate' => 'সালফেট',
            'phosphate' => 'ফসফেট',
            'maleate' => 'ম্যালিয়েট',
            'fumarate' => 'ফিউমারেট',
            'citrate' => 'সাইট্রেট',
            'acetate' => 'অ্যাসিটেট',
            'tartrate' => 'টারট্রেট',
            'chloride' => 'ক্লোরাইড',
            'oxide' => 'অক্সাইড',
            'acid' => 'অ্যাসিড',
            'iron' => 'আয়রন',
            'zinc' => 'জিংক',
            'folic' => 'ফলিক',
            'iv' => 'আইভি',
            'im' => 'আইএম',
            'ds' => 'ডিএস',
            'sr' => 'এসআর',
            'xr' => 'এক্সআর',
            'er' => 'ইআর',
            'cr' => 'সিআর',
            'dt' => 'ডিটি',
            'od' => 'ওডি',
            'bd' => 'বিডি',
            'hd' => 'এইচডি',
            'md' => 'এমডি',
            'vet' => 'ভেট',
            'square' => 'স্কয়ার',
            'incepta' => 'ইনসেপ্টা',
            'beximco' => 'বেক্সিমকো',
            'renata' => 'রেনাটা',
            'eskayef' => 'এসকেএফ',
            'aristopharma' => 'অ্যারিস্টোফার্মা',
            'opsonin' => 'অপসোনিন',
            'popular' => 'পপুলার',
            'radiant' => 'রেডিয়েন্ট',
            'beacon' => 'বিকন',
            'orion' => 'অরিয়ন',
            'general' => 'জেনারেল',
            'acme' => 'একমি',
            'advanced' => 'অ্যাডভান্সড',
            'ibn' => 'ইবনে',
            'sina' => 'সিনা',
            'nuvista' => 'নুভিস্তা',
            'ziska' => 'জিসকা',
            'delta' => 'ডেল্টা',
            'navana' => 'নাভানা',
            'labaid' => 'ল্যাবএইড',
            'hamdard' => 'হামদর্দ',
            'modern' => 'মডার্ন',
            'globe' => 'গ্লোব',
            'albion' => 'অ্যালবিয়ন',
            'silco' => 'সিলকো',
            'ambee' => 'অ্যাম্বি',
            'biopharma' => 'বায়োফার্মা',
            'medimet' => 'মেডিমেট',
            'apex' => 'অ্যাপেক্স',
            'nippon' => 'নিপ্পন',
            'sun' => 'সান',
            'novo' => 'নভো',
            'sanofi' => 'স্যানোফি',
            'the' => 'দ্য',
        ];

        $tokens = preg_split('/(\s+|[-,+()\/])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';

        foreach ($tokens as $tok) {
            if ($tok === '' || preg_match('/^(\s+|[-,+()\/])$/', $tok)) {
                $out .= $tok;
                continue;
            }
            $low = mb_strtolower($tok);
            if (isset($wordMap[$low])) {
                $out .= $wordMap[$low];
                continue;
            }
            // Pure digits -> Bangla digits
            if (preg_match('/^\d+(\.\d+)?$/', $tok)) {
                $out .= $this->toBanglaDigits($tok);
                continue;
            }
            $out .= $this->phoneticWordToBangla($tok);
        }

        return trim(preg_replace('/\s+/', ' ', $out));
    }

    protected function phoneticWordToBangla(string $word): string
    {
        $w = mb_strtolower($word);

        // Preserve short all-caps abbreviations like "B1", "D3", "H2"
        if (preg_match('/^[a-z]\d+$/', $w)) {
            $letters = ['a'=>'এ','b'=>'বি','c'=>'সি','d'=>'ডি','e'=>'ই','f'=>'এফ','g'=>'জি','h'=>'এইচ','i'=>'আই','j'=>'জে','k'=>'কে','l'=>'এল','m'=>'এম','n'=>'এন','o'=>'ও','p'=>'পি','q'=>'কিউ','r'=>'আর','s'=>'এস','t'=>'টি','u'=>'ইউ','v'=>'ভি','w'=>'ডব্লিউ','x'=>'এক্স','y'=>'ওয়াই','z'=>'জেড'];
            return ($letters[$w[0]] ?? $w[0]) . $this->toBanglaDigits(substr($w, 1));
        }

        // Convert trailing/embedded digits
        if (preg_match('/^([a-z]+)(\d+[a-z]*)$/', $w, $m)) {
            return $this->phoneticWordToBangla($m[1]) . $this->toBanglaDigits($m[2]);
        }

        $len = strlen($w);
        $res = '';
        $i = 0;

        $vowels = ['a', 'e', 'i', 'o', 'u'];
        $vowelFull = ['a' => 'আ', 'e' => 'ই', 'i' => 'ই', 'o' => 'ও', 'u' => 'উ'];
        $vowelSign = ['a' => 'া', 'e' => 'ে', 'i' => 'ি', 'o' => 'ো', 'u' => 'ু'];

        $multi = [
            // Longer clusters & pharma suffixes FIRST
            'floxin' => 'ফ্লক্সিন', 'floxacin' => 'ফ্লক্সাসিন', 'cillin' => 'সিলিন', 'mycin' => 'মাইসিন',
            'prazole' => 'প্রাজল', 'statin' => 'স্ট্যাটিন', 'sartan' => 'সার্টান', 'dipine' => 'ডিপিন',
            'profen' => 'প্রোফেন', 'fenac' => 'ফেনাক', 'conazole' => 'কোনাজল', 'cycline' => 'সাইক্লিন',
            'tion' => 'শন', 'sion' => 'শন', 'cian' => 'শিয়ান',
            // Proper Bengali consonant clusters (ফলা / যুক্তবর্ণ — fixes "ফলোক্সিন" -> "ফ্লক্সিন", "সিপরোসিন" -> "সিপ্রোসিন")
            'str' => 'স্ট্র', 'spr' => 'স্প্র', 'scr' => 'স্ক্র', 'spl' => 'স্প্ল',
            'fl' => 'ফ্ল', 'cl' => 'ক্ল', 'kl' => 'ক্ল', 'pl' => 'প্ল', 'gl' => 'গ্ল', 'bl' => 'ব্ল', 'sl' => 'স্ল',
            'pr' => 'প্র', 'tr' => 'ট্র', 'dr' => 'ড্র', 'cr' => 'ক্র', 'kr' => 'ক্র', 'gr' => 'গ্র', 'br' => 'ব্র', 'fr' => 'ফ্র',
            'sp' => 'স্প', 'st' => 'স্ট', 'sk' => 'স্ক', 'sm' => 'স্ম', 'sn' => 'স্ন', 'sw' => 'সু',
            'ph' => 'ফ', 'sh' => 'শ', 'ch' => 'চ', 'th' => 'থ', 'kh' => 'খ', 'gh' => 'ঘ',
            'bh' => 'ভ', 'dh' => 'ধ', 'ng' => 'ং', 'ck' => 'ক', 'qu' => 'কো',
            'ee' => 'ী', 'oo' => 'ু', 'ai' => 'াই', 'ou' => 'াউ', 'au' => 'অ',
            'ea' => 'ি', 'ie' => 'ি', 'ei' => 'েই',
        ];
        $cons = [
            'b' => 'ব', 'c' => 'ক', 'd' => 'ড', 'f' => 'ফ', 'g' => 'গ',
            'h' => 'হ', 'j' => 'জ', 'k' => 'ক', 'l' => 'ল', 'm' => 'ম',
            'n' => 'ন', 'p' => 'প', 'q' => 'ক', 'r' => 'র', 's' => 'স',
            't' => 'ট', 'v' => 'ভ', 'w' => 'ও', 'x' => 'ক্স', 'y' => 'ই', 'z' => 'জ',
        ];

        $prevWasCons = false;

        while ($i < $len) {
            $matched = false;

            // Check multi-char sequences
            foreach ($multi as $pat => $bn) {
                $plen = strlen($pat);
                if (substr($w, $i, $plen) === $pat) {
                    if ($pat === 'ee' || $pat === 'oo' || $pat === 'ai' || $pat === 'ou' || $pat === 'ea' || $pat === 'ie' || $pat === 'ei') {
                        if ($prevWasCons) {
                            $res .= $bn;
                        } else {
                            $res .= ($pat === 'oo' ? 'উ' : ($pat === 'ai' ? 'আই' : ($pat === 'ou' ? 'আউ' : 'ই')));
                        }
                        $prevWasCons = false;
                    } else {
                        $res .= $bn;
                        $prevWasCons = !in_array($pat, ['floxin', 'floxacin', 'cillin', 'mycin', 'prazole', 'statin', 'sartan', 'dipine', 'profen', 'fenac', 'conazole', 'cycline', 'tion', 'sion', 'cian', 'ng', 'au', 'sw'], true);
                    }
                    $i += $plen;
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                continue;
            }

            $ch = $w[$i];
            $next = $w[$i + 1] ?? '';

            if (in_array($ch, $vowels, true)) {
                // Silent final 'e' after consonant
                if ($ch === 'e' && $i === $len - 1 && $len > 2 && $prevWasCons) {
                    $i++;
                    $prevWasCons = false;
                    continue;
                }
                if ($i === 0 && $ch === 'a') {
                    $res .= 'অ্যা';
                } elseif ($i === 0 && $ch === 'e') {
                    $res .= 'ই';
                } elseif ($prevWasCons) {
                    $res .= $vowelSign[$ch];
                } else {
                    $res .= $vowelFull[$ch];
                }
                $prevWasCons = false;
                $i++;
                continue;
            }

            // Soft 'c' before e, i, y -> স
            if ($ch === 'c' && in_array($next, ['e', 'i', 'y'], true)) {
                $res .= 'স';
                $prevWasCons = true;
                $i++;
                continue;
            }

            // 'y' after consonant -> ি (or াই)
            if ($ch === 'y' && $prevWasCons) {
                $res .= 'ি';
                $prevWasCons = false;
                $i++;
                continue;
            }

            if (isset($cons[$ch])) {
                // Skip doubled identical consonants like 'll', 'tt', 'pp', 'ss', 'mm'
                if ($ch === $next && !in_array($ch, ['c'], true)) {
                    $i++;
                }
                $res .= $cons[$ch];
                $prevWasCons = true;
            } elseif (ctype_digit($ch)) {
                $res .= $this->toBanglaDigits($ch);
                $prevWasCons = false;
            } else {
                $res .= $ch;
                $prevWasCons = false;
            }
            $i++;
        }

        return $res;
    }

    public function toBanglaDigits(string $str): string
    {
        return strtr($str, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }

    protected static function curatedDosageForms(): array
    {
        return [
            'Tablet' => 'ট্যাবলেট',
            'Capsule' => 'ক্যাপসুল',
            'Syrup' => 'সিরাপ',
            'Suspension' => 'সাসপেনশন',
            'Oral Suspension' => 'ওরাল সাসপেনশন',
            'Powder for Suspension' => 'পাউডার ফর সাসপেনশন',
            'Dry Syrup' => 'ড্রাই সিরাপ',
            'Injection' => 'ইনজেকশন',
            'IV Injection' => 'আইভি ইনজেকশন',
            'IM Injection' => 'আইএম ইনজেকশন',
            'IV Infusion' => 'আইভি ইনফিউশন',
            'Infusion' => 'ইনফিউশন',
            'Cream' => 'ক্রিম',
            'Ointment' => 'অয়েন্টমেন্ট',
            'Gel' => 'জেল',
            'Eye Drops' => 'আই ড্রপস',
            'Ear Drops' => 'ইয়ার ড্রপস',
            'Eye/Ear Drops' => 'আই/ইয়ার ড্রপস',
            'Nasal Drops' => 'নাজাল ড্রপস',
            'Nasal Spray' => 'নাজাল স্প্রে',
            'Pediatric Drops' => 'পেডিয়াট্রিক ড্রপস',
            'Oral Drops' => 'ওরাল ড্রপস',
            'Drops' => 'ড্রপস',
            'Oral Solution' => 'ওরাল সলিউশন',
            'Solution' => 'সলিউশন',
            'Liquid' => 'লিকুইড',
            'Powder' => 'পাউডার',
            'Oral Powder' => 'ওরাল পাউডার',
            'Sachet' => 'স্যাশেট',
            'Granules' => 'গ্রানুলস',
            'Inhaler' => 'ইনহেলার',
            'DPI Capsule' => 'ডিপিআই ক্যাপসুল',
            'Nebulizer Solution' => 'নেবুলাইজার সলিউশন',
            'Suppository' => 'সাপোজিটরি',
            'Lotion' => 'লোশন',
            'Shampoo' => 'শ্যাম্পু',
            'Mouthwash' => 'মাউথওয়াশ',
            'Spray' => 'স্প্রে',
            'Emulsion' => 'ইমালশন',
            'Balm' => 'বাম',
            'Paste' => 'পেস্ট',
            'Lozenge' => 'লজেন্স',
            'Soft Capsule' => 'সফট ক্যাপসুল',
            'Soft Gelatin Capsule' => 'সফট জেলাটিন ক্যাপসুল',
            'Chewable Tablet' => 'চুয়েবল ট্যাবলেট',
            'Dispersible Tablet' => 'ডিসপার্সিবল ট্যাবলেট',
            'Film Coated Tablet' => 'ফিল্ম কোটেড ট্যাবলেট',
            'Enteric Coated Tablet' => 'এন্টারিক কোটেড ট্যাবলেট',
            'Extended Release Tablet' => 'এক্সটেন্ডেড রিলিজ ট্যাবলেট',
            'Sustained Release Tablet' => 'সাসটেইনড রিলিজ ট্যাবলেট',
            'Effervescent Tablet' => 'ইফারভেসেন্ট ট্যাবলেট',
            'Bolus' => 'বোলাস',
            'Oil' => 'তেল',
            'Churna' => 'চূর্ণ',
            'Modak' => 'মোদক',
            'Halwa' => 'হালুয়া',
            'Majun' => 'মাজুন',
            'Arishta' => 'অরিষ্ট',
            'Asava' => 'আসব',
        ];
    }

    protected static function curatedCompanies(): array
    {
        return [
            'Square Pharmaceuticals PLC' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি',
            'Square Pharmaceuticals PLC, Pabna' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি, পাবনা',
            'Square Pharmaceuticals PLC, Gazipur' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি, গাজীপুর',
            'Square Pharmaceuticals PLC, (Chemical Division)' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি (কেমিক্যাল ডিভিশন)',
            'Square Pharmaceuticals PLC. (Patikabari)' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি (পাটিকাবাড়ী)',
            'Square Pharmaceuticals PLC (Herbal Division)' => 'স্কয়ার ফার্মাসিউটিক্যালস পিএলসি (হার্বাল ডিভিশন)',
            'Square Pharmaceuticals Ltd.(Ayurvedic Division)' => 'স্কয়ার ফার্মাসিউটিক্যালস লিমিটেড (আয়ুর্বেদিক ডিভিশন)',
            'Square Lifesciences Limited, Pabna' => 'স্কয়ার লাইফসায়েন্সেস লিমিটেড, পাবনা',
            'Square Cephalosporins Ltd.' => 'স্কয়ার সেফালোস্পোরিনস লিমিটেড',
            'Square Formulations Ltd.' => 'স্কয়ার ফর্মুলেশনস লিমিটেড',
            'Incepta Pharmaceuticals Ltd.' => 'ইনসেপ্টা ফার্মাসিউটিক্যালস লিমিটেড',
            'Beximco Pharmaceuticals PLC.' => 'বেক্সিমকো ফার্মাসিউটিক্যালস পিএলসি',
            'Renata PLC.' => 'রেনাটা পিএলসি',
            'Healthcare Pharmaceuticals Ltd.' => 'হেলথকেয়ার ফার্মাসিউটিক্যালস লিমিটেড',
            'Advanced Chemical Industries PLC.' => 'এসিআই (অ্যাডভান্সড কেমিক্যাল ইন্ডাস্ট্রিজ) পিএলসি',
            'The ACME Laboratories Ltd.' => 'দ্য একমি ল্যাবরেটরিজ লিমিটেড',
            'Aristopharma Limited' => 'অ্যারিস্টোফার্মা লিমিটেড',
            'Opsonin Pharma Limited' => 'অপসোনিন ফার্মা লিমিটেড',
            'Drug International Ltd.' => 'ড্রাগ ইন্টারন্যাশনাল লিমিটেড',
            'Drug International Ltd., Gopalpur' => 'ড্রাগ ইন্টারন্যাশনাল লিমিটেড, গোপালপুর',
            'Drug International Ltd., Squib Road' => 'ড্রাগ ইন্টারন্যাশনাল লিমিটেড, স্কুইব রোড',
            'Drug International Ltd. (Herbal Division)' => 'ড্রাগ ইন্টারন্যাশনাল লিমিটেড (হার্বাল ডিভিশন)',
            'Drug International Unani Ltd.' => 'ড্রাগ ইন্টারন্যাশনাল ইউনানি লিমিটেড',
            'Eskayef Pharmaceuticals Ltd., Tongi,Gazipur' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, টঙ্গী, গাজীপুর',
            'Eskayef Pharmaceuticals Ltd. Mirpur.' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, মিরপুর',
            'Eskayef Pharmaceuticals Ltd., Narayanganj' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, নারায়ণগঞ্জ',
            'Eskayef Pharmaceuticals Ltd. Chandana, Gazipur' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, চান্দনা, গাজীপুর',
            'Eskayef Pharmaceuticals Limited, Mirpur Plant' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, মিরপুর প্ল্যান্ট',
            'Eskayef Pharmaceuticals Limited, Mirpur Plant (Herbal Division)' => 'এসকেএফ ফার্মাসিউটিক্যালস লিমিটেড, মিরপুর প্ল্যান্ট (হার্বাল ডিভিশন)',
            'Eskayef Bangladesh Ltd. (Ayurvedic)' => 'এসকেএফ বাংলাদেশ লিমিটেড (আয়ুর্বেদিক)',
            'Popular Pharmaceuticals PLC.' => 'পপুলার ফার্মাসিউটিক্যালস পিএলসি',
            'Radiant Pharmaceuticals Ltd.' => 'রেডিয়েন্ট ফার্মাসিউটিক্যালস লিমিটেড',
            'Beacon Pharmaceuticals PLC' => 'বিকন ফার্মাসিউটিক্যালস পিএলসি',
            'UniMed UniHealth Pharmaceuticals Ltd.' => 'ইউনিমেড ইউনিহেলথ ফার্মাসিউটিক্যালস লিমিটেড',
            'General Pharmaceuticals Ltd.' => 'জেনারেল ফার্মাসিউটিক্যালস লিমিটেড',
            'Orion Pharma Ltd.' => 'অরিয়ন ফার্মা লিমিটেড',
            'The IBN SINA Pharmaceutical Industry PLC.' => 'দ্য ইবনে সিনা ফার্মাসিউটিক্যাল ইন্ডাস্ট্রি পিএলসি',
            'Nuvista Pharma Limited' => 'নুভিস্তা ফার্মা লিমিটেড',
            'Ziska Pharmaceuticals Ltd.' => 'জিসকা ফার্মাসিউটিক্যালস লিমিটেড',
            'Delta Pharma PLC.' => 'ডেল্টা ফার্মা পিএলসি',
            'Navana Pharmaceuticals PLC.' => 'নাভানা ফার্মাসিউটিক্যালস পিএলসি',
            'Labaid Pharmaceuticals Ltd.' => 'ল্যাবএইড ফার্মাসিউটিক্যালস লিমিটেড',
            'Hamdard Laboratories (Waqf) Bangladesh' => 'হামদর্দ ল্যাবরেটরিজ (ওয়াক্ফ) বাংলাদেশ',
        ];
    }

    protected static function curatedGenerics(): array
    {
        return [
            'Paracetamol' => 'প্যারাসিটামল',
            'Caffeine' => 'ক্যাফেইন',
            'Omeprazole' => 'ওমিপ্রাজল',
            'Esomeprazole' => 'ইসোমিপ্রাজল',
            'Esomeprazole Magnesium' => 'ইসোমিপ্রাজল ম্যাগনেসিয়াম',
            'Pantoprazole' => 'প্যান্টোপ্রাজল',
            'Rabeprazole Sodium' => 'র‍্যাবিপ্রাজল সোডিয়াম',
            'Rabeprazole' => 'র‍্যাবিপ্রাজল',
            'Dexlansoprazole' => 'ডেক্সল্যান্সোপ্রাজল',
            'Lansoprazole' => 'ল্যান্সোপ্রাজল',
            'Famotidine' => 'ফ্যামোটিডিন',
            'Domperidone' => 'ডম্পেরিডন',
            'Ondansetron' => 'অনডানসেট্রন',
            'Azithromycin' => 'অ্যাজিথ্রোমাইসিন',
            'Cefixime' => 'সেফিক্সিম',
            'Cefuroxime' => 'সেফিউরক্সিম',
            'Cefuroxime Axetil' => 'সেফিউরক্সিম অ্যাক্সেটিল',
            'Ceftriaxone' => 'সেফট্রিয়াক্সোন',
            'Cephradine' => 'সেফ্রাডিন',
            'Cefpodoxime Proxetil' => 'সেফপোডক্সিম প্রক্সেটিল',
            'Amoxicillin' => 'অ্যামোক্সিসিলিন',
            'Amoxicillin Trihydrate' => 'অ্যামোক্সিসিলিন ট্রাইহাইড্রেট',
            'Clavulanic Acid' => 'ক্ল্যাভুলানিক অ্যাসিড',
            'Flucloxacillin' => 'ফ্লুক্লক্সাসিলিন',
            'Ciprofloxacin' => 'সিপ্রোফ্লক্সাসিন',
            'Levofloxacin' => 'লিভোফ্লক্সাসিন',
            'Moxifloxacin' => 'মক্সিফ্লক্সাসিন',
            'Metronidazole' => 'মেট্রোনিডাজল',
            'Doxycycline' => 'ডক্সিসাইক্লিন',
            'Clarithromycin' => 'ক্ল্যারিথ্রোমাইসিন',
            'Erythromycin' => 'ইরিথ্রোমাইসিন',
            'Linezolid' => 'লিনেজোলিড',
            'Meropenem' => 'মেরোপেনেম',
            'Fluconazole' => 'ফ্লুকোনাজল',
            'Itraconazole' => 'ইট্রাকোনাজল',
            'Voriconazole' => 'ভরিকোনাজল',
            'Albendazole' => 'অ্যালবেনডাজল',
            'Mebendazole' => 'মেবেনডাজল',
            'Montelukast' => 'মন্টেলুকাস্ট',
            'Montelukast Sodium' => 'মন্টেলুকাস্ট সোডিয়াম',
            'Fexofenadine Hydrochloride' => 'ফেক্সোফেনাডিন হাইড্রোক্লোরাইড',
            'Fexofenadine' => 'ফেক্সোফেনাডিন',
            'Cetirizine' => 'সেটিরিজিন',
            'Cetirizine Dihydrochloride' => 'সেটিরিজিন ডাইহাইড্রোক্লোরাইড',
            'Levocetirizine' => 'লিভোসেটিরিজিন',
            'Rupatadine' => 'রুপাটাডিন',
            'Bilastine' => 'বিলাস্টিন',
            'Desloratadine' => 'ডেসলরাটাডিন',
            'Loratadine' => 'লরাটাডিন',
            'Ketotifen' => 'কিটোটিফেন',
            'Salbutamol' => 'সালবুটামল',
            'Doxofylline' => 'ডক্সোফাইলিন',
            'Metformin' => 'মেটফর্মিন',
            'Metformin Hydrochloride' => 'মেটফর্মিন হাইড্রোক্লোরাইড',
            'Glimepiride' => 'গ্লিমেপিরাইড',
            'Gliclazide' => 'গ্লিক্লাজাইড',
            'Sitagliptin' => 'সিটাগ্লিপ্টিন',
            'Linagliptin' => 'লিনাগ্লিপ্টিন',
            'Vildagliptin' => 'ভিলডাগ্লিপ্টিন',
            'Empagliflozin' => 'এম্পাগ্লিফ্লোজিন',
            'Dapagliflozin' => 'ড্যাপাগ্লিফ্লোজিন',
            'Insulin Glargine' => 'ইনসুলিন গ্লারজিন',
            'Atorvastatin' => 'অ্যাটরভাস্ট্যাটিন',
            'Rosuvastatin' => 'রোসুভাস্ট্যাটিন',
            'Fenofibrate' => 'ফেনোফাইব্রেট',
            'Ezetimibe' => 'ইজেটিমাইব',
            'Losartan Potassium' => 'লোসার্টান পটাশিয়াম',
            'Losartan' => 'লোসার্টান',
            'Olmesartan Medoxomil' => 'ওলমেসার্টান মেডক্সোমিল',
            'Telmisartan' => 'টেলমিসার্টান',
            'Valsartan' => 'ভ্যালসার্টান',
            'Irbesartan' => 'ইরবেসার্টান',
            'Amlodipine' => 'অ্যামলোডিপিন',
            'Amlodipine Besylate' => 'অ্যামলোডিপিন বেসিলেট',
            'Bisoprolol Fumarate' => 'বিসোপ্রোলল ফিউমারেট',
            'Bisoprolol' => 'বিসোপ্রোলল',
            'Atenolol' => 'অ্যাটেনোলল',
            'Metoprolol Tartrate' => 'মেটোপ্রোলল টারট্রেট',
            'Carvedilol' => 'কার্ভেডিলল',
            'Propranolol' => 'প্রোপ্রানোলল',
            'Ramipril' => 'র‍্যামিপ্রিল',
            'Hydrochlorothiazide' => 'হাইড্রোক্লোরোথায়াজাইড',
            'Furosemide' => 'ফিউরোসেমাইড',
            'Spironolactone' => 'স্পাইরোনোল্যাকটোন',
            'Aspirin' => 'অ্যাসপিরিন',
            'Clopidogrel' => 'ক্লোপিডোগ্রেল',
            'Calcium Carbonate' => 'ক্যালসিয়াম কার্বোনেট',
            'Cholecalciferol' => 'কোলেক্যালসিফেরল (ভিটামিন ডি৩)',
            'Vitamin D3' => 'ভিটামিন ডি৩',
            'Vitamin C' => 'ভিটামিন সি',
            'Ascorbic Acid' => 'অ্যাসকরবিক অ্যাসিড',
            'Folic Acid' => 'ফলিক অ্যাসিড',
            'Zinc Sulfate' => 'জিংক সালফেট',
            'Zinc Sulphate' => 'জিংক সালফেট',
            'Diclofenac Sodium' => 'ডাইক্লোফেনাক সোডিয়াম',
            'Naproxen' => 'ন্যাপ্রোক্সেন',
            'Aceclofenac' => 'অ্যাসিক্লোফেনাক',
            'Ketorolac Tromethamine' => 'কিটোরোলাক ট্রোমেথামিন',
            'Ibuprofen' => 'আইবুপ্রোফেন',
            'Dexibuprofen' => 'ডেক্সআইবুপ্রোফেন',
            'Etoricoxib' => 'ইটোরিকক্সিব',
            'Tolfenamic Acid' => 'টলফেনামিক অ্যাসিড',
            'Tramadol Hydrochloride' => 'ট্রামাডল হাইড্রোক্লোরাইড',
            'Pregabalin' => 'প্রিগাবালিন',
            'Gabapentin' => 'গ্যাবাপেন্টিন',
            'Clonazepam' => 'ক্লোনাজেপাম',
            'Alprazolam' => 'অ্যালপ্রাজোলাম',
            'Bromazepam' => 'ব্রোমাজেপাম',
            'Diazepam' => 'ডায়াজেপাম',
            'Eszopiclone' => 'এসজোপিক্লোন',
            'Sertraline' => 'সার্ট্রালিন',
            'Escitalopram' => 'এসসিটালোপ্রাম',
            'Amitriptyline' => 'অ্যামিট্রিপটাইলিন',
            'Flupentixol' => 'ফ্লুপেনটিক্সল',
            'Melitracen' => 'মেলিট্রাসেন',
            'Sumatriptan' => 'সুমাট্রিপটান',
            'Tiemonium Methylsulphate' => 'টাইমোনিয়াম মিথাইলসালফেট',
            'Drotaverine' => 'ড্রোটাভেরিন',
            'Lactulose' => 'ল্যাকটুলোজ',
            'Prednisolone' => 'প্রেডনিসোলোন',
            'Dexamethasone' => 'ডেক্সামেথাসোন',
            'Deflazacort' => 'ডিফ্লাজাকর্ট',
            'Levothyroxine Sodium' => 'লিভোথাইরক্সিন সোডিয়াম',
            'Tamsulosin Hydrochloride' => 'ট্যামসুলোসিন হাইড্রোক্লোরাইড',
            'Sildenafil' => 'সিলডেনাফিল',
        ];
    }

    protected static function curatedBrands(): array
    {
        return [
            'Napa' => 'নাপা',
            'Napa Extra' => 'নাপা এক্সট্রা',
            'Napa Extend' => 'নাপা এক্সটেন্ড',
            'Napa Rapid' => 'নাপা র‍্যাপিড',
            'Ace' => 'এইস',
            'Ace Plus' => 'এইস প্লাস',
            'Ace XR' => 'এইস এক্সআর',
            'Seclo' => 'সেকলো',
            'Sergel' => 'সার্জেল',
            'Maxpro' => 'ম্যাক্সপ্রো',
            'Losectil' => 'লোসেক্টিল',
            'Pantonix' => 'প্যান্টোনিক্স',
            'Finix' => 'ফিনিক্স',
            'Monas' => 'মোনাস',
            'Montair' => 'মন্টেয়ার',
            'Montene' => 'মন্টিন',
            'Fexo' => 'ফেক্সো',
            'Alatrol' => 'অ্যালাট্রল',
            'Tofen' => 'টোফেন',
            'Acical' => 'অ্যাসিক্যাল',
            'Acical-D' => 'অ্যাসিক্যাল-ডি',
            'Coralcal-D' => 'কোরালক্যাল-ডি',
            'Coralcal-DX' => 'কোরালক্যাল-ডিএক্স',
            'Calbo-D' => 'ক্যালবো-ডি',
            'Zimax' => 'জিম্যাক্স',
            'Azith' => 'অ্যাজিথ',
            'Cef-3' => 'সেফ-৩',
            'Ceftron' => 'সেফট্রন',
            'Kilbac' => 'কিলব্যাক',
            'Amodis' => 'অ্যামোডিস',
            'Filmet' => 'ফিলমেট',
            'Ciprocin' => 'সিপ্রোসিন',
            'Ceevit' => 'সিভিট',
            'Neuro-B' => 'নিউরো-বি',
            'Neobion' => 'নিওবিয়ন',
            'Bextram Gold' => 'বেক্সট্রাম গোল্ড',
            'Comet' => 'কমেট',
            'Osartil' => 'ওসার্টিল',
            'Bizoran' => 'বিজোরান',
            'Camdin' => 'ক্যামডিন',
            'Atova' => 'অ্যাটোভা',
            'Rosuva' => 'রোসুভা',
            'Rovast' => 'রোভাস্ট',
            'Ecosprin' => 'ইকোস্প্রিন',
            'Clopid' => 'ক্লোপিড',
            'Viseralgin' => 'ভিসেরালজিন',
            'Algin' => 'অ্যালজিন',
            'Omidon' => 'ওমিডন',
            'Motigut' => 'মোটিগাট',
            'Emistat' => 'এমিস্ট্যাট',
            'Rivotril' => 'রিভোট্রিল',
            'Pase' => 'পেস',
            'Sedil' => 'সেডিল',
            'Avolac' => 'অ্যাভোল্যাক',
            'Tufnil' => 'টাফনিল',
            'Rolac' => 'রোলাক',
            'Napa One' => 'নাপা ওয়ান',
            'Arbit' => 'আর্বিট',
            'Nomigran' => 'নোমিগ্র্যান',
            'Ezeta' => 'ইজেটা',
            'Sono' => 'সোনো',
        ];
    }
}

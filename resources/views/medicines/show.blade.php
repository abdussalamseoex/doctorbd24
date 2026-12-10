@extends('layouts.app')

@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;

    $g = $medicine->generic;
    $comp = $medicine->company;
    $dict = app(\App\Services\MedicineBanglaDictionaryService::class);
    $classifier = app(\App\Services\DgdaMedicineClassifierService::class);
    $clinicalFmt = app(\App\Services\MedicineClinicalFormatterService::class);

    $brandDisplay = $isBn ? $dict->brand($medicine) : $medicine->brand_name;
    $dosageDisplay = $isBn ? $dict->dosageForm($medicine) : ($medicine->dosage_form ?: '');
    $strengthDisplay = $isBn ? $dict->formatStrengthBangla($medicine->strength) : ($medicine->strength ?: '');
    $genericDisplay = $isBn
        ? $dict->generic($g, $medicine->generic_base_name ?: $medicine->generic_name_raw)
        : ($g?->name ?: ($medicine->generic_base_name ?: $medicine->generic_name_raw));
    $companyDisplay = $isBn
        ? $dict->company($comp, $medicine->company_name_raw)
        : ($comp?->name ?: ($medicine->company_name_raw ?: '—'));

    // Fix #1: Always resolve a non-empty Medicine Class (EN + BN)
    $inferredClass = $classifier->inferMedicineClass($medicine);
    $tClass = $isBn ? $inferredClass['bn'] : $inferredClass['en'];

    $catDisplay = $medicine->category
        ? ($isBn && $medicine->category->name_bn ? $medicine->category->name_bn : $medicine->category->name)
        : ($isBn ? 'অ্যালোপ্যাথিক' : 'Allopathic');
    $packPrices = is_array($medicine->pack_prices) ? $medicine->pack_prices : [];

    // Fix #7: Calculate total pack price from unit_price & pack_size
    $primaryPackCalc = \App\Services\MedicinePackPriceHelper::calculate(
        $medicine->pack_size,
        $medicine->unit_price !== null ? (float) $medicine->unit_price : null,
        $medicine->dosage_form
    );

    // 15 Original Clinical & Info Sections (strictly EN for EN, BN for BN; zero MedEx copy)
    $secUses = $isBn ? ($g?->uses_bn ?: null) : ($g?->indication ?: null);
    $secHowItWorks = $isBn ? ($g?->how_it_works_bn ?: null) : ($g?->pharmacology ?: null);
    // Fix #8: Strength & form-aware Dosage Guide & Quick Tips
    $rawDosage = $isBn ? ($g?->dosage_guide_bn ?: null) : ($g?->dosage_adult ?: null);
    $secDosage = $clinicalFmt->formatDosage($medicine, $rawDosage, $isBn);
    $secInteractionsBn = $isBn ? ($g?->interactions_bn ?: null) : null;
    $secInteractionsEn = !$isBn && is_array($g?->drug_interaction) && !empty($g->drug_interaction) ? $g->drug_interaction : null;
    $secAvoidBn = $isBn ? ($g?->who_should_avoid_bn ?: null) : null;
    $secAvoidEn = !$isBn && is_array($g?->contraindication) && !empty($g->contraindication) ? $g->contraindication : null;
    $secSideBn = $isBn ? ($g?->side_effects_bn ?: null) : null;
    $secSideEn = !$isBn && is_array($g?->side_effects) && !empty($g->side_effects) ? $g->side_effects : null;
    $secPregnancy = $isBn ? ($g?->pregnancy_lactation_bn ?: null) : ($g?->pregnancy ?: null);
    $secPrecautionsBn = $isBn ? ($g?->precautions_bn ?: null) : null;
    $secPrecautionsEn = !$isBn && is_array($g?->precautions) && !empty($g->precautions) ? $g->precautions : null;
    $secSpecialCases = $isBn ? ($g?->special_cases_bn ?: null) : ($g?->special_cases_en ?: null);
    $secOverdose = $isBn ? ($g?->overdose_bn ?: null) : ($g?->overdose ?: null);
    $secStorage = $isBn ? ($g?->storage_bn ?: null) : ($g?->storage ?: null);
    $secCompositionNote = $isBn ? ($g?->composition_bn ?: null) : ($g?->composition_en ?: null);
    $rawQuickTips = $isBn ? ($g?->quick_tips_bn ?: null) : ($g?->quick_tips_en ?: null);
    $secQuickTips = $clinicalFmt->formatQuickTips($medicine, $rawQuickTips, $isBn);

    // Custom FAQs (per-medicine + per-generic from Admin CMS)
    $customFaqs = collect(is_array($medicine->faqs) ? $medicine->faqs : [])
        ->merge(is_array($g?->faqs) ? $g->faqs : [])
        ->map(fn ($fq) => [
            'q' => $isBn ? trim((string) ($fq['q_bn'] ?? '')) : trim((string) ($fq['q_en'] ?? '')),
            'a' => $isBn ? trim((string) ($fq['a_bn'] ?? '')) : trim((string) ($fq['a_en'] ?? '')),
        ])
        ->filter(fn ($fq) => $fq['q'] !== '' && $fq['a'] !== '')
        ->values();

    $hasUses = !empty($secUses);
    $hasHowItWorks = !empty($secHowItWorks);
    $hasDosage = !empty($secDosage);
    $hasInteractions = !empty($secInteractionsBn) || !empty($secInteractionsEn);
    $hasAvoid = !empty($secAvoidBn) || !empty($secAvoidEn);
    $hasSide = !empty($secSideBn) || !empty($secSideEn);
    $hasPregnancy = !empty($secPregnancy);
    $hasPrecautions = !empty($secPrecautionsBn) || !empty($secPrecautionsEn);
    $hasSpecialCases = !empty($secSpecialCases);
    $hasOverdose = !empty($secOverdose);
    $hasMedicineClass = !empty($tClass);
    $hasStorage = !empty($secStorage);
    $hasQuickTips = !empty($secQuickTips);
    $hasOtherStrengths = $otherStrengths->count() > 1;
    $hasRelated = $related->isNotEmpty();

    // Dynamic Grouped TOC — only active visible sections
    $tocGroups = [
        [
            'label' => $isBn ? 'পরিচিতি ও উপাদান' : 'Overview & Structure',
            'color' => '',
            'items' => array_values(array_filter([
                ['id' => 'secOverview', 'title' => $isBn ? 'ওষুধ সম্পর্কে' : 'Overview'],
                ['id' => 'secQuickTips', 'title' => $isBn ? 'দ্রুত জেনে নিন' : 'Quick Tips'],
                ['id' => 'secComposition', 'title' => $isBn ? 'গঠন ও উপাদান' : 'Composition & Structure'],
                $hasMedicineClass ? ['id' => 'secClass', 'title' => $isBn ? 'ওষুধের শ্রেণি' : 'Medicine Class'] : null,
                $hasOtherStrengths ? ['id' => 'secStrengths', 'title' => $isBn ? 'অন্যান্য মাত্রা ও ধরন' : 'Other Strengths'] : null,
            ])),
        ],
        [
            'label' => $isBn ? 'ব্যবহার ও মাত্রা' : 'Uses & Dosage',
            'color' => 'blue',
            'items' => array_values(array_filter([
                $hasUses ? ['id' => 'secUses', 'title' => $isBn ? 'কিসের জন্য ব্যবহার করা হয়' : 'Uses'] : null,
                $hasHowItWorks ? ['id' => 'secHowItWorks', 'title' => $isBn ? 'শরীরে কীভাবে কাজ করে' : 'How It Works'] : null,
                $hasDosage ? ['id' => 'secDosage', 'title' => $isBn ? 'সেবনবিধি ও মাত্রা' : 'Dosage Guide'] : null,
                $hasSpecialCases ? ['id' => 'secSpecialCases', 'title' => $isBn ? 'বিশেষ ক্ষেত্রে ব্যবহার' : 'Special Cases'] : null,
            ])),
        ],
        [
            'label' => $isBn ? 'সতর্কতা ও নিরাপত্তা' : 'Safety & Precautions',
            'color' => 'amber',
            'items' => array_values(array_filter([
                $hasInteractions ? ['id' => 'secInteractions', 'title' => $isBn ? 'অন্য ওষুধের সাথে প্রতিক্রিয়া' : 'Drug Interactions'] : null,
                $hasAvoid ? ['id' => 'secAvoid', 'title' => $isBn ? 'যাদের জন্য নিষেধ' : 'Who Should Avoid'] : null,
                $hasSide ? ['id' => 'secSide', 'title' => $isBn ? 'পার্শ্বপ্রতিক্রিয়া' : 'Side Effects'] : null,
                $hasPregnancy ? ['id' => 'secPregnancy', 'title' => $isBn ? 'গর্ভাবস্থা ও স্তন্যদানকালে ব্যবহার' : 'Pregnancy & Breastfeeding'] : null,
                $hasPrecautions ? ['id' => 'secPrecautions', 'title' => $isBn ? 'সতর্কতা ও বিশেষ নির্দেশনা' : 'Precautions'] : null,
                $hasOverdose ? ['id' => 'secOverdose', 'title' => $isBn ? 'অতিরিক্ত সেবনে কী করবেন' : 'Overdose'] : null,
                $hasStorage ? ['id' => 'secStorage', 'title' => $isBn ? 'সংরক্ষণের নিয়ম' : 'Storage'] : null,
            ])),
        ],
        [
            'label' => $isBn ? 'প্যাক, দাম ও জিজ্ঞাসা' : 'Pack, Price & FAQ',
            'color' => 'gray',
            'items' => array_values(array_filter([
                ['id' => 'secManufacturer', 'title' => $isBn ? 'প্রস্তুতকারক' : 'Manufacturer'],
                ['id' => 'secPack', 'title' => $isBn ? 'প্যাক ও দাম' : 'Pack & Price'],
                ['id' => 'secFaq', 'title' => $isBn ? 'সাধারণ জিজ্ঞাসা' : 'Common Questions'],
                $showPriceCompare ? ['id' => 'alternatives', 'title' => $isBn ? 'দাম তুলনা' : 'Price Compare'] : null,
                $hasRelated ? ['id' => 'related', 'title' => $isBn ? 'সম্পর্কিত ওষুধ' : 'Related Medicines'] : null,
            ])),
        ],
    ];
    $tocGroups = array_values(array_filter($tocGroups, fn ($grp) => !empty($grp['items'])));
    $totalSections = collect($tocGroups)->sum(fn ($grp) => count($grp['items']));

    // Clean Overview sentence (exact spacing, zero broken spaces)
    $priceStr = $medicine->unit_price !== null ? '৳' . number_format((float)$medicine->unit_price, 2) : null;
    $packSuffix = $medicine->pack_size ? ' (' . trim($medicine->pack_size) . ')' : '';

    if ($isBn) {
        $overviewText = $medicine->overview_bn ?: (
            $brandDisplay . ' হলো ' . $companyDisplay . ' প্রস্তুতকৃত ' . $genericDisplay
            . ' জেনেরিকের একটি ' . ($dosageDisplay ?: 'ওষুধ')
            . ($medicine->dar_no ? ' (ডিএআর নম্বর: ' . $medicine->dar_no . ')' : '')
            . '।'
            . ($priceStr ? ' এর নির্ধারিত সর্বোচ্চ খুচরা মূল্য (MRP) ' . $priceStr . $packSuffix . '।' : '')
        );
    } else {
        $overviewText = $medicine->overview_en ?: ($g?->overview ?: (
            $medicine->brand_name . ' is a ' . strtolower($medicine->dosage_form ?: 'medicine') . ' of '
            . ($medicine->generic_name_raw ?: $genericDisplay) . ', manufactured by ' . $companyDisplay
            . ($medicine->dar_no ? ' (DAR No: ' . $medicine->dar_no . ')' : '') . '.'
            . ($priceStr ? ' Its listed MRP is ' . $priceStr . $packSuffix . '.' : '')
        ));
    }

    // Schema JSON-LD
    $drugSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Drug',
        'name' => trim($medicine->brand_name . ' ' . ($medicine->strength ?: '')),
        'nonProprietaryName' => $genericDisplay,
        'dosageForm' => $medicine->dosage_form,
        'activeIngredient' => $medicine->generic_name_raw,
        'manufacturer' => ['@type' => 'Organization', 'name' => $companyDisplay],
        'prescriptionStatus' => $medicine->rx_required ? 'PrescriptionOnly' : 'OTC',
    ];
    if ($medicine->unit_price !== null) {
        $drugSchema['offers'] = [
            '@type' => 'Offer',
            'price' => number_format((float)$medicine->unit_price, 2, '.', ''),
            'priceCurrency' => 'BDT',
        ];
    }

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_values(array_filter([
            ['@type' => 'ListItem', 'position' => 1, 'name' => $isBn ? 'ওষুধ' : 'Medicines', 'item' => route($p . 'medicines.index')],
            $g ? ['@type' => 'ListItem', 'position' => 2, 'name' => $g->name, 'item' => route($p . 'medicines.generics.show', $g->slug)] : null,
            ['@type' => 'ListItem', 'position' => $g ? 3 : 2, 'name' => $medicine->brand_name, 'item' => url()->current()],
        ])),
    ];

    $galleryUi = [
        'pack' => $isBn ? '📦 প্যাক' : '📦 Pack',
        'strip' => $isBn ? '💊 স্ট্রিপ' : '💊 Strip',
        'bottle' => $isBn ? '🍶 বোতল' : '🍶 Bottle',
        'liquid' => $isBn ? '🥄 সিরাপ' : '🥄 Liquid',
        'capsule' => $isBn ? '💊 ক্যাপসুল' : '💊 Capsule',
        'tablet' => $isBn ? '⚪ ট্যাবলেট' : '⚪ Tablet',
        'copied' => $isBn ? 'লিংক কপি হয়েছে ✓' : 'Link copied ✓',
        'copy' => $isBn ? 'লিংক কপি করুন' : 'Copy Link',
    ];

    // Fix #2: Strict language-matched caution & disclaimer (EN on EN pages, BN on BN pages)
    $cautionLine = $isBn
        ? '* রেজিস্টার্ড চিকিৎসকের পরামর্শ মোতাবেক ঔষধ সেবন করুন'
        : '* Take medicine only as advised by a registered doctor.';
    $disclaimerLine = $isBn
        ? 'এই পেজের তথ্য শুধুমাত্র সাধারণ ধারণার জন্য, এটি কোনো চিকিৎসা পরামর্শ নয়। যেকোনো ওষুধ সেবনের আগে অবশ্যই রেজিস্টার্ড চিকিৎসক বা ফার্মাসিস্টের পরামর্শ নিন।'
        : 'This page is for general information only and is not medical advice. Always consult a registered doctor or pharmacist before taking any medicine.';
@endphp

@section('schema')
<script type="application/ld+json">{!! json_encode($drugSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('content')
@include('medicines.partials.styles')

<div class="med-app">
    {{-- Page Head --}}
    <div class="page-head">
        <div class="wrap">
            <div class="crumbs">
                <a href="{{ route($p . 'medicines.index') }}">{{ $isBn ? 'ওষুধ' : 'Medicines' }}</a>
                <span>›</span>
                @if($g)
                    <a href="{{ route($p . 'medicines.generics.show', $g->slug) }}">{{ $genericDisplay }}</a>
                    <span>›</span>
                @endif
                <span>{{ $brandDisplay }}</span>
            </div>
            <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <div>
                    <h1>{{ $brandDisplay }}</h1>
                    <p class="lead">
                        {{ $isBn ? ($genericDisplay . ($strengthDisplay ? ' ' . $strengthDisplay : '')) : ($medicine->generic_name_raw ?: $genericDisplay) }}@if($dosageDisplay) · {{ $dosageDisplay }}@endif · {{ $companyDisplay }}
                    </p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="button" id="medCopyLinkBtn" class="btn ghost-light small">
                        🔗 {{ $galleryUi['copy'] }}
                    </button>
                    <button type="button" onclick="window.print()" class="btn ghost-light small">
                        🖨 {{ $isBn ? 'প্রিন্ট করুন' : 'Print' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="wrap page-body">
        {{-- Prominent Top Medical Caution Banner (Language-matched) --}}
        <div class="disclaimer" style="margin-bottom:20px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px">
            <div>
                <b style="font-size:15.5px;display:block">{{ $cautionLine }}</b>
                <span style="font-size:13.5px;color:var(--muted)">{{ $disclaimerLine }}</span>
            </div>
            <a href="{{ route($p . 'doctors.index') }}" class="btn small">
                {{ $isBn ? 'ডাক্তার খুঁজুন' : 'Find a Doctor' }}
            </a>
        </div>

        {{-- Confirmed Removed Warning (ONLY shows after admin confirms) --}}
        @if($medicine->showsPublicRemovedBadge())
            <div class="redflag" style="margin-bottom:20px;margin-top:0">
                @if($isBn)
                    <b>⚠ নিবন্ধন তালিকায় নেই — যাচাই প্রয়োজন</b>
                    <p style="margin:4px 0 0">এই ওষুধটি সর্বশেষ নিবন্ধন তালিকায় পাওয়া যায়নি (অ্যাডমিন যাচাইকৃত)। কেনার আগে ফার্মাসিস্ট বা ডাক্তারের পরামর্শ নিন।</p>
                @else
                    <b>⚠ Not Found in Latest Official Register — Verification Needed</b>
                    <p style="margin:4px 0 0">This medicine was not found in the latest official register (admin verified). Please consult a doctor or licensed pharmacist before purchasing.</p>
                @endif
            </div>
        @endif

        <div class="detail-grid">
            <div>
                {{-- Top Summary Card + Image Gallery --}}
                <div class="card detail-main">
                    <div class="detail-top">
                        <div class="pack-gallery">
                            <button type="button" class="pack-main" id="medPackMain" aria-label="{{ $isBn ? 'ওষুধের ছবি বড় করে দেখুন' : 'Enlarge medicine image' }}">
                                <span id="medPackArt"></span>
                                <span class="pack-zoom">{{ $isBn ? '⛶ বড় করে দেখুন' : '⛶ Zoom' }}</span>
                            </button>
                            <div class="pack-thumbs" id="medPackThumbs" role="group" aria-label="{{ $isBn ? 'ওষুধের ছবি' : 'Medicine images' }}"></div>
                            <p class="pack-note">
                                {{ trim($brandDisplay . ' ' . $strengthDisplay . ' ' . $dosageDisplay) }}
                            </p>
                        </div>

                        <div style="flex:1;min-width:240px">
                            <div style="display:flex;gap:7px;flex-wrap:wrap">
                                @if($dosageDisplay || $strengthDisplay)
                                    <span class="tag">{{ trim(($dosageDisplay ?: '') . ($strengthDisplay ? ' · ' . $strengthDisplay : '')) }}</span>
                                @endif
                                @if($medicine->is_veterinary)
                                    <span class="tag red">{{ $isBn ? 'পশুচিকিৎসা (Vet)' : 'Veterinary (Vet)' }}</span>
                                @endif
                                @if($medicine->rx_required)
                                    <span class="tag red">{{ $isBn ? 'প্রেসক্রিপশন প্রয়োজন (Rx)' : 'Rx — prescription required' }}</span>
                                @else
                                    <span class="tag amber">{{ $isBn ? 'ওটিসি (OTC)' : 'OTC — no prescription needed' }}</span>
                                @endif
                                <span class="tag gray">{{ $tClass }}</span>
                            </div>

                            <p style="margin:16px 0 4px;font-size:17px">
                                {{ $isBn ? 'জেনেরিক:' : 'Generic:' }}
                                @if($g)
                                    <a href="{{ route($p . 'medicines.generics.show', $g->slug) }}"><b>{{ $genericDisplay }}</b></a>
                                @else
                                    <b>{{ $genericDisplay ?: '—' }}</b>
                                @endif
                            </p>

                            <p style="margin:0 0 4px;font-size:17px">
                                {{ $isBn ? 'কোম্পানি:' : 'Company:' }}
                                @if($comp)
                                    <a href="{{ route($p . 'medicines.companies.show', $comp->slug) }}">{{ $companyDisplay }}</a>
                                @else
                                    {{ $companyDisplay }}
                                @endif
                            </p>

                            @if($hasUses)
                                <p style="margin:10px 0 0;color:var(--muted)">{{ \Illuminate\Support\Str::limit($secUses, 180) }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div><span>{{ $isBn ? 'মাত্রা' : 'Strength' }}</span><b>{{ $strengthDisplay ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'ওষুধের ধরন' : 'Dosage Form' }}</span><b>{{ $dosageDisplay ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'প্যাক সাইজ' : 'Pack Size' }}</span><b>{{ $medicine->pack_size ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'ডিএআর নম্বর' : 'DAR No.' }}</span><b>{{ $medicine->dar_no ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'ওষুধের শ্রেণি' : 'Medicine Class' }}</span><b>{{ $tClass }}</b></div>
                        <div><span>{{ $isBn ? 'প্রেসক্রিপশন' : 'Prescription' }}</span><b>{{ $medicine->rx_required ? ($isBn ? 'প্রয়োজন (Rx)' : 'Rx only') : ($isBn ? 'ওটিসি (OTC)' : 'OTC') }}</b></div>
                        <div><span>{{ $isBn ? 'ইউনিট দাম (MRP)' : 'Unit Price (MRP)' }}</span><b>{{ $priceStr ?: ($isBn ? 'তালিকাভুক্ত নয়' : 'Not listed') }}</b></div>
                        <div><span>{{ $isBn ? 'প্যাকের মোট দাম' : 'Total Pack Price' }}</span><b>{{ $primaryPackCalc['pack_total'] !== null ? '৳' . number_format($primaryPackCalc['pack_total'], 2) : ($isBn ? 'তালিকাভুক্ত নয়' : 'Not listed') }}</b></div>
                        <div><span>{{ $isBn ? 'সর্বশেষ হালনাগাদ' : 'Last Updated' }}</span><b>{{ $medicine->dgda_last_checked_at?->format('d M Y') ?? $medicine->updated_at?->format('d M Y') }}</b></div>
                    </div>
                </div>

                {{-- Dynamic Grouped TOC --}}
                <nav class="card toc" aria-label="{{ $isBn ? 'এই পেজের সূচিপত্র' : 'On this page' }}">
                    <div class="toc-head">
                        <div>
                            <b>{{ $isBn ? 'এই পেজে যা আছে' : 'On This Page' }}</b>
                            <span>{{ $isBn ? 'যেকোনো সেকশনে সরাসরি যেতে ক্লিক করুন' : 'Tap any section to jump straight to it' }}</span>
                        </div>
                        <span class="tag">{{ $bnDigits($totalSections) }} {{ $isBn ? 'টি সেকশন' : 'sections' }}</span>
                    </div>
                    <div class="toc-grid" style="grid-template-columns:repeat({{ min(4, max(1, count($tocGroups))) }},1fr)">
                        @php $secNo = 1; @endphp
                        @foreach($tocGroups as $grp)
                            <div class="toc-group">
                                <div class="toc-label {{ $grp['color'] }}"><i></i>{{ $grp['label'] }}</div>
                                @foreach($grp['items'] as $item)
                                    <a href="#{{ $item['id'] }}" data-toc-link>
                                        <span class="no">{{ str_pad($secNo++, 2, '0', STR_PAD_LEFT) }}</span>{{ $item['title'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </nav>

                {{-- Overview --}}
                <section class="card info-card" id="secOverview">
                    <h2>{{ $isBn ? 'ওষুধ সম্পর্কে' : 'Overview' }}</h2>
                    <p>{{ $overviewText }}</p>
                </section>

                {{-- Quick Tips / দ্রুত জেনে নিন --}}
                <section class="card info-card" id="secQuickTips">
                    <h2>{{ $isBn ? 'দ্রুত জেনে নিন' : 'Quick Tips' }}</h2>
                    <div class="fact-grid">
                        <div><span>{{ $isBn ? 'ক্যাটাগরি' : 'Category' }}</span><b>{{ $catDisplay }}</b></div>
                        <div><span>{{ $isBn ? 'ধরন' : 'Dosage Form' }}</span><b>{{ $dosageDisplay ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'মাত্রা' : 'Strength' }}</span><b>{{ $strengthDisplay ?: '—' }}</b></div>
                        <div><span>{{ $isBn ? 'প্রেসক্রিপশন' : 'Prescription' }}</span><b>{{ $medicine->rx_required ? ($isBn ? 'প্রয়োজন (Rx)' : 'Rx required') : ($isBn ? 'ওটিসি (OTC)' : 'OTC') }}</b></div>
                    </div>
                    @if($hasQuickTips)
                        <div style="margin-top:14px;white-space:pre-line;color:var(--muted)">{{ $secQuickTips }}</div>
                    @endif
                </section>

                {{-- Composition & Structure / গঠন ও উপাদান --}}
                <section class="card info-card" id="secComposition">
                    <h2>{{ $isBn ? 'গঠন ও উপাদান' : 'Composition & Structure' }}</h2>
                    @if($secCompositionNote)
                        <p style="margin-bottom:12px;white-space:pre-line">{{ $secCompositionNote }}</p>
                    @endif
                    <table class="kv-table">
                        <tr><td>{{ $isBn ? 'জেনেরিক নাম' : 'Generic Name' }}</td><td>{{ $genericDisplay ?: '—' }}</td></tr>
                        <tr><td>{{ $isBn ? 'মাত্রাসহ উপাদান' : 'Active Composition' }}</td><td>{{ $isBn ? trim($genericDisplay . ($strengthDisplay ? ' ' . $strengthDisplay : '')) : ($medicine->generic_name_raw ?: '—') }}</td></tr>
                        <tr><td>{{ $isBn ? 'ওষুধের ধরন' : 'Dosage Form' }}</td><td>{{ $dosageDisplay ?: '—' }}</td></tr>
                        <tr><td>{{ $isBn ? 'ওষুধের শ্রেণি' : 'Medicine Class' }}</td><td>{{ $tClass }}</td></tr>
                        <tr><td>{{ $isBn ? 'প্রস্তুতকারক কোম্পানি' : 'Manufacturer' }}</td><td>{{ $companyDisplay }}</td></tr>
                        <tr><td>{{ $isBn ? 'ডিএআর নম্বর' : 'DAR No.' }}</td><td>{{ $medicine->dar_no ?: '—' }}</td></tr>
                    </table>
                </section>

                {{-- Medicine Class / ওষুধের শ্রেণি (Fix #1: Always populated & never empty) --}}
                <section class="card info-card" id="secClass">
                    <h2>{{ $isBn ? 'ওষুধের শ্রেণি' : 'Medicine Class' }}</h2>
                    <p style="margin-bottom:6px"><b style="font-size:16.5px;color:var(--navy)">{{ $tClass }}</b></p>
                    <p style="margin:0;font-size:14px;color:var(--muted)">
                        {{ $isBn
                            ? "ক্যাটাগরি: {$catDisplay} · জেনেরিক: " . ($genericDisplay ?: '—')
                            : "Category: {$catDisplay} · Generic: " . ($genericDisplay ?: '—') }}
                    </p>
                </section>

                {{-- Other Strengths --}}
                @if($hasOtherStrengths)
                <section class="card info-card" id="secStrengths">
                    <h2>{{ $isBn ? 'অন্যান্য মাত্রা ও ধরন' : 'Available Strengths & Forms' }}</h2>
                    <p>{{ $isBn ? 'একই ব্র্যান্ডের অন্যান্য মাত্রা ও ধরন — বিস্তারিত দেখতে ক্লিক করুন।' : 'Other strengths and forms of the same brand — click to view details.' }}</p>
                    <div class="strength-row">
                        @foreach($otherStrengths as $os)
                            @php
                                $osBrand = $isBn ? $dict->brand($os) : $os->brand_name;
                                $osStr = $isBn ? $dict->formatStrengthBangla($os->strength) : $os->strength;
                                $osForm = $isBn ? $dict->dosageForm($os) : ($os->dosage_form ?: '—');
                            @endphp
                            <a href="{{ route($p . 'medicines.show', $os->slug) }}"
                               class="strength-pill {{ $os->id === $medicine->id ? 'current' : '' }}">
                                <b>{{ trim($osBrand . ' ' . $osStr) }}</b>
                                <span>
                                    {{ $osForm ?: '—' }}
                                    · {{ $os->unit_price !== null ? '৳' . number_format((float)$os->unit_price, 2) : ($isBn ? 'দাম নেই' : 'No price') }}
                                    @if($os->id === $medicine->id) · {{ $isBn ? 'এখন দেখছেন' : 'Viewing now' }} @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
                @endif

                {{-- 1. Uses / কিসের জন্য ব্যবহার করা হয় --}}
                @if($hasUses)
                <section class="card info-card" id="secUses">
                    <h2>{{ $isBn ? 'কিসের জন্য ব্যবহার করা হয়' : 'Uses' }}</h2>
                    <p style="white-space:pre-line">{{ $secUses }}</p>
                </section>
                @endif

                {{-- 2. How It Works / শরীরে কীভাবে কাজ করে --}}
                @if($hasHowItWorks)
                <section class="card info-card" id="secHowItWorks">
                    <h2>{{ $isBn ? 'শরীরে কীভাবে কাজ করে' : 'How It Works' }}</h2>
                    <p style="white-space:pre-line">{{ $secHowItWorks }}</p>
                </section>
                @endif

                {{-- 3. Dosage Guide / সেবনবিধি ও মাত্রা (+ Prominent Caution near Dosage!) --}}
                @if($hasDosage)
                <section class="card info-card" id="secDosage">
                    <h2>{{ $isBn ? 'সেবনবিধি ও মাত্রা' : 'Dosage Guide' }}</h2>
                    <div class="disclaimer" style="margin:10px 0 14px;padding:11px 14px">
                        <b>{{ $cautionLine }}</b>
                    </div>
                    <div class="dose-box"><p style="white-space:pre-line">{{ $secDosage }}</p></div>
                </section>
                @endif

                {{-- 4. Drug Interactions / অন্য ওষুধের সাথে প্রতিক্রিয়া --}}
                @if($hasInteractions)
                <section class="card info-card" id="secInteractions">
                    <h2>{{ $isBn ? 'অন্য ওষুধের সাথে প্রতিক্রিয়া' : 'Drug Interactions' }}</h2>
                    @if($secInteractionsBn)
                        <p style="white-space:pre-line">{{ $secInteractionsBn }}</p>
                    @elseif($secInteractionsEn)
                        <ul>@foreach($secInteractionsEn as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @endif
                </section>
                @endif

                {{-- 5. Who Should Avoid / যাদের জন্য নিষেধ --}}
                @if($hasAvoid)
                <section class="card info-card" id="secAvoid">
                    <h2>{{ $isBn ? 'যাদের জন্য নিষেধ' : 'Who Should Avoid' }}</h2>
                    @if($secAvoidBn)
                        <p style="white-space:pre-line">{{ $secAvoidBn }}</p>
                    @elseif($secAvoidEn)
                        <ul>@foreach($secAvoidEn as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @endif
                </section>
                @endif

                {{-- 6. Side Effects / পার্শ্বপ্রতিক্রিয়া --}}
                @if($hasSide)
                <section class="card info-card" id="secSide">
                    <h2>{{ $isBn ? 'পার্শ্বপ্রতিক্রিয়া' : 'Side Effects' }}</h2>
                    @if($secSideBn)
                        <p style="white-space:pre-line">{{ $secSideBn }}</p>
                    @elseif($secSideEn)
                        <ul>@foreach($secSideEn as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @endif
                </section>
                @endif

                {{-- 7. Pregnancy & Breastfeeding / গর্ভাবস্থা ও স্তন্যদানকালে ব্যবহার --}}
                @if($hasPregnancy)
                <section class="card info-card" id="secPregnancy">
                    <h2>{{ $isBn ? 'গর্ভাবস্থা ও স্তন্যদানকালে ব্যবহার' : 'Pregnancy & Breastfeeding' }}</h2>
                    <p style="white-space:pre-line">{{ $secPregnancy }}</p>
                </section>
                @endif

                {{-- 8. Precautions / সতর্কতা ও বিশেষ নির্দেশনা --}}
                @if($hasPrecautions)
                <section class="card info-card" id="secPrecautions">
                    <h2>{{ $isBn ? 'সতর্কতা ও বিশেষ নির্দেশনা' : 'Precautions' }}</h2>
                    @if($secPrecautionsBn)
                        <p style="white-space:pre-line">{{ $secPrecautionsBn }}</p>
                    @elseif($secPrecautionsEn)
                        <ul>@foreach($secPrecautionsEn as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @endif
                </section>
                @endif

                {{-- 9. Special Cases / বিশেষ ক্ষেত্রে ব্যবহার --}}
                @if($hasSpecialCases)
                <section class="card info-card" id="secSpecialCases">
                    <h2>{{ $isBn ? 'বিশেষ ক্ষেত্রে ব্যবহার' : 'Special Cases' }}</h2>
                    <p style="white-space:pre-line">{{ $secSpecialCases }}</p>
                </section>
                @endif

                {{-- 10. Overdose / অতিরিক্ত সেবনে কী করবেন --}}
                @if($hasOverdose)
                <section class="card info-card" id="secOverdose">
                    <h2>{{ $isBn ? 'অতিরিক্ত সেবনে কী করবেন' : 'Overdose' }}</h2>
                    <p style="white-space:pre-line">{{ $secOverdose }}</p>
                </section>
                @endif

                {{-- 12. Storage / সংরক্ষণের নিয়ম --}}
                @if($hasStorage)
                <section class="card info-card" id="secStorage">
                    <h2>{{ $isBn ? 'সংরক্ষণের নিয়ম' : 'Storage' }}</h2>
                    <p style="white-space:pre-line">{{ $secStorage }}</p>
                </section>
                @endif

                {{-- Manufacturer --}}
                <section class="card info-card" id="secManufacturer">
                    <h2>{{ $isBn ? 'প্রস্তুতকারকের তথ্য' : 'Manufacturer Information' }}</h2>
                    <table class="kv-table">
                        <tr><td>{{ $isBn ? 'প্রস্তুতকারক' : 'Manufacturer' }}</td><td>{{ $companyDisplay }}</td></tr>
                        <tr><td>{{ $isBn ? 'দেশ' : 'Country' }}</td><td>{{ $isBn ? 'বাংলাদেশ' : ($comp?->country ?: 'Bangladesh') }}</td></tr>
                        <tr><td>{{ $isBn ? 'ডিএআর নম্বর' : 'DAR No.' }}</td><td>{{ $medicine->dar_no ?: '—' }}</td></tr>
                        @if($companyProductCount)
                            <tr><td>{{ $isBn ? 'তালিকাভুক্ত ওষুধ' : 'Registered products (listed)' }}</td><td>{{ $bnDigits(number_format($companyProductCount)) }}</td></tr>
                        @endif
                    </table>
                    @if($comp)
                        <a href="{{ route($p . 'medicines.companies.show', $comp->slug) }}" class="btn outline small" style="margin-top:14px">
                            {{ $isBn ? 'এই কোম্পানির সব ওষুধ দেখুন →' : 'View All Medicines by This Company →' }}
                        </a>
                    @endif
                </section>

                {{-- Pack Size & Price (Fix #7: Total Pack Price calculated clearly alongside Unit Price!) --}}
                <section class="card info-card" id="secPack">
                    <h2>{{ $isBn ? 'প্যাক সাইজ ও মোট দাম (MRP)' : 'Pack Size & Total Price (MRP)' }}</h2>
                    <table class="kv-table">
                        <tr>
                            <td>{{ $isBn ? 'প্রতি ইউনিট দাম (MRP)' : 'Unit Price (MRP)' }}</td>
                            <td>
                                @if($priceStr)
                                    <b>{{ $priceStr }}</b> {{ $dosageDisplay ? '/ ' . $dosageDisplay : '' }}
                                @else
                                    {{ $isBn ? 'দাম তালিকাভুক্ত নয়' : 'Price not listed' }}
                                @endif
                            </td>
                        </tr>
                        @if(!empty($packPrices))
                            @foreach($packPrices as $pp)
                                @php
                                    $ppUnit = isset($pp['unit_price']) && $pp['unit_price'] !== null ? (float) $pp['unit_price'] : null;
                                    $ppCalc = \App\Services\MedicinePackPriceHelper::calculate($pp['pack_size'] ?? null, $ppUnit, $medicine->dosage_form);
                                @endphp
                                <tr>
                                    <td>{{ $pp['pack_size'] ?: ($isBn ? 'প্যাক' : 'Pack') }}</td>
                                    <td>
                                        @if($ppCalc['pack_total'] !== null)
                                            <b style="color:var(--green-ink)">৳{{ number_format($ppCalc['pack_total'], 2) }}</b>
                                            @if($ppCalc['is_multi_unit'])
                                                <span style="font-size:12.5px;color:var(--muted)">
                                                    ({{ $bnDigits($ppCalc['units']) }} × ৳{{ number_format($ppUnit, 2) }})
                                                </span>
                                            @endif
                                        @else
                                            {{ $pp['raw_price'] ?? ($isBn ? 'তালিকাভুক্ত নয়' : 'Not listed') }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr><td>{{ $isBn ? 'প্যাক সাইজ' : 'Pack size' }}</td><td>{{ $medicine->pack_size ?: '—' }}</td></tr>
                            <tr>
                                <td>{{ $isBn ? 'প্যাকের মোট দাম (MRP)' : 'Total Pack Price (MRP)' }}</td>
                                <td>
                                    @if($primaryPackCalc['pack_total'] !== null)
                                        <b style="color:var(--green-ink)">৳{{ number_format($primaryPackCalc['pack_total'], 2) }}</b>
                                        @if($primaryPackCalc['is_multi_unit'])
                                            <span style="font-size:12.5px;color:var(--muted)">
                                                ({{ $bnDigits($primaryPackCalc['units']) }} × {{ $priceStr }})
                                            </span>
                                        @endif
                                    @else
                                        {{ $isBn ? 'দাম তালিকাভুক্ত নয়' : 'Price not listed' }}
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                </section>

                {{-- 15. Common Questions / সাধারণ জিজ্ঞাসা --}}
                <section class="card info-card" id="secFaq">
                    <h2>{{ $isBn ? 'সাধারণ জিজ্ঞাসা' : 'Common Questions' }}</h2>
                    @foreach($customFaqs as $cf)
                        <details class="faq"><summary>{{ $cf['q'] }}</summary><p>{{ $cf['a'] }}</p></details>
                    @endforeach

                    @if($isBn)
                        <details class="faq">
                            <summary>বাংলাদেশে {{ $brandDisplay }}-এর দাম কত?</summary>
                            <p>
                                @if($priceStr)
                                    প্রতি ইউনিট সর্বোচ্চ খুচরা মূল্য (MRP) {{ $priceStr }}।
                                    @if($primaryPackCalc['is_multi_unit'] && $primaryPackCalc['pack_total'] !== null)
                                        পূর্ণ প্যাক ({{ $medicine->pack_size }}) মোট দাম ৳{{ number_format($primaryPackCalc['pack_total'], 2) }}।
                                    @endif
                                    ফার্মেসি চাইলে ডিসকাউন্ট দিতে পারে, তবে MRP-এর বেশি নিতে পারবে না।
                                @else
                                    এই ওষুধের দাম বর্তমানে তালিকাভুক্ত নেই। কেনার সময় অনুমোদিত ফার্মেসিতে প্যাকের গায়ে MRP দেখে নিন।
                                @endif
                            </p>
                        </details>
                        <details class="faq">
                            <summary>{{ $brandDisplay }}-এর জেনেরিক নাম কী?</summary>
                            <p>এর জেনেরিক উপাদান হলো {{ trim($genericDisplay . ($strengthDisplay ? ' ' . $strengthDisplay : '')) }} এবং প্রস্তুতকারক কোম্পানি {{ $companyDisplay }}।</p>
                        </details>
                    @else
                        <details class="faq">
                            <summary>What is the price of {{ $medicine->brand_name }} in Bangladesh?</summary>
                            <p>
                                @if($priceStr)
                                    The listed MRP is {{ $priceStr }}{{ $packSuffix }}. A pharmacy may offer a discount, but should not charge more than the MRP.
                                @else
                                    Price is currently not listed for this medicine. Please check the printed MRP on the pack at a licensed pharmacy.
                                @endif
                            </p>
                        </details>
                        <details class="faq">
                            <summary>What is the generic name of {{ $medicine->brand_name }}?</summary>
                            <p>The generic composition is {{ $medicine->generic_name_raw ?: $genericDisplay }}, manufactured by {{ $companyDisplay }}.</p>
                        </details>
                    @endif
                </section>
            </div>

            {{-- Sticky Navy MRP Price Box (Language-matched Caution + Total Pack Prices) --}}
            <aside class="price-box">
                <span class="lbl">{{ $isBn ? 'প্রতি ইউনিট সর্বোচ্চ খুচরা মূল্য (MRP)' : 'Unit Price (MRP)' }}</span>
                @if($medicine->unit_price !== null)
                    <div class="big">{{ $priceStr }}</div>
                    <span style="color:#cfe0ec;font-size:13.5px">
                        {{ $dosageDisplay }} {{ $strengthDisplay }}{{ $medicine->pack_size ? ' · ' . $medicine->pack_size : '' }}
                    </span>
                    @if($primaryPackCalc['is_multi_unit'] && $primaryPackCalc['pack_total'] !== null)
                        <div style="margin-top:8px;padding:7px 10px;border-radius:8px;background:rgba(34,197,94,.16);border:1px solid rgba(34,197,94,.35);font-size:13.5px;color:#bbf7d0">
                            {{ $isBn ? 'প্যাকের মোট দাম:' : 'Full Pack Total:' }}
                            <b style="color:#fff">৳{{ number_format($primaryPackCalc['pack_total'], 2) }}</b>
                            <span style="font-size:12px;opacity:.9">({{ $bnDigits($primaryPackCalc['units']) }} × {{ $priceStr }})</span>
                        </div>
                    @endif

                    {{-- Interactive Quantity / Strip Calculator --}}
                    <div class="calc-box">
                        <span class="calc-title">{{ $isBn ? 'দ্রুত দাম হিসাব করুন' : 'Quick Price Calculator' }}</span>
                        <div class="calc-pills" id="medCalcPills">
                            <button type="button" data-qty="1" class="active">1</button>
                            <button type="button" data-qty="10">10</button>
                            <button type="button" data-qty="20">20</button>
                            <button type="button" data-qty="30">30</button>
                        </div>
                        <div class="calc-row">
                            <label style="font-size:13px;color:#cfe0ec;display:flex;align-items:center;gap:6px">
                                {{ $isBn ? 'সংখ্যা:' : 'Qty:' }}
                                <input type="number" id="medCalcQty" value="1" min="1" max="1000">
                            </label>
                            <span class="calc-total" id="medCalcTotal">{{ $priceStr }}</span>
                        </div>
                    </div>
                @else
                    <div class="big" style="font-size:23px;margin:10px 0">{{ $isBn ? 'দাম তালিকাভুক্ত নয়' : 'Price not listed' }}</div>
                    <span style="color:#cfe0ec;font-size:13.5px">{{ $isBn ? 'অনুমোদিত ফার্মেসিতে প্যাকের MRP দেখে নিন' : 'Please check the printed MRP on the pack' }}</span>
                @endif

                {{-- Prominent Language-Matched Caution Near Price --}}
                <div style="background:rgba(245,158,11,.18);border:1px solid rgba(251,191,36,.45);border-radius:10px;padding:10px 12px;margin:12px 0;font-size:13px;color:#fde68a;font-weight:700;line-height:1.45">
                    {{ $cautionLine }}
                </div>

                <table>
                    @if(!empty($packPrices))
                        @foreach(array_slice($packPrices, 0, 4) as $pp)
                            @php
                                $ppUnit = isset($pp['unit_price']) && $pp['unit_price'] !== null ? (float) $pp['unit_price'] : null;
                                $ppCalc = \App\Services\MedicinePackPriceHelper::calculate($pp['pack_size'] ?? null, $ppUnit, $medicine->dosage_form);
                            @endphp
                            <tr>
                                <td>{{ $pp['pack_size'] ?: ($isBn ? 'প্যাক' : 'Pack') }}</td>
                                <td style="white-space:nowrap">
                                    {{ $ppCalc['pack_total'] !== null ? '৳' . number_format($ppCalc['pack_total'], 2) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr><td>{{ $isBn ? 'ডিএআর নম্বর' : 'DAR No.' }}</td><td>{{ $medicine->dar_no ?: '—' }}</td></tr>
                        <tr><td>{{ $isBn ? 'ক্যাটাগরি' : 'Category' }}</td><td>{{ $catDisplay }}</td></tr>
                    @endif
                </table>

                @if($showPriceCompare)
                    <a href="#alternatives" class="btn" style="width:100%">
                        {{ $isBn ? 'একই জেনেরিকের দাম তুলনা' : 'Compare Same-Generic Prices' }}
                    </a>
                @elseif($g)
                    <a href="{{ route($p . 'medicines.generics.show', $g->slug) }}" class="btn" style="width:100%">
                        {{ $isBn ? 'জেনেরিক পেজ দেখুন' : 'View Generic Page' }}
                    </a>
                @endif
                <a href="{{ route($p . 'doctors.index') }}" class="btn outline" style="width:100%;margin-top:10px">
                    {{ $isBn ? 'ডাক্তার খুঁজুন' : 'Find a Doctor' }}
                </a>

                <p class="note">
                    {{ $isBn
                        ? 'MRP হলো সর্বোচ্চ খুচরা মূল্য। ফার্মেসি চাইলে ডিসকাউন্ট দিতে পারে, তবে MRP-এর বেশি নয়।'
                        : 'MRP = Maximum Retail Price. Pharmacy may offer a discount; price should not exceed MRP.' }}
                </p>
            </aside>
        </div>

        {{-- Price Compare — STRICTLY same generic + same strength + same dosage form (> 2 priced brands) --}}
        @if($showPriceCompare)
        <section class="section" id="alternatives">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'একই মাত্রা ও ধরনের অন্যান্য ব্র্যান্ড (দাম তুলনা)' : 'Same Strength & Form — Other Brands (Price Compare)' }}</h2>
                    <p>
                        {{ $genericDisplay }}@if($strengthDisplay) · {{ $strengthDisplay }}@endif@if($dosageDisplay) · {{ $dosageDisplay }}@endif
                        — {{ $isBn ? 'সর্বোচ্চ খুচরা মূল্য (MRP) তুলনা' : 'official MRP comparison' }}
                    </p>
                </div>
                @if($g)
                    <a class="all-link" href="{{ route($p . 'medicines.generics.show', $g->slug) }}">
                        {{ $isBn ? 'জেনেরিক পেজ →' : 'Generic Page →' }}
                    </a>
                @endif
            </div>
            @include('medicines.partials.table', ['medicines' => $alternatives, 'showCheapest' => true])
        </section>
        @endif

        {{-- Related Medicines — STRICTLY same generic or same class only (Requirement 7) --}}
        @if($hasRelated)
        <section class="section" id="related">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'সম্পর্কিত ওষুধ' : 'Related Medicines' }}</h2>
                    <p>{{ $tClass ?: $genericDisplay }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all') }}">{{ $isBn ? 'সব ওষুধ →' : 'All Medicines →' }}</a>
            </div>
            <div class="med-grid">
                @foreach($related as $rel)
                    @include('medicines.partials.card', ['medicine' => $rel, 'pricedCountsByGeneric' => $pricedCountsByGeneric])
                @endforeach
            </div>
        </section>
        @endif

        {{-- Bottom Disclaimer (Strict Language-Matched) --}}
        <div class="disclaimer" style="margin-top:34px">
            <div style="font-weight:700;font-size:15.5px;margin-bottom:6px;color:var(--amber)">
                {{ $cautionLine }}
            </div>
            <p style="margin:0;color:var(--ink)">
                <b>{{ $isBn ? 'সতর্কীকরণ:' : 'Disclaimer:' }}</b> {{ $disclaimerLine }}
            </p>
        </div>
    </div>

    {{-- Image Lightbox --}}
    <div class="lightbox" id="medLightbox" role="dialog" aria-modal="true" aria-label="{{ $isBn ? 'ওষুধের বড় ছবি' : 'Medicine image enlarged' }}">
        <div class="lightbox-box">
            <div class="lightbox-head">
                <b>{{ trim($brandDisplay . ' ' . $strengthDisplay . ' ' . $dosageDisplay) }}</b>
                <button type="button" id="medLightboxClose" aria-label="Close">✕</button>
            </div>
            <div id="medLightboxArt"></div>
            <p class="pack-note">{{ $genericDisplay }} · {{ $companyDisplay }}</p>
        </div>
    </div>
</div>

<script>
(function () {
    const med = {
        brand: @json($brandDisplay),
        generic: @json($genericDisplay ?: ''),
        strength: @json($strengthDisplay ?: ''),
        company: @json($companyDisplay ?: ''),
        form: @json($dosageDisplay ?: 'Medicine'),
        rawForm: @json($medicine->dosage_form ?: 'Medicine'),
        unitPrice: @json($medicine->unit_price !== null ? (float) $medicine->unit_price : null),
        images: @json(is_array($medicine->images) ? $medicine->images : [])
    };
    const ui = @json($galleryUi);

    const isLiquid = /syrup|suspension|drop|solution|elixir/i.test(med.rawForm);
    const isCapsule = /capsule/i.test(med.rawForm);
    let currentView = 'pack';

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function svgArt(view) {
        if (med.images && med.images[view]) {
            return `<img src="${esc(med.images[view])}" alt="${esc(med.brand + ' ' + med.strength + ' ' + med.form)}">`;
        }
        const brand = esc(med.brand), generic = esc(med.generic), strength = esc(med.strength || med.form), company = esc(med.company), form = esc(med.form);
        const head = `<svg viewBox="0 0 320 240" role="img" aria-label="${brand} ${strength} ${form}">
            <rect width="320" height="240" fill="#e7f8ee"/>
            <circle cx="272" cy="34" r="52" fill="#cdeeda"/>
            <circle cx="30" cy="218" r="44" fill="#cdeeda"/>`;

        if (view === 'strip' && !isLiquid) {
            let cells = '';
            for (let r = 0; r < 2; r++) {
                for (let c = 0; c < 5; c++) {
                    const x = 62 + c * 42, y = 66 + r * 58;
                    cells += isCapsule
                        ? `<rect x="${x-15}" y="${y-9}" width="30" height="18" rx="9" fill="#22c55e" transform="rotate(-30 ${x} ${y})"/><rect x="${x-15}" y="${y-9}" width="15" height="18" rx="9" fill="#ffffff" transform="rotate(-30 ${x} ${y})"/>`
                        : `<circle cx="${x}" cy="${y}" r="15" fill="#ffffff" stroke="#b9d8c4" stroke-width="2"/><path d="M${x-11} ${y}h22" stroke="#b9d8c4" stroke-width="2"/>`;
                }
            }
            return head + `<rect x="38" y="34" width="244" height="150" rx="16" fill="#dfe9e2" stroke="#b9d8c4" stroke-width="2"/>${cells}
                <text x="160" y="212" text-anchor="middle" font-size="16" font-weight="700" fill="#0a2a44">${brand} ${strength}</text>
                <text x="160" y="231" text-anchor="middle" font-size="10.5" fill="#64748b">${form} · ${company}</text></svg>`;
        }

        if (view === 'unit' || (view === 'strip' && isLiquid)) {
            const unit = isLiquid
                ? `<rect x="132" y="52" width="56" height="128" rx="12" fill="#0d3556"/><rect x="146" y="34" width="28" height="22" rx="5" fill="#22c55e"/><rect x="142" y="88" width="36" height="58" rx="6" fill="#ffffff"/><text x="160" y="114" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0a2a44">${esc(med.brand.split(' ')[0])}</text>`
                : isCapsule
                ? `<g transform="rotate(-30 160 112)"><rect x="82" y="82" width="156" height="60" rx="30" fill="#22c55e"/><rect x="82" y="82" width="78" height="60" rx="30" fill="#ffffff" stroke="#b9d8c4" stroke-width="2"/></g>`
                : `<circle cx="160" cy="112" r="62" fill="#ffffff" stroke="#b9d8c4" stroke-width="3"/><path d="M104 112h112" stroke="#b9d8c4" stroke-width="3"/><text x="160" y="98" text-anchor="middle" font-size="15" font-weight="700" fill="#0a2a44">${esc(med.brand.split(' ')[0])}</text>`;
            return head + unit + `<text x="160" y="212" text-anchor="middle" font-size="16" font-weight="700" fill="#0a2a44">${brand} ${strength}</text>
                <text x="160" y="231" text-anchor="middle" font-size="10.5" fill="#64748b">${form} · ${company}</text></svg>`;
        }

        const brandFont = med.brand.length > 14 ? 15 : (med.brand.length > 10 ? 18 : 22);
        const compFont = med.company.length > 26 ? 9 : 10.5;
        return head + `<rect x="64" y="26" width="192" height="188" rx="14" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
            <path d="M64 40a14 14 0 0 1 14-14h164a14 14 0 0 1 14 14v26H64z" fill="#0a2a44"/>
            <text x="160" y="54" text-anchor="middle" font-size="${compFont}" font-weight="700" fill="#ffffff">${company}</text>
            <text x="160" y="104" text-anchor="middle" font-size="${brandFont}" font-weight="700" fill="#0a2a44">${brand}</text>
            <text x="160" y="128" text-anchor="middle" font-size="11" fill="#64748b">${generic}</text>
            <rect x="92" y="140" width="136" height="26" rx="13" fill="#e7f8ee"/>
            <text x="160" y="157" text-anchor="middle" font-size="11.5" font-weight="700" fill="#15803d">${strength}</text>
            <text x="160" y="190" text-anchor="middle" font-size="11.5" fill="#64748b">${form}</text>
            <rect x="210" y="196" width="34" height="12" rx="3" fill="#22c55e"/></svg>`;
    }

    const views = isLiquid
        ? [['pack', ui.pack], ['strip', ui.bottle], ['unit', ui.liquid]]
        : [['pack', ui.pack], ['strip', ui.strip], ['unit', isCapsule ? ui.capsule : ui.tablet]];

    function renderGallery() {
        document.getElementById('medPackArt').innerHTML = svgArt(currentView);
        const thumbs = document.getElementById('medPackThumbs');
        thumbs.innerHTML = views.map(v => `<button type="button" data-view="${v[0]}" class="${v[0] === currentView ? 'active' : ''}">${v[1]}</button>`).join('');
        thumbs.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => { currentView = btn.dataset.view; renderGallery(); });
        });
    }

    const lb = document.getElementById('medLightbox');
    document.getElementById('medPackMain')?.addEventListener('click', () => {
        document.getElementById('medLightboxArt').innerHTML = svgArt(currentView);
        lb.classList.add('open');
    });
    document.getElementById('medLightboxClose')?.addEventListener('click', () => lb.classList.remove('open'));
    lb?.addEventListener('click', e => { if (e.target === lb) lb.classList.remove('open'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') lb?.classList.remove('open'); });
    renderGallery();

    const copyBtn = document.getElementById('medCopyLinkBtn');
    copyBtn?.addEventListener('click', function () {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(window.location.href).then(() => {
                copyBtn.textContent = ui.copied;
                setTimeout(() => { copyBtn.textContent = '🔗 ' + ui.copy; }, 2200);
            });
        }
    });

    if (med.unitPrice !== null) {
        const qtyInput = document.getElementById('medCalcQty');
        const totalEl = document.getElementById('medCalcTotal');
        const pills = document.querySelectorAll('#medCalcPills button');

        function updateCalc(qty) {
            const safeQty = Math.max(1, Math.min(1000, parseInt(qty, 10) || 1));
            qtyInput.value = safeQty;
            totalEl.textContent = '৳' + (med.unitPrice * safeQty).toFixed(2);
            pills.forEach(b => b.classList.toggle('active', parseInt(b.dataset.qty, 10) === safeQty));
        }

        pills.forEach(b => b.addEventListener('click', () => updateCalc(b.dataset.qty)));
        qtyInput?.addEventListener('input', () => updateCalc(qtyInput.value));
    }
})();
</script>
@endsection

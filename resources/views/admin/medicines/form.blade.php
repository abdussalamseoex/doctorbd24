@extends('admin.layouts.app')

@section('title', $medicine->exists ? 'Edit Medicine — ' . $medicine->brand_name : 'Add New Medicine')

@section('content')
<style>
    #medicineEditorForm select {
        background-image: none !important;
        padding-right: 0.75rem !important;
    }
</style>
@php
    $g = $medicine->generic;
    $dictSvc = app(\App\Services\MedicineBanglaDictionaryService::class);
    $autoBrandBn = $medicine->exists ? $dictSvc->brand($medicine) : '';
    $autoDosageBn = $medicine->exists ? $dictSvc->dosageForm($medicine) : '';
    $clinicalSections = [
        ['01', 'Uses', 'What conditions this medicine is used for', 'indication', 'uses_bn', $g?->indication, $g?->uses_bn],
        ['02', 'How It Works', 'Simple explanation of how it works in the body', 'pharmacology', 'how_it_works_bn', $g?->pharmacology, $g?->how_it_works_bn],
        ['03', 'Dosage Guide', 'Recommended adult/child dosage and administration guide', 'dosage_adult', 'dosage_guide_bn', $g?->dosage_adult, $g?->dosage_guide_bn],
        ['04', 'Drug Interactions', 'Other medicines or substances that may interact (one per line in EN)', 'interactions_en_text', 'interactions_bn', is_array($g?->drug_interaction) ? implode("\n", $g->drug_interaction) : '', $g?->interactions_bn],
        ['05', 'Who Should Avoid', 'Contraindications / who must not take this (one per line in EN)', 'who_should_avoid_en_text', 'who_should_avoid_bn', is_array($g?->contraindication) ? implode("\n", $g->contraindication) : '', $g?->who_should_avoid_bn],
        ['06', 'Side Effects', 'Possible common or serious side effects (one per line in EN)', 'side_effects_en_text', 'side_effects_bn', is_array($g?->side_effects) ? implode("\n", $g->side_effects) : '', $g?->side_effects_bn],
        ['07', 'Pregnancy & Breastfeeding', 'Guidance during pregnancy and lactation', 'pregnancy', 'pregnancy_lactation_bn', $g?->pregnancy, $g?->pregnancy_lactation_bn],
        ['08', 'Precautions', 'Warnings and special instructions (one per line in EN)', 'precautions_en_text', 'precautions_bn', is_array($g?->precautions) ? implode("\n", $g->precautions) : '', $g?->precautions_bn],
        ['09', 'Special Cases', 'Elderly, kidney, or liver impairment guidance', 'special_cases_en', 'special_cases_bn', $g?->special_cases_en, $g?->special_cases_bn],
        ['10', 'Overdose', 'What to do if more than the prescribed dose is taken', 'overdose', 'overdose_bn', $g?->overdose, $g?->overdose_bn],
        ['11', 'Storage', 'Storage temperature, light protection, and shelf-life tips', 'storage', 'storage_bn', $g?->storage, $g?->storage_bn],
        ['12', 'Composition & Structure', 'Additional notes on composition and active ingredient', 'composition_en', 'composition_bn', $g?->composition_en, $g?->composition_bn],
        ['13', 'Quick Tips', 'Short key points patients should know at a glance', 'quick_tips_en', 'quick_tips_bn', $g?->quick_tips_en, $g?->quick_tips_bn],
    ];
    $filledEnCount = collect($clinicalSections)->filter(fn ($s) => !empty($s[5]))->count();
    $filledBnCount = collect($clinicalSections)->filter(fn ($s) => !empty($s[6]))->count();
@endphp

<form id="medicineEditorForm"
      method="POST"
      action="{{ $medicine->exists ? route('admin.medicines.update', $medicine) : route('admin.medicines.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($medicine->exists) @method('PUT') @endif
    <input type="hidden" name="clinical_sections_present" value="1">

    {{-- FLUSH FROZEN TOP BAR: Stays locked flush at top of scroll area (zero content peeking above it) --}}
    <div class="sticky -top-4 md:-top-6 z-30 -mx-4 md:-mx-6 -mt-4 md:-mt-6 mb-6 px-4 md:px-6 py-3 bg-white/95 dark:bg-gray-900/95 backdrop-blur border-b border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base md:text-lg font-bold text-gray-900 dark:text-white truncate">
                        {{ $medicine->exists ? $medicine->brand_name : 'Add New Medicine' }}
                    </h2>
                    @if($medicine->exists && $medicine->strength)
                        <span class="text-xs font-medium text-gray-500 bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded-md">
                            {{ $medicine->strength }} {{ $medicine->dosage_form }}
                        </span>
                    @endif
                    <span class="lang-pane-en text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#0a2a44] text-white">
                        English Mode · {{ $filledEnCount }}/13 clinical filled
                    </span>
                    <span class="lang-pane-bn text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700" style="display:none">
                        Bengali Mode · {{ $filledBnCount }}/13 clinical filled
                    </span>
                </div>
                @if($medicine->exists)
                    <p class="text-[11px] text-gray-500 truncate mt-0.5">
                        {{ $g?->name ?: 'No Generic' }} · {{ $medicine->company?->name ?: $medicine->company_name_raw }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($medicine->exists)
                    <a href="{{ route('medicines.show', $medicine->slug) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 hover:border-emerald-500 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                        Preview EN ↗
                    </a>
                    <a href="{{ route('bn.medicines.show', $medicine->slug) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 hover:border-emerald-500 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                        Preview BN ↗
                    </a>
                @endif
                <a href="{{ route('admin.medicines.index') }}" class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                    ← All
                </a>

                {{-- Language Switcher: Switches the entire page between English and Bengali fields --}}
                <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700" id="medLangTabs">
                    <button type="button" data-lang="en" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#0a2a44] text-white shadow-sm transition">
                        EN · English
                    </button>
                    <button type="button" data-lang="bn" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 transition">
                        BN · Bengali
                    </button>
                </div>

                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    Save All
                </button>
            </div>
        </div>
    </div>

    <div class="max-w-6xl mx-auto space-y-6 pb-20">
        @if($errors->any())
            <div class="p-4 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
                <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- ====================================================== --}}
        {{-- 1. BASIC INFORMATION & OVERVIEW                        --}}
        {{-- ====================================================== --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">1. Basic Information &amp; Overview</h3>
                    <p class="text-xs text-gray-500">Brand identity, generic link, manufacturer, and language-specific class &amp; overview.</p>
                </div>
                <span class="lang-pane-en text-xs font-bold px-2.5 py-1 rounded-full bg-sky-100 text-sky-700">EN</span>
                <span class="lang-pane-bn text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700" style="display:none">BN</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Brand Name (English) *</label>
                    <input type="text" name="brand_name" value="{{ old('brand_name', $medicine->brand_name) }}" required class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-bn" style="display:none">
                    <label class="block text-xs font-semibold text-emerald-600 mb-1">Brand Name (Bengali — Auto / Editable)</label>
                    <input type="text" name="brand_name_bn" value="{{ old('brand_name_bn', $medicine->brand_name_bn ?: $autoBrandBn) }}" placeholder="Auto-filled from Bengali Dictionary..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Category *</label>
                    <select name="category_id" required class="w-full appearance-none rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm pr-9">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $medicine->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">DAR No. (DGDA)</label>
                    <input type="text" name="dar_no" value="{{ old('dar_no', $medicine->dar_no) }}" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Generic</label>
                    <select name="generic_id" class="w-full appearance-none rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm pr-9">
                        <option value="">— Select Generic —</option>
                        @foreach($generics as $gen)
                            <option value="{{ $gen->id }}" @selected(old('generic_id', $medicine->generic_id) == $gen->id)>{{ $gen->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Manufacturer (Full Name)</label>
                    <select name="company_id" class="w-full appearance-none rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm pr-9">
                        <option value="">— Select Company —</option>
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}" @selected(old('company_id', $medicine->company_id) == $comp->id)>{{ $comp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Strength</label>
                    <input type="text" name="strength" value="{{ old('strength', $medicine->strength) }}" placeholder="e.g. 500 mg / 10 mg/ml" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Dosage Form (English)</label>
                    <input type="text" name="dosage_form" value="{{ old('dosage_form', $medicine->dosage_form) }}" placeholder="Tablet / Capsule / Syrup" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-bn" style="display:none">
                    <label class="block text-xs font-semibold text-emerald-600 mb-1">Dosage Form (Bengali — Auto / Editable)</label>
                    <input type="text" name="dosage_form_bn" value="{{ old('dosage_form_bn', $medicine->dosage_form_bn ?: $autoDosageBn) }}" placeholder="Auto-filled from Bengali Dictionary..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-en">
                    <label class="block text-xs font-semibold text-sky-600 mb-1">Medicine Class (English)</label>
                    <input type="text" name="therapeutic_class" value="{{ old('therapeutic_class', $medicine->therapeutic_class ?: $g?->therapeutic_class) }}" placeholder="e.g. Analgesic & Antipyretic" class="w-full rounded-xl border-sky-300 dark:border-sky-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-bn" style="display:none">
                    <label class="block text-xs font-semibold text-emerald-600 mb-1">Medicine Class (Bengali)</label>
                    <input type="text" name="medicine_class_bn" value="{{ old('medicine_class_bn', $g?->medicine_class_bn) }}" placeholder="Enter medicine class in Bengali..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">DGDA Source URL (Backend Only)</label>
                    <input type="text" name="dgda_url" value="{{ old('dgda_url', $medicine->dgda_url) }}" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs font-mono">
                </div>
            </div>

            <div class="lang-pane-en">
                <label class="block text-xs font-semibold text-sky-600 mb-1">Overview (English — optional override)</label>
                <textarea name="overview_en" rows="3" placeholder="Leave blank to use automatic overview, or enter custom English overview..." class="w-full rounded-xl border-sky-300 dark:border-sky-700 dark:bg-gray-800 text-sm">{{ old('overview_en', $medicine->overview_en) }}</textarea>
            </div>
            <div class="lang-pane-bn" style="display:none">
                <label class="block text-xs font-semibold text-emerald-600 mb-1">Overview (Bengali — optional override)</label>
                <textarea name="overview_bn" rows="3" placeholder="Leave blank to use automatic overview, or enter custom Bengali overview..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">{{ old('overview_bn', $medicine->overview_bn) }}</textarea>
            </div>

            <div class="flex flex-wrap gap-6 pt-2 border-t border-gray-100 dark:border-gray-800">
                <label class="inline-flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" name="rx_required" value="1" @checked(old('rx_required', $medicine->rx_required)) class="rounded text-red-600">
                    Prescription Required (Rx Only)
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $medicine->is_popular)) class="rounded text-amber-500">
                    Featured / Popular Medicine
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $medicine->is_published ?? true)) class="rounded text-emerald-600">
                    Published on Frontend
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" name="is_veterinary" value="1" @checked(old('is_veterinary', $medicine->is_veterinary)) class="rounded text-purple-600">
                    Veterinary Medicine (Vet / Animal Health)
                </label>
            </div>
        </section>

        {{-- ====================================================== --}}
        {{-- 2. MRP PRICE & PACK SIZES                              --}}
        {{-- ====================================================== --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">2. MRP Price &amp; Pack Sizes</h3>
                <p class="text-xs text-gray-500">Set primary unit MRP and optional multiple pack size rows.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unit Price (MRP BDT)</label>
                    <input type="number" step="0.01" name="unit_price" value="{{ old('unit_price', $medicine->unit_price) }}" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Primary Pack Size</label>
                    <input type="text" name="pack_size" value="{{ old('pack_size', $medicine->pack_size) }}" placeholder="10 x 10 in Blister Pack" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Price Status</label>
                    <select name="price_status" class="w-full appearance-none rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm pr-9">
                        <option value="ok" @selected(old('price_status', $medicine->price_status) === 'ok')>OK (Priced)</option>
                        <option value="no_price" @selected(old('price_status', $medicine->price_status) === 'no_price')>No Price</option>
                        <option value="pending" @selected(old('price_status', $medicine->price_status) === 'pending')>Pending</option>
                        <option value="failed" @selected(old('price_status', $medicine->price_status) === 'failed')>Failed</option>
                    </select>
                </div>
            </div>

            <div class="pt-2">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Multiple Pack Sizes &amp; Prices (Optional)</label>
                    <button type="button" id="addPackRowBtn" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">+ Add Pack Row</button>
                </div>
                <div id="packRowsWrap" class="space-y-2">
                    @foreach((is_array($medicine->pack_prices) ? $medicine->pack_prices : []) as $pp)
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 pack-row">
                            <input type="text" name="pack_price_sizes[]" value="{{ $pp['pack_size'] ?? '' }}" placeholder="Pack Size" class="md:col-span-7 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                            <input type="number" step="0.01" name="pack_price_amounts[]" value="{{ $pp['unit_price'] ?? '' }}" placeholder="MRP (BDT)" class="md:col-span-4 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                            <button type="button" onclick="this.closest('.pack-row').remove()" class="md:col-span-1 px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-bold">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ====================================================== --}}
        {{-- 3. MEDICINE PHOTOS                                     --}}
        {{-- ====================================================== --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">3. Medicine Photos (Pack / Strip / Unit)</h3>
                <p class="text-xs text-gray-500">Upload real photos. If left blank, DoctorBD24 displays a clean illustrated fallback automatically.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach(['pack' => 'Pack Image', 'strip' => 'Strip / Bottle Image', 'unit' => 'Tablet / Unit Image'] as $slot => $label)
                    @php $curImg = is_array($medicine->images) ? ($medicine->images[$slot] ?? null) : null; @endphp
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-4 space-y-2.5 bg-gray-50/50 dark:bg-gray-800/30">
                        <label class="block text-xs font-bold text-gray-800 dark:text-gray-200">{{ $label }}</label>
                        @if($curImg)
                            <img src="{{ $curImg }}" alt="{{ $label }}" class="w-full h-36 object-contain bg-white rounded-lg border">
                            <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-medium">
                                <input type="checkbox" name="remove_image_{{ $slot }}" value="1"> Remove current image
                            </label>
                        @endif
                        <input type="file" name="image_{{ $slot }}" accept="image/*" class="w-full text-xs">
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ====================================================== --}}
        {{-- 4. ALL CLINICAL INFORMATION SECTIONS (01–13)           --}}
        {{-- ====================================================== --}}
        <section class="space-y-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        4. Clinical Information Sections
                        @if($g) <span class="text-emerald-600 font-semibold">· {{ $g->name }}</span> @endif
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Saved automatically to this medicine's generic so all brands of the same generic share the clinical data. Use the EN / BN switch in the top bar anytime.
                    </p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="lang-pane-en px-3 py-1 rounded-full bg-sky-100 text-sky-700 font-bold">English ({{ $filledEnCount }}/13 filled)</span>
                    <span class="lang-pane-bn px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-bold" style="display:none">Bengali ({{ $filledBnCount }}/13 filled)</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($clinicalSections as $s)
                    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h4 class="font-bold text-sm text-gray-900 dark:text-white">
                                <span class="text-emerald-600 font-mono mr-1">{{ $s[0] }}.</span> {{ $s[1] }}
                            </h4>
                            <span class="lang-pane-en text-[11px] font-bold px-2 py-0.5 rounded-full bg-sky-100 text-sky-700">EN</span>
                            <span class="lang-pane-bn text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700" style="display:none">BN</span>
                        </div>
                        <p class="text-[11px] text-gray-400 mb-2.5">{{ $s[2] }}</p>

                        <div class="lang-pane-en">
                            <textarea name="{{ $s[3] }}" rows="4" placeholder="Write {{ $s[1] }} in English..." class="w-full rounded-xl border-sky-200 dark:border-sky-800 dark:bg-gray-800 text-xs focus:ring-sky-500 focus:border-sky-500">{{ old($s[3], $s[5]) }}</textarea>
                        </div>
                        <div class="lang-pane-bn" style="display:none">
                            <textarea name="{{ $s[4] }}" rows="4" placeholder="Write {{ $s[1] }} in Bengali..." class="w-full rounded-xl border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 text-xs focus:ring-emerald-500 focus:border-emerald-500">{{ old($s[4], $s[6]) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Medical Reviewer (Doctor / Pharmacist Name)</label>
                <input type="text" name="reviewed_by" value="{{ old('reviewed_by', $g?->reviewed_by) }}" placeholder="e.g. Dr. Rahman (MBBS)" class="w-full max-w-md rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
        </section>

        {{-- ====================================================== --}}
        {{-- 5. COMMON QUESTIONS (FAQs)                             --}}
        {{-- ====================================================== --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">5. Common Questions (FAQ)</h3>
                    <p class="text-xs text-gray-500">Use the EN / BN toggle in the top bar to write questions &amp; answers in English and Bengali.</p>
                </div>
                <button type="button" id="addFaqRowBtn" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Add Question</button>
            </div>
            <div id="faqRowsWrap" class="space-y-3">
                @forelse((is_array($medicine->faqs) ? $medicine->faqs : []) as $fq)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-4 space-y-2 faq-row">
                        <div class="lang-pane-en space-y-2">
                            <input type="text" name="faq_q_en[]" value="{{ $fq['q_en'] ?? '' }}" placeholder="Question (English)" class="w-full rounded-lg border-sky-200 dark:border-sky-800 dark:bg-gray-800 text-xs">
                            <textarea name="faq_a_en[]" rows="2" placeholder="Answer (English)" class="w-full rounded-lg border-sky-200 dark:border-sky-800 dark:bg-gray-800 text-xs">{{ $fq['a_en'] ?? '' }}</textarea>
                        </div>
                        <div class="lang-pane-bn space-y-2" style="display:none">
                            <input type="text" name="faq_q_bn[]" value="{{ $fq['q_bn'] ?? '' }}" placeholder="Question (Bengali)" class="w-full rounded-lg border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 text-xs">
                            <textarea name="faq_a_bn[]" rows="2" placeholder="Answer (Bengali)" class="w-full rounded-lg border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 text-xs">{{ $fq['a_bn'] ?? '' }}</textarea>
                        </div>
                        <button type="button" onclick="this.closest('.faq-row').remove()" class="text-xs text-red-600 font-semibold">Remove ✕</button>
                    </div>
                @empty
                    <p id="noFaqHint" class="text-xs text-gray-400 py-4 text-center">No custom questions added yet. Click "+ Add Question" to add one.</p>
                @endforelse
            </div>
        </section>

        {{-- ====================================================== --}}
        {{-- 6. SEO & URL SETTINGS                                  --}}
        {{-- ====================================================== --}}
        @include('admin.medicines.partials.seo-fields', [
            'model' => $medicine,
            'sectionTitle' => '6. SEO & URL Settings',
            'slugPrefix' => '/medicine/',
        ])

        {{-- Bottom Action Bar --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
            @if($medicine->exists)
                <button type="button" onclick="if(confirm('Permanently delete this medicine?')) confirmDelete('{{ route('admin.medicines.destroy', $medicine) }}')"
                        class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold">
                    Delete Medicine
                </button>
            @else
                <div></div>
            @endif
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow">
                {{ $medicine->exists ? 'Save All Changes' : 'Create Medicine' }}
            </button>
        </div>
    </div>
</form>

<script>
(function () {
    let activeLang = 'en';

    function applyLangTab(lang) {
        activeLang = lang;
        document.querySelectorAll('#medLangTabs .lang-tab-btn').forEach(btn => {
            const isAct = btn.dataset.lang === lang;
            btn.className = 'lang-tab-btn px-3 py-1.5 rounded-lg text-xs transition ' + (isAct
                ? 'font-bold text-white shadow-sm ' + (lang === 'en' ? 'bg-[#0a2a44]' : 'bg-emerald-600')
                : 'font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900');
        });
        document.querySelectorAll('.lang-pane-en').forEach(el => {
            el.style.display = (lang === 'en') ? '' : 'none';
        });
        document.querySelectorAll('.lang-pane-bn').forEach(el => {
            el.style.display = (lang === 'bn') ? '' : 'none';
        });
    }

    document.querySelectorAll('#medLangTabs .lang-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => applyLangTab(btn.dataset.lang));
    });

    document.getElementById('addPackRowBtn')?.addEventListener('click', function () {
        const div = document.createElement('div');
        div.className = 'grid grid-cols-1 md:grid-cols-12 gap-2 pack-row';
        div.innerHTML = `<input type="text" name="pack_price_sizes[]" placeholder="Pack Size (e.g. 10 x 10 Blister)" class="md:col-span-7 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
            <input type="number" step="0.01" name="pack_price_amounts[]" placeholder="MRP (BDT)" class="md:col-span-4 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
            <button type="button" onclick="this.closest('.pack-row').remove()" class="md:col-span-1 px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-bold">✕</button>`;
        document.getElementById('packRowsWrap').appendChild(div);
    });

    document.getElementById('addFaqRowBtn')?.addEventListener('click', function () {
        document.getElementById('noFaqHint')?.remove();
        const div = document.createElement('div');
        div.className = 'border border-gray-200 dark:border-gray-700 rounded-xl p-4 space-y-2 faq-row';
        div.innerHTML = `<div class="lang-pane-en space-y-2" style="display:${activeLang === 'en' ? '' : 'none'}">
                <input type="text" name="faq_q_en[]" placeholder="Question (English)" class="w-full rounded-lg border-sky-200 dark:border-sky-800 dark:bg-gray-800 text-xs">
                <textarea name="faq_a_en[]" rows="2" placeholder="Answer (English)" class="w-full rounded-lg border-sky-200 dark:border-sky-800 dark:bg-gray-800 text-xs"></textarea>
            </div>
            <div class="lang-pane-bn space-y-2" style="display:${activeLang === 'bn' ? '' : 'none'}">
                <input type="text" name="faq_q_bn[]" placeholder="Question (Bengali)" class="w-full rounded-lg border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 text-xs">
                <textarea name="faq_a_bn[]" rows="2" placeholder="Answer (Bengali)" class="w-full rounded-lg border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 text-xs"></textarea>
            </div>
            <button type="button" onclick="this.closest('.faq-row').remove()" class="text-xs text-red-600 font-semibold">Remove ✕</button>`;
        document.getElementById('faqRowsWrap').appendChild(div);
    });

    applyLangTab('en');
})();
</script>
@endsection

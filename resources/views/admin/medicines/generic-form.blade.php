@extends('admin.layouts.app')

@section('title', $generic->exists ? 'Edit Generic (15 Sections) — ' . $generic->name : 'Add New Generic')

@section('content')
@php
    $dictSvc = app(\App\Services\MedicineBanglaDictionaryService::class);
    $autoGenericBn = $generic->exists ? $dictSvc->generic($generic) : '';
@endphp
<div class="space-y-6 pb-24 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                {{ $generic->exists ? $generic->name . ' — 15 Clinical Sections Editor' : 'Add New Generic' }}
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Content written here automatically applies to all {{ number_format($generic->medicines_count ?? 0) }} brands of this generic. Use original DoctorBD24 wording only.
            </p>
        </div>
        <div class="flex gap-2">
            @if($generic->exists)
                <a href="{{ route('medicines.generics.show', $generic->slug) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">View Public Page ↗</a>
            @endif
            <a href="{{ route('admin.medicines.generics.index') }}" class="px-3.5 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold">← All Generics</a>
        </div>
    </div>

    {{-- Flush Frozen Top Language Toggle Bar --}}
    <div class="bg-white/95 dark:bg-gray-900/95 backdrop-blur border-b border-gray-200 dark:border-gray-800 shadow-sm px-4 md:px-6 py-3 sticky -top-4 md:-top-6 z-30 -mx-4 md:-mx-6 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs font-semibold text-gray-500">
            Switch between English &amp; Bengali content tabs for all 15 clinical sections
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Language:</span>
            <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700" id="genLangTabs">
                <button type="button" data-lang="en" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#0a2a44] text-white shadow-sm transition">
                    EN · English
                </button>
                <button type="button" data-lang="bn" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 transition">
                    BN · Bengali
                </button>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $generic->exists ? route('admin.medicines.generics.update', $generic) : route('admin.medicines.generics.store') }}"
          enctype="multipart/form-data"
          class="space-y-5">
        @csrf
        @if($generic->exists) @method('PUT') @endif

        {{-- Basic Generic & Medicine Class --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Basic Info &amp; Medicine Class</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Generic Name (English) *</label>
                    <input type="text" name="name" value="{{ old('name', $generic->name) }}" required class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-bn" style="display:none">
                    <label class="block text-xs font-semibold text-emerald-600 mb-1">Generic Name (Bengali — Auto / Editable)</label>
                    <input type="text" name="name_bn" value="{{ old('name_bn', $generic->name_bn ?: $autoGenericBn) }}" placeholder="Auto-filled from Bengali Dictionary..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-en">
                    <label class="block text-xs font-semibold text-sky-700 dark:text-sky-400 mb-1">Medicine Class (English)</label>
                    <input type="text" name="therapeutic_class" value="{{ old('therapeutic_class', $generic->therapeutic_class) }}" placeholder="e.g. Analgesic & Antipyretic" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div class="lang-pane-bn" style="display:none">
                    <label class="block text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Medicine Class (Bengali)</label>
                    <input type="text" name="medicine_class_bn" value="{{ old('medicine_class_bn', $generic->medicine_class_bn) }}" placeholder="Enter medicine class in Bengali..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
            </div>

            <div class="lang-pane-en">
                <label class="block text-xs font-semibold text-sky-700 dark:text-sky-400 mb-1">Short Overview (English)</label>
                <textarea name="overview" rows="2" placeholder="Enter short overview in English..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">{{ old('overview', $generic->overview) }}</textarea>
            </div>
            <div class="lang-pane-bn" style="display:none">
                <label class="block text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-1">Short Overview (Bengali)</label>
                <textarea name="bn_summary" rows="2" placeholder="Enter short overview in Bengali..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">{{ old('bn_summary', $generic->bn_summary) }}</textarea>
            </div>
        </div>

        @php
            $sections = [
                ['01', 'Uses', 'indication', 'uses_bn', $generic->indication, $generic->uses_bn],
                ['02', 'How It Works', 'pharmacology', 'how_it_works_bn', $generic->pharmacology, $generic->how_it_works_bn],
                ['03', 'Dosage Guide', 'dosage_adult', 'dosage_guide_bn', $generic->dosage_adult, $generic->dosage_guide_bn],
                ['04', 'Drug Interactions (one per line)', 'interactions_en_text', 'interactions_bn', is_array($generic->drug_interaction) ? implode("\n", $generic->drug_interaction) : '', $generic->interactions_bn],
                ['05', 'Who Should Avoid (one per line)', 'who_should_avoid_en_text', 'who_should_avoid_bn', is_array($generic->contraindication) ? implode("\n", $generic->contraindication) : '', $generic->who_should_avoid_bn],
                ['06', 'Side Effects (one per line)', 'side_effects_en_text', 'side_effects_bn', is_array($generic->side_effects) ? implode("\n", $generic->side_effects) : '', $generic->side_effects_bn],
                ['07', 'Pregnancy & Breastfeeding', 'pregnancy', 'pregnancy_lactation_bn', $generic->pregnancy, $generic->pregnancy_lactation_bn],
                ['08', 'Precautions (one per line)', 'precautions_en_text', 'precautions_bn', is_array($generic->precautions) ? implode("\n", $generic->precautions) : '', $generic->precautions_bn],
                ['09', 'Special Cases', 'special_cases_en', 'special_cases_bn', $generic->special_cases_en, $generic->special_cases_bn],
                ['10', 'Overdose', 'overdose', 'overdose_bn', $generic->overdose, $generic->overdose_bn],
                ['11', 'Storage', 'storage', 'storage_bn', $generic->storage, $generic->storage_bn],
                ['12', 'Composition & Structure', 'composition_en', 'composition_bn', $generic->composition_en, $generic->composition_bn],
                ['13', 'Quick Tips', 'quick_tips_en', 'quick_tips_bn', $generic->quick_tips_en, $generic->quick_tips_bn],
            ];
        @endphp

        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
            <h3 class="text-sm font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Clinical Sections</h3>
            @foreach($sections as $s)
                <div class="border-t border-gray-100 dark:border-gray-800 pt-4 first:border-0 first:pt-0">
                    <div class="font-bold text-sm text-gray-900 dark:text-white mb-2">
                        <span class="text-emerald-600 font-mono mr-1">{{ $s[0] }}.</span> {{ $s[1] }}
                    </div>
                    <div class="lang-pane-en">
                        <label class="block text-[11px] font-semibold text-sky-600 mb-1">English Content</label>
                        <textarea name="{{ $s[2] }}" rows="3" placeholder="Enter {{ $s[1] }} in English..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">{{ old($s[2], $s[4]) }}</textarea>
                    </div>
                    <div class="lang-pane-bn" style="display:none">
                        <label class="block text-[11px] font-semibold text-emerald-600 mb-1">Bengali Content</label>
                        <textarea name="{{ $s[3] }}" rows="3" placeholder="Enter {{ $s[1] }} in Bengali..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">{{ old($s[3], $s[5]) }}</textarea>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- 15. Common Questions (FAQ) --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            {{-- SEO & URL Settings --}}
        @include('admin.medicines.partials.seo-fields', [
            'model' => $generic,
            'sectionTitle' => 'SEO & URL Settings',
            'slugPrefix' => '/generic/',
        ])

        <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Common Questions (FAQ)</h3>
                <button type="button" id="addGenFaqBtn" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold">+ Add Question</button>
            </div>
            <div id="genFaqWrap" class="space-y-3">
                @foreach((is_array($generic->faqs) ? $generic->faqs : []) as $fq)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-3 space-y-2 faq-row">
                        <div class="lang-pane-en space-y-2">
                            <input type="text" name="faq_q_en[]" value="{{ $fq['q_en'] ?? '' }}" placeholder="Question (English)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                            <textarea name="faq_a_en[]" rows="2" placeholder="Answer (English)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">{{ $fq['a_en'] ?? '' }}</textarea>
                        </div>
                        <div class="lang-pane-bn space-y-2" style="display:none">
                            <input type="text" name="faq_q_bn[]" value="{{ $fq['q_bn'] ?? '' }}" placeholder="Question (Bengali)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                            <textarea name="faq_a_bn[]" rows="2" placeholder="Answer (Bengali)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">{{ $fq['a_bn'] ?? '' }}</textarea>
                        </div>
                        <button type="button" onclick="this.closest('.faq-row').remove()" class="text-xs text-red-600 font-semibold">Remove ✕</button>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                <label class="block text-xs font-semibold mb-1">Medical Reviewer (Doctor / Pharmacist)</label>
                <input type="text" name="reviewed_by" value="{{ old('reviewed_by', $generic->reviewed_by) }}" placeholder="e.g. Dr. Rahman (MBBS)" class="w-full max-w-md rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
        </div>

        {{-- SEO & URL Settings --}}
        @include('admin.medicines.partials.seo-fields', [
            'model' => $generic,
            'sectionTitle' => 'SEO & URL Settings',
            'slugPrefix' => '/generic/',
        ])

        <div class="flex items-center justify-between">
            <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow">
                Save All Sections
            </button>
            @if($generic->exists)
                <button type="button" onclick="if(confirm('Delete this generic?')) confirmDelete('{{ route('admin.medicines.generics.destroy', $generic) }}')"
                        class="px-4 py-2.5 rounded-xl bg-red-50 text-red-600 text-xs font-bold">Delete Generic</button>
            @endif
        </div>
    </form>
</div>

<script>
(function () {
    let activeLang = 'en';
    function applyLangTab(lang) {
        activeLang = lang;
        document.querySelectorAll('#genLangTabs .lang-tab-btn').forEach(btn => {
            const isAct = btn.dataset.lang === lang;
            btn.className = 'lang-tab-btn px-3 py-1.5 rounded-lg text-xs transition ' + (isAct
                ? 'font-bold text-white shadow-sm ' + (lang === 'en' ? 'bg-[#0a2a44]' : 'bg-emerald-600')
                : 'font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900');
        });
        document.querySelectorAll('.lang-pane-en').forEach(el => { el.style.display = (lang === 'en') ? '' : 'none'; });
        document.querySelectorAll('.lang-pane-bn').forEach(el => { el.style.display = (lang === 'bn') ? '' : 'none'; });
    }
    document.querySelectorAll('#genLangTabs .lang-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => applyLangTab(btn.dataset.lang));
    });

    document.getElementById('addGenFaqBtn')?.addEventListener('click', function () {
        const div = document.createElement('div');
        div.className = 'border border-gray-200 dark:border-gray-700 rounded-xl p-3 space-y-2 faq-row';
        div.innerHTML = `<div class="lang-pane-en space-y-2" style="display:${activeLang === 'en' ? '' : 'none'}">
                <input type="text" name="faq_q_en[]" placeholder="Question (English)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                <textarea name="faq_a_en[]" rows="2" placeholder="Answer (English)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs"></textarea>
            </div>
            <div class="lang-pane-bn space-y-2" style="display:${activeLang === 'bn' ? '' : 'none'}">
                <input type="text" name="faq_q_bn[]" placeholder="Question (Bengali)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                <textarea name="faq_a_bn[]" rows="2" placeholder="Answer (Bengali)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs"></textarea>
            </div>
            <button type="button" onclick="this.closest('.faq-row').remove()" class="text-xs text-red-600 font-semibold">Remove ✕</button>`;
        document.getElementById('genFaqWrap').appendChild(div);
    });
})();
</script>
@endsection

@extends('admin.layouts.app')

@section('title', $company->exists ? 'Edit Company — ' . $company->name : 'Add New Company')

@section('content')
<style>
    #companyEditorForm select {
        background-image: none !important;
        padding-right: 0.75rem !important;
    }
</style>
@php
    $dictSvc = app(\App\Services\MedicineBanglaDictionaryService::class);
    $autoNameBn = $company->exists ? $dictSvc->company($company) : '';
@endphp

<form id="companyEditorForm"
      method="POST"
      action="{{ $company->exists ? route('admin.medicines.companies.update', $company) : route('admin.medicines.companies.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($company->exists) @method('PUT') @endif

    {{-- Flush Frozen Top Bar --}}
    <div class="sticky -top-4 md:-top-6 z-30 -mx-4 md:-mx-6 -mt-4 md:-mt-6 mb-6 px-4 md:px-6 py-3 bg-white/95 dark:bg-gray-900/95 backdrop-blur border-b border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base md:text-lg font-bold text-gray-900 dark:text-white truncate">
                        {{ $company->exists ? $company->name : 'Add New Company' }}
                    </h2>
                    <span class="lang-pane-en text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#0a2a44] text-white">English Mode</span>
                    <span class="lang-pane-bn text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700" style="display:none">Bengali Mode</span>
                </div>
                @if($company->exists)
                    <p class="text-[11px] text-gray-500 mt-0.5">{{ number_format($company->medicines_count ?? 0) }} medicines linked</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($company->exists)
                    <a href="{{ route('medicines.companies.show', $company->slug) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-semibold">Preview EN ↗</a>
                    <a href="{{ route('bn.medicines.companies.show', $company->slug) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-semibold">Preview BN ↗</a>
                @endif
                <a href="{{ route('admin.medicines.companies.index') }}" class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-xs font-semibold">← All Companies</a>

                <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700" id="compLangTabs">
                    <button type="button" data-lang="en" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-[#0a2a44] text-white shadow-sm transition">EN · English</button>
                    <button type="button" data-lang="bn" class="lang-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 transition">BN · Bengali</button>
                </div>

                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">Save Company</button>
            </div>
        </div>
    </div>

    <div class="max-w-5xl mx-auto space-y-6 pb-20">
        @if($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- 1. Company Details & Bengali Name --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">1. Company Identity &amp; Profile</h3>
                <p class="text-xs text-gray-500">Full official DGDA site name, Bengali display name, website, and logo.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Company Full Name (English) *</label>
                    <input type="text" name="name" value="{{ old('name', $company->name) }}" required class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-emerald-600 mb-1">Company Name (Bengali — Auto / Editable)</label>
                    <input type="text" name="name_bn" value="{{ old('name_bn', $company->name_bn ?: $autoNameBn) }}" placeholder="Auto-filled from Bengali Master Dictionary..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Country</label>
                    <input type="text" name="country" value="{{ old('country', $company->country ?: 'Bangladesh') }}" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Established Year</label>
                    <input type="text" name="established_year" value="{{ old('established_year', $company->established_year) }}" placeholder="e.g. 1958" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Website</label>
                    <input type="url" name="website" value="{{ old('website', $company->website) }}" placeholder="https://..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">License Status</label>
                    <select name="company_status" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        <option value="active" @selected(old('company_status', $company->company_status) === 'active')>Active (Functional)</option>
                        <option value="suspended_or_expired_candidate" @selected(old('company_status', $company->company_status) === 'suspended_or_expired_candidate')>Pending Verification</option>
                        <option value="confirmed_suspended" @selected(old('company_status', $company->company_status) === 'confirmed_suspended')>Confirmed Suspended</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1">Company Logo</label>
                @if($company->logo)
                    <img src="{{ asset('storage/' . $company->logo) }}" alt="{{ $company->name }}" class="h-16 mb-2 rounded-lg border p-1 bg-white">
                    <label class="inline-flex items-center gap-1.5 text-xs text-red-600 mb-2">
                        <input type="checkbox" name="remove_logo" value="1"> Remove logo
                    </label>
                @endif
                <input type="file" name="logo_file" accept="image/*" class="w-full text-xs">
            </div>
        </section>

        {{-- 2. DGDA License Details, Site Address & Validity --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">2. DGDA Manufacturing License &amp; Site Address</h3>
                <p class="text-xs text-gray-500">Official DGDA license numbers (Biological / Non-Biological / Herbal / Ayurvedic / Unani), factory address, and validity expiry date.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">DGDA License Number (Combined / Primary)</label>
                    <input type="text" name="dgda_license_no" value="{{ old('dgda_license_no', $company->dgda_license_no) }}" placeholder="e.g. Bio: 033 / Non-Bio: 114 or HBL-001" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">License Expiry Date (Validity)</label>
                    <input type="date" name="license_expiry_date" value="{{ old('license_expiry_date', $company->license_expiry_date?->format('Y-m-d')) }}" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">License No. (Biological)</label>
                    <input type="text" name="dgda_license_bio" value="{{ old('dgda_license_bio', $company->dgda_license_bio) }}" placeholder="e.g. 033" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">License No. (Non-Biological)</label>
                    <input type="text" name="dgda_license_non_bio" value="{{ old('dgda_license_non_bio', $company->dgda_license_non_bio) }}" placeholder="e.g. 114" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1">Factory / Plant Site Address</label>
                <textarea name="address" rows="2" placeholder="Official DGDA plant address..." class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">{{ old('address', $company->address) }}</textarea>
            </div>
        </section>

        {{-- 3. SEO & URL Settings --}}
        @include('admin.medicines.partials.seo-fields', [
            'model' => $company,
            'sectionTitle' => '3. SEO & URL Settings',
            'slugPrefix' => '/company/',
        ])

        {{-- Footer --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex items-center justify-between">
            @if($company->exists)
                <button type="button" onclick="if(confirm('Delete this company?')) confirmDelete('{{ route('admin.medicines.companies.destroy', $company) }}')"
                        class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-xs font-bold">Delete Company</button>
            @else
                <div></div>
            @endif
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow">Save Company</button>
        </div>
    </div>
</form>

<script>
(function () {
    function applyLangTab(lang) {
        document.querySelectorAll('#compLangTabs .lang-tab-btn').forEach(btn => {
            const isAct = btn.dataset.lang === lang;
            btn.className = 'lang-tab-btn px-3 py-1.5 rounded-lg text-xs transition ' + (isAct
                ? 'font-bold text-white shadow-sm ' + (lang === 'en' ? 'bg-[#0a2a44]' : 'bg-emerald-600')
                : 'font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900');
        });
        document.querySelectorAll('.lang-pane-en').forEach(el => { el.style.display = (lang === 'en') ? '' : 'none'; });
        document.querySelectorAll('.lang-pane-bn').forEach(el => { el.style.display = (lang === 'bn') ? '' : 'none'; });
    }
    document.querySelectorAll('#compLangTabs .lang-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => applyLangTab(btn.dataset.lang));
    });
    applyLangTab('en');
})();
</script>
@endsection
